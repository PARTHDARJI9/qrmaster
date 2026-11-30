<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode;
use App\Models\QRScan;
use App\Models\User;
use App\Services\QR\QRAnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7QrAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRAnalyticsService $analyticsService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->analyticsService = app(QRAnalyticsService::class);
    }

    public function test_guest_cannot_access_qr_analytics(): void
    {
        $qr = QRCode::factory()->create();

        $this->get('/qr/analytics')->assertRedirect('/login');
        $this->get("/qr/{$qr->id}/analytics")->assertRedirect('/login');
    }

    public function test_authenticated_owner_can_access_global_qr_analytics(): void
    {
        $response = $this->actingAs($this->owner)->get('/qr/analytics');

        $response->assertStatus(200);
        $response->assertSee('QR Code Analytics');
        $response->assertSee('Daily Scan Activity');
        $response->assertSee('Device Distribution');
        $response->assertSee('Peak Scanning Hours');
        $response->assertSee('Operating Systems &amp; Browsers', false);
        $response->assertSee('Recent Scan Events');
    }

    public function test_authenticated_owner_can_access_per_qr_analytics(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Flagship Billboard QR',
            'mode' => 'dynamic',
            'destination_url' => 'https://qrmaster.app/billboard',
            'public_id' => 'billboard26',
        ]);

        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v1'),
            'ip_hash' => hash('sha256', 'ip1'),
            'device_category' => 'mobile',
            'browser' => 'Mobile Safari',
            'os' => 'iOS',
            'is_unique' => true,
        ]);

        $response = $this->actingAs($this->owner)->get("/qr/{$qr->id}/analytics");

        $response->assertStatus(200);
        $response->assertSee('Flagship Billboard QR');
        $response->assertSee('/r/billboard26');
        $response->assertSee('https://qrmaster.app/billboard');
        $response->assertSee('Daily Scan Activity for this QR Code');
        $response->assertSee('Detailed Scan Log');
    }

    public function test_analytics_resolves_all_date_ranges(): void
    {
        $today = $this->analyticsService->resolveDateRange(['period' => 'today']);
        $this->assertEquals(now()->startOfDay()->toDateTimeString(), $today['start']->toDateTimeString());

        $yesterday = $this->analyticsService->resolveDateRange(['period' => 'yesterday']);
        $this->assertEquals(now()->subDay()->startOfDay()->toDateTimeString(), $yesterday['start']->toDateTimeString());

        $sevenDays = $this->analyticsService->resolveDateRange(['period' => '7d']);
        $this->assertEquals(now()->subDays(6)->startOfDay()->toDateTimeString(), $sevenDays['start']->toDateTimeString());

        $thirtyDays = $this->analyticsService->resolveDateRange(['period' => '30d']);
        $this->assertEquals(now()->subDays(29)->startOfDay()->toDateTimeString(), $thirtyDays['start']->toDateTimeString());

        $ninetyDays = $this->analyticsService->resolveDateRange(['period' => '90d']);
        $this->assertEquals(now()->subDays(89)->startOfDay()->toDateTimeString(), $ninetyDays['start']->toDateTimeString());

        $allTime = $this->analyticsService->resolveDateRange(['period' => 'all']);
        $this->assertNull($allTime['start']);

        $custom = $this->analyticsService->resolveDateRange([
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-15',
        ]);
        $this->assertEquals('2026-05-01 00:00:00', $custom['start']->toDateTimeString());
        $this->assertEquals('2026-05-15 23:59:59', $custom['end']->toDateTimeString());
    }

    public function test_summary_metrics_aggregate_accurately(): void
    {
        $qr = QRCode::factory()->create();

        // Unique visitor 1 (Mobile)
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'user-a'),
            'device_category' => 'mobile',
            'country_code' => 'IN',
            'referrer_domain' => 'instagram.com',
            'is_unique' => true,
        ]);

        // Repeat scan for visitor 1 (Mobile)
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'user-a'),
            'device_category' => 'mobile',
            'country_code' => 'IN',
            'is_unique' => false,
        ]);

        // Unique visitor 2 (Desktop)
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'user-b'),
            'device_category' => 'desktop',
            'country_code' => 'US',
            'referrer_domain' => 'twitter.com',
            'is_unique' => true,
        ]);

        $summary = $this->analyticsService->getSummary(['period' => 'today']);

        $this->assertEquals(3, $summary['total_scans']);
        $this->assertEquals(2, $summary['unique_scans']);
        $this->assertEquals(1, $summary['repeat_scans']);
        $this->assertEquals(2, $summary['mobile_scans']);
        $this->assertEquals(66.7, $summary['mobile_percentage']);
        $this->assertEquals('IN', $summary['top_country']);
    }

    public function test_time_series_generates_zero_filled_timeline(): void
    {
        $qr = QRCode::factory()->create();

        // Scan 2 days ago
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now()->subDays(2),
            'visitor_hash' => hash('sha256', 'v1'),
            'device_category' => 'mobile',
            'is_unique' => true,
        ]);

        // 2 Scans today
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v2'),
            'device_category' => 'desktop',
            'is_unique' => true,
        ]);
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v3'),
            'device_category' => 'mobile',
            'is_unique' => true,
        ]);

        $series = $this->analyticsService->getTimeSeries(['period' => '7d']);

        $this->assertCount(7, $series['labels']);
        $this->assertCount(7, $series['total']);
        $this->assertCount(7, $series['unique']);

        // Sum of counts across all 7 days equals total scans
        $this->assertEquals(3, array_sum($series['total']));
        $this->assertEquals(3, array_sum($series['unique']));
    }

    public function test_hourly_distribution_covers_24_hours(): void
    {
        $qr = QRCode::factory()->create();

        // Create scan at fixed hour (e.g., 14:00)
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => Carbon::today()->setHour(14)->setMinute(30),
            'visitor_hash' => hash('sha256', 'v14'),
            'device_category' => 'mobile',
            'is_unique' => true,
        ]);

        $hourly = $this->analyticsService->getHourlyDistribution(['period' => 'today']);

        $this->assertCount(24, $hourly['hours']);
        $this->assertCount(24, $hourly['labels']);
        $this->assertCount(24, $hourly['counts']);
        $this->assertEquals(1, $hourly['counts'][14]);
        $this->assertEquals(0, $hourly['counts'][0]);
    }

    public function test_device_browser_os_breakdowns_are_accurate(): void
    {
        $qr = QRCode::factory()->create();

        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 's1'),
            'device_category' => 'mobile',
            'browser' => 'Chrome Mobile',
            'os' => 'Android',
            'country_code' => 'IN',
            'referrer_domain' => 'linkedin.com',
            'is_unique' => true,
        ]);

        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 's2'),
            'device_category' => 'desktop',
            'browser' => 'Firefox',
            'os' => 'Windows',
            'country_code' => 'US',
            'referrer_domain' => 'direct',
            'is_unique' => true,
        ]);

        $devices = $this->analyticsService->getDeviceBreakdown(['period' => 'today']);
        $browsers = $this->analyticsService->getBrowserBreakdown(['period' => 'today']);
        $os = $this->analyticsService->getOsBreakdown(['period' => 'today']);
        $countries = $this->analyticsService->getCountryBreakdown(['period' => 'today']);
        $referrers = $this->analyticsService->getReferrerBreakdown(['period' => 'today']);

        $this->assertCount(2, $devices);
        $this->assertCount(2, $browsers);
        $this->assertCount(2, $os);
        $this->assertCount(2, $countries);
        $this->assertCount(2, $referrers);

        $mobile = collect($devices)->firstWhere('category', 'Mobile');
        $this->assertNotNull($mobile);
        $this->assertEquals(1, $mobile['count']);
        $this->assertEquals(50.0, $mobile['percentage']);
    }

    public function test_top_qr_codes_ranking_orders_by_scan_volume(): void
    {
        $qr1 = QRCode::factory()->create(['name' => 'Low Traffic QR']);
        $qr2 = QRCode::factory()->create(['name' => 'High Traffic QR']);

        // 1 scan for qr1
        QRScan::create([
            'qr_code_id' => $qr1->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'u1'),
            'is_unique' => true,
        ]);

        // 3 scans for qr2
        for ($i = 0; $i < 3; $i++) {
            QRScan::create([
                'qr_code_id' => $qr2->id,
                'scanned_at' => now(),
                'visitor_hash' => hash('sha256', "u2-{$i}"),
                'is_unique' => true,
            ]);
        }

        $topQrs = $this->analyticsService->getTopQRCodes(['period' => 'today']);

        $this->assertCount(2, $topQrs);
        $this->assertEquals('High Traffic QR', $topQrs->first()['qr_code']->name);
        $this->assertEquals(3, $topQrs->first()['scans']);
        $this->assertEquals('Low Traffic QR', $topQrs->last()['qr_code']->name);
        $this->assertEquals(1, $topQrs->last()['scans']);
    }

    public function test_per_qr_analytics_scopes_strictly_to_selected_qr(): void
    {
        $targetQr = QRCode::factory()->create(['name' => 'Target QR']);
        $otherQr = QRCode::factory()->create(['name' => 'Other QR']);

        // Scans on target QR
        QRScan::create([
            'qr_code_id' => $targetQr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 't1'),
            'device_category' => 'mobile',
            'is_unique' => true,
        ]);
        QRScan::create([
            'qr_code_id' => $targetQr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 't2'),
            'device_category' => 'mobile',
            'is_unique' => true,
        ]);

        // 5 scans on other QR
        for ($i = 0; $i < 5; $i++) {
            QRScan::create([
                'qr_code_id' => $otherQr->id,
                'scanned_at' => now(),
                'visitor_hash' => hash('sha256', "o-{$i}"),
                'device_category' => 'desktop',
                'is_unique' => true,
            ]);
        }

        $targetSummary = $this->analyticsService->getSummary([
            'qr_code_id' => $targetQr->id,
            'period' => 'today',
        ]);

        // Target summary must strictly show 2 scans, NOT 7
        $this->assertEquals(2, $targetSummary['total_scans']);
        $this->assertEquals(2, $targetSummary['unique_scans']);
        $this->assertEquals(100.0, $targetSummary['mobile_percentage']);
    }

    public function test_real_world_scan_pipeline_reflects_in_analytics(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Live Scan Test',
            'mode' => 'dynamic',
            'destination_url' => 'https://example.com/target',
            'status' => 'active',
            'public_id' => 'livescan99',
            'scan_count' => 0,
        ]);

        // Simulate real public scanner scanning the QR code
        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
            'Referer' => 'https://t.co/promo',
        ])->get("/r/{$qr->public_id}");

        $response->assertRedirect('https://example.com/target');

        // Verify scan was recorded and reflected in analytics service
        $this->assertEquals(1, $qr->fresh()->scan_count);
        $summary = $this->analyticsService->getSummary(['qr_code_id' => $qr->id, 'period' => 'today']);

        $this->assertEquals(1, $summary['total_scans']);
        $this->assertEquals(1, $summary['unique_scans']);
        $this->assertEquals(100.0, $summary['mobile_percentage']);
        $this->assertEquals('Live Scan Test', $summary['top_qr']->name);
    }
}
