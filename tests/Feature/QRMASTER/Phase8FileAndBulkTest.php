<?php

namespace Tests\Feature\QRMASTER;

use App\Livewire\Qr\BulkQrGenerator;
use App\Models\QRCode;
use App\Models\UploadedFile;
use App\Models\User;
use App\Services\QR\QRBulkGeneratorService;
use App\Services\QR\QRFileStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile as SymfonyUploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class Phase8FileAndBulkTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRFileStorageService $fileService;
    protected QRBulkGeneratorService $bulkService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->fileService = app(QRFileStorageService::class);
        $this->bulkService = app(QRBulkGeneratorService::class);
    }

    public function test_storage_service_stores_valid_pdf_file(): void
    {
        Storage::fake('public');

        $fakePdf = SymfonyUploadedFile::fake()->create('contract.pdf', 500, 'application/pdf');
        $uploaded = $this->fileService->storeFile($fakePdf, null, 'public');

        $this->assertNotNull($uploaded->uuid);
        $this->assertEquals('contract.pdf', $uploaded->original_name);
        $this->assertEquals('application/pdf', $uploaded->mime_type);
        $this->assertEquals(0, $uploaded->download_count);

        Storage::disk('public')->assertExists($uploaded->storage_path);
    }

    public function test_storage_service_rejects_dangerous_executable_files(): void
    {
        Storage::fake('public');

        $this->expectException(InvalidArgumentException::class);

        $malicious = SymfonyUploadedFile::fake()->create('exploit.php', 10, 'text/x-php');
        $this->fileService->storeFile($malicious, null, 'public');
    }

    public function test_guest_can_access_controlled_file_delivery_inline(): void
    {
        Storage::fake('public');

        $fakePdf = SymfonyUploadedFile::fake()->create('presentation.pdf', 200, 'application/pdf');
        $uploaded = $this->fileService->storeFile($fakePdf, null, 'public');

        $response = $this->get(route('qr.file.serve', $uploaded->uuid));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="presentation.pdf"');

        $this->assertEquals(1, $uploaded->fresh()->download_count);
    }

    public function test_file_delivery_force_download(): void
    {
        Storage::fake('public');

        $fakePng = SymfonyUploadedFile::fake()->create('photo.png', 400, 'image/png');
        $uploaded = $this->fileService->storeFile($fakePng, null, 'public');

        $response = $this->get(route('qr.file.download', $uploaded->uuid));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('Content-Disposition', 'attachment; filename="photo.png"');

        $this->assertEquals(1, $uploaded->fresh()->download_count);
    }

    public function test_non_existent_file_uuid_returns_404(): void
    {
        $this->get('/f/00000000-0000-0000-0000-000000000000')->assertStatus(404);
    }

    public function test_bulk_service_parses_comma_separated_text_input(): void
    {
        $raw = "Google, https://google.com\n"
             . "GitHub, https://github.com\n"
             . "Bad Line, invalid-not-a-url\n"
             . "Simple Line URL, https://qrmaster.local";

        $parsed = $this->bulkService->parseInput($raw, 'dynamic');

        $this->assertCount(4, $parsed);
        $this->assertTrue($parsed[0]['is_valid']);
        $this->assertEquals('Google', $parsed[0]['name']);
        $this->assertEquals('https://google.com', $parsed[0]['payload']);

        $this->assertFalse($parsed[2]['is_valid']);
        $this->assertEquals('Invalid destination URL format.', $parsed[2]['error']);
    }

    public function test_bulk_service_parses_csv_header_format(): void
    {
        $csv = "name,payload,type,mode\n"
             . "Store Surat,https://surat.store.local,url,dynamic\n"
             . "Store Mumbai,https://mumbai.store.local,url,static";

        $parsed = $this->bulkService->parseInput($csv);

        $this->assertCount(2, $parsed);
        $this->assertEquals('Store Surat', $parsed[0]['name']);
        $this->assertEquals('dynamic', $parsed[0]['mode']);
        $this->assertEquals('Store Mumbai', $parsed[1]['name']);
        $this->assertEquals('static', $parsed[1]['mode']);
    }

    public function test_bulk_service_generates_batch_of_qr_codes(): void
    {
        Storage::fake('public');

        $items = [
            ['name' => 'Batch Item 1', 'payload' => 'https://example.com/1', 'type' => 'url', 'mode' => 'dynamic'],
            ['name' => 'Batch Item 2', 'payload' => 'https://example.com/2', 'type' => 'url', 'mode' => 'static'],
        ];

        $design = [
            'foreground_color' => '#4f46e5',
            'background_color' => '#ffffff',
            'module_shape' => 'round',
            'eye_shape' => 'circle',
        ];

        $result = $this->bulkService->generateBatch($items, $design);

        $this->assertEquals(2, $result['count']);
        $this->assertCount(2, $result['created']);

        $qr1 = QRCode::where('name', 'Batch Item 1')->first();
        $this->assertNotNull($qr1);
        $this->assertEquals('dynamic', $qr1->mode);
        $this->assertEquals('https://example.com/1', $qr1->destination_url);
        $this->assertEquals('#4f46e5', $qr1->design->foreground_color);

        $qr2 = QRCode::where('name', 'Batch Item 2')->first();
        $this->assertNotNull($qr2);
        $this->assertEquals('static', $qr2->mode);
        $this->assertEquals('https://example.com/2', $qr2->content_payload);
    }

    public function test_bulk_service_generates_zip_archive_with_manifest(): void
    {
        $qr1 = QRCode::factory()->create(['name' => 'Promo VIP 1', 'mode' => 'dynamic', 'destination_url' => 'https://vip1.app']);
        $qr2 = QRCode::factory()->create(['name' => 'Promo VIP 2', 'mode' => 'static', 'content_payload' => 'https://vip2.app']);

        $zipPath = $this->bulkService->createZipArchive([$qr1, $qr2]);

        $this->assertFileExists($zipPath);

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath);
        $this->assertTrue($opened);

        $this->assertNotFalse($zip->locateName('manifest.csv'));
        $manifestContent = $zip->getFromName('manifest.csv');
        $this->assertStringContainsString('Promo VIP 1', $manifestContent);
        $this->assertStringContainsString('Promo VIP 2', $manifestContent);

        $zip->close();
        @unlink($zipPath);
    }

    public function test_guest_cannot_access_bulk_qr_studio(): void
    {
        $this->get('/qr/bulk')->assertRedirect('/login');
    }

    public function test_owner_can_access_bulk_qr_studio(): void
    {
        $response = $this->actingAs($this->owner)->get('/qr/bulk');

        $response->assertStatus(200);
        $response->assertSee('Bulk QR Code Studio');
        $response->assertSee('Batch Engine');
        $response->assertSee('Paste Text');
        $response->assertSee('Upload CSV');
    }

    public function test_bulk_studio_parses_and_generates_batch(): void
    {
        Livewire::actingAs($this->owner)
            ->test(BulkQrGenerator::class)
            ->call('loadSampleData')
            ->call('parse')
            ->assertSet('isParsed', true)
            ->assertSet('validCount', 5)
            ->call('generate')
            ->assertSet('isCompleted', true)
            ->assertSet('generatedCount', 5);

        $this->assertDatabaseHas('qr_codes', ['name' => 'VIP Ticket #101']);
        $this->assertDatabaseHas('qr_codes', ['name' => 'VIP Ticket #105']);
    }

    public function test_bulk_studio_download_zip_endpoint(): void
    {
        $dummyZip = 'test_batch_' . uniqid() . '.zip';
        Storage::disk('local')->put('temp_zips/' . $dummyZip, 'PK dummy zip content');

        $response = $this->actingAs($this->owner)->get(route('qr.bulk.download-zip', ['filename' => $dummyZip]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/zip');

        Storage::disk('local')->delete('temp_zips/' . $dummyZip);
    }
}
