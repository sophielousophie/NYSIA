<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class DocumentTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
    }

    private function authenticate(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_a_verified_owner_can_upload_list_read_update_download_and_delete_a_document(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);
        $response = $this->postJson('/api/v1/documents', [
            'title' => 'Procédure', 'description' => 'Guide interne',
            'file' => UploadedFile::fake()->createWithContent('note.txt', 'Procédure de remboursement.'),
        ])->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonMissingPath('data.path');
        $id = $response->json('data.id');
        $document = Document::findOrFail($id);
        $this->assertSame($user->id, $document->user_id);
        Storage::disk('documents')->assertExists($document->path);
        $this->getJson('/api/v1/documents')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/documents/'.$id)->assertOk()->assertJsonPath('data.original_name', 'note.txt');
        $this->patchJson('/api/v1/documents/'.$id, ['title' => 'Nouveau titre', 'description' => null])
            ->assertOk()->assertJsonPath('data.title', 'Nouveau titre')->assertJsonPath('data.description', null);
        $this->assertDatabaseHas('documents', ['id' => $id, 'title' => 'Nouveau titre', 'description' => null]);
        $this->get('/api/v1/documents/'.$id.'/download')->assertOk()->assertDownload('note.txt')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent('Procédure de remboursement.');
        $this->deleteJson('/api/v1/documents/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('documents', ['id' => $id]);
        Storage::disk('documents')->assertMissing($document->path);
        $this->assertSame([], Storage::disk('documents')->allFiles());
        $this->getJson('/api/v1/documents/'.$id)->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'document_id' => $id, 'action' => 'document.uploaded']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'document_id' => $id, 'action' => 'document.deleted']);
    }

    public function test_document_access_requires_authentication_and_a_verified_active_account(): void
    {
        $this->getJson('/api/v1/documents')->assertUnauthorized();
        $unverified = User::factory()->unverified()->create();
        $this->authenticate($unverified)->getJson('/api/v1/documents')->assertForbidden()->assertJsonPath('code', 'email_not_verified');
        $inactive = User::factory()->create(['is_active' => false]);
        $this->authenticate($inactive)->postJson('/api/v1/documents', [])->assertForbidden()->assertJsonPath('code', 'account_disabled');
    }

    public function test_another_owner_cannot_read_edit_download_or_delete_the_document(): void
    {
        $document = Document::factory()->create();
        Storage::disk('documents')->put($document->path, 'Private contents');
        $other = User::factory()->create();
        $this->authenticate($other);
        $this->getJson('/api/v1/documents')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/documents/'.$document->id)->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->get('/api/v1/documents/'.$document->id.'/download')->assertNotFound();
        $this->patchJson('/api/v1/documents/'.$document->id, ['title' => 'Intrusion'])->assertNotFound();
        $this->patchJson('/api/v1/documents/'.$document->id, ['title' => ''])->assertNotFound();
        $this->deleteJson('/api/v1/documents/'.$document->id)->assertNotFound();
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'title' => $document->title]);
        Storage::disk('documents')->assertExists($document->path);
    }

    public function test_documents_are_paginated_and_sorted_with_stable_ownership_filtering(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $documents = Document::factory()->count(21)->for($user)->create();
        Document::factory()->create();
        $this->authenticate($user)->getJson('/api/v1/documents')
            ->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 21)
            ->assertJsonPath('data.0.id', $documents->last()->id);
        $this->getJson('/api/v1/documents?page=2')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $documents->first()->id);
        $this->getJson('/api/v1/documents?page=0')->assertUnprocessable();
    }

    public function test_unsupported_disguised_and_oversized_files_are_refused(): void
    {
        $this->authenticate(User::factory()->create());
        $files = [
            UploadedFile::fake()->createWithContent('script.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('script.txt', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('fake.pdf', 'This is plain text'),
            UploadedFile::fake()->createWithContent('fake.docx', 'Not a ZIP archive'),
            UploadedFile::fake()->create('huge.txt', 10241, 'text/plain'),
        ];
        foreach ($files as $file) {
            $this->postJson('/api/v1/documents', ['title' => 'Test', 'file' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_pdf_and_docx_containers_are_accepted_without_claiming_to_be_indexed(): void
    {
        $this->authenticate(User::factory()->create());
        $pdf = UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
        $this->postJson('/api/v1/documents', ['title' => 'PDF', 'file' => $pdf])
            ->assertCreated()->assertJsonPath('data.mime_type', 'application/pdf')->assertJsonPath('data.status', 'pending');
        $path = tempnam(sys_get_temp_dir(), 'docx-test-');
        try {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString('[Content_Types].xml', '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
            $zip->addFromString('word/document.xml', '<document>Texte</document>');
            $zip->close();
            $file = UploadedFile::fake()->createWithContent('document.docx', file_get_contents($path));
            $this->postJson('/api/v1/documents', ['title' => 'DOCX', 'file' => $file])
                ->assertCreated()->assertJsonPath('data.mime_type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        } finally {
            unlink($path);
        }
    }

    public function test_document_validation_prevents_metadata_overflow_and_owner_or_path_changes(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user)->create();
        $this->authenticate($user);
        $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('note.txt', 'Hello')])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->patchJson('/api/v1/documents/'.$document->id, ['title' => str_repeat('a', 256), 'description' => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'description']);
        $this->patchJson('/api/v1/documents/'.$document->id, ['user_id' => 999, 'status' => 'ready', 'path' => '/etc/passwd'])
            ->assertUnprocessable()->assertJsonValidationErrors(['user_id', 'status', 'path']);
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'user_id' => $user->id, 'status' => 'pending', 'path' => $document->path]);
    }

    public function test_a_missing_physical_file_returns_404_instead_of_a_server_path(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user)->create();
        $this->authenticate($user)->get('/api/v1/documents/'.$document->id.'/download')
            ->assertNotFound()->assertExactJson(['message' => 'Ressource introuvable.', 'code' => 'not_found']);
    }

    public function test_an_upload_database_failure_removes_the_stored_file_and_hides_internal_errors(): void
    {
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Secret database failure'));
        $this->authenticate(User::factory()->create());
        $this->postJson('/api/v1/documents', ['title' => 'Note', 'file' => UploadedFile::fake()->createWithContent('note.txt', 'Hello')])
            ->assertInternalServerError()->assertJsonPath('code', 'server_error')->assertDontSee('Secret database failure');
        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_a_failed_deletion_restores_the_quarantined_file_and_document_record(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->for($user)->create();
        Storage::disk('documents')->put($document->path, 'Keep this file');
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit failure'));
        $this->authenticate($user)->deleteJson('/api/v1/documents/'.$document->id)->assertInternalServerError();
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
        $this->assertSame('Keep this file', Storage::disk('documents')->get($document->path));
    }
}
