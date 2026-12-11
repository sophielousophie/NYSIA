<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_api_returns_its_status_as_json(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_the_frontend_origin_can_read_the_api(): void
    {
        $this->withHeaders(['Origin' => config('cors.allowed_origins')[0]])
            ->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', config('cors.allowed_origins')[0]);
    }

    public function test_another_origin_does_not_receive_a_matching_cors_header(): void
    {
        $response = $this->withHeaders(['Origin' => 'https://other.example'])
            ->getJson('/api/v1/health');

        $this->assertNotSame(
            'https://other.example',
            $response->headers->get('Access-Control-Allow-Origin'),
        );
    }

    public function test_unknown_routes_return_json_instead_of_an_html_page(): void
    {
        $this->get('/')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
