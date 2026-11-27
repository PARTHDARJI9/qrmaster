<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode;
use App\Models\QRRedirectHistory;
use App\Models\QRScan;
use App\Models\User;
use App\Services\QR\QRDestinationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class Phase4DynamicRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    /**
     * Test active dynamic QR code resolves and performs HTTP 302 redirect with scan tracking.
     */
    public function test_dynamic_qr_redirects_to_destination_url(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Tech Docs Dynamic',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://laravel.com/docs',
        ]);

        $response = $this->get("/r/{$qrCode->public_id}");

        $response->assertStatus(302);
        $response->assertRedirect('https://laravel.com/docs');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Verify scan was recorded and scan_count incremented
        $this->assertSame(1, $qrCode->fresh()->scan_count);
        $this->assertDatabaseHas('qr_scans', [
            'qr_code_id' => $qrCode->id,
            'is_unique' => true,
        ]);
    }

    /**
     * Test non-existent public ID returns clean 404 error page.
     */
    public function test_non_existent_public_id_returns_404_view(): void
    {
        $response = $this->get('/r/nonexistent123');

        $response->assertStatus(404);
        $response->assertSee('QR Code Not Found');
        $response->assertSee('nonexistent123');
    }

    /**
     * Test paused dynamic QR code returns 410 paused page and does not track scans.
     */
    public function test_paused_qr_code_returns_410_paused_view(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Paused Promo',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'paused',
            'destination_url' => 'https://example.com/promo',
        ]);

        $response = $this->get("/r/{$qrCode->public_id}");

        $response->assertStatus(410);
        $response->assertSee('QR Code Temporarily Paused');
        $this->assertSame(0, $qrCode->fresh()->scan_count);
        $this->assertDatabaseMissing('qr_scans', ['qr_code_id' => $qrCode->id]);
    }

    /**
     * Test archived dynamic QR code returns 410 archived page.
     */
    public function test_archived_qr_code_returns_410_archived_view(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Old Campaign',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'archived',
            'destination_url' => 'https://example.com/old',
        ]);

        $response = $this->get("/r/{$qrCode->public_id}");

        $response->assertStatus(410);
        $response->assertSee('QR Code Archived');
        $this->assertSame(0, $qrCode->fresh()->scan_count);
    }

    /**
     * Test expired dynamic QR code returns 410 expired page.
     */
    public function test_expired_qr_code_returns_410_expired_view(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Expired Flash Sale',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://example.com/flash-sale',
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->get("/r/{$qrCode->public_id}");

        $response->assertStatus(410);
        $response->assertSee('QR Code Expired');
        $this->assertSame(0, $qrCode->fresh()->scan_count);
    }

    /**
     * Test dynamic QR code with exceeded scan limit returns 410 limit page.
     */
    public function test_scan_limit_reached_returns_410_limit_view(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Limited Coupon',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://example.com/coupon',
            'scan_limit' => 10,
            'scan_count' => 10,
        ]);

        $response = $this->get("/r/{$qrCode->public_id}");

        $response->assertStatus(410);
        $response->assertSee('Scan Limit Reached');
    }

    /**
     * Test password-protected dynamic QR code requires verification before redirecting.
     */
    public function test_password_protected_qr_prompts_and_verifies_password(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Confidential Board Report',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://example.com/private-report',
            'password_hash' => Hash::make('SecretPass123'),
        ]);

        // 1. Initial request prompts for password
        $initialResponse = $this->get("/r/{$qrCode->public_id}");
        $initialResponse->assertStatus(200);
        $initialResponse->assertSee('Password Protected QR');
        $initialResponse->assertSee('Confidential Board Report');

        // 2. Submit wrong password
        $failedPost = $this->post("/r/{$qrCode->public_id}/verify", [
            'password' => 'WrongPass',
        ]);
        $failedPost->assertSessionHasErrors('password');

        // 3. Submit correct password
        $correctPost = $this->post("/r/{$qrCode->public_id}/verify", [
            'password' => 'SecretPass123',
        ]);
        $correctPost->assertRedirect("/r/{$qrCode->public_id}");
        $correctPost->assertSessionHas("qr_verified_{$qrCode->id}", true);

        // 4. Follow redirect with verified session
        $verifiedResponse = $this->withSession(["qr_verified_{$qrCode->id}" => true])
            ->get("/r/{$qrCode->public_id}");
        $verifiedResponse->assertStatus(302);
        $verifiedResponse->assertRedirect('https://example.com/private-report');
        $this->assertSame(1, $qrCode->fresh()->scan_count);
    }

    /**
     * Test repeated scans by same visitor correctly classify is_unique flag.
     */
    public function test_subsequent_scans_track_unique_visitor_flag(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Storefront Display',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://example.com/store',
        ]);

        // First scan
        $vid = md5('test-visitor-unique-key'); // 32 hex characters
        $response1 = $this->withCookie('ls_vid', $vid)
            ->get("/r/{$qrCode->public_id}");
        $response1->assertStatus(302);

        // Second scan from same visitor cookie
        $response2 = $this->withCookie('ls_vid', $vid)
            ->get("/r/{$qrCode->public_id}");
        $response2->assertStatus(302);

        $this->assertSame(2, $qrCode->fresh()->scan_count);

        $scans = QRScan::where('qr_code_id', $qrCode->id)->orderBy('id')->get();
        $this->assertCount(2, $scans);
        $this->assertTrue($scans[0]->is_unique);
        $this->assertFalse($scans[1]->is_unique);
    }

    /**
     * Test destination URL update records an audit log entry in qr_redirect_histories.
     */
    public function test_destination_update_creates_audit_history_record(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Marketing Campaign QR',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://brand.com/spring',
        ]);

        $manager = app(QRDestinationManager::class);
        $manager->updateDestination($qrCode, 'https://brand.com/summer-sale');

        $this->assertSame('https://brand.com/summer-sale', $qrCode->fresh()->destination_url);

        $this->assertDatabaseHas('qr_redirect_histories', [
            'qr_code_id' => $qrCode->id,
            'previous_destination' => 'https://brand.com/spring',
            'new_destination' => 'https://brand.com/summer-sale',
        ]);
    }

    /**
     * Test destination URL validator rejects dangerous or unpermitted URI schemes.
     */
    public function test_open_redirect_protection_rejects_dangerous_schemes(): void
    {
        $manager = app(QRDestinationManager::class);

        $this->expectException(InvalidArgumentException::class);
        $manager->validateDestinationUrl('javascript:alert("XSS")');
    }

    /**
     * Test owner can update dynamic QR destination via authenticated controller route.
     */
    public function test_authenticated_owner_can_update_destination(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Product Package QR',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://product.com/v1',
        ]);

        $response = $this->actingAs($this->owner)->put("/qr/{$qrCode->id}/destination", [
            'destination_url' => 'https://product.com/v2',
        ]);

        $response->assertStatus(302);
        $this->assertSame('https://product.com/v2', $qrCode->fresh()->destination_url);
    }

    /**
     * Test owner can update QR lifecycle status via authenticated controller route.
     */
    public function test_authenticated_owner_can_update_status(): void
    {
        $qrCode = QRCode::create([
            'name' => 'Event Flyer',
            'type' => 'url',
            'mode' => 'dynamic',
            'status' => 'active',
            'destination_url' => 'https://event.com/details',
        ]);

        $response = $this->actingAs($this->owner)->patch("/qr/{$qrCode->id}/status", [
            'status' => 'paused',
        ]);

        $response->assertStatus(302);
        $this->assertSame('paused', $qrCode->fresh()->status);
    }
}
