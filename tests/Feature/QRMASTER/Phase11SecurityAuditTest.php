<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode as QRCodeModel;
use App\Models\QRDesign;
use App\Models\QRScan;
use App\Models\User;
use App\Services\QR\QRDestinationManager;
use App\Services\QR\QRFileStorageService;
use App\Services\QR\QRGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile as SymfonyUploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Tests\TestCase;

class Phase11SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRDestinationManager $destinationManager;
    protected QRGeneratorService $generatorService;
    protected QRFileStorageService $fileStorageService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->destinationManager = app(QRDestinationManager::class);
        $this->generatorService = app(QRGeneratorService::class);
        $this->fileStorageService = app(QRFileStorageService::class);
    }

    public function test_public_registration_is_strictly_disabled(): void
    {
        $getResponse = $this->get('/register');
        $this->assertTrue(in_array($getResponse->getStatusCode(), [404, 405], true));

        $postResponse = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@evil.com',
            'password' => 'Password123!',
        ]);
        $this->assertTrue(in_array($postResponse->getStatusCode(), [404, 405], true));
    }

    public function test_all_studio_routes_redirect_unauthenticated_guests_to_login(): void
    {
        $protectedRoutes = [
            route('dashboard'),
            route('qr.library'),
            route('qr.create'),
            route('qr.bulk.index'),
            route('qr.analytics.index'),
            route('qr.backup.download'),
        ];

        foreach ($protectedRoutes as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_open_redirect_prevention_rejects_unsafe_schemes(): void
    {
        $unsafeUrls = [
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'file:///etc/passwd',
            'file:///C:/Windows/win.ini',
            'vbscript:msgbox("hacked")',
            'php://filter/read=convert.base64-encode/resource=index.php',
            'phar://archive.phar',
        ];

        foreach ($unsafeUrls as $badUrl) {
            $this->expectException(InvalidArgumentException::class);
            $this->destinationManager->validateDestinationUrl($badUrl);
        }
    }

    public function test_open_redirect_prevention_rejects_protocol_relative_and_malformed_urls(): void
    {
        $malformedUrls = [
            '//evil.com/phishing',
            'http://',
            'not-a-valid-url',
            'http:///missing-host',
        ];

        foreach ($malformedUrls as $badUrl) {
            try {
                $this->destinationManager->validateDestinationUrl($badUrl);
                $this->fail("Failed to reject malformed destination: {$badUrl}");
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_svg_rendering_escapes_xss_in_frame_text(): void
    {
        $xssText = '<script>alert("XSS")</script>';

        $svg = $this->generatorService->applyFrameToSvg(
            '<svg><rect width="100" height="100"/></svg>',
            [
                'frame_type' => 'scan_me',
                'frame_text' => $xssText,
            ],
            300
        );

        // Raw unescaped script tag must NOT exist in the SVG
        $this->assertStringNotContainsString('<script>', $svg);
        $this->assertStringNotContainsString('</script>', $svg);
        // It must be safely escaped as XML entities
        $this->assertStringContainsString('&lt;script&gt;', $svg);
    }

    public function test_svg_rendering_sanitizes_colors_and_fonts(): void
    {
        $svg = $this->generatorService->applyFrameToSvg(
            '<svg><rect width="100" height="100"/></svg>',
            [
                'frame_type' => 'scan_me',
                'frame_color' => 'blue" onload="alert(1)"',
                'frame_bg_color' => '#123456" onclick="hack()',
                'frame_font' => 'Arial"; system("calc"); //',
            ],
            300
        );

        $this->assertStringNotContainsString('onload', $svg);
        $this->assertStringNotContainsString('onclick', $svg);
        $this->assertStringNotContainsString('system(', $svg);
    }

    public function test_file_upload_rejects_executable_extensions(): void
    {
        $dangerousExtensions = ['php', 'phar', 'exe', 'sh', 'bat', 'vbs', 'ps1', 'cgi', 'html', 'js'];

        foreach ($dangerousExtensions as $ext) {
            $fakeFile = SymfonyUploadedFile::fake()->create("malicious.{$ext}", 50, 'application/octet-stream');

            try {
                $this->fileStorageService->storeFile($fakeFile, null);
                $this->fail("Failed to block dangerous executable extension: {$ext}");
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_raw_visitor_ip_is_never_stored_in_qr_scans(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'SEC-IP-01',
            'name' => 'IP Privacy QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/safe',
            'status' => 'active',
        ]);

        $rawClientIp = '198.51.100.45';

        $this->withServerVariables(['REMOTE_ADDR' => $rawClientIp])
            ->get(route('qr.redirect', $qr->public_id));

        $scan = QRScan::where('qr_code_id', $qr->id)->firstOrFail();

        // Must never store the raw IP string
        $this->assertNotSame($rawClientIp, $scan->ip_hash);
        $this->assertNotSame($rawClientIp, $scan->visitor_hash);

        // Hashed representations must be 64-character SHA-256 strings
        $this->assertSame(64, strlen($scan->ip_hash));
        $this->assertSame(64, strlen($scan->visitor_hash));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $scan->ip_hash);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $scan->visitor_hash);
    }

    public function test_password_throttling_protects_locked_qr_codes(): void
    {
        $qr = QRCodeModel::create([
            'public_id' => 'SEC-PWD-01',
            'name' => 'Password Rate Limiting QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/safe-target',
            'status' => 'active',
            'password_hash' => Hash::make('SuperSecret2026'),
        ]);

        RateLimiter::clear('qr_pwd:' . $qr->id . '|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $res = $this->post(route('qr.redirect.verify', $qr->public_id), ['password' => 'Wrong']);
            $res->assertSessionHasErrors('password');
        }

        $throttled = $this->post(route('qr.redirect.verify', $qr->public_id), ['password' => 'Wrong']);
        $throttled->assertSessionHasErrors('password');
        $this->assertStringContainsString('Too many incorrect attempts', session('errors')->first('password'));
    }
}
