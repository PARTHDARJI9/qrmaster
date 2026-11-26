<?php

namespace Tests\Unit\Services;

use App\Services\DeviceDetectionService;
use Tests\TestCase;

class DeviceDetectionServiceTest extends TestCase
{
    protected DeviceDetectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DeviceDetectionService();
    }

    public function test_detects_desktop_windows_edge(): void
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0';
        $result = $this->service->parse($ua);

        $this->assertSame('desktop', $result['device_type']);
        $this->assertSame('Edge', $result['browser']);
        $this->assertSame('120', $result['browser_version']);
        $this->assertSame('Windows', $result['operating_system']);
        $this->assertFalse($result['is_bot']);
    }

    public function test_detects_tablet_ipad(): void
    {
        $ua = 'Mozilla/5.0 (iPad; CPU OS 16_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.5 Mobile/15E148 Safari/604.1';
        $result = $this->service->parse($ua);

        $this->assertSame('tablet', $result['device_type']);
        $this->assertSame('Safari', $result['browser']);
        $this->assertSame('iOS', $result['operating_system']);
        $this->assertFalse($result['is_bot']);
    }

    public function test_detects_android_mobile_firefox(): void
    {
        $ua = 'Mozilla/5.0 (Android 14; Mobile; rv:122.0) Gecko/122.0 Firefox/122.0';
        $result = $this->service->parse($ua);

        $this->assertSame('mobile', $result['device_type']);
        $this->assertSame('Firefox', $result['browser']);
        $this->assertSame('122', $result['browser_version']);
        $this->assertSame('Android', $result['operating_system']);
        $this->assertFalse($result['is_bot']);
    }

    public function test_detects_bots_and_crawlers(): void
    {
        $bots = [
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Twitterbot/1.0',
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'curl/8.4.0',
            'python-requests/2.31.0',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
        ];

        foreach ($bots as $botUa) {
            $this->assertTrue($this->service->isBot($botUa), "Failed asserting bot for UA: {$botUa}");
            $parsed = $this->service->parse($botUa);
            $this->assertTrue($parsed['is_bot']);
        }
    }
}
