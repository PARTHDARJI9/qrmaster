<?php

namespace Tests\Feature\Analytics;

use App\Models\Click;
use App\Models\Link;
use App\Models\User;
use App\Models\UtmParameter;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsEngineTest extends TestCase
{
    use RefreshDatabase;

    protected AnalyticsService $service;
    protected User $user;
    protected Link $link1;
    protected Link $link2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AnalyticsService::class);
        $this->user = User::factory()->create();

        $this->link1 = Link::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Link One',
            'slug' => 'link-one',
        ]);

        $this->link2 = Link::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Link Two',
            'slug' => 'link-two',
        ]);
    }

    public function test_summary_metrics_calculation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        $visitorA = hash('sha256', 'visitor-a');
        $visitorB = hash('sha256', 'visitor-b');

        // Create 2 human clicks for visitor A
        Click::factory()->create([
            'link_id' => $this->link1->id,
            'visitor_hash' => $visitorA,
            'ip_hash' => hash('sha256', '1.1.1.1'),
            'country_code' => 'US',
            'country_name' => 'United States',
            'referrer_domain' => 'twitter.com',
            'is_bot' => false,
            'clicked_at' => now()->subDay(),
        ]);

        Click::factory()->create([
            'link_id' => $this->link1->id,
            'visitor_hash' => $visitorA,
            'ip_hash' => hash('sha256', '1.1.1.1'),
            'country_code' => 'US',
            'country_name' => 'United States',
            'referrer_domain' => 'twitter.com',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        // Create 1 human click for visitor B
        Click::factory()->create([
            'link_id' => $this->link2->id,
            'visitor_hash' => $visitorB,
            'ip_hash' => hash('sha256', '2.2.2.2'),
            'country_code' => 'GB',
            'country_name' => 'United Kingdom',
            'referrer_domain' => 'google.com',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        // Create 1 bot click
        Click::factory()->bot()->create([
            'link_id' => $this->link1->id,
            'clicked_at' => now(),
        ]);

        $summary = $this->service->getSummary(['period' => '7d']);

        $this->assertSame(4, $summary['total_clicks']);
        $this->assertSame(3, $summary['human_clicks']);
        $this->assertSame(1, $summary['bot_clicks']);
        $this->assertSame(2, $summary['unique_visitors']);
        $this->assertSame(2, $summary['unique_ips']);
        $this->assertSame(25.0, $summary['bot_percentage']);
        $this->assertSame('US', $summary['top_country']['code']);
        $this->assertSame('twitter.com', $summary['top_referrer']['domain']);

        Carbon::setTestNow();
    }

    public function test_timeseries_generation_with_zero_fill(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        // Clicks on 2026-11-25 (yesterday)
        Click::factory()->count(3)->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => Carbon::parse('2026-11-25 10:00:00'),
        ]);

        Click::factory()->bot()->count(2)->create([
            'link_id' => $this->link1->id,
            'clicked_at' => Carbon::parse('2026-11-25 11:00:00'),
        ]);

        // Clicks on 2026-11-26 (today)
        Click::factory()->count(1)->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => Carbon::parse('2026-11-26 09:00:00'),
        ]);

        $timeseries = $this->service->getTimeSeries(['period' => '7d']);

        // 7 days in period
        $this->assertCount(7, $timeseries['labels']);
        $this->assertCount(7, $timeseries['dates']);
        $this->assertCount(7, $timeseries['human']);
        $this->assertCount(7, $timeseries['bots']);
        $this->assertCount(7, $timeseries['total']);

        // Check yesterday (index 5) and today (index 6)
        $yesterdayIdx = array_search('2026-11-25', $timeseries['dates']);
        $todayIdx = array_search('2026-11-26', $timeseries['dates']);

        $this->assertNotFalse($yesterdayIdx);
        $this->assertNotFalse($todayIdx);

        $this->assertSame(3, $timeseries['human'][$yesterdayIdx]);
        $this->assertSame(2, $timeseries['bots'][$yesterdayIdx]);
        $this->assertSame(5, $timeseries['total'][$yesterdayIdx]);

        $this->assertSame(1, $timeseries['human'][$todayIdx]);
        $this->assertSame(0, $timeseries['bots'][$todayIdx]);
        $this->assertSame(1, $timeseries['total'][$todayIdx]);

        // Days with no clicks should have 0, not null
        $emptyIdx = array_search('2026-11-22', $timeseries['dates']);
        $this->assertSame(0, $timeseries['human'][$emptyIdx]);
        $this->assertSame(0, $timeseries['total'][$emptyIdx]);

        Carbon::setTestNow();
    }

    public function test_device_and_browser_and_os_breakdown(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        Click::factory()->count(3)->create([
            'link_id' => $this->link1->id,
            'device_type' => 'desktop',
            'browser' => 'Chrome',
            'operating_system' => 'Windows',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        Click::factory()->count(1)->create([
            'link_id' => $this->link1->id,
            'device_type' => 'mobile',
            'browser' => 'Safari',
            'operating_system' => 'iOS',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        $devices = $this->service->getDeviceBreakdown(['period' => '7d']);
        $this->assertSame('Desktop', $devices[0]['type']);
        $this->assertSame(3, $devices[0]['count']);
        $this->assertSame(75.0, $devices[0]['percentage']);

        $this->assertSame('Mobile', $devices[1]['type']);
        $this->assertSame(1, $devices[1]['count']);
        $this->assertSame(25.0, $devices[1]['percentage']);

        $browsers = $this->service->getBrowserBreakdown(['period' => '7d']);
        $this->assertSame('Chrome', $browsers[0]['name']);
        $this->assertSame(3, $browsers[0]['count']);

        $os = $this->service->getOsBreakdown(['period' => '7d']);
        $this->assertSame('Windows', $os[0]['name']);
        $this->assertSame(3, $os[0]['count']);

        Carbon::setTestNow();
    }

    public function test_country_and_referrer_breakdown(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        Click::factory()->count(4)->create([
            'link_id' => $this->link1->id,
            'country_code' => 'US',
            'country_name' => 'United States',
            'referrer_domain' => 'linkedin.com',
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        Click::factory()->count(1)->create([
            'link_id' => $this->link1->id,
            'country_code' => 'DE',
            'country_name' => 'Germany',
            'referrer_domain' => null,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        $countries = $this->service->getCountryBreakdown(['period' => '7d']);
        $this->assertSame('US', $countries[0]['code']);
        $this->assertSame('United States', $countries[0]['name']);
        $this->assertSame(4, $countries[0]['count']);
        $this->assertSame(80.0, $countries[0]['percentage']);

        $referrers = $this->service->getReferrerBreakdown(['period' => '7d']);
        $this->assertSame('linkedin.com', $referrers[0]['domain']);
        $this->assertSame(4, $referrers[0]['count']);

        $this->assertSame('Direct / Direct Traffic', $referrers[1]['domain']);
        $this->assertSame(1, $referrers[1]['count']);

        Carbon::setTestNow();
    }

    public function test_utm_breakdown(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        $click1 = Click::factory()->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);
        UtmParameter::create([
            'click_id' => $click1->id,
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'black_friday',
        ]);

        $click2 = Click::factory()->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);
        UtmParameter::create([
            'click_id' => $click2->id,
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'black_friday',
        ]);

        $click3 = Click::factory()->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);
        UtmParameter::create([
            'click_id' => $click3->id,
            'utm_source' => 'twitter',
            'utm_medium' => 'social',
            'utm_campaign' => 'promo',
        ]);

        $sources = $this->service->getUtmBreakdown(['period' => '7d'], 'source');
        $this->assertSame('newsletter', $sources[0]['name']);
        $this->assertSame(2, $sources[0]['count']);
        $this->assertSame(66.7, $sources[0]['percentage']);

        $mediums = $this->service->getUtmBreakdown(['period' => '7d'], 'medium');
        $this->assertSame('email', $mediums[0]['name']);
        $this->assertSame(2, $mediums[0]['count']);

        $campaigns = $this->service->getUtmBreakdown(['period' => '7d'], 'campaign');
        $this->assertSame('black_friday', $campaigns[0]['name']);
        $this->assertSame(2, $campaigns[0]['count']);

        Carbon::setTestNow();
    }

    public function test_top_links_ranking(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        // Link 1 has 5 clicks
        Click::factory()->count(5)->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        // Link 2 has 2 clicks
        Click::factory()->count(2)->create([
            'link_id' => $this->link2->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        $topLinks = $this->service->getTopLinks(['period' => '7d']);

        $this->assertCount(2, $topLinks);
        $this->assertSame($this->link1->id, $topLinks[0]['id']);
        $this->assertSame(5, $topLinks[0]['clicks_count']);

        $this->assertSame($this->link2->id, $topLinks[1]['id']);
        $this->assertSame(2, $topLinks[1]['clicks_count']);

        Carbon::setTestNow();
    }

    public function test_link_specific_scoping(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        Click::factory()->count(3)->create([
            'link_id' => $this->link1->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        Click::factory()->count(5)->create([
            'link_id' => $this->link2->id,
            'is_bot' => false,
            'clicked_at' => now(),
        ]);

        $summaryLink1 = $this->service->getSummary(['link_id' => $this->link1->id, 'period' => '7d']);
        $this->assertSame(3, $summaryLink1['total_clicks']);
        $this->assertSame(3, $summaryLink1['human_clicks']);

        $summaryLink2 = $this->service->getSummary(['link_id' => $this->link2->id, 'period' => '7d']);
        $this->assertSame(5, $summaryLink2['total_clicks']);
        $this->assertSame(5, $summaryLink2['human_clicks']);

        Carbon::setTestNow();
    }
}
