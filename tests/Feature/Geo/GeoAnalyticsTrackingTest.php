<?php

namespace Tests\Feature\Geo;

use App\Models\Click;
use App\Models\Link;
use App\Models\User;
use App\Services\GeoIPService;
use GeoIp2\Database\Reader;
use GeoIp2\Model\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GeoAnalyticsTrackingTest extends TestCase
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
            'slug' => 'geo-target',
            'original_url' => 'https://example.com/geo-landing',
            'status' => 'active',
        ]);
    }

    /**
     * Test click tracking enriches approximate geography when GeoIP reader is available.
     */
    public function test_click_tracking_enriches_geography_from_geoip(): void
    {
        $mockCityModel = new City([
            'country' => [
                'iso_code' => 'GB',
                'names' => ['en' => 'United Kingdom'],
            ],
            'subdivisions' => [
                [
                    'names' => ['en' => 'England'],
                ],
            ],
            'city' => [
                'names' => ['en' => 'London'],
            ],
        ]);

        $mockReader = Mockery::mock(Reader::class);
        $mockReader->shouldReceive('city')
            ->with('185.86.151.11')
            ->andReturn($mockCityModel);

        /** @var GeoIPService $geoService */
        $geoService = new GeoIPService();
        $geoService->setReader($mockReader);
        $this->instance(GeoIPService::class, $geoService);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '185.86.151.11'])
            ->get('/geo-target');

        $response->assertStatus(302);

        /** @var Click $click */
        $click = Click::first();
        $this->assertNotNull($click);
        $this->assertSame('GB', $click->country_code);
        $this->assertSame('United Kingdom', $click->country_name);
        $this->assertSame('England', $click->region);
        $this->assertSame('London', $click->city);
    }

    /**
     * Test click tracking saves null geography gracefully when request comes from loopback/private IP.
     */
    public function test_click_tracking_saves_null_geography_for_local_ips(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/geo-target');

        $response->assertStatus(302);

        /** @var Click $click */
        $click = Click::first();
        $this->assertNotNull($click);
        $this->assertNull($click->country_code);
        $this->assertNull($click->country_name);
        $this->assertNull($click->region);
        $this->assertNull($click->city);
    }
}
