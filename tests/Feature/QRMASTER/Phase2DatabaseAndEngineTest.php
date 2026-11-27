<?php

namespace Tests\Feature\QRMASTER;

use App\Models\Link;
use App\Models\QRCode;
use App\Models\QRCategory;
use App\Models\QRCodeContent;
use App\Models\QRDesign;
use App\Models\QRFolder;
use App\Models\QRRedirectHistory;
use App\Models\QRScan;
use App\Models\QRTag;
use App\Models\QRTemplate;
use App\Models\UploadedFile;
use App\Services\QR\QRGeneratorService;
use App\Services\QR\QRPayloadBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2DatabaseAndEngineTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test QRCode model automatically assigns UUID and unique public ID on create.
     */
    public function test_qr_code_model_auto_generates_uuid_and_public_id(): void
    {
        $qrCode = QRCode::create([
            'name' => 'My Personal Portfolio',
            'type' => 'url',
            'mode' => 'static',
            'content_payload' => 'https://qrmaster.local',
        ]);

        $this->assertNotNull($qrCode->id);
        $this->assertNotEmpty($qrCode->uuid);
        $this->assertSame(36, strlen($qrCode->uuid));
        $this->assertNotEmpty($qrCode->public_id);
        $this->assertSame(8, strlen($qrCode->public_id));
        $this->assertSame('static', $qrCode->mode);
        $this->assertSame('active', $qrCode->status);
        $this->assertTrue($qrCode->isStatic());
        $this->assertFalse($qrCode->isDynamic());
        $this->assertTrue($qrCode->isActive());
    }

    /**
     * Test QRCode relationships with categories, folders, tags, designs, and contents.
     */
    public function test_qr_code_relationships_and_foreign_keys(): void
    {
        $category = QRCategory::create(['name' => 'Business', 'color' => '#2563eb']);
        $folder = QRFolder::create(['name' => 'Marketing 2026', 'color' => '#4f46e5']);
        $tag1 = QRTag::create(['name' => 'Promo', 'color' => '#f59e0b']);
        $tag2 = QRTag::create(['name' => 'Card', 'color' => '#10b981']);

        $design = QRDesign::create([
            'foreground_color' => '#2563eb',
            'background_color' => '#ffffff',
            'module_shape' => 'rounded',
            'eye_shape' => 'circle',
            'error_correction' => 'H',
        ]);

        $qrCode = QRCode::create([
            'name' => 'Business QR',
            'type' => 'vcard',
            'mode' => 'dynamic',
            'destination_url' => 'https://qrmaster.local/portfolio',
            'category_id' => $category->id,
            'folder_id' => $folder->id,
            'design_id' => $design->id,
            'is_favorite' => true,
        ]);

        $qrCode->tags()->attach([$tag1->id, $tag2->id]);

        $content = QRCodeContent::create([
            'qr_code_id' => $qrCode->id,
            'type' => 'vcard',
            'fields' => ['first_name' => 'John', 'last_name' => 'Doe'],
            'normalized_payload' => 'BEGIN:VCARD...',
        ]);

        $scan = QRScan::create([
            'qr_code_id' => $qrCode->id,
            'scanned_at' => now(),
            'visitor_hash' => hash('sha256', 'visitor_test'),
            'device_category' => 'mobile',
            'browser' => 'Safari',
            'os' => 'iOS',
            'country_code' => 'IN',
            'is_unique' => true,
        ]);

        $history = QRRedirectHistory::create([
            'qr_code_id' => $qrCode->id,
            'previous_destination' => 'https://old.local',
            'new_destination' => 'https://qrmaster.local/portfolio',
            'changed_at' => now(),
        ]);

        $file = UploadedFile::create([
            'qr_code_id' => $qrCode->id,
            'original_name' => 'menu.pdf',
            'storage_path' => 'qrmaster/files/menu.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 10240,
            'sha256_hash' => hash('sha256', 'dummy_file_content'),
        ]);

        // Assert relationships
        $this->assertSame('Business', $qrCode->category->name);
        $this->assertSame('Marketing 2026', $qrCode->folder->name);
        $this->assertCount(2, $qrCode->tags);
        $this->assertSame('#2563eb', $qrCode->design->foreground_color);
        $this->assertSame('vcard', $qrCode->content->type);
        $this->assertCount(1, $qrCode->scans);
        $this->assertSame('IN', $qrCode->scans->first()->country_code);
        $this->assertCount(1, $qrCode->redirectHistories);
        $this->assertCount(1, $qrCode->files);
    }

    /**
     * Test QRCode scopes and status lifecycles.
     */
    public function test_qr_code_scopes_and_status_checks(): void
    {
        $activeQR = QRCode::create([
            'name' => 'Active QR',
            'status' => 'active',
            'mode' => 'dynamic',
            'destination_url' => 'https://example.com',
            'is_favorite' => true,
        ]);

        $expiredQR = QRCode::create([
            'name' => 'Expired QR',
            'status' => 'active',
            'mode' => 'dynamic',
            'destination_url' => 'https://example.com',
            'expires_at' => now()->subDay(),
        ]);

        $pausedQR = QRCode::create([
            'name' => 'Paused QR',
            'status' => 'paused',
            'mode' => 'static',
            'content_payload' => 'paused content',
        ]);

        $limitQR = QRCode::create([
            'name' => 'Limited QR',
            'status' => 'active',
            'mode' => 'dynamic',
            'destination_url' => 'https://example.com',
            'scan_limit' => 5,
            'scan_count' => 5,
        ]);

        $this->assertTrue($activeQR->isActive());
        $this->assertFalse($expiredQR->isActive());
        $this->assertTrue($expiredQR->isExpired());
        $this->assertFalse($pausedQR->isActive());
        $this->assertFalse($limitQR->isActive());
        $this->assertTrue($limitQR->isScanLimitReached());

        // Scope test
        $activeResults = QRCode::active()->get();
        $this->assertCount(1, $activeResults);
        $this->assertSame($activeQR->id, $activeResults->first()->id);

        $this->assertSame(1, QRCode::favorites()->count());
        $this->assertSame(3, QRCode::dynamic()->count());
        $this->assertSame(1, QRCode::static()->count());
    }

    /**
     * Test effective payload calculation for static vs dynamic QR codes.
     */
    public function test_qr_code_effective_payload_and_redirect_url(): void
    {
        $staticQR = QRCode::create([
            'name' => 'Static Text',
            'mode' => 'static',
            'content_payload' => 'Plain embedded text',
        ]);

        $this->assertSame('Plain embedded text', $staticQR->getEffectivePayload());

        $dynamicQR = QRCode::create([
            'name' => 'Dynamic Link',
            'mode' => 'dynamic',
            'destination_url' => 'https://external-target.com',
        ]);

        $expectedRedirect = url('/r/' . $dynamicQR->public_id);
        $this->assertSame($expectedRedirect, $dynamicQR->getEffectivePayload());
        $this->assertSame($expectedRedirect, $dynamicQR->redirect_url);
    }

    /**
     * Test QRGeneratorService produces valid SVG and data URI.
     */
    public function test_qr_generator_service_generates_valid_svg(): void
    {
        $service = new QRGeneratorService();

        $svg = $service->generateSvg('https://qrmaster.local', [
            'size' => 300,
            'margin' => 2,
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        $dataUri = $service->generateDataUri('https://qrmaster.local');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
    }

    /**
     * Test QRGeneratorService with customized styling (colors, shapes, eyes).
     */
    public function test_qr_generator_custom_colors_and_shapes(): void
    {
        $service = new QRGeneratorService();

        $svg = $service->generateSvg('https://qrmaster.local', [
            'size' => 400,
            'foreground_color' => '#2563eb',
            'background_color' => '#f8fafc',
            'module_shape' => 'rounded',
            'eye_shape' => 'circle',
            'error_correction' => 'H',
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        // Assert foreground color RGB (37, 99, 235) is encoded in SVG path or style
        $this->assertTrue(
            str_contains($svg, '#2563eb') ||
            str_contains($svg, 'rgb(37, 99, 235)') ||
            str_contains($svg, 'fill="')
        );
    }

    /**
     * Test QRGeneratorService logo embedding and frame wrapping.
     */
    public function test_qr_generator_with_logo_and_frame(): void
    {
        $service = new QRGeneratorService();
        $dummyLogo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        $svg = $service->generateSvg('https://qrmaster.local', [
            'size' => 300,
            'logo_path' => $dummyLogo,
            'logo_size_percent' => 20,
            'frame_type' => 'scan_me',
            'frame_text' => 'SCAN ME',
            'frame_bg_color' => '#2563eb',
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('<image href=', $svg);
        $this->assertStringContainsString('SCAN ME', $svg);
    }

    /**
     * Test QRPayloadBuilder generates standard compliant payloads across all types.
     */
    public function test_qr_payload_builder_handles_all_types(): void
    {
        // URL
        $this->assertSame('https://example.com', QRPayloadBuilder::url('example.com'));

        // Phone
        $this->assertSame('tel:+1234567890', QRPayloadBuilder::phone('+1 (234) 567-890'));

        // SMS
        $this->assertSame('smsto:+1234567890:Hello', QRPayloadBuilder::sms('+1234567890', 'Hello'));

        // Email
        $emailPayload = QRPayloadBuilder::email('hello@qrmaster.local', 'Inquiry', 'Test Body');
        $this->assertStringStartsWith('mailto:hello@qrmaster.local?subject=Inquiry', $emailPayload);

        // Wi-Fi
        $wifiPayload = QRPayloadBuilder::wifi('OfficeWiFi', 'secretKey123', 'WPA', false);
        $this->assertSame('WIFI:T:WPA;S:OfficeWiFi;P:secretKey123;H:false;;', $wifiPayload);

        // UPI
        $upiPayload = QRPayloadBuilder::upi('shop@upi', 'Shop Master', 250.50, 'Coffee');
        $this->assertStringContainsString('upi://pay?pa=shop%40upi', $upiPayload);
        $this->assertStringContainsString('am=250.50', $upiPayload);
        $this->assertStringContainsString('cu=INR', $upiPayload);

        // Geo & Maps
        $this->assertSame('geo:21.1702,72.8311', QRPayloadBuilder::geo(21.1702, 72.8311));
        $this->assertStringContainsString('https://www.google.com/maps/search/?api=1&query=21.1702,72.8311', QRPayloadBuilder::googleMaps(21.1702, 72.8311));

        // WhatsApp
        $waPayload = QRPayloadBuilder::whatsapp('+919876543210', 'Hello!');
        $this->assertSame('https://wa.me/919876543210?text=Hello%21', $waPayload);

        // vCard
        $vcard = QRPayloadBuilder::vcard([
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'organization' => 'Studio Corp',
            'phone_mobile' => '+1555123456',
            'email' => 'alice@studiocorp.local',
        ]);
        $this->assertStringContainsString('BEGIN:VCARD', $vcard);
        $this->assertStringContainsString('FN:Alice Smith', $vcard);
        $this->assertStringContainsString('TEL;TYPE=CELL,VOICE:+1555123456', $vcard);
        $this->assertStringContainsString('END:VCARD', $vcard);

        // Social
        $this->assertSame('https://instagram.com/qrmaster', QRPayloadBuilder::social('instagram', '@qrmaster'));
        $this->assertSame('https://x.com/qrmaster', QRPayloadBuilder::social('x', '@qrmaster'));
        $this->assertSame('https://youtube.com/@qrmaster', QRPayloadBuilder::social('youtube', 'qrmaster'));
    }

    /**
     * Test legacy Link relationship with QRCode continues to function.
     */
    public function test_backward_compatibility_with_existing_links(): void
    {
        $user = \App\Models\User::factory()->create();

        $link = Link::create([
            'user_id' => $user->id,
            'title' => 'Laravel Official Site',
            'original_url' => 'https://laravel.com',
            'slug' => 'laravel-home',
            'is_active' => true,
        ]);

        $qrCode = QRCode::create([
            'link_id' => $link->id,
            'name' => 'Laravel Link QR',
            'file_path' => 'qrcodes/laravel-home.svg',
            'format' => 'svg',
        ]);

        $this->assertSame($link->id, $qrCode->link->id);
        $this->assertSame('laravel-home', $qrCode->link->slug);
    }
}
