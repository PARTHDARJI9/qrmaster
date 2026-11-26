<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService)
    {
    }

    /**
     * Display the in-depth Traffic & Insights page.
     */
    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '7d');
        if (! in_array($period, ['today', '7d', '30d', 'all'], true)) {
            $period = '7d';
        }

        $linkId = $request->query('link_id') ? (int) $request->query('link_id') : null;

        $filters = [
            'period' => $period,
            'link_id' => $linkId,
        ];

        // All active links for dropdown filter
        $availableLinks = Link::orderBy('title')->get(['id', 'title', 'slug']);
        $selectedLink = $linkId ? Link::find($linkId) : null;

        // Analytics data
        $summary = $this->analyticsService->getSummary($filters);
        $timeseries = $this->analyticsService->getTimeSeries($filters);
        $devices = $this->analyticsService->getDeviceBreakdown($filters);
        $browsers = $this->analyticsService->getBrowserBreakdown($filters, 6);
        $os = $this->analyticsService->getOsBreakdown($filters, 6);
        $countries = $this->analyticsService->getCountryBreakdown($filters, 10);
        $referrers = $this->analyticsService->getReferrerBreakdown($filters, 10);

        // UTM breakdowns
        $utmSources = $this->analyticsService->getUtmBreakdown($filters, 'source', 5);
        $utmMediums = $this->analyticsService->getUtmBreakdown($filters, 'medium', 5);
        $utmCampaigns = $this->analyticsService->getUtmBreakdown($filters, 'campaign', 5);

        // Live click stream
        $clicks = $this->analyticsService->getRecentClicks(
            array_merge($filters, ['include_bots' => true]),
            20
        );

        return view('analytics.index', compact(
            'period',
            'linkId',
            'availableLinks',
            'selectedLink',
            'summary',
            'timeseries',
            'devices',
            'browsers',
            'os',
            'countries',
            'referrers',
            'utmSources',
            'utmMediums',
            'utmCampaigns',
            'clicks'
        ));
    }
}
