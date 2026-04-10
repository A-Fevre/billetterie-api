<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_json_structure(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertJsonStructure([
            'status',
            'database',
            'redis',
            'uptime',
            'version',
        ]);
    }

    public function test_health_endpoint_returns_valid_status_code(): void
    {
        $response = $this->getJson('/api/health');

        $this->assertContains($response->status(), [200, 503]);
    }

    public function test_health_database_field_is_string(): void
    {
        $response = $this->getJson('/api/health');

        $this->assertIsString($response->json('database'));
        $this->assertContains($response->json('database'), ['connected', 'unavailable']);
    }

    public function test_health_redis_field_is_string(): void
    {
        $response = $this->getJson('/api/health');

        $this->assertIsString($response->json('redis'));
        $this->assertContains($response->json('redis'), ['connected', 'unavailable']);
    }

    public function test_health_returns_healthy_when_database_is_connected(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertJsonFragment(['database' => 'connected']);
    }

    public function test_health_uptime_is_numeric(): void
    {
        $response = $this->getJson('/api/health');

        $this->assertIsInt($response->json('uptime'));
        $this->assertGreaterThanOrEqual(0, $response->json('uptime'));
    }
}
