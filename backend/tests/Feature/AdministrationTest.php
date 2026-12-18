<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function authenticate(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_admin_routes_require_authentication_an_active_verified_account_and_admin_role(): void
    {
        $this->getJson('/api/v1/admin/stats')->assertUnauthorized();
        $ordinary = User::factory()->create();
        $document = Document::factory()->for($ordinary)->create();
        $this->authenticate($ordinary);
        foreach (['/admin/stats', '/admin/users', '/admin/users/'.$ordinary->id, '/admin/documents', '/admin/documents/'.$document->id, '/admin/documents/'.$document->id.'/download'] as $path) {
            $this->getJson('/api/v1'.$path)->assertForbidden();
        }
        $this->patchJson('/api/v1/admin/users/'.$ordinary->id, ['is_active' => false])->assertForbidden();
        $this->deleteJson('/api/v1/admin/users/'.$ordinary->id)->assertForbidden();
        $this->deleteJson('/api/v1/admin/documents/'.$document->id)->assertForbidden();
        $this->authenticate(User::factory()->administrator()->unverified()->create())->getJson('/api/v1/admin/stats')
            ->assertForbidden()->assertJsonPath('code', 'email_not_verified');
        $this->authenticate(User::factory()->administrator()->create(['is_active' => false]))->getJson('/api/v1/admin/stats')
            ->assertForbidden()->assertJsonPath('code', 'account_disabled');
    }

    public function test_role_cannot_be_chosen_at_registration_or_changed_from_the_profile(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Intrusion', 'email' => 'intrusion@example.test', 'role' => 'admin',
            'password' => 'secret-password-2026', 'password_confirmation' => 'secret-password-2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseCount('users', 0);
        $user = User::factory()->create();
        $this->authenticate($user)->patchJson('/api/v1/me', ['name' => 'Intrusion', 'role' => 'admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->getJson('/api/v1/me')->assertJsonPath('data.role', 'user');
        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_administrator_can_list_and_consult_users_without_exposing_secrets(): void
    {
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->create(['email_verification_token' => 'secret']);
        Document::factory()->for($target)->create();
        $this->authenticate($admin)->getJson('/api/v1/admin/users')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.documents_count', 1)->assertJsonMissingPath('data.0.password');
        $this->getJson('/api/v1/admin/users/'.$target->id)->assertOk()->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.documents_count', 1)->assertJsonMissingPath('data.email_verification_token');
        $this->getJson('/api/v1/admin/users?page=0')->assertUnprocessable();
    }

    public function test_disabling_revokes_tokens_and_reset_links_and_reactivation_does_not_restore_them(): void
    {
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->create(['password' => 'secret-password-2026']);
        $oldToken = $target->createToken('existing')->plainTextToken;
        Password::createToken($target);
        $this->authenticate($admin)->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertSame(0, $target->tokens()->count());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $target->email]);
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $target->email, 'password' => 'secret-password-2026'])
            ->assertForbidden()->assertJsonPath('code', 'account_disabled');
        $this->authenticate($admin)->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => true])
            ->assertOk()->assertJsonPath('data.is_active', true);
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $target->email, 'password' => 'secret-password-2026'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'target_user_id' => $target->id, 'action' => 'account.disabled']);
    }

    public function test_admin_account_protection_and_status_validation_prevent_privilege_changes(): void
    {
        $admin = User::factory()->administrator()->create();
        $otherAdmin = User::factory()->administrator()->create();
        $target = User::factory()->create();
        $this->authenticate($admin);
        foreach ([$admin, $otherAdmin] as $protected) {
            $this->patchJson('/api/v1/admin/users/'.$protected->id, ['is_active' => false])->assertForbidden();
            $this->deleteJson('/api/v1/admin/users/'.$protected->id)->assertForbidden();
        }
        $this->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => 'bad-value'])->assertUnprocessable();
        $this->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => true, 'role' => 'admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertSame('user', $target->refresh()->role);
    }

    public function test_account_deletion_removes_documents_files_tokens_and_recovery_data(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->create();
        $documents = Document::factory()->count(2)->for($target)->create();
        foreach ($documents as $document) {
            Storage::disk('documents')->put($document->path, 'Private contents');
        }
        $otherDocument = Document::factory()->for($admin)->create();
        Storage::disk('documents')->put($otherDocument->path, 'Keep this file');
        $target->createToken('existing');
        Password::createToken($target);
        $this->authenticate($admin)->deleteJson('/api/v1/admin/users/'.$target->id)->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('documents', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $target->email]);
        $this->assertSame([$otherDocument->path], Storage::disk('documents')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'target_user_id' => $target->id, 'action' => 'account.deleted']);
        $this->getJson('/api/v1/admin/users/'.$target->id)->assertNotFound();
    }

    public function test_failed_account_deletion_restores_all_moved_files_and_records(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->create();
        $documents = Document::factory()->count(2)->for($target)->create();
        foreach ($documents as $document) {
            Storage::disk('documents')->put($document->path, 'Keep this file');
        }
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit failure'));
        $this->authenticate($admin)->deleteJson('/api/v1/admin/users/'.$target->id)->assertInternalServerError();
        $this->assertDatabaseHas('users', ['id' => $target->id]);
        $this->assertDatabaseCount('documents', 2);
        foreach ($documents as $document) {
            $this->assertSame('Keep this file', Storage::disk('documents')->get($document->path));
        }
    }

    public function test_administrator_can_consult_download_and_delete_other_users_documents_on_admin_routes_only(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->administrator()->create();
        $document = Document::factory()->create();
        Storage::disk('documents')->put($document->path, 'Contents');
        $this->authenticate($admin)->getJson('/api/v1/admin/documents')->assertOk()
            ->assertJsonPath('data.0.owner.id', $document->user_id)->assertJsonMissingPath('data.0.path');
        $this->getJson('/api/v1/admin/documents/'.$document->id)->assertOk()->assertJsonPath('data.id', $document->id);
        $this->get('/api/v1/admin/documents/'.$document->id.'/download')->assertOk()->assertDownload($document->original_name)->assertStreamedContent('Contents');
        $this->getJson('/api/v1/documents/'.$document->id)->assertNotFound();
        $this->deleteJson('/api/v1/admin/documents/'.$document->id)->assertNoContent();
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('documents')->assertMissing($document->path);
    }

    public function test_statistics_count_real_accounts_and_documents(): void
    {
        $admin = User::factory()->administrator()->create();
        User::factory()->create(['is_active' => false]);
        User::factory()->unverified()->create();
        Document::factory()->for($admin)->create(['size_bytes' => 100]);
        Document::factory()->for($admin)->create(['size_bytes' => 200]);
        $this->authenticate($admin)->getJson('/api/v1/admin/stats')->assertOk()->assertExactJson(['data' => [
            'users_total' => 3, 'users_active' => 2, 'users_inactive' => 1,
            'users_verified' => 2, 'administrators_total' => 1,
            'documents_total' => 2, 'storage_bytes' => 300,
        ]]);
    }
}
