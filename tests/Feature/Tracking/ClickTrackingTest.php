<?php

namespace Tests\Feature\Tracking;

use App\Models\Click;
use App\Models\Link;
use App\Models\User;
use App\Models\UtmParameter;
use App\Services\VisitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClickTrackingTest extends TestCase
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
            'slug' => 'track-target',
            'original_url' => 'https://example.com/destination',
            'status' => 'active',
            'total_clicks' => 0,
        ]);
    }

    /**
     * Test a click event is persisted and cached counter incremented on redirect.
     */
    public function test_click_event_is_recorded_and_counter_incremented(): void
    {
        $response = $this->get('/track-target');

        $response->assertStatus(302);
        $response->assertRedirect('https://example.com/destination');

        // Check click record created
        $this->assertDatabaseCount('clicks', 1);

        /** @var Click $click */
        $click = Click::first();
        $this->assertSame($this->link->id, $click->link_id);
        $this->assertNotNull($click->visitor_hash);
        $this->assertNotNull($click->ip_hash);
        $this->assertSame(64, strlen($click->visitor_hash));
        $this->assertSame(64, strlen($click->ip_hash));

        // Check cached counter incremented on link
        $this->link->refresh();
        $this->assertSame(1, $this->link->total_clicks);

        // Check cookie attached in response
        $response->assertCookie(VisitorService::COOKIE_NAME);
    }

    /**
     * Test repeated visits from the same visitor maintain consistent visitor hash.
     */
    public function test_repeat_visitor_maintains_consistent_visitor_hash(): void
    {
        $visitorId = bin2hex(random_bytes(16));

        // First click
        $this->withCookie(VisitorService::COOKIE_NAME, $visitorId)->get('/track-target');

        // Second click
        $this->withCookie(VisitorService::COOKIE_NAME, $visitorId)->get('/track-target');

        $this->assertDatabaseCount('clicks', 2);
        $clicks = Click::all();

        $this->assertSame($clicks[0]->visitor_hash, $clicks[1]->visitor_hash);
        $this->link->refresh();
        $this->assertSame(2, $this->link->total_clicks);
    }

    /**
     * Test User-Agent parsing extracts device, browser, and OS.
     */
    public function test_user_agent_detection_extracts_device_browser_os(): void
    {
        // Desktop Chrome on Windows
        $chromeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';
        $this->withHeader('User-Agent', $chromeUa)->get('/track-target');

        /** @var Click $click */
        $click = Click::first();
        $this->assertSame('desktop', $click->device_type);
        $this->assertSame('Chrome', $click->browser);
        $this->assertSame('122', $click->browser_version);
        $this->assertSame('Windows', $click->operating_system);
        $this->assertFalse($click->is_bot);
    }

    /**
     * Test mobile Safari device and OS detection.
     */
    public function test_mobile_safari_detection(): void
    {
        $iphoneUa = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_3 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.3 Mobile/15E148 Safari/604.1';
        $this->withHeader('User-Agent', $iphoneUa)->get('/track-target');

        /** @var Click $click */
        $click = Click::first();
        $this->assertSame('mobile', $click->device_type);
        $this->assertSame('Safari', $click->browser);
        $this->assertSame('iOS', $click->operating_system);
        $this->assertFalse($click->is_bot);
    }

    /**
     * Test bot traffic is classified and separated from human clicks.
     */
    public function test_bot_traffic_is_classified_as_bot(): void
    {
        $googlebotUa = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
        $this->withHeader('User-Agent', $googlebotUa)->get('/track-target');

        /** @var Click $click */
        $click = Click::first();
        $this->assertTrue($click->is_bot);
        $this->assertSame('Googlebot', $click->browser);
        $this->assertSame('other', $click->device_type);
    }

    /**
     * Test referrer URL strips sensitive query parameters and normalizes domain.
     */
    public function test_referrer_strips_query_string_and_normalizes_domain(): void
    {
        $referer = 'https://www.google.com/search?q=private+search+keywords&client=safari';
        $this->withHeader('Referer', $referer)->get('/track-target');

        /** @var Click $click */
        $click = Click::first();
        $this->assertSame('https://www.google.com/search', $click->referrer_url);
        $this->assertSame('google.com', $click->referrer_domain);
    }

    /**
     * Test UTM marketing parameters are captured and linked to the click event.
     */
    public function test_utm_parameters_are_captured_and_linked(): void
    {
        $this->get('/track-target?utm_source=twitter&utm_medium=social&utm_campaign=spring_launch&utm_term=shortlink&utm_content=cta_banner');

        $this->assertDatabaseCount('clicks', 1);
        $this->assertDatabaseCount('utm_parameters', 1);

        /** @var Click $click */
        $click = Click::with('utmParameter')->first();
        $this->assertNotNull($click->utmParameter);

        $utm = $click->utmParameter;
        $this->assertSame('twitter', $utm->utm_source);
        $this->assertSame('social', $utm->utm_medium);
        $this->assertSame('spring_launch', $utm->utm_campaign);
        $this->assertSame('shortlink', $utm->utm_term);
        $this->assertSame('cta_banner', $utm->utm_content);
    }

    /**
     * Test password-protected link tracks click only after successful password unlock.
     */
    public function test_protected_link_tracks_click_only_after_successful_unlock(): void
    {
        $protectedLink = Link::factory()->passwordProtected('secretPass')->create([
            'user_id' => $this->admin->id,
            'slug' => 'protected-secret',
            'original_url' => 'https://example.com/secret',
            'total_clicks' => 0,
        ]);

        // 1. Initial visit renders prompt; no click recorded
        $this->get('/protected-secret');
        $this->assertDatabaseCount('clicks', 0);
        $this->assertSame(0, $protectedLink->fresh()->total_clicks);

        // 2. Wrong password submission; no click recorded
        $this->post('/protected-secret', ['password' => 'wrongPass']);
        $this->assertDatabaseCount('clicks', 0);
        $this->assertSame(0, $protectedLink->fresh()->total_clicks);

        // 3. Correct password submission; click recorded, counter incremented
        $this->post('/protected-secret', ['password' => 'secretPass']);
        $this->assertDatabaseCount('clicks', 1);
        $this->assertSame(1, $protectedLink->fresh()->total_clicks);
    }
}
