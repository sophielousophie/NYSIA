<?php

namespace Tests\Feature;

use App\Models\User;
use App\Policies\UserPolicy;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    public function test_only_verified_active_admins_can_manage_ordinary_accounts_and_admin_accounts_are_protected(): void
    {
        $policy = new UserPolicy;
        $admin = User::factory()->administrator()->make(['id' => 1]);
        $target = User::factory()->make(['id' => 2]);
        $otherAdmin = User::factory()->administrator()->make(['id' => 3]);
        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue($policy->view($admin, $target));
        foreach (['update', 'delete'] as $action) {
            $this->assertTrue($policy->{$action}($admin, $target));
            $this->assertFalse($policy->{$action}($admin, $admin));
            $this->assertFalse($policy->{$action}($admin, $otherAdmin));
            foreach ([$target, User::factory()->administrator()->unverified()->make(), User::factory()->administrator()->make(['is_active' => false])] as $actor) {
                $this->assertFalse($policy->{$action}($actor, $target));
            }
        }
    }
}
