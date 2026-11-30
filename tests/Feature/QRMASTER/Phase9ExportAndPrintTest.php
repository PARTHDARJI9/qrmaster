<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode as QRCodeModel;
use App\Models\QRDesign;
use App\Models\User;
use App\Services\QR\QRExportService;
use App\Services\QR\QRGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9ExportAndPrintTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRCodeModel $dynamicQr;
    protected QRCodeModel $staticQr;
    protected QRExportService $exportService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->dynamicQr = QRCodeModel::create([
            'public_id' => 'EXP-DYN-01',
            'name' => 'Product Landing Dynamic',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/products/promo',
            'status' => 'active',
            'scan_count' => 42,
        ]);

        QRDesign::create([
            'qr_code_id' => $this->dynamicQr->id,
            'foreground_color' => '#1e3a8a',
            'background_color' => '#f8fafc',
            'module_shape' => 'dots',
            'eye_shape' => 'rounded',
            'eye_color' => '#0284c7',
            'error_correction' => 'M',
            'frame_type' => 'bottom-banner',
            'frame_text' => 'SCAN FOR PROMO',
            'frame_color' => '#ffffff',
            'frame_bg_color' => '#1e3a8a',
        ]);

        $this->staticQr = QRCodeModel::create([
            'public_id' => 'EXP-STAT-02',
            'name' => 'Store Wifi Static',
            'type' => 'wifi',
            'is_dynamic' => false,
            'content_payload' => 'WIFI:T:WPA;S:StoreGuest;P:SecretPass;;',
            'status' => 'active',
            'scan_count' => 15,
        ]);

        $this->exportService = app(QRExportService::class);
    }

    public function test_pixel_size_resolver_handles_presets_and_custom_values(): void
    {
        $this->assertSame(300, $this->exportService->resolvePixelSize('small'));
        $this->assertSame(600, $this->exportService->resolvePixelSize('medium'));
        $this->assertSame(1200, $this->exportService->resolvePixelSize('large'));
        $this->assertSame(2400, $this->exportService->resolvePixelSize('print'));
        $this->assertSame(750, $this->exportService->resolvePixelSize(750));
        // Out of bounds falls back to default 600
        $this->assertSame(600, $this->exportService->resolvePixelSize(50));
        $this->assertSame(600, $this->exportService->resolvePixelSize(10000));
    }

    public function test_export_single_svg_format(): void
    {
        $export = $this->exportService->exportSingle($this->dynamicQr, 'svg');

        $this->assertSame('image/svg+xml', $export['mime']);
        $this->assertSame('svg', $export['extension']);
        $this->assertStringContainsString('<svg', $export['content']);
        $this->assertStringContainsString('</svg>', $export['content']);
        $this->assertStringContainsString('qrmaster-Product_Landing_Dynamic-EXP-DYN-01.svg', $export['filename']);
    }

    public function test_export_single_png_format_with_valid_magic_bytes(): void
    {
        $export = $this->exportService->exportSingle($this->dynamicQr, 'png', ['size' => 'small']);

        $this->assertSame('image/png', $export['mime']);
        $this->assertSame('png', $export['extension']);
        $this->assertStringContainsString('.png', $export['filename']);

        // PNG 8-byte magic header: \x89PNG\r\n\x1a\n
        $magic = substr($export['content'], 0, 8);
        $this->assertSame("\x89PNG\r\n\x1a\n", $magic);
    }

    public function test_export_single_jpg_format_with_valid_magic_bytes(): void
    {
        $export = $this->exportService->exportSingle($this->dynamicQr, 'jpg', ['size' => 400]);

        $this->assertSame('image/jpeg', $export['mime']);
        $this->assertSame('jpg', $export['extension']);
        $this->assertStringContainsString('.jpg', $export['filename']);

        // JPEG 2-byte magic header: \xFF\xD8
        $magic = substr($export['content'], 0, 2);
        $this->assertSame("\xFF\xD8", $magic);
    }

    public function test_export_single_pdf_format(): void
    {
        $export = $this->exportService->exportSingle($this->dynamicQr, 'pdf');

        $this->assertSame('application/pdf', $export['mime']);
        $this->assertSame('pdf', $export['extension']);
        $this->assertStringContainsString('.pdf', $export['filename']);

        // PDF magic header: %PDF-
        $this->assertStringStartsWith('%PDF-', $export['content']);
    }

    public function test_render_raster_with_transparent_background(): void
    {
        $png = $this->exportService->renderRaster('https://qrmaster.local', 'png', [
            'size' => 300,
            'transparent_bg' => true,
            'frame_type' => 'none',
        ]);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        $this->assertGreaterThan(1000, strlen($png));
    }

    public function test_render_raster_with_frame_banner(): void
    {
        $png = $this->exportService->renderRaster('https://qrmaster.local', 'png', [
            'size' => 400,
            'frame_type' => 'scan-me',
            'frame_text' => 'SPECIAL MENU',
            'frame_bg_color' => '#dc2626',
            'frame_color' => '#ffffff',
        ]);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
    }

    public function test_generate_single_pdf_creates_valid_document(): void
    {
        $pdf = $this->exportService->generateSinglePdf($this->staticQr);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(500, strlen($pdf));
    }

    public function test_generate_print_sheet_pdf_single_page(): void
    {
        $pdf = $this->exportService->generatePrintSheet($this->dynamicQr, [
            'paper_size' => 'a4',
            'orientation' => 'portrait',
            'grid' => '2x3',
            'copies' => 6,
            'cut_lines' => true,
            'show_label' => true,
        ]);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    public function test_generate_print_sheet_pdf_multi_page(): void
    {
        // 2x2 grid has 4 per page. 10 copies should span across 3 pages
        $pdf = $this->exportService->generatePrintSheet($this->dynamicQr, [
            'paper_size' => 'letter',
            'orientation' => 'portrait',
            'grid' => '2x2',
            'copies' => 10,
            'cut_lines' => false,
            'show_label' => false,
        ]);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    public function test_guest_cannot_access_export_studio(): void
    {
        $response = $this->get(route('qr.export.show', $this->dynamicQr));

        $response->assertRedirect(route('login'));
    }

    public function test_owner_can_access_export_studio_page(): void
    {
        $response = $this->actingAs($this->owner)->get(route('qr.export.show', $this->dynamicQr));

        $response->assertStatus(200);
        $response->assertSee('Export & Print Center');
        $response->assertSee('Product Landing Dynamic');
        $response->assertSee('EXP-DYN-01');
        $response->assertSee('Multi-QR Print Sheet Studio');
    }

    public function test_owner_can_download_single_png_via_controller(): void
    {
        $response = $this->actingAs($this->owner)->get(route('qr.export.download', [
            'qrCode' => $this->dynamicQr,
            'format' => 'png',
            'size' => 'medium',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $response->getContent());
    }

    public function test_owner_can_download_single_pdf_via_controller(): void
    {
        $response = $this->actingAs($this->owner)->get(route('qr.export.download', [
            'qrCode' => $this->dynamicQr,
            'format' => 'pdf',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_owner_can_download_print_sheet_pdf_via_controller(): void
    {
        $response = $this->actingAs($this->owner)->get(route('qr.export.print-sheet', [
            'qrCode' => $this->dynamicQr,
            'paper_size' => 'a4',
            'grid' => '2x3',
            'copies' => 6,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('print-sheet-EXP-DYN-01.pdf', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_legacy_download_file_endpoint_delegates_to_export_service(): void
    {
        // SVG
        $svgResponse = $this->actingAs($this->owner)->get(route('qr.download.file', [
            'qrCode' => $this->dynamicQr,
            'format' => 'svg',
        ]));
        $svgResponse->assertStatus(200);
        $svgResponse->assertHeader('Content-Type', 'image/svg+xml');

        // PNG
        $pngResponse = $this->actingAs($this->owner)->get(route('qr.download.file', [
            'qrCode' => $this->dynamicQr,
            'format' => 'png',
        ]));
        $pngResponse->assertStatus(200);
        $pngResponse->assertHeader('Content-Type', 'image/png');
    }
}
