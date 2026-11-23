<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    /**
     * Test health check endpoint returns 200 and healthy JSON payload.
     */
    public function test_health_check_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'app',
                'version',
                'environment',
                'database' => [
                    'status',
                    'connection',
                ],
                'storage' => [
                    'writable',
                ],
                'timestamp',
            ])
            ->assertJson([
                'status' => 'ok',
                'app' => 'LinkScope Analytics',
                'version' => '1.0.0',
                'database' => [
                    'status' => 'connected',
                ],
                'storage' => [
                    'writable' => true,
                ],
            ]);
    }

    /**
     * Test home page renders successfully.
     */
    public function test_home_page_returns_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('LinkScope');
        $response->assertSee('Milestone 01: Foundation Verified');
    }

    /**
     * Test linkscope configuration keys are loaded.
     */
    public function test_linkscope_configuration_is_loaded(): void
    {
        $this->assertIsArray(config('linkscope.reserved_slugs'));
        $this->assertContains('login', config('linkscope.reserved_slugs'));
        $this->assertContains('health', config('linkscope.reserved_slugs'));
        $this->assertSame(302, config('linkscope.default_redirect_status'));
    }
}
