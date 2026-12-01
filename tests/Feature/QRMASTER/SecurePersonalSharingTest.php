<?php

namespace Tests\Feature\QRMASTER;

use App\Models\SecureDocument;
use App\Models\SecureDocumentAccess;
use App\Models\SecureQRToken;
use App\Models\SecureViewerSession;
use App\Models\User;
use App\Services\QR\SecureDocumentStorageService;
use App\Services\QR\SecureSharingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class SecurePersonalSharingTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->owner = User::factory()->create(['is_active' => true]);
    }

    public function test_guest_cannot_access_secure_sharing_dashboard_or_owner_routes(): void
    {
        $this->get('/secure-sharing')->assertRedirect('/login');
        $this->post('/secure-sharing/upload')->assertRedirect('/login');
        $this->post('/secure-sharing/import-url')->assertRedirect('/login');
    }

    public function test_secure_file_upload_stores_in_private_disk_and_generates_5_minute_rotating_qr(): void
    {
        $file = UploadedFile::fake()->image('passport-scan.png', 400, 300);

        $response = $this->actingAs($this->owner)->post(route('secure-sharing.upload'), [
            'title' => 'Personal ID Card',
            'document' => $file,
            'token_lifetime_seconds' => 300,
            'access_mode' => 'view_only',
            'viewer_session_lifetime_seconds' => 300,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $doc = SecureDocument::firstOrFail();
        $this->assertSame('Personal ID Card', $doc->title);
        $this->assertSame('local', $doc->storage_disk);
        $this->assertSame('png', $doc->extension);
        $this->assertSame(64, strlen($doc->sha256_checksum));
        Storage::disk('local')->assertExists($doc->storage_path);

        $session = $doc->activeSession;
        $this->assertNotNull($session);
        $this->assertSame(300, $session->token_lifetime_seconds);

        $token = SecureQRToken::where('sharing_session_id', $session->id)->firstOrFail();
        $this->assertNull($token->revoked_at);
        $this->assertEquals(300, (int) $token->issued_at->diffInSeconds($token->expires_at));
        $this->assertSame(64, strlen($token->token_hash));
    }

    public function test_dangerous_upload_extensions_are_strictly_rejected(): void
    {
        $badFile = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');

        $response = $this->actingAs($this->owner)->post(route('secure-sharing.upload'), [
            'title' => 'Malicious Script',
            'document' => $badFile,
        ]);

        $response->assertSessionHasErrors('document');
        $this->assertSame(0, SecureDocument::count());
    }

    public function test_ssrf_protection_blocks_localhost_private_ips_metadata_and_unsafe_redirects(): void
    {
        $storage = new class extends SecureDocumentStorageService {
            public array $fakeDns = [];

            protected function resolveHostIps(string $host): array
            {
                return $this->fakeDns[$host] ?? ['93.184.216.34'];
            }
        };

        $blockedUrls = [
            'http://127.0.0.1/secret.pdf',
            'http://localhost/admin.png',
            'http://169.254.169.254/latest/meta-data/',
            'http://10.0.0.5/internal.pdf',
            'http://192.168.1.1/router.png',
            'http://[::1]/loopback.pdf',
            'file:///etc/passwd',
            'https://user:pass@example.com/doc.pdf',
            'https://example.com:8443/doc.pdf',
        ];

        foreach ($blockedUrls as $url) {
            try {
                $storage->importFromUrl($url, 'SSRF Probe', $this->owner);
                $this->fail("SSRF guard failed to block: {$url}");
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        // Redirect pointing to internal IP must be rejected on hop inspection
        $storage->fakeDns['public.example.com'] = ['93.184.216.34'];
        Http::fake([
            'https://public.example.com/redirect-internal' => Http::response('', 302, [
                'Location' => 'http://169.254.169.254/latest/meta-data/',
            ]),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $storage->importFromUrl('https://public.example.com/redirect-internal', 'Redirect Trap', $this->owner);
    }

    public function test_url_import_safely_fetches_valid_public_pdf_into_private_storage(): void
    {
        $storage = new class extends SecureDocumentStorageService {
            protected function resolveHostIps(string $host): array
            {
                return ['93.184.216.34'];
            }
        };

        $minimalPdf = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";
        Http::fake([
            'https://docs.example.com/statement.pdf' => Http::response($minimalPdf, 200, [
                'Content-Type' => 'application/pdf',
            ]),
        ]);

        $doc = $storage->importFromUrl('https://docs.example.com/statement.pdf', 'Bank Statement', $this->owner);

        $this->assertSame('url', $doc->source_type);
        $this->assertSame('application/pdf', $doc->mime_type);
        $this->assertSame('pdf', $doc->extension);
        $this->assertSame(hash('sha256', 'https://docs.example.com/statement.pdf'), $doc->source_url_hash);
        Storage::disk('local')->assertExists($doc->storage_path);
    }

    public function test_token_uniqueness_hashing_automatic_rotation_and_previous_token_invalidation(): void
    {
        $file = UploadedFile::fake()->image('confidential.png', 200, 200);
        $doc = app(SecureDocumentStorageService::class)->storeUpload($file, 'Confidential Note', $this->owner);
        $sharingService = app(SecureSharingService::class);

        $init = $sharingService->createSessionAndInitialQr($doc, ['token_lifetime_seconds' => 300]);
        $session = $init['session'];
        $url1 = $init['qr_data']['share_url'];
        $token1 = basename(parse_url($url1, PHP_URL_PATH));

        // Verify token1 is valid now and DB stores ONLY SHA-256 hash
        $this->assertDatabaseMissing('secure_qr_tokens', ['token_hash' => $token1]);
        $this->assertDatabaseHas('secure_qr_tokens', ['token_hash' => hash('sha256', $token1)]);

        // Concurrent/non-forced call within 5 minutes keeps the exact same active token (no duplicate active tokens)
        $nonForced = $sharingService->rotateToken($session, false);
        $this->assertSame($url1, $nonForced['share_url']);
        $this->assertSame(1, SecureQRToken::where('sharing_session_id', $session->id)->whereNull('revoked_at')->count());

        // Fast-forward server clock 5 minutes + 1 second -> old token must fail and auto-rotation creates unique new token
        $this->travel(301)->seconds();

        $expiredResp = $this->get("/secure-share/{$token1}");
        $expiredResp->assertStatus(410);
        $expiredResp->assertSee('This QR Code has expired. Please scan the latest QR Code.');

        $rotated = $sharingService->getOwnerQrStatus($session);
        $url2 = $rotated['share_url'];
        $token2 = basename(parse_url($url2, PHP_URL_PATH));
        $this->assertNotSame($token1, $token2);
        $this->assertSame(1, SecureQRToken::where('sharing_session_id', $session->id)->whereNull('revoked_at')->count());

        // Old token remains permanently dead while new token authorizes protected viewer
        $this->get("/secure-share/{$token1}")->assertStatus(410);

        $scan2 = $this->get("/secure-share/{$token2}");
        $scan2->assertRedirect();
        $viewerRedirectUrl = $scan2->headers->get('Location');
        $viewerSecret = $scan2->getCookie(SecureSharingService::VIEWER_COOKIE_NAME)->getValue();

        $viewerPage = $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $viewerSecret)
            ->get($viewerRedirectUrl);
        $viewerPage->assertStatus(200);
        $viewerPage->assertSee('Confidential Note');
        $viewerPage->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_view_only_enforcement_private_stream_headers_and_viewer_session_expiry(): void
    {
        $file = UploadedFile::fake()->image('id-card.jpg', 300, 200);
        $doc = app(SecureDocumentStorageService::class)->storeUpload($file, 'ID Proof', $this->owner);
        $sharingService = app(SecureSharingService::class);

        $init = $sharingService->createSessionAndInitialQr($doc, [
            'token_lifetime_seconds' => 900,
            'viewer_session_lifetime_seconds' => 60, // 1 minute viewer session
            'access_mode' => 'view_only',
        ]);

        $token = basename(parse_url($init['qr_data']['share_url'], PHP_URL_PATH));
        $scanResp = $this->get("/secure-share/{$token}");
        $viewerUrl = $scanResp->headers->get('Location');
        $viewerUuid = basename(parse_url($viewerUrl, PHP_URL_PATH));

        // Direct viewer URL access WITHOUT cookie fails cleanly (unauthorized)
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, 'invalid-cookie')
            ->get($viewerUrl)
            ->assertStatus(403);

        // Re-scan with valid session cookie from fresh browser context
        $this->flushSession();
        $doc2 = app(SecureDocumentStorageService::class)->storeUpload(UploadedFile::fake()->image('id-card2.jpg', 300, 200), 'ID Proof 2', $this->owner);
        $init2 = $sharingService->createSessionAndInitialQr($doc2, [
            'token_lifetime_seconds' => 900,
            'viewer_session_lifetime_seconds' => 60,
            'access_mode' => 'view_only',
        ]);
        $token2 = basename(parse_url($init2['qr_data']['share_url'], PHP_URL_PATH));
        $scanResp2 = $this->get("/secure-share/{$token2}");
        $viewerUrl2 = $scanResp2->headers->get('Location');
        $viewerUuid2 = basename(parse_url($viewerUrl2, PHP_URL_PATH));
        $cookieVal2 = $scanResp2->getCookie(SecureSharingService::VIEWER_COOKIE_NAME)->getValue();

        // Authorized inline stream works with strict no-store private headers
        $streamOk = $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal2)
            ->get("/secure-share/view/{$viewerUuid2}/stream");
        $streamOk->assertStatus(200);
        $streamOk->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $streamOk->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline', (string) $streamOk->headers->get('Content-Disposition'));

        // Explicit download attempt in view_only mode is blocked with 403
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal2)
            ->get("/secure-share/view/{$viewerUuid2}/stream?download=1")
            ->assertStatus(403);

        // Expire viewer session independently (61s) even though QR token lasts 900s!
        $this->travel(61)->seconds();
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal2)
            ->get($viewerUrl2)
            ->assertStatus(403)
            ->assertSee('Your viewing session has expired');
    }

    public function test_revoking_access_invalidates_both_qr_tokens_and_active_viewer_sessions(): void
    {
        $file = UploadedFile::fake()->image('contract.png', 200, 200);
        $doc = app(SecureDocumentStorageService::class)->storeUpload($file, 'Signed Contract', $this->owner);
        $sharingService = app(SecureSharingService::class);

        $init = $sharingService->createSessionAndInitialQr($doc, ['token_lifetime_seconds' => 600]);
        $token = basename(parse_url($init['qr_data']['share_url'], PHP_URL_PATH));

        $scanResp = $this->get("/secure-share/{$token}");
        $viewerUrl = $scanResp->headers->get('Location');
        $cookieVal = $scanResp->getCookie(SecureSharingService::VIEWER_COOKIE_NAME)->getValue();

        // Active before revoke
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->get($viewerUrl)
            ->assertStatus(200);

        // Owner revokes immediately
        $this->actingAs($this->owner)
            ->post(route('secure-sharing.revoke', $doc))
            ->assertRedirect();

        // Both QR scan and active viewer session are immediately dead
        $this->get("/secure-share/{$token}")->assertStatus(410);
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->get($viewerUrl)
            ->assertStatus(403);
    }

    public function test_max_scans_limit_and_password_protection_work_together(): void
    {
        $file = UploadedFile::fake()->image('secret.png', 200, 200);
        $doc = app(SecureDocumentStorageService::class)->storeUpload($file, 'PIN Locked Doc', $this->owner);
        $sharingService = app(SecureSharingService::class);

        $init = $sharingService->createSessionAndInitialQr($doc, [
            'max_scans' => 1,
            'password' => 'MySecret99',
        ]);
        $token = basename(parse_url($init['qr_data']['share_url'], PHP_URL_PATH));

        // 1st scan succeeds and issues password-locked viewer session
        $scan1 = $this->get("/secure-share/{$token}");
        $scan1->assertRedirect();
        $viewerUrl = $scan1->headers->get('Location');
        $viewerUuid = basename(parse_url($viewerUrl, PHP_URL_PATH));
        $cookieVal = $scan1->getCookie(SecureSharingService::VIEWER_COOKIE_NAME)->getValue();

        // 2nd scan hits scan limit 429
        $this->get("/secure-share/{$token}")->assertStatus(429);

        // Stream blocked before password unlock
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->get("/secure-share/view/{$viewerUuid}/stream")
            ->assertStatus(403);

        // Wrong password fails
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->post("/secure-share/view/{$viewerUuid}/unlock", ['password' => 'WrongPass'])
            ->assertSessionHasErrors('password');

        // Correct password unlocks viewer and stream
        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->post("/secure-share/view/{$viewerUuid}/unlock", ['password' => 'MySecret99'])
            ->assertRedirect($viewerUrl);

        $this->withCookie(SecureSharingService::VIEWER_COOKIE_NAME, $cookieVal)
            ->get("/secure-share/view/{$viewerUuid}/stream")
            ->assertStatus(200);

        // Access analytics recorded valid/expired/password events
        $this->assertGreaterThanOrEqual(2, SecureDocumentAccess::where('secure_document_id', $doc->id)->count());
    }

    public function test_pause_resume_replace_delete_and_reopen_after_expiry_work_securely(): void
    {
        $file = UploadedFile::fake()->image('initial.png', 200, 200);
        $doc = app(SecureDocumentStorageService::class)->storeUpload($file, 'Tax Filing', $this->owner);
        $sharingService = app(SecureSharingService::class);

        $init = $sharingService->createSessionAndInitialQr($doc, ['token_lifetime_seconds' => 300]);
        $token1 = basename(parse_url($init['qr_data']['share_url'], PHP_URL_PATH));

        // Pause blocks scanning & revokes token1
        $this->actingAs($this->owner)->post(route('secure-sharing.pause', $doc))->assertRedirect();
        $this->get("/secure-share/{$token1}")->assertStatus(410);

        // Resume generates a fresh working token
        $this->actingAs($this->owner)->post(route('secure-sharing.resume', $doc))->assertRedirect();
        $resumedStatus = $sharingService->getOwnerQrStatus($doc->activeSession->fresh());
        $token2 = basename(parse_url($resumedStatus['share_url'], PHP_URL_PATH));
        $this->assertNotSame($token1, $token2);

        // Simulate owner closing dashboard and returning after 6 minutes (> 300s): expired token stays permanently invalid
        $this->travel(360)->seconds();
        $this->get("/secure-share/{$token2}")->assertStatus(410);

        // Re-opening owner dashboard shows card QR previews, analytics, and rotates automatically without reviving token2
        $dash = $this->actingAs($this->owner)->get(route('secure-sharing.index', ['doc' => $doc->public_uuid]));
        $dash->assertStatus(200);
        $dash->assertSee('Tax Filing');
        $dash->assertSee('Valid Scans:');
        $dash->assertSee('Expired Attempts:');
        $this->get("/secure-share/{$token2}")->assertStatus(410);

        // Replace document file stores new private binary and removes old path
        $oldPath = $doc->fresh()->storage_path;
        $newFile = UploadedFile::fake()->image('updated-tax.jpg', 300, 300);
        $this->actingAs($this->owner)
            ->post(route('secure-sharing.replace', $doc), ['replacement_file' => $newFile])
            ->assertRedirect();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($doc->fresh()->storage_path);

        // Delete removes private file cleanly
        $currentPath = $doc->fresh()->storage_path;
        $this->actingAs($this->owner)->delete(route('secure-sharing.destroy', $doc))->assertRedirect();
        Storage::disk('local')->assertMissing($currentPath);
        $this->assertSoftDeleted('secure_documents', ['id' => $doc->id]);
    }
}
