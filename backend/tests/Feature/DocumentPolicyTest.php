<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Policies\DocumentPolicy;
use Tests\TestCase;

class DocumentPolicyTest extends TestCase
{
    public function test_only_the_active_verified_owner_has_document_permissions(): void
    {
        $owner = User::factory()->make(['id' => 1, 'is_active' => true]);
        $other = User::factory()->make(['id' => 2, 'is_active' => true]);
        $unverified = User::factory()->unverified()->make(['id' => 1, 'is_active' => true]);
        $inactive = User::factory()->make(['id' => 1, 'is_active' => false]);
        $document = Document::factory()->make(['user_id' => 1]);
        $policy = new DocumentPolicy;
        $this->assertTrue($policy->create($owner));
        $this->assertTrue($policy->viewAny($owner));
        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($policy->{$ability}($owner, $document)->allowed());
            foreach ([$other, $unverified, $inactive] as $user) {
                $this->assertTrue($policy->{$ability}($user, $document)->denied());
                $this->assertSame(404, $policy->{$ability}($user, $document)->status());
            }
        }
        foreach ([$unverified, $inactive] as $user) {
            $this->assertFalse($policy->create($user));
            $this->assertFalse($policy->viewAny($user));
        }
    }
}
