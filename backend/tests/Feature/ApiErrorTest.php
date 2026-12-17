<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiErrorTest extends TestCase
{
    public function test_private_routes_return_401_json_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/documents')->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_debug_mode_does_not_expose_exception_details_in_api_errors(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/v1/test-error', function (): never {
            throw new \RuntimeException('SECRET_DATABASE_PASSWORD');
        });
        $this->getJson('/api/v1/test-error')->assertInternalServerError()
            ->assertExactJson(['message' => 'Une erreur est survenue. Réessaie plus tard.', 'code' => 'server_error']);
    }

    public function test_method_errors_are_json_and_keep_the_allow_header(): void
    {
        $this->postJson('/api/v1/health')->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed')->assertHeader('Allow');
    }
}
