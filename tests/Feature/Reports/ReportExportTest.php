<?php

namespace Tests\Feature\Reports;

use App\Models\Click;
use App\Models\Link;
use App\Models\User;
use App\Models\UtmParameter;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Link $link;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => 'Sample Campaign Link',
            'slug' => 'sample-campaign',
        ]);
    }

    public function test_guest_is_redirected_from_reports(): void
    {
        $response = $this->get('/reports');
        $response->assertRedirect('/login');

        $clicksResponse = $this->get('/reports/export/clicks');
        $clicksResponse->assertRedirect('/login');

        $linksResponse = $this->get('/reports/export/links');
        $linksResponse->assertRedirect('/login');
    }

    public function test_admin_can_view_reports_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports');

        $response->assertStatus(200);
        $response->assertSee('Reports &amp; Data Export Center', false);
        $response->assertSee('All-Time Click Events');
        $response->assertSee('Links Master Summary');
        $response->assertSee('Custom Filtered CSV Export');
        $response->assertSee('Formula Injection Defense');
    }

    public function test_export_clicks_streams_valid_csv(): void
    {
        $click = Click::factory()->create([
            'link_id' => $this->link->id,
            'country_code' => 'CA',
            'country_name' => 'Canada',
            'device_type' => 'desktop',
            'browser' => 'Firefox',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        UtmParameter::create([
            'click_id' => $click->id,
            'utm_source' => 'producthunt',
            'utm_campaign' => 'launch_week',
        ]);

        $response = $this->actingAs($this->admin)->get('/reports/export/clicks');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="clicks-report-', $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();

        $this->assertStringContainsString('"Click ID"', $content);
        $this->assertStringContainsString('"Link Title"', $content);
        $this->assertStringContainsString('"Short Slug"', $content);
        $this->assertStringContainsString('Sample Campaign Link', $content);
        $this->assertStringContainsString('sample-campaign', $content);
        $this->assertStringContainsString('Canada', $content);
        $this->assertStringContainsString('Firefox', $content);
        $this->assertStringContainsString('producthunt', $content);
        $this->assertStringContainsString('launch_week', $content);
    }

    public function test_export_links_streams_valid_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports/export/links');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="links-summary-', $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();

        $this->assertStringContainsString('"Link ID"', $content);
        $this->assertStringContainsString('Title', $content);
        $this->assertStringContainsString('Slug', $content);
        $this->assertStringContainsString('"Short URL"', $content);
        $this->assertStringContainsString('Sample Campaign Link', $content);
        $this->assertStringContainsString('sample-campaign', $content);
    }

    public function test_formula_injection_defense_neutralizes_malicious_cells(): void
    {
        $service = app(ReportService::class);

        // Test individual cell sanitization
        $this->assertSame("'=1+1", $service->sanitizeCsvCell('=1+1'));
        $this->assertSame("'+cmd|' /C calc'!A0", $service->sanitizeCsvCell("+cmd|' /C calc'!A0"));
        $this->assertSame("'-SUM(A1:A10)", $service->sanitizeCsvCell('-SUM(A1:A10)'));
        $this->assertSame("'@evil.com", $service->sanitizeCsvCell('@evil.com'));
        $this->assertSame('Safe Normal Title', $service->sanitizeCsvCell('Safe Normal Title'));
        $this->assertSame('', $service->sanitizeCsvCell(''));
        $this->assertSame('', $service->sanitizeCsvCell(null));

        // Create link with malicious formula title
        $maliciousLink = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => '=SUM(A1:A10)',
            'slug' => '+calc-exploit',
            'original_url' => 'https://example.com',
        ]);

        $click = Click::factory()->create([
            'link_id' => $maliciousLink->id,
            'country_name' => '@malicious_country',
            'referrer_domain' => '-malicious_domain.com',
        ]);

        $response = $this->actingAs($this->admin)->get('/reports/export/clicks');
        $content = $response->streamedContent();

        // Ensure leading sensitive characters are neutralized with a leading single quote
        $this->assertStringContainsString("'=SUM(A1:A10)", $content);
        $this->assertStringContainsString("'+calc-exploit", $content);
        $this->assertStringContainsString("'@malicious_country", $content);
        $this->assertStringContainsString("'-malicious_domain.com", $content);
    }
}
