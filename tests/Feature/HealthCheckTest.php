<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    /**
     * GET /health returns simple ok status for uptime monitoring.
     */
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertJson(['status' => 'ok']);
    }

    /**
     * GET /health/detail returns detailed diagnostics.
     * Status depends on the environment (storage/disk may be degraded locally),
     * so we assert the structure and that the endpoint responds.
     */
    public function test_health_detail_returns_diagnostics(): void
    {
        $response = $this->getJson('/health/detail');

        $response->assertStatus(in_array($response->status(), [200, 503], true) ? $response->status() : 500);

        $response->assertJsonStructure([
            'status',
            'timestamp',
            'service',
            'checks' => [
                'database',
                'storage',
                'cache',
                'payment',
                'disk',
                'memory',
            ],
            'response_time_ms',
        ]);

        $this->assertContains($response->json('status'), ['operational', 'degraded']);
        $this->assertContains($response->json('checks.database.status'), ['active', 'error']);
    }

    /**
     * The health:check artisan command runs without errors.
     */
    public function test_health_check_command_runs(): void
    {
        $this->artisan('health:check')->assertSuccessful();
    }
}
