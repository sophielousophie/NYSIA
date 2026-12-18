<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_registration_normalizes_email_hashes_password_and_sends_a_verification_link(): void
    {
        Notification::fake();
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Camille', 'email' => 'Camille@Example.test',
            'password' => 'very-secret-password', 'password_confirmation' => 'very-secret-password',
        ])->assertCreated()->assertJsonPath('data.email', 'camille@example.test')
            ->assertJsonPath('data.email_verified_at', null)->assertJsonPath('data.is_active', true);

        $this->assertSame(['id', 'name', 'email', 'email_verified_at', 'is_active', 'role'], array_keys($response->json('data')));
        $user = User::where('email', 'camille@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('very-secret-password', $user->password));
        Notification::assertSentTo($user, VerifyAccountEmail::class, function (VerifyAccountEmail $notification) use ($user): bool {
            $this->assertSame(hash('sha256', $notification->token), $user->email_verification_token);
            $this->assertStringStartsWith(config('auth.frontend_url').'/verifier-email?', $notification->toMail($user)->actionUrl);

            return true;
        });
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'account.registered', 'ip_address' => '127.0.0.1']);
    }

    public function test_registration_refuses_duplicate_email_and_short_or_unconfirmed_password(): void
    {
        $user = User::factory()->create(['email' => 'camille@example.test']);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Camille', 'email' => 'CAMILLE@example.test',
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_registration_cannot_set_privileged_account_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Camille', 'email' => 'camille@example.test',
            'password' => 'very-secret-password', 'password_confirmation' => 'very-secret-password',
            'is_active' => true, 'email_verified_at' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['is_active', 'email_verified_at']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_issues_an_eight_hour_bearer_token_and_logout_only_revokes_that_token(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['password' => 'very-secret-password']);
        $other = $user->createToken('other')->plainTextToken;
        $login = $this->postJson('/api/v1/auth/login', ['email' => strtoupper($user->email), 'password' => 'very-secret-password'])
            ->assertOk()->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');
        $this->assertSame(now()->addHours(8)->toIso8601String(), $login->json('data.expires_at'));
        $this->assertNotSame($token, PersonalAccessToken::findToken($token)->token);
        $this->bearer($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->bearer($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->bearer($token)->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->bearer($other)->getJson('/api/v1/me')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'account.logged_out']);
    }

    public function test_unknown_email_and_bad_password_return_the_same_generic_error(): void
    {
        $user = User::factory()->create();
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'unknown@example.test', 'password' => 'wrong-password'])
            ->assertUnauthorized()->json();
        $known = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnauthorized()->json();
        $this->assertSame($unknown, $known);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_missing_invalid_and_expired_tokens_are_refused(): void
    {
        $this->freezeTime();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->bearer('invalid')->getJson('/api/v1/me')->assertUnauthorized();
        $user = User::factory()->create();
        $token = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->bearer($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_disabled_account_cannot_log_in_or_use_an_existing_token(): void
    {
        $user = User::factory()->create(['is_active' => false, 'password' => 'very-secret-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'very-secret-password'])
            ->assertForbidden()->assertJsonPath('code', 'account_disabled');
        $this->bearer($token)->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('code', 'account_disabled');
    }

    public function test_profile_can_change_name_but_not_email_or_privileged_fields(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;
        $this->bearer($token)->patchJson('/api/v1/me', ['name' => 'Nouveau nom'])
            ->assertOk()->assertJsonPath('data.name', 'Nouveau nom');
        $this->bearer($token)->patchJson('/api/v1/me', ['name' => 'Intrusion', 'email' => 'other@example.test', 'is_active' => false, 'email_verified_at' => now()])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'is_active', 'email_verified_at']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nouveau nom', 'email' => $user->email]);
    }

    public function test_verification_is_single_use_and_unlocks_documents(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('api')->plainTextToken;
        $this->bearer($token)->getJson('/api/v1/me')->assertOk();
        $this->bearer($token)->getJson('/api/v1/documents')->assertForbidden()->assertJsonPath('code', 'email_not_verified');
        $this->bearer($token)->postJson('/api/v1/auth/email/resend')->assertAccepted();
        $verification = Notification::sent($user, VerifyAccountEmail::class)->first()->token;
        $payload = ['email' => $user->email, 'token' => $verification];
        $this->postJson('/api/v1/auth/email/verify', $payload)->assertNoContent();
        $this->postJson('/api/v1/auth/email/verify', $payload)->assertUnprocessable();
        $this->bearer($token)->getJson('/api/v1/documents')->assertOk();
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertNull($user->email_verification_token);
    }

    public function test_expired_and_replaced_verification_links_are_refused(): void
    {
        Notification::fake();
        $this->freezeTime();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('api')->plainTextToken;
        $this->bearer($token)->postJson('/api/v1/auth/email/resend')->assertAccepted();
        $first = Notification::sent($user, VerifyAccountEmail::class)->first()->token;
        $this->travel(2)->minutes();
        $this->bearer($token)->postJson('/api/v1/auth/email/resend')->assertAccepted();
        $second = Notification::sent($user, VerifyAccountEmail::class)->last()->token;
        $this->postJson('/api/v1/auth/email/verify', ['email' => $user->email, 'token' => $first])->assertUnprocessable();
        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/email/verify', ['email' => $user->email, 'token' => $second])->assertUnprocessable();
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_password_change_checks_current_password_and_revokes_all_tokens(): void
    {
        $user = User::factory()->create(['password' => 'very-secret-password']);
        $token = $user->createToken('api')->plainTextToken;
        $other = $user->createToken('other')->plainTextToken;
        $payload = ['current_password' => 'wrong-password', 'password' => 'new-secret-password', 'password_confirmation' => 'new-secret-password'];
        $this->bearer($token)->putJson('/api/v1/me/password', $payload)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->bearer($token)->putJson('/api/v1/me/password', [...$payload, 'current_password' => 'very-secret-password'])->assertNoContent();
        $this->assertTrue(Hash::check('new-secret-password', $user->refresh()->password));
        $this->bearer($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->bearer($other)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'very-secret-password'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'new-secret-password'])->assertOk();
    }

    public function test_forgot_password_is_generic_and_reset_revokes_tokens_and_consumes_the_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $accessToken = $user->createToken('api')->plainTextToken;
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@example.test'])->assertAccepted()->json();
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertAccepted()->json();
        $this->assertSame($unknown, $known);
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $this->assertNotSame($token, DB::table('password_reset_tokens')->value('token'));
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'reset-secret-password', 'password_confirmation' => 'reset-secret-password'];
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertNoContent();
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
        $this->bearer($accessToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'reset-secret-password'])->assertOk();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_expired_password_reset_links_cannot_change_the_password(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['password' => 'very-secret-password']);
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email, 'token' => $token,
            'password' => 'reset-secret-password', 'password_confirmation' => 'reset-secret-password',
        ])->assertUnprocessable();
        $this->assertTrue(Hash::check('very-secret-password', $user->refresh()->password));
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'rate-limit@example.test', 'password' => 'wrong-password'])->assertUnauthorized();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'rate-limit@example.test', 'password' => 'wrong-password'])
            ->assertTooManyRequests()->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After');
    }
}
