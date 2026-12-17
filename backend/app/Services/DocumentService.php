<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DocumentService
{
    public function __construct(private readonly AuditService $audit) {}

    /** @param array{title: string, description?: ?string} $metadata */
    public function store(User $user, UploadedFile $file, array $metadata): Document
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs((string) $user->id, Str::uuid().'.'.$extension, 'documents');
        if ($path === false) {
            throw new RuntimeException('Document storage failed.');
        }

        try {
            return DB::transaction(function () use ($user, $file, $metadata, $path, $extension): Document {
                $name = preg_replace('/[\x00-\x1F\x7F\\\\\/]/u', '_', $file->getClientOriginalName());
                $document = $user->documents()->create([
                    ...$metadata,
                    'original_name' => mb_substr($name ?: 'document.'.$extension, 0, 255),
                    'path' => $path,
                    'mime_type' => match ($extension) {
                        'txt' => 'text/plain',
                        'pdf' => 'application/pdf',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    },
                    'size_bytes' => $file->getSize(),
                    'status' => 'pending',
                ]);
                $this->audit->record('document.uploaded', $user, $document->id);

                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk('documents')->delete($path);
            throw $exception;
        }
    }

    public function delete(User $user, Document $document): void
    {
        $disk = Storage::disk('documents');
        $quarantine = 'trash/'.Str::uuid();
        $moved = false;

        try {
            DB::transaction(function () use ($user, $document, $disk, $quarantine, &$moved): void {
                $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
                if ($disk->exists($locked->path)) {
                    $disk->move($locked->path, $quarantine);
                    $moved = true;
                }
                $this->audit->record('document.deleted', $user, $locked->id);
                $locked->delete();
            });
        } catch (Throwable $exception) {
            if ($moved) {
                $disk->move($quarantine, $document->path);
            }
            throw $exception;
        }

        if ($moved) {
            $disk->delete($quarantine);
        }
    }
}
