<?php

namespace Tests\Feature\UI;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UIFoundationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test authenticated user can access the dashboard with the full layout.
     */
    public function test_authenticated_user_can_view_dashboard_with_layout(): void
    {
        $user = User::factory()->create([
            'name' => 'John Admin',
            'email' => 'john@linkscope.local',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);

        // Branding and Layout
        $response->assertSee('LinkScope');
        $response->assertSee('Analytics Console');
        $response->assertSee('Overview Dashboard');

        // Sidebar Navigation Links
        $response->assertSee('Dashboard');
        $response->assertSee('All Links');
        $response->assertSee('Create Link');
        $response->assertSee('Traffic & Insights');
        $response->assertSee('QR Codes');
        $response->assertSee('Reports & CSV');
        $response->assertSee('Settings');
        $response->assertSee('System Health');

        // User Identity in Footer/Sidebar
        $response->assertSee('John Admin');
        $response->assertSee('john@linkscope.local');

        // KPI Cards
        $response->assertSee('Total Links');
        $response->assertSee('Total Clicks');
        $response->assertSee('Human Visitors');
        $response->assertSee('Bot Traffic');

        // Safeguard Status
        $response->assertSee('IP Anonymization');
        $response->assertSee('HMAC-SHA256');
    }

    /**
     * Test flash notification alerts render in the layout.
     */
    public function test_flash_notification_alerts_render(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['success' => 'Link created successfully!'])
            ->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Link created successfully!');
    }

    /**
     * Test standalone card component rendering.
     */
    public function test_card_component_renders(): void
    {
        $rendered = Blade::render('<x-card title="Test Card" subtitle="Subtitle Test">Card Content</x-card>');

        $this->assertStringContainsString('Test Card', $rendered);
        $this->assertStringContainsString('Subtitle Test', $rendered);
        $this->assertStringContainsString('Card Content', $rendered);
    }

    /**
     * Test KPI card component rendering.
     */
    public function test_kpi_card_component_renders(): void
    {
        $rendered = Blade::render(
            '<x-kpi-card title="Active Clicks" value="1,245" icon="bi-cursor" badge-text="+12%" subtext="vs last week" />'
        );

        $this->assertStringContainsString('Active Clicks', $rendered);
        $this->assertStringContainsString('1,245', $rendered);
        $this->assertStringContainsString('+12%', $rendered);
        $this->assertStringContainsString('vs last week', $rendered);
    }

    /**
     * Test alert component rendering with different variants.
     */
    public function test_alert_component_renders(): void
    {
        $successAlert = Blade::render('<x-alert type="success">Operation Succeeded</x-alert>');
        $this->assertStringContainsString('alert-success', $successAlert);
        $this->assertStringContainsString('Operation Succeeded', $successAlert);

        $dangerAlert = Blade::render('<x-alert type="danger">Operation Failed</x-alert>');
        $this->assertStringContainsString('alert-danger', $dangerAlert);
        $this->assertStringContainsString('Operation Failed', $dangerAlert);
    }

    /**
     * Test empty state component rendering.
     */
    public function test_empty_state_component_renders(): void
    {
        $rendered = Blade::render(
            '<x-empty-state icon="bi-inbox" title="Empty Box" description="No content yet"><button>Add Item</button></x-empty-state>'
        );

        $this->assertStringContainsString('Empty Box', $rendered);
        $this->assertStringContainsString('No content yet', $rendered);
        $this->assertStringContainsString('Add Item', $rendered);
    }

    /**
     * Test loading and error states rendering.
     */
    public function test_loading_and_error_states_render(): void
    {
        $loading = Blade::render('<x-loading-state message="Fetching records..." />');
        $this->assertStringContainsString('Fetching records...', $loading);
        $this->assertStringContainsString('spinner-border', $loading);

        $error = Blade::render('<x-error-state title="Network Error" message="Could not connect." retry-url="/retry" />');
        $this->assertStringContainsString('Network Error', $error);
        $this->assertStringContainsString('Could not connect.', $error);
        $this->assertStringContainsString('/retry', $error);
    }

    /**
     * Test modal component rendering.
     */
    public function test_modal_component_renders(): void
    {
        $rendered = Blade::render(
            '<x-modal id="confirmModal" title="Confirm Action">Are you sure?</x-modal>'
        );

        $this->assertStringContainsString('id="confirmModal"', $rendered);
        $this->assertStringContainsString('Confirm Action', $rendered);
        $this->assertStringContainsString('Are you sure?', $rendered);
    }

    /**
     * Test button component rendering.
     */
    public function test_button_component_renders(): void
    {
        $rendered = Blade::render(
            '<x-button variant="danger" icon="bi-trash">Delete Link</x-button>'
        );

        $this->assertStringContainsString('btn-danger', $rendered);
        $this->assertStringContainsString('bi-trash', $rendered);
        $this->assertStringContainsString('Delete Link', $rendered);
    }
}
