<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('admin:promote {email : Adresse du compte existant à promouvoir}')]
#[Description('Promouvoir un compte actif et vérifié en administrateur')]
class PromoteAdministrator extends Command
{
    public function handle(AuditService $audit): int
    {
        return DB::transaction(function () use ($audit): int {
            $email = mb_strtolower(trim($this->argument('email')));
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $user) {
                $this->error('Compte introuvable. Créer le compte avant de le promouvoir.');

                return self::FAILURE;
            }
            if (! $user->is_active || $user->email_verified_at === null) {
                $this->error('Le compte doit être actif et son adresse email vérifiée.');

                return self::FAILURE;
            }
            if (! $user->isAdmin()) {
                $user->forceFill(['role' => 'admin'])->save();
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $audit->record('account.promoted', $user, targetUserId: $user->id);
            }
            $this->info('Compte administrateur prêt. Se reconnecter pour ouvrir l’administration.');

            return self::SUCCESS;
        });
    }
}
