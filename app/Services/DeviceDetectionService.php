<?php

namespace App\Services;

class DeviceDetectionService
{
    /**
     * Parse User-Agent string to extract device, browser, OS, and bot classification.
     *
     * @return array{
     *     device_type: string,
     *     browser: string,
     *     browser_version: ?string,
     *     operating_system: string,
     *     is_bot: bool
     * }
     */
    public function parse(?string $userAgent): array
    {
        $ua = trim($userAgent ?? '');

        if (empty($ua)) {
            return [
                'device_type' => 'other',
                'browser' => 'Unknown',
                'browser_version' => null,
                'operating_system' => 'Unknown',
                'is_bot' => false,
            ];
        }

        $isBot = $this->isBot($ua);
        $deviceType = $this->detectDeviceType($ua, $isBot);
        $os = $this->detectOperatingSystem($ua);
        $browserInfo = $this->detectBrowser($ua, $isBot);

        return [
            'device_type' => $deviceType,
            'browser' => $browserInfo['browser'],
            'browser_version' => $browserInfo['version'],
            'operating_system' => $os,
            'is_bot' => $isBot,
        ];
    }

    /**
     * Determine if User-Agent matches known bot or crawler signatures.
     */
    public function isBot(string $ua): bool
    {
        $botPatterns = [
            // Search engine crawlers
            'googlebot', 'bingbot', 'yandexbot', 'baiduspider', 'duckduckbot', 'sogou', 'exabot', 'applebot',
            // Social & chat preview bots
            'facebookexternalhit', 'twitterbot', 'linkedinbot', 'slackbot', 'telegrambot',
            'discordbot', 'whatsapp', 'skypeuripreview', 'pinterest',
            // Automated CLI tools & libraries
            'curl', 'wget', 'python-requests', 'aiohttp', 'postmanruntime', 'go-http-client',
            'java\/', 'libwww-perl', 'scrapy', 'axios', 'httpclient',
            // Headless browser automation
            'headlesschrome', 'phantomjs', 'puppeteer', 'selenium',
            // Generic bot patterns
            'bot', 'spider', 'crawl', 'crawler', 'slurp', 'mediapartners-google', 'preview',
        ];

        $lowerUa = strtolower($ua);
        foreach ($botPatterns as $pattern) {
            if (str_contains($lowerUa, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect device form factor: mobile, tablet, desktop, or other.
     */
    public function detectDeviceType(string $ua, bool $isBot = false): string
    {
        if ($isBot) {
            return 'other';
        }

        $lowerUa = strtolower($ua);

        // Tablet signatures
        if (str_contains($lowerUa, 'ipad') ||
            str_contains($lowerUa, 'tablet') ||
            str_contains($lowerUa, 'playbook') ||
            str_contains($lowerUa, 'silk') ||
            (str_contains($lowerUa, 'android') && ! str_contains($lowerUa, 'mobile'))) {
            return 'tablet';
        }

        // Mobile signatures
        if (str_contains($lowerUa, 'mobile') ||
            str_contains($lowerUa, 'iphone') ||
            str_contains($lowerUa, 'ipod') ||
            str_contains($lowerUa, 'blackberry') ||
            str_contains($lowerUa, 'opera mini') ||
            str_contains($lowerUa, 'windows phone')) {
            return 'mobile';
        }

        // Desktop signatures
        if (str_contains($lowerUa, 'windows nt') ||
            str_contains($lowerUa, 'macintosh') ||
            str_contains($lowerUa, 'mac os x') ||
            str_contains($lowerUa, 'linux') ||
            str_contains($lowerUa, 'cros')) {
            return 'desktop';
        }

        return 'other';
    }

    /**
     * Detect operating system family.
     */
    public function detectOperatingSystem(string $ua): string
    {
        $lowerUa = strtolower($ua);

        if (str_contains($lowerUa, 'windows nt')) {
            return 'Windows';
        }
        if (str_contains($lowerUa, 'iphone') || str_contains($lowerUa, 'ipad') || str_contains($lowerUa, 'ipod')) {
            return 'iOS';
        }
        if (str_contains($lowerUa, 'android')) {
            return 'Android';
        }
        if (str_contains($lowerUa, 'macintosh') || str_contains($lowerUa, 'mac os x')) {
            return 'macOS';
        }
        if (str_contains($lowerUa, 'cros')) {
            return 'Chrome OS';
        }
        if (str_contains($lowerUa, 'linux')) {
            return 'Linux';
        }

        return 'Unknown';
    }

    /**
     * Detect browser family and version.
     *
     * @return array{browser: string, version: ?string}
     */
    public function detectBrowser(string $ua, bool $isBot = false): array
    {
        if ($isBot) {
            // Identify specific bot name if possible
            if (preg_match('/(googlebot|bingbot|twitterbot|facebookexternalhit|linkedinbot|slackbot|discordbot|applebot)/i', $ua, $matches)) {
                return ['browser' => ucfirst($matches[1]), 'version' => null];
            }
            return ['browser' => 'Bot / Crawler', 'version' => null];
        }

        // Microsoft Edge (Chromium based)
        if (preg_match('/Edg\/([0-9.]+)/i', $ua, $matches)) {
            return ['browser' => 'Edge', 'version' => $this->majorVersion($matches[1])];
        }

        // Opera
        if (preg_match('/(OPR|Opera)\/([0-9.]+)/i', $ua, $matches)) {
            return ['browser' => 'Opera', 'version' => $this->majorVersion($matches[2])];
        }

        // Google Chrome
        if (preg_match('/Chrome\/([0-9.]+)/i', $ua, $matches) && ! str_contains($ua, 'Chromium')) {
            return ['browser' => 'Chrome', 'version' => $this->majorVersion($matches[1])];
        }

        // Mozilla Firefox
        if (preg_match('/Firefox\/([0-9.]+)/i', $ua, $matches)) {
            return ['browser' => 'Firefox', 'version' => $this->majorVersion($matches[1])];
        }

        // Apple Safari
        if (preg_match('/Version\/([0-9.]+).*Safari/i', $ua, $matches)) {
            return ['browser' => 'Safari', 'version' => $this->majorVersion($matches[1])];
        }

        // Internet Explorer
        if (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident/')) {
            return ['browser' => 'Internet Explorer', 'version' => null];
        }

        return ['browser' => 'Unknown', 'version' => null];
    }

    /**
     * Extract major version number.
     */
    protected function majorVersion(string $version): string
    {
        $parts = explode('.', $version);
        return $parts[0] ?? $version;
    }
}
