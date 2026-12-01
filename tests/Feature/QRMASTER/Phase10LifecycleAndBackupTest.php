<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode as QRCodeModel;
use App\Models\QRDesign;
use App\Models\QRRedirectHistory;
use App\Models\User;
use App\Services\QR\QRBackupService;
use App\Services\QR\QRDestinationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Phase10LifecycleAndBackupTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRDestinationManager $destinationManager;
    protected QRBackupService $backupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->destinationManager = app(QRDestinationManager::class);
        $this->backupService = app(QRBackupService::class);
    }

    public function test_destination_manager_records_audit_trail_on_update(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-AUDIT-01',
            'name' => 'Initial Destination QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/v1',
            'status' => 'active',
        ]);

        $this->destinationManager->updateDestination($qr, 'https://qrmaster.local/v2');

        $this->assertSame('https://qrmaster.local/v2', $qr->fresh()->destination_url);

        $this->assertDatabaseHas('qr_redirect_histories', [
            'qr_code_id' => $qr->id,
            'previous_destination' => 'https://qrmaster.local/v1',
            'new_destination' => 'https://qrmaster.local/v2',
        ]);
    }

    public function test_destination_manager_skips_recording_if_destination_unchanged(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-AUDIT-02',
            'name' => 'Same Destination QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/stable',
            'status' => 'active',
        ]);

        $this->destinationManager->updateDestination($qr, 'https://qrmaster.local/stable');

        $this->assertSame(0, QRRedirectHistory::where('qr_code_id', $qr->id)->count());
    }

    public function test_destination_manager_rolls_back_to_previous_state(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-AUDIT-03',
            'name' => 'Rollback QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/original',
            'status' => 'active',
        ]);

        $this->destinationManager->updateDestination($qr, 'https://qrmaster.local/updated');
        $history = QRRedirectHistory::where('qr_code_id', $qr->id)->firstOrFail();

        $this->destinationManager->rollbackDestination($qr, $history->id);

        $this->assertSame('https://qrmaster.local/original', $qr->fresh()->destination_url);
        // A new history entry recording the rollback should now exist
        $this->assertSame(2, QRRedirectHistory::where('qr_code_id', $qr->id)->count());
    }

    public function test_active_dynamic_qr_redirects_cleanly_and_increments_scan(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-REDIR-01',
            'name' => 'Active Redirect',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/welcome',
            'status' => 'active',
            'scan_count' => 0,
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(302);
        $response->assertRedirect('https://qrmaster.local/welcome');
        $this->assertSame(1, $qr->fresh()->scan_count);
    }

    public function test_paused_dynamic_qr_returns_410_paused_view(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-PAUSE-01',
            'name' => 'Paused QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/paused',
            'status' => 'paused',
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(410);
        $response->assertSee('Paused');
    }

    public function test_archived_dynamic_qr_returns_410_archived_view(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-ARCH-01',
            'name' => 'Archived QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/archived',
            'status' => 'archived',
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(410);
        $response->assertSee('Archived');
    }

    public function test_expired_dynamic_qr_returns_410_expired_view(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-EXP-01',
            'name' => 'Expired QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/expired',
            'status' => 'active',
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(410);
        $response->assertSee('Expired');
    }

    public function test_scan_limit_reached_returns_410_limit_reached_view(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-LIMIT-01',
            'name' => 'Scan Limit QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/limited',
            'status' => 'active',
            'scan_limit' => 50,
            'scan_count' => 50,
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(410);
        $response->assertSee('Limit');
    }

    public function test_password_protected_dynamic_qr_prompts_for_password(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-PWD-01',
            'name' => 'Protected QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/secret',
            'status' => 'active',
            'password_hash' => Hash::make('SecretPass123'),
        ]);

        $response = $this->get(route('qr.redirect', $qr->public_id));

        $response->assertStatus(200);
        $response->assertSee('Password Protected');
    }

    public function test_password_verification_rejects_incorrect_password_and_throttles(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-PWD-02',
            'name' => 'Throttled QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/secret',
            'status' => 'active',
            'password_hash' => Hash::make('CorrectSecret'),
        ]);

        RateLimiter::clear('qr_pwd:' . $qr->id . '|127.0.0.1');

        // Wrong password 1
        $response = $this->post(route('qr.redirect.verify', $qr->public_id), [
            'password' => 'WrongPass',
        ]);
        $response->assertSessionHasErrors('password');

        // Exhaust remaining attempts up to 5
        for ($i = 0; $i < 4; $i++) {
            $this->post(route('qr.redirect.verify', $qr->public_id), [
                'password' => 'WrongPass',
            ]);
        }

        // 6th attempt is throttled
        $throttled = $this->post(route('qr.redirect.verify', $qr->public_id), [
            'password' => 'WrongPass',
        ]);
        $throttled->assertSessionHasErrors('password');
        $this->assertStringContainsString('Too many incorrect attempts', session('errors')->first('password'));
    }

    public function test_password_verification_unlocks_session_and_redirects(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-PWD-03',
            'name' => 'Unlock QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/unlocked',
            'status' => 'active',
            'password_hash' => Hash::make('OpenSesame'),
        ]);

        RateLimiter::clear('qr_pwd:' . $qr->id . '|127.0.0.1');

        $response = $this->post(route('qr.redirect.verify', $qr->public_id), [
            'password' => 'OpenSesame',
        ]);

        $response->assertRedirect(route('qr.redirect', $qr->public_id));
        $this->assertTrue(session('qr_verified_' . $qr->id));

        // Subsequent GET to redirect now resolves to destination directly
        $subsequent = $this->get(route('qr.redirect', $qr->public_id));
        $subsequent->assertRedirect('https://qrmaster.local/unlocked');
    }

    public function test_owner_can_update_lifecycle_settings_via_controller(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-UPDATE-01',
            'name' => 'Lifecycle Target',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/target',
            'status' => 'active',
        ]);

        $futureDate = now()->addMonths(3)->format('Y-m-d H:i:s');

        $response = $this->actingAs($this->owner)->put(route('qr.lifecycle.update', $qr), [
            'status' => 'paused',
            'scan_limit' => 250,
            'expires_at' => $futureDate,
            'password' => 'NewSecuredPass123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $qr->refresh();
        $this->assertSame('paused', $qr->status);
        $this->assertSame(250, $qr->scan_limit);
        $this->assertNotNull($qr->expires_at);
        $this->assertTrue($qr->hasPassword());
        $this->assertTrue($qr->verifyPassword('NewSecuredPass123'));
    }

    public function test_owner_can_remove_password_via_lifecycle_controller(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-REMOVE-PWD',
            'name' => 'Remove Pwd QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/target',
            'status' => 'active',
            'password_hash' => Hash::make('OldPassword'),
        ]);

        $this->assertTrue($qr->hasPassword());

        $response = $this->actingAs($this->owner)->put(route('qr.lifecycle.update', $qr), [
            'status' => 'active',
            'remove_password' => true,
        ]);

        $response->assertRedirect();
        $this->assertFalse($qr->fresh()->hasPassword());
    }

    public function test_owner_can_view_redirect_history_json(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-HIST-JSON',
            'name' => 'History QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/start',
            'status' => 'active',
        ]);

        $this->destinationManager->updateDestination($qr, 'https://qrmaster.local/step1');

        $response = $this->actingAs($this->owner)->get(route('qr.history', $qr));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'qr_code' => ['id', 'public_id', 'current_destination'],
            'history' => [
                '*' => ['id', 'previous_destination', 'new_destination', 'changed_at'],
            ],
        ]);
    }

    public function test_owner_can_rollback_via_controller(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'LC-ROLL-CTRL',
            'name' => 'Rollback Controller QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/initial-state',
            'status' => 'active',
        ]);

        $this->destinationManager->updateDestination($qr, 'https://qrmaster.local/changed-state');
        $history = QRRedirectHistory::where('qr_code_id', $qr->id)->firstOrFail();

        $response = $this->actingAs($this->owner)->post(route('qr.rollback', [
            'qrCode' => $qr,
            'historyId' => $history->id,
        ]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('https://qrmaster.local/initial-state', $qr->fresh()->destination_url);
    }

    public function test_backup_service_generates_valid_zip_archive_with_manifest_and_data(): void
    {
        // Seed some QR data and designs
        $qr = QRCodeModel::create([
            'public_id' => 'LC-BACKUP-01',
            'name' => 'Backup Test QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/backup',
            'status' => 'active',
        ]);

        QRDesign::create([
            'qr_code_id' => $qr->id,
            'foreground_color' => '#0f172a',
            'background_color' => '#ffffff',
            'module_shape' => 'square',
            'eye_shape' => 'square',
        ]);

        $archive = $this->backupService->generateBackupArchive();

        $this->assertFileExists($archive['path']);
        $this->assertGreaterThan(500, $archive['size']);
        $this->assertStringEndsWith('.zip', $archive['filename']);

        // Inspect ZIP contents
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($archive['path']));
        $this->assertNotEmpty($zip->getFromName('manifest.json'));
        $this->assertNotEmpty($zip->getFromName('data/qr_codes.json'));
        $this->assertNotEmpty($zip->getFromName('data/designs.json'));
        $zip->close();

        @unlink($archive['path']);
    }

    public function test_backup_service_exports_json_dump(): void
    {
        $json = $this->backupService->exportJsonDump();

        $this->assertJson($json);
        $data = json_decode($json, true);
        $this->assertArrayHasKey('manifest', $data);
        $this->assertArrayHasKey('qr_codes', $data);
        $this->assertArrayHasKey('designs', $data);
        $this->assertArrayHasKey('scans', $data);
    }

    public function test_artisan_qrmaster_backup_command_executes_successfully(): void
    {
        $this->artisan('qrmaster:backup')
            ->expectsOutputToContain('Backup archive created successfully!')
            ->assertExitCode(0);
    }

    public function test_artisan_qrmaster_backup_json_flag(): void
    {
        $this->artisan('qrmaster:backup', ['--json' => true])
            ->expectsOutputToContain('JSON backup exported successfully')
            ->assertExitCode(0);
    }

    public function test_owner_can_download_backup_zip_via_controller(): void
    {
        $response = $this->actingAs($this->owner)->get(route('qr.backup.download'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('qrmaster-backup-', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_backup_restore_preserves_public_id_scan_count_and_scans_via_controller(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'KEEP-MY-QR1',
            'name' => 'Posted Instagram QR',
            'type' => 'url',
            'mode' => 'dynamic',
            'destination_url' => 'https://example.com/instagram-campaign',
            'status' => 'active',
            'scan_count' => 42,
        ]);

        \App\Models\QRScan::create([
            'qr_code_id' => $qr->id,
            'scanned_at' => now()->subHour(),
            'visitor_hash' => hash('sha256', 'v_keep'),
            'ip_hash' => hash('sha256', 'ip_keep'),
            'device_category' => 'mobile',
            'os' => 'Android',
            'browser' => 'Chrome',
            'country_code' => 'IN',
            'region' => 'Gujarat',
            'city' => 'Ahmedabad',
            'is_unique' => true,
        ]);

        $jsonDump = $this->backupService->exportJsonDump();

        // Simulate wipe before restore
        \App\Models\QRScan::query()->delete();
        $qr->forceDelete();

        $this->assertDatabaseMissing('qr_codes', ['public_id' => 'KEEP-MY-QR1']);

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('backup.json', $jsonDump);
        $response = $this->actingAs($this->owner)->post(route('qr.backup.restore'), [
            'backup_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('qr_codes', [
            'public_id' => 'KEEP-MY-QR1',
            'name' => 'Posted Instagram QR',
            'scan_count' => 42,
        ]);

        $this->assertDatabaseHas('qr_scans', [
            'region' => 'Gujarat',
            'city' => 'Ahmedabad',
        ]);

        // Restored /r/{public_id} resolves properly & increments from 42 -> 43
        $this->get('/r/KEEP-MY-QR1')->assertRedirect('https://example.com/instagram-campaign');
        $this->assertEquals(43, QRCodeModel::where('public_id', 'KEEP-MY-QR1')->value('scan_count'));
    }
}
