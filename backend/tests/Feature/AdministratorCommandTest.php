<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdministratorCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_promotion_requires_an_existing_active_verified_account(): void
    {
        $this->artisan('admin:promote', ['email' => 'missing@example.test'])->assertFailed();
        $user = User::factory()->unverified()->create();
        $this->artisan('admin:promote', ['email' => $user->email])->assertFailed();
        $user->forceFill(['email_verified_at' => now(), 'is_active' => false])->save();
        $this->artisan('admin:promote', ['email' => $user->email])->assertFailed();
        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_promotion_changes_role_revokes_existing_tokens_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $user->createToken('existing');
        $this->artisan('admin:promote', ['email' => strtoupper($user->email)])->assertSuccessful();
        $this->assertTrue($user->refresh()->isAdmin());
        $this->assertSame(0, $user->tokens()->count());
        $this->artisan('admin:promote', ['email' => $user->email])->assertSuccessful();
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['target_user_id' => $user->id, 'action' => 'account.promoted']);
    }
}
