<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verification_resend_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('api')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/auth/email/resend')->assertAccepted();
        $this->postJson('/api/v1/auth/email/resend')->assertTooManyRequests()->assertHeader('Retry-After');
        Notification::assertSentToTimes($user, VerifyAccountEmail::class, 1);
    }

    public function test_resending_verification_for_a_verified_account_does_not_send_an_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->withToken($user->createToken('api')->plainTextToken)->postJson('/api/v1/auth/email/resend')->assertAccepted();
        Notification::assertNothingSent();
    }

    public function test_an_incorrect_verification_token_does_not_activate_the_account(): void
    {
        $user = User::factory()->unverified()->create([
            'email_verification_token' => hash('sha256', str_repeat('a', 64)),
            'email_verification_sent_at' => now(),
        ]);
        $this->postJson('/api/v1/auth/email/verify', ['email' => $user->email, 'token' => str_repeat('b', 64)])
            ->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_reset_links_target_the_frontend_and_invalid_tokens_leave_password_unchanged(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'very-secret-password']);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertAccepted();
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;
            $this->assertStringStartsWith(config('auth.frontend_url').'/reinitialiser-mot-de-passe?', $url);

            return true;
        });
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email, 'token' => str_repeat('b', 64),
            'password' => 'new-secret-password', 'password_confirmation' => 'new-secret-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertTrue(Hash::check('very-secret-password', $user->refresh()->password));
    }

    public function test_disabled_accounts_cannot_request_or_use_recovery_links(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertAccepted();
        Notification::assertNothingSent();
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email, 'token' => str_repeat('a', 64),
            'password' => 'new-secret-password', 'password_confirmation' => 'new-secret-password',
        ])->assertUnprocessable();
    }

    public function test_oversized_multibyte_password_is_rejected_before_bcrypt_hashing(): void
    {
        $password = str_repeat('é', 40);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Camille', 'email' => 'camille@example.test',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('users', 0);
    }
}
