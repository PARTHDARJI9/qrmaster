<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\QRCode as QRCodeModel;
use App\Models\QRScan;
use App\Services\AnalyticsService;
use App\Services\QR\QRAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // 7. QRMASTER Core Metrics
        $totalQrCodes = QRCodeModel::count();
        $activeQrCodes = QRCodeModel::where('status', 'active')->count();
        $staticQrCodes = QRCodeModel::where('mode', 'static')->count();
        $dynamicQrCodes = QRCodeModel::where('mode', 'dynamic')->count();
        $totalScans = (int) QRCodeModel::sum('scan_count');
        $scansToday = QRScan::whereDate('scanned_at', today())->count();
        $scansThisWeek = QRScan::where('scanned_at', '>=', now()->startOfWeek())->count();
        $mostScannedQr = QRCodeModel::orderByDesc('scan_count')->first();
        $recentQrCodes = QRCodeModel::latest()->take(6)->get();
        $popularQrCodes = QRCodeModel::orderByDesc('scan_count')->take(5)->get();
        $recentScans = QRScan::with('qrCode')->orderByDesc('scanned_at')->take(8)->get();
        $uniqueScannersTotal = (int) QRScan::distinct('visitor_hash')->count('visitor_hash');

        $featuredQr = $mostScannedQr ?? $recentQrCodes->first();
        $featuredQrThumbnail = null;
        if ($featuredQr) {
            try {
                $featuredQrThumbnail = app(\App\Services\QR\QRGeneratorService::class)->generateDataUriForModel($featuredQr, ['size' => 110]);
            } catch (\Throwable) {
                $featuredQrThumbnail = null;
            }
        }

        $qrTypeDistribution = QRCodeModel::select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->pluck('count', 'type')
            ->toArray();

        $qrAnalyticsService = app(QRAnalyticsService::class);
        $qrScanTimeSeries = $qrAnalyticsService->getTimeSeries($filters);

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
            'recentClicks',
            'totalQrCodes',
            'activeQrCodes',
            'staticQrCodes',
            'dynamicQrCodes',
            'totalScans',
            'scansToday',
            'scansThisWeek',
            'mostScannedQr',
            'featuredQrThumbnail',
            'recentQrCodes',
            'popularQrCodes',
            'recentScans',
            'uniqueScannersTotal',
            'qrTypeDistribution',
            'qrScanTimeSeries'
        ));
    }
}
