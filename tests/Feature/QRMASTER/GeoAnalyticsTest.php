<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode;
use App\Models\QRScan;
use App\Models\User;
use App\Services\QR\QRAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoAnalyticsTest extends TestCase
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

    public function test_guest_cannot_access_geo_analytics(): void
    {
        $this->get('/qr/geo-analytics')->assertRedirect('/login');
    }

    public function test_scan_tracking_extracts_and_normalizes_indian_state_and_city_from_headers(): void
    {
        $qr = QRCode::factory()->create([
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://example.com/offer',
        ]);

        $response = $this->withHeaders([
            'CF-IPCountry' => 'IN',
            'CF-Region' => 'GJ',
            'CF-IPCity' => 'Ahmedabad',
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/120.0.0.0 Mobile Safari/537.36',
        ])->get("/r/{$qr->public_id}");

        $response->assertRedirect('https://example.com/offer');

        $this->assertDatabaseHas('qr_scans', [
            'qr_code_id' => $qr->id,
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Ahmedabad',
            'os' => 'Android',
        ]);
    }

    public function test_state_city_and_india_map_breakdowns_aggregate_and_filter_properly(): void
    {
        $qrA = QRCode::factory()->create(['name' => 'Diwali Banner QR', 'scan_count' => 4]);
        $qrB = QRCode::factory()->create(['name' => 'Menu Table QR', 'scan_count' => 1]);

        QRScan::create([
            'qr_code_id' => $qrA->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v1'),
            'ip_hash' => hash('sha256', 'ip1'),
            'device_category' => 'mobile',
            'os' => 'Android',
            'browser' => 'Chrome',
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Ahmedabad',
            'is_unique' => true,
        ]);

        QRScan::create([
            'qr_code_id' => $qrA->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v1b'),
            'ip_hash' => hash('sha256', 'ip1b'),
            'device_category' => 'mobile',
            'os' => 'Android',
            'browser' => 'Chrome',
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Ahmedabad',
            'is_unique' => true,
        ]);

        QRScan::create([
            'qr_code_id' => $qrA->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v2'),
            'ip_hash' => hash('sha256', 'ip2'),
            'device_category' => 'mobile',
            'os' => 'iOS',
            'browser' => 'Safari',
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Surat',
            'is_unique' => true,
        ]);

        QRScan::create([
            'qr_code_id' => $qrA->id,
            'scanned_at' => now()->subDays(10),
            'visitor_hash' => hash('sha256', 'v3'),
            'ip_hash' => hash('sha256', 'ip3'),
            'device_category' => 'desktop',
            'os' => 'Windows',
            'browser' => 'Edge',
            'country_code' => 'IN',
            'region' => 'Maharashtra',
            'city' => 'Mumbai',
            'is_unique' => true,
        ]);

        QRScan::create([
            'qr_code_id' => $qrB->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v4'),
            'ip_hash' => hash('sha256', 'ip4'),
            'device_category' => 'desktop',
            'os' => 'Windows',
            'browser' => 'Chrome',
            'country_code' => 'IN',
            'region' => 'Maharashtra',
            'city' => 'Pune',
            'is_unique' => true,
        ]);

        $states = $this->analyticsService->getStateBreakdown(['period' => '30d']);
        $this->assertCount(2, $states);
        $this->assertEquals('Gujarat', $states[0]['state']);
        $this->assertEquals(3, $states[0]['scans']);

        $gujaratCities = $this->analyticsService->getCityBreakdown(['period' => '30d', 'state' => 'Gujarat']);
        $this->assertCount(2, $gujaratCities);
        $this->assertEqualsCanonicalizing(['Ahmedabad', 'Surat'], array_column($gujaratCities, 'city'));

        // Map data still retains Maharashtra when Gujarat is selected as filter
        $mapData = $this->analyticsService->getIndiaMapData(['period' => '30d', 'state' => 'Gujarat']);
        $this->assertArrayHasKey('Gujarat', $mapData);
        $this->assertArrayHasKey('Maharashtra', $mapData);
        $this->assertEquals(2, $mapData['Maharashtra']['scans']);
    }

    public function test_authenticated_owner_can_view_geo_analytics_and_live_stats_geo_payload(): void
    {
        $qr = QRCode::factory()->create(['name' => 'Surat Storefront', 'scan_count' => 1]);
        QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'v_live'),
            'ip_hash' => hash('sha256', 'ip_live'),
            'device_category' => 'mobile',
            'os' => 'Android',
            'browser' => 'Chrome',
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Surat',
            'is_unique' => true,
        ]);

        $page = $this->actingAs($this->owner)->get('/qr/geo-analytics?period=today');
        $page->assertStatus(200);
        $page->assertSee('Geographic Analytics');
        $page->assertSee('1. India Map');
        $page->assertSee('2. State Analytics');
        $page->assertSee('3. City Analytics');
        $page->assertSee('4. Live Scan Feed');
        $page->assertSee('5. Device Analytics');
        $page->assertSee('6. QR-wise Analytics');
        $page->assertSee('Gujarat');
        $page->assertSee('Surat');

        $json = $this->actingAs($this->owner)->getJson('/qr/live-stats?geo=1&period=30d&state=Gujarat');
        $json->assertStatus(200)
            ->assertJsonPath('india_map.Gujarat.scans', 1)
            ->assertJsonPath('state_breakdown.0.state', 'Gujarat')
            ->assertJsonPath('city_breakdown.0.city', 'Surat')
            ->assertJsonPath('recent_scans.0.state', 'Gujarat')
            ->assertJsonPath('recent_scans.0.city', 'Surat')
            ->assertJsonPath('top_qrs.0.name', 'Surat Storefront');
    }
}
