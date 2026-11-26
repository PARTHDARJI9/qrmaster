<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    /**
     * Test health check endpoint returns 200 and healthy JSON payload when requested as JSON.
     */
    public function test_health_check_endpoint_returns_ok_json(): void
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
                'app' => config('app.name', 'QRMASTER'),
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
     * Test health check endpoint returns JSON when format=json query parameter is supplied.
     */
    public function test_health_check_endpoint_returns_json_with_format_param(): void
    {
        $response = $this->get('/health?format=json');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJson([
            'status' => 'ok',
            'app' => config('app.name', 'QRMASTER'),
        ]);
    }

    /**
     * Test health check endpoint returns HTML diagnostics view when accessed via browser.
     */
    public function test_health_check_endpoint_returns_html_view_for_browser(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200);
        $response->assertSee('System Health');
        $response->assertSee('All Systems Operational');
        $response->assertSee('Database');
        $response->assertSee('Storage Subsystem');
        $response->assertSee('GeoLite2 Engine');
        $response->assertSee('System Diagnostics');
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
