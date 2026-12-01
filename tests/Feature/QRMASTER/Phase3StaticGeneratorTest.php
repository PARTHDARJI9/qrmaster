<?php

namespace Tests\Feature\QRMASTER;

use App\Livewire\Qr\CreateQrWizard;
use App\Models\QRCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase3StaticGeneratorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test guest cannot access the QR creator wizard.
     */
    public function test_guest_cannot_access_qr_create_wizard(): void
    {
        $response = $this->get('/qr/create');
        $response->assertRedirect('/login');
    }

    /**
     * Test authenticated owner can access the QR wizard.
     */
    public function test_authenticated_owner_can_access_qr_create_wizard(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->get('/qr/create');

        $response->assertStatus(200);
        $response->assertSee('Create QR Code');
        $response->assertSee('Select Type');
        $response->assertSee('Enter Content');
        $response->assertSee('Design & Style');
        $response->assertSee('Preview');
        $response->assertSee('Live Preview');
        $response->assertSee('Static QR');
    }

    /**
     * Test Livewire wizard initial state and instant live preview.
     */
    public function test_wizard_initializes_with_default_state(): void
    {
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->assertSet('step', 1)
            ->assertSet('mode', 'dynamic')
            ->assertSet('type', 'url')
            ->assertSee('Website URL')
            ->assertSee('Plain Text')
            ->assertSee('vCard Contact')
            ->assertSee('Wi-Fi Network')
            ->assertSee('UPI Payment (INR)');
    }

    /**
     * Test selecting different QR types and filtering categories.
     */
    public function test_wizard_type_selection_and_category_filter(): void
    {
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->call('selectType', 'wifi')
            ->assertSet('type', 'wifi')
            ->call('selectType', 'upi')
            ->assertSet('type', 'upi')
            ->call('setTypeCategory', 'business')
            ->assertSet('typeCategory', 'business');
    }

    /**
     * Test step navigation and validation.
     */
    public function test_wizard_step_validation(): void
    {
        $owner = User::factory()->create();

        // Step 1 to 2
        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->set('type', 'url')
            ->call('nextStep')
            ->assertSet('step', 2)
            ->set('url', '')
            ->call('nextStep')
            ->assertHasErrors(['url' => 'required']);
    }

    /**
     * Test configuring styling and applying designer color presets.
     */
    public function test_wizard_can_configure_custom_design(): void
    {
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->call('applyColorPreset', 'royal')
            ->assertSet('foregroundColor', '#2563eb')
            ->set('moduleShape', 'dots')
            ->set('eyeShape', 'circle')
            ->set('frameType', 'scan_me')
            ->set('frameText', 'SCAN ME')
            ->assertSet('frameType', 'scan_me');
    }

    /**
     * Test saving static Wi-Fi QR code and database persistence.
     */
    public function test_wizard_saves_static_wifi_qr_code(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->set('name', 'Studio Guest Wi-Fi')
            ->set('type', 'wifi')
            ->set('wifiSsid', 'StudioGuestNet')
            ->set('wifiPassword', 'SecureWifiKey2026')
            ->set('wifiEncryption', 'WPA')
            ->set('foregroundColor', '#059669')
            ->call('saveQrCode')
            ->assertSet('step', 5);

        $this->assertDatabaseHas('qr_codes', [
            'name' => 'Studio Guest Wi-Fi',
            'type' => 'wifi',
            'mode' => 'static',
            'status' => 'active',
        ]);

        $qrCode = QRCode::where('name', 'Studio Guest Wi-Fi')->first();
        $this->assertNotNull($qrCode);
        $this->assertStringContainsString('WIFI:T:WPA;S:StudioGuestNet', $qrCode->content_payload);

        $this->assertDatabaseHas('qr_code_contents', [
            'qr_code_id' => $qrCode->id,
            'type' => 'wifi',
        ]);

        $this->assertDatabaseHas('qr_designs', [
            'qr_code_id' => $qrCode->id,
            'foreground_color' => '#059669',
        ]);

        Storage::disk('public')->assertExists("qrmaster/qrcodes/{$qrCode->public_id}.svg");
    }

    /**
     * Test saving static UPI Payment QR code.
     */
    public function test_wizard_saves_static_upi_qr_code(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->set('name', 'Studio Shop UPI')
            ->set('type', 'upi')
            ->set('upiVpa', 'studioshop@okaxis')
            ->set('upiPayeeName', 'Studio Master')
            ->set('upiAmount', '1499.00')
            ->set('upiNote', 'Invoice 2026')
            ->call('saveQrCode')
            ->assertSet('step', 5);

        $qrCode = QRCode::where('name', 'Studio Shop UPI')->first();
        $this->assertNotNull($qrCode);
        $this->assertStringContainsString('upi://pay?pa=studioshop%40okaxis', $qrCode->content_payload);
        $this->assertStringContainsString('am=1499.00', $qrCode->content_payload);
        $this->assertStringContainsString('cu=INR', $qrCode->content_payload);
    }

    /**
     * Test downloading saved QR code file in SVG and EPS formats.
     */
    public function test_owner_can_download_saved_qr_code(): void
    {
        $owner = User::factory()->create();

        $qrCode = QRCode::create([
            'name' => 'Downloadable QR',
            'type' => 'url',
            'mode' => 'static',
            'content_payload' => 'https://qrmaster.local/demo',
            'format' => 'svg',
        ]);

        // Download SVG
        $svgResponse = $this->actingAs($owner)->get(route('qr.download.file', [
            'qrCode' => $qrCode->id,
            'format' => 'svg',
        ]));

        $svgResponse->assertStatus(200);
        $svgResponse->assertHeader('Content-Type', 'image/svg+xml');
        $svgResponse->assertHeader('Content-Disposition', "attachment; filename=\"{$qrCode->public_id}.svg\"");
        $this->assertStringContainsString('<svg', $svgResponse->getContent());

        // Download EPS
        $epsResponse = $this->actingAs($owner)->get(route('qr.download.file', [
            'qrCode' => $qrCode->id,
            'format' => 'eps',
        ]));

        $epsResponse->assertStatus(200);
        $epsResponse->assertHeader('Content-Type', 'application/postscript');
        $epsResponse->assertHeader('Content-Disposition', "attachment; filename=\"{$qrCode->public_id}.eps\"");
    }

    /**
     * Test saving dynamic QR code in wizard and verifying scan tracking.
     */
    public function test_wizard_saves_dynamic_url_qr_code_and_tracks_scans(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(CreateQrWizard::class)
            ->set('mode', 'dynamic')
            ->set('name', 'My Dynamic Promo Link')
            ->set('type', 'url')
            ->set('url', 'https://example.com/target-promo')
            ->call('saveQrCode')
            ->assertSet('step', 5);

        $qrCode = QRCode::where('name', 'My Dynamic Promo Link')->first();
        $this->assertNotNull($qrCode);
        $this->assertSame('dynamic', $qrCode->mode);
        $this->assertSame('https://example.com/target-promo', $qrCode->destination_url);
        $this->assertNotNull($qrCode->public_id);
        $this->assertSame(0, $qrCode->scan_count);

        // Simulate a user scanning the dynamic QR code redirect link
        $redirectResponse = $this->get("/r/{$qrCode->public_id}");
        $redirectResponse->assertStatus(302);
        $redirectResponse->assertRedirect('https://example.com/target-promo');

        // Assert scan count incremented and QR scan record stored
        $this->assertSame(1, $qrCode->fresh()->scan_count);
        $this->assertDatabaseHas('qr_scans', [
            'qr_code_id' => $qrCode->id,
            'is_unique' => true,
        ]);
    }
}
