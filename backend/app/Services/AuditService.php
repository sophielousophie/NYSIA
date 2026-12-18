<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditService
{
    public function record(string $action, ?User $user, ?int $documentId = null, ?int $targetUserId = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $user?->id,
            'action' => $action,
            'document_id' => $documentId,
            'target_user_id' => $targetUserId,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
