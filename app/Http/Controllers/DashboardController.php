<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService)
    {
    }

    /**
     * Display the administrator dashboard.
     */
    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '7d');
        if (! in_array($period, ['today', '7d', '30d', 'all'], true)) {
            $period = '7d';
        }

        $filters = ['period' => $period];

        // 1. Link high-level counts
        $totalLinks = Link::count();
        $activeLinks = Link::active()->count();
        $expiredLinks = Link::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->count();

        // 2. Summary KPIs for the chosen period
        $summary = $this->analyticsService->getSummary($filters);

        // 3. Timeseries for Chart.js
        $timeseries = $this->analyticsService->getTimeSeries($filters);

        // 4. Breakdowns
        $devices = $this->analyticsService->getDeviceBreakdown($filters);
        $topCountries = $this->analyticsService->getCountryBreakdown($filters, 5);
        $topReferrers = $this->analyticsService->getReferrerBreakdown($filters, 5);

        // 5. Top links in this period
        $topLinks = $this->analyticsService->getTopLinks($filters, 5);

        // 6. Recent click activity
        $recentClicks = $this->analyticsService->getRecentClicks(
            array_merge($filters, ['include_bots' => true]),
            10
        );

        return view('dashboard.index', compact(
            'period',
            'totalLinks',
            'activeLinks',
            'expiredLinks',
            'summary',
            'timeseries',
            'devices',
            'topCountries',
            'topReferrers',
            'topLinks',
            'recentClicks'
        ));
    }
}
