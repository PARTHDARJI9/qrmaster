<?php

namespace Tests\Unit\Services;

use App\Models\Link;
use App\Models\User;
use App\Services\QRCodeService;
use Tests\TestCase;

class QRCodeServiceTest extends TestCase
{
    protected QRCodeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new QRCodeService();
    }

    public function test_generate_svg_returns_valid_xml(): void
    {
        $svg = $this->service->generateSvg('https://example.com/test-slug', 200);

        $this->assertIsString($svg);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringContainsString('width="200"', $svg);
    }

    public function test_build_url_with_utm_parameters(): void
    {
        $base = 'https://linkscope.local/xyz';
        $utm = [
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'spring_promo',
            'utm_term' => null, // Empty should be filtered out
        ];

        $result = $this->service->buildUrlWithUtm($base, $utm);

        $this->assertSame('https://linkscope.local/xyz?utm_source=newsletter&utm_medium=email&utm_campaign=spring_promo', $result);
    }

    public function test_build_url_with_existing_query_string(): void
    {
        $base = 'https://linkscope.local/xyz?ref=old';
        $utm = ['utm_source' => 'twitter'];

        $result = $this->service->buildUrlWithUtm($base, $utm);

        $this->assertSame('https://linkscope.local/xyz?ref=old&utm_source=twitter', $result);
    }
}
