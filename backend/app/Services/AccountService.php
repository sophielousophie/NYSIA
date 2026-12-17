<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class AccountService
{
    public function __construct(private readonly AuditService $audit) {}

    /** @param array{name: string, email: string, password: string} $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data)->refresh();
            $this->sendVerification($user);
            $this->audit->record('account.registered', $user);

            return $user->refresh();
        });
    }

    public function login(string $email, #[\SensitiveParameter] string $password): NewAccessToken
    {
        return DB::transaction(function () use ($email, $password): NewAccessToken {
            $user = User::where('email', $email)->lockForUpdate()->first();
            $valid = Hash::check($password, $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if (! $user || ! $valid) {
                throw new AuthenticationException('Identifiants incorrects.');
            }
            abort_unless($user->is_active, 403, 'account_disabled');

            if (Hash::needsRehash($user->password)) {
                $user->update(['password' => $password]);
            }

            $token = $user->createToken('api', ['*'], now()->addMinutes(config('auth.token_expire')));
            $this->audit->record('account.logged_in', $user);

            return $token;
        });
    }

    public function logout(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->currentAccessToken()->delete();
            $this->audit->record('account.logged_out', $user);
        });
    }

    public function sendVerification(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->email_verified_at !== null) {
                return;
            }
            $token = Str::random(64);
            $user->forceFill([
                'email_verification_token' => hash('sha256', $token),
                'email_verification_sent_at' => now(),
            ])->save();
            $user->notify(new VerifyAccountEmail($token));
        });
    }

    public function verifyEmail(string $email, #[\SensitiveParameter] string $token): void
    {
        DB::transaction(function () use ($email, $token): void {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $user || ! $user->is_active || $user->email_verification_token === null
                || $user->email_verification_sent_at === null
                || $user->email_verification_sent_at->addMinutes(config('auth.verification_expire'))->isPast()
                || ! hash_equals($user->email_verification_token, hash('sha256', $token))) {
                throw ValidationException::withMessages(['token' => ['Ce lien est invalide ou expiré.']]);
            }

            $user->forceFill([
                'email_verified_at' => now(),
                'email_verification_token' => null,
                'email_verification_sent_at' => null,
            ])->save();
            $this->audit->record('account.email_verified', $user);
        });
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $current, #[\SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($user, $current, $password): void {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($current, $user->password)) {
                throw ValidationException::withMessages(['current_password' => ['Le mot de passe actuel est incorrect.']]);
            }
            $this->replacePassword($user, $password);
            Password::deleteToken($user);
        });
    }

    public function forgotPassword(string $email): void
    {
        Password::sendResetLink(['email' => $email, 'is_active' => true]);
    }

    /** @param array{email: string, token: string, password: string, password_confirmation: string} $data */
    public function resetPassword(#[\SensitiveParameter] array $data): void
    {
        DB::transaction(function () use ($data): void {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();
            if (! $user || ! $user->is_active) {
                throw ValidationException::withMessages(['token' => ['Ce lien est invalide ou expiré.']]);
            }
            $status = Password::reset($data, function (User $user, string $password): void {
                $this->replacePassword($user, $password);
            });
            if ($status !== Password::PasswordReset) {
                throw ValidationException::withMessages(['token' => ['Ce lien est invalide ou expiré.']]);
            }
        });
    }

    private function replacePassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit->record('account.password_changed', $user);
    }
}
