<?php

namespace Tests\Unit\Services;

use App\Services\AnalyticsService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AnalyticsServiceTest extends TestCase
{
    protected AnalyticsService $analyticsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyticsService = new AnalyticsService();
    }

    public function test_resolve_date_range_for_7d(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        $range = $this->analyticsService->resolveDateRange(['period' => '7d']);

        $this->assertSame('7d', $range['period']);
        $this->assertSame('2026-11-20 00:00:00', $range['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-26 23:59:59', $range['end']->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_resolve_date_range_for_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 15:30:00'));

        $range = $this->analyticsService->resolveDateRange(['period' => 'today']);

        $this->assertSame('today', $range['period']);
        $this->assertSame('2026-11-26 00:00:00', $range['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-26 23:59:59', $range['end']->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_resolve_date_range_for_30d(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-26 12:00:00'));

        $range = $this->analyticsService->resolveDateRange(['period' => '30d']);

        $this->assertSame('30d', $range['period']);
        $this->assertSame('2026-10-28 00:00:00', $range['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-26 23:59:59', $range['end']->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_resolve_date_range_for_all_time(): void
    {
        $range = $this->analyticsService->resolveDateRange(['period' => 'all']);

        $this->assertSame('all', $range['period']);
        $this->assertNull($range['start']);
        $this->assertInstanceOf(Carbon::class, $range['end']);
    }

    public function test_resolve_date_range_for_custom_dates(): void
    {
        $range = $this->analyticsService->resolveDateRange([
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-15',
        ]);

        $this->assertSame('custom', $range['period']);
        $this->assertSame('2026-11-01 00:00:00', $range['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-15 23:59:59', $range['end']->format('Y-m-d H:i:s'));
    }
}
