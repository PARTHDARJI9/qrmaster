<?php

namespace Tests\Feature\Dashboard;

use App\Models\Click;
use App\Models\Link;
use App\Models\User;
use App\Models\UtmParameter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardVisualizationsTest extends TestCase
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
            'title' => 'Product Launch Campaign',
            'slug' => 'launch-2026',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $analyticsResponse = $this->get('/analytics');
        $analyticsResponse->assertRedirect('/login');
    }

    public function test_authenticated_admin_can_view_dashboard_with_metrics_and_charts(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        // Seed some click events
        $click1 = Click::factory()->create([
            'link_id' => $this->link->id,
            'device_type' => 'desktop',
            'country_code' => 'US',
            'country_name' => 'United States',
            'referrer_domain' => 'github.com',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        Click::factory()->bot()->create([
            'link_id' => $this->link->id,
            'clicked_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Overview Dashboard');
        $response->assertSee('Total Links');
        $response->assertSee('Total Clicks');
        $response->assertSee('Human Visitors');
        $response->assertSee('Bot Crawlers');
        $response->assertSee('Traffic Trend');
        $response->assertSee('trafficTrendChart');
        $response->assertSee('deviceBreakdownChart');
        $response->assertSee('Product Launch Campaign');
        $response->assertSee('United States');

        Carbon::setTestNow();
    }

    public function test_dashboard_with_period_query_filters(): void
    {
        $response = $this->actingAs($this->admin)->get('/dashboard?period=30d');

        $response->assertStatus(200);
        $response->assertViewHas('period', '30d');
        $response->assertViewHas('timeseries');
        $response->assertViewHas('summary');
    }

    public function test_analytics_traffic_and_insights_page_renders_with_breakdowns(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        $click = Click::factory()->create([
            'link_id' => $this->link->id,
            'device_type' => 'mobile',
            'operating_system' => 'iOS',
            'browser' => 'Safari',
            'country_code' => 'DE',
            'country_name' => 'Germany',
            'referrer_domain' => 'techcrunch.com',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        UtmParameter::create([
            'click_id' => $click->id,
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'spring_promo',
        ]);

        $response = $this->actingAs($this->admin)->get('/analytics');

        $response->assertStatus(200);
        $response->assertSee('Traffic &amp; Behavioral Insights', false);
        $response->assertSee('Geographic Distribution');
        $response->assertSee('Hardware &amp; Platforms', false);
        $response->assertSee('UTM Campaign Tracking');
        $response->assertSee('analyticsTrendChart');
        $response->assertSee('Germany');
        $response->assertSee('newsletter');
        $response->assertSee('spring_promo');

        Carbon::setTestNow();
    }

    public function test_analytics_can_be_scoped_to_specific_link(): void
    {
        $otherLink = Link::factory()->create(['user_id' => $this->admin->id, 'title' => 'Other Link']);

        Click::factory()->count(2)->create([
            'link_id' => $this->link->id,
            'is_bot' => false,
        ]);

        Click::factory()->count(5)->create([
            'link_id' => $otherLink->id,
            'is_bot' => false,
        ]);

        $response = $this->actingAs($this->admin)->get("/analytics?link_id={$this->link->id}");

        $response->assertStatus(200);
        $response->assertSee($this->link->title);
        $response->assertViewHas('linkId', $this->link->id);
        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['total_clicks']);
    }

    public function test_link_show_page_displays_real_traffic_metrics_and_chart(): void
    {
        Click::factory()->count(3)->create([
            'link_id' => $this->link->id,
            'country_code' => 'FR',
            'country_name' => 'France',
            'is_bot' => false,
        ]);

        $response = $this->actingAs($this->admin)->get("/links/{$this->link->id}");

        $response->assertStatus(200);
        $response->assertSee('Traffic Summary (30d)');
        $response->assertSee('Link Configuration');
        $response->assertSee('Traffic Trend (Last 30 Days)');
        $response->assertSee('linkTrendChart');
        $response->assertViewHas('summary');
        $response->assertViewHas('timeseries');

        $summary = $response->viewData('summary');
        $this->assertSame(3, $summary['human_clicks']);
        $this->assertSame('FR', $summary['top_country']['code']);
    }
}
