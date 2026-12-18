<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AdminAccountService
{
    public function __construct(private readonly AuditService $audit) {}

    public function setActive(User $actor, User $target, bool $active): User
    {
        return DB::transaction(function () use ($actor, $target, $active): User {
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $target);
            $target->forceFill(['is_active' => $active])->save();
            if (! $active) {
                $target->tokens()->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
                Password::deleteToken($target);
            }
            $this->audit->record($active ? 'account.enabled' : 'account.disabled', $actor, targetUserId: $target->id);

            return $target->loadCount('documents');
        });
    }

    public function delete(User $actor, User $target): void
    {
        $disk = Storage::disk('documents');
        $moved = [];

        try {
            DB::transaction(function () use ($actor, $target, $disk, &$moved): void {
                $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize('delete', $target);
                $documents = $target->documents()->lockForUpdate()->get();
                foreach ($documents as $document) {
                    if ($disk->exists($document->path)) {
                        $quarantine = 'trash/'.Str::uuid();
                        $disk->move($document->path, $quarantine);
                        $moved[$document->path] = $quarantine;
                    }
                    $this->audit->record('document.deleted', $actor, $document->id, $target->id);
                    $document->delete();
                }
                $target->tokens()->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
                Password::deleteToken($target);
                $this->audit->record('account.deleted', $actor, targetUserId: $target->id);
                $target->delete();
            });
        } catch (Throwable $exception) {
            foreach ($moved as $original => $quarantine) {
                $disk->move($quarantine, $original);
            }
            throw $exception;
        }

        foreach ($moved as $quarantine) {
            $disk->delete($quarantine);
        }
    }
}
