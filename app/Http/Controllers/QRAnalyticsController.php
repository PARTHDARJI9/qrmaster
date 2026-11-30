<?php

namespace App\Http\Controllers;

use App\Models\QRCode;
use App\Services\QR\QRAnalyticsService;
use App\Services\QR\QRGeneratorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QRAnalyticsController extends Controller
{
    public function __construct(
        protected QRAnalyticsService $analyticsService,
        protected QRGeneratorService $generatorService
    ) {
    }

    /**
     * Display the overall QR Code Analytics Dashboard.
     */
    public function index(Request $request): View
    {
        $period = $request->query('period', '7d');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $filters = array_filter([
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $resolvedRange = $this->analyticsService->resolveDateRange($filters);
        $summary = $this->analyticsService->getSummary($filters);
        $timeSeries = $this->analyticsService->getTimeSeries($filters);
        $hourly = $this->analyticsService->getHourlyDistribution($filters);
        $deviceBreakdown = $this->analyticsService->getDeviceBreakdown($filters);
        $browserBreakdown = $this->analyticsService->getBrowserBreakdown($filters, 6);
        $osBreakdown = $this->analyticsService->getOsBreakdown($filters, 6);
        $countryBreakdown = $this->analyticsService->getCountryBreakdown($filters, 6);
        $referrerBreakdown = $this->analyticsService->getReferrerBreakdown($filters, 6);
        $topQRCodes = $this->analyticsService->getTopQRCodes($filters, 8);
        $recentScans = $this->analyticsService->getRecentScans($filters, 10);

        return view('qr.analytics.index', compact(
            'period',
            'startDate',
            'endDate',
            'resolvedRange',
            'summary',
            'timeSeries',
            'hourly',
            'deviceBreakdown',
            'browserBreakdown',
            'osBreakdown',
            'countryBreakdown',
            'referrerBreakdown',
            'topQRCodes',
            'recentScans'
        ));
    }

    /**
     * Display detailed analytics drilldown for a specific QR code.
     */
    public function show(Request $request, QRCode $qrCode): View
    {
        $period = $request->query('period', '7d');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $filters = array_filter([
            'qr_code_id' => $qrCode->id,
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $resolvedRange = $this->analyticsService->resolveDateRange($filters);
        $summary = $this->analyticsService->getSummary($filters);
        $timeSeries = $this->analyticsService->getTimeSeries($filters);
        $hourly = $this->analyticsService->getHourlyDistribution($filters);
        $deviceBreakdown = $this->analyticsService->getDeviceBreakdown($filters);
        $browserBreakdown = $this->analyticsService->getBrowserBreakdown($filters, 6);
        $osBreakdown = $this->analyticsService->getOsBreakdown($filters, 6);
        $countryBreakdown = $this->analyticsService->getCountryBreakdown($filters, 6);
        $referrerBreakdown = $this->analyticsService->getReferrerBreakdown($filters, 6);
        $recentScans = $this->analyticsService->getRecentScans($filters, 20);

        $qrThumbnail = null;
        try {
            $qrThumbnail = $this->generatorService->generateDataUriForModel($qrCode, ['size' => 160]);
        } catch (\Throwable) {
            $qrThumbnail = null;
        }

        return view('qr.analytics.show', compact(
            'qrCode',
            'period',
            'startDate',
            'endDate',
            'resolvedRange',
            'summary',
            'timeSeries',
            'hourly',
            'deviceBreakdown',
            'browserBreakdown',
            'osBreakdown',
            'countryBreakdown',
            'referrerBreakdown',
            'recentScans',
            'qrThumbnail'
        ));
    }
}
