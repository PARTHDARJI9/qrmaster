<?php

namespace App\Http\Controllers;

use App\Models\QRCode;
use App\Models\QRScan;
use App\Services\QR\QRAnalyticsService;
use App\Services\QR\QRGeneratorService;
use Illuminate\Http\JsonResponse;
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

    /**
     * Display the India Geographic Analytics & Live Scan Map dashboard.
     */
    public function geo(Request $request): View
    {
        $period = (string) $request->query('period', '30d');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $qrCodeId = $request->query('qr_code_id') ? (int) $request->query('qr_code_id') : null;
        $state = $request->query('state') ? trim((string) $request->query('state')) : null;

        $filters = array_filter([
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'qr_code_id' => $qrCodeId,
            'state' => $state,
        ]);

        $qrCodes = QRCode::orderByDesc('scan_count')->get(['id', 'name', 'public_id', 'type', 'scan_count']);
        $resolvedRange = $this->analyticsService->resolveDateRange($filters);
        $summary = $this->analyticsService->getSummary($filters);
        $indiaMapData = $this->analyticsService->getIndiaMapData($filters);
        $stateBreakdown = $this->analyticsService->getStateBreakdown($filters, 36);
        $cityBreakdown = $this->analyticsService->getCityBreakdown($filters, 15);
        $deviceBreakdown = $this->analyticsService->getDeviceBreakdown($filters);
        $osBreakdown = $this->analyticsService->getOsBreakdown($filters, 8);
        $browserBreakdown = $this->analyticsService->getBrowserBreakdown($filters, 6);
        $topQRCodes = $this->analyticsService->getTopQRCodes($filters, 10);
        $recentScans = $this->analyticsService->getRecentScans($filters, 15);

        return view('qr.analytics.geo', compact(
            'period',
            'startDate',
            'endDate',
            'qrCodeId',
            'state',
            'qrCodes',
            'resolvedRange',
            'summary',
            'indiaMapData',
            'stateBreakdown',
            'cityBreakdown',
            'deviceBreakdown',
            'osBreakdown',
            'browserBreakdown',
            'topQRCodes',
            'recentScans'
        ));
    }

    /**
     * Real-time JSON endpoint for zero-refresh live scan counters, tables, and charts.
     */
    public function liveStats(Request $request): JsonResponse
    {
        $qrCodeId = $request->query('qr_code_id') ? (int) $request->query('qr_code_id') : null;
        $period = (string) $request->query('period', '7d');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $state = $request->query('state') ? trim((string) $request->query('state')) : null;
        $includeCharts = $request->boolean('charts', false);
        $includeGeo = $request->boolean('geo', false);

        $scansToday = QRScan::whereDate('scanned_at', today())->count();
        $totalScans = (int) QRCode::sum('scan_count');
        $uniquePeople = (int) QRScan::distinct('visitor_hash')->count('visitor_hash');
        $totalQrs = QRCode::count();

        $filters = array_filter([
            'qr_code_id' => $qrCodeId,
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'state' => $state,
        ]);

        if ($includeGeo) {
            $recentScansQuery = $this->analyticsService->buildQuery($filters)->with('qrCode')->orderByDesc('scanned_at');
        } else {
            $recentScansQuery = QRScan::with('qrCode')->orderByDesc('scanned_at');
            if ($qrCodeId) {
                $recentScansQuery->where('qr_code_id', $qrCodeId);
            }
            if ($state) {
                $recentScansQuery->where('region', $state);
            }
        }

        $recentScans = $recentScansQuery->take(15)->get()->map(function (QRScan $scan) {
            return [
                'id' => $scan->id,
                'qr_code_id' => $scan->qr_code_id,
                'qr_name' => $scan->qrCode->name ?? 'QR Code',
                'public_id' => $scan->qrCode->public_id ?? '-',
                'device_category' => ucfirst($scan->device_category ?? 'Other'),
                'os' => $scan->os ?? 'Unknown',
                'browser' => $scan->browser ?? 'Unknown',
                'country_code' => $scan->country_code ? strtoupper($scan->country_code) : null,
                'state' => $scan->region ?: null,
                'city' => $scan->city ?: null,
                'visitor_token' => substr((string) $scan->visitor_hash, 0, 10) . '...',
                'is_unique' => (bool) $scan->is_unique,
                'referrer' => $scan->referrer_domain ?: 'Camera Scan',
                'time_ago' => $scan->scanned_at?->diffForHumans() ?? 'Just now',
                'exact_time' => $scan->scanned_at?->format('M d, H:i:s') ?? '',
            ];
        })->values();

        $popularQrs = QRCode::orderByDesc('scan_count')->take(5)->get()->map(function (QRCode $q) {
            return [
                'id' => $q->id,
                'name' => $q->name,
                'type' => strtoupper($q->type),
                'mode' => ucfirst($q->mode),
                'scan_count' => (int) $q->scan_count,
                'url' => route('qr.analytics.show', $q->id),
            ];
        })->values();

        $recentQrs = QRCode::latest()->take(6)->get()->map(function (QRCode $q) {
            return [
                'id' => $q->id,
                'name' => $q->name,
                'public_id' => $q->public_id,
                'mode' => ucfirst($q->mode),
                'type' => strtoupper($q->type),
                'scan_count' => (int) $q->scan_count,
            ];
        })->values();

        $payload = [
            'scans_today' => $scansToday,
            'total_scans' => $totalScans,
            'unique_people' => $uniquePeople,
            'total_qrs' => $totalQrs,
            'popular_qrs' => $popularQrs,
            'recent_qrs' => $recentQrs,
            'recent_scans' => $recentScans,
            'timestamp' => now()->toIso8601String(),
        ];

        if ($qrCodeId) {
            $qr = QRCode::find($qrCodeId);
            $payload['qr_scan_count'] = $qr ? (int) $qr->scan_count : 0;
            $payload['qr_scan_limit'] = $qr?->scan_limit;
        }

        if ($includeCharts) {
            $summary = $this->analyticsService->getSummary($filters);
            $payload['summary'] = [
                'total_scans' => $summary['total_scans'],
                'unique_scans' => $summary['unique_scans'],
                'repeat_scans' => $summary['repeat_scans'],
                'mobile_scans' => $summary['mobile_scans'],
                'mobile_percentage' => $summary['mobile_percentage'],
                'top_qr_name' => $summary['top_qr']?->name ?? 'No scans yet',
                'top_qr_url' => $summary['top_qr'] ? route('qr.analytics.show', $summary['top_qr']) : null,
            ];
            $payload['time_series'] = $this->analyticsService->getTimeSeries($filters);
            $payload['hourly'] = $this->analyticsService->getHourlyDistribution($filters);
            $payload['device_breakdown'] = $this->analyticsService->getDeviceBreakdown($filters);
            $payload['os_breakdown'] = $this->analyticsService->getOsBreakdown($filters, 6);
            $payload['browser_breakdown'] = $this->analyticsService->getBrowserBreakdown($filters, 6);
            $payload['country_breakdown'] = $this->analyticsService->getCountryBreakdown($filters, 6);
            $payload['referrer_breakdown'] = $this->analyticsService->getReferrerBreakdown($filters, 6);
            if (! $qrCodeId) {
                $payload['top_qrs'] = $this->analyticsService->getTopQRCodes($filters, 8)->map(function ($item) {
                    $q = $item['qr_code'];
                    return [
                        'id' => $q->id,
                        'name' => $q->name,
                        'public_id' => $q->public_id,
                        'type' => strtoupper($q->type),
                        'mode' => ucfirst($q->mode),
                        'scans' => $item['scans'],
                        'unique_scans' => $item['unique_scans'],
                        'last_scanned' => $item['last_scanned_at']?->diffForHumans() ?? 'Never',
                        'url' => route('qr.analytics.show', $q),
                    ];
                })->values();
            }
        }

        if ($includeGeo) {
            $summary = $payload['summary'] ?? null;
            if (! $summary) {
                $s = $this->analyticsService->getSummary($filters);
                $payload['summary'] = [
                    'total_scans' => $s['total_scans'],
                    'unique_scans' => $s['unique_scans'],
                    'repeat_scans' => $s['repeat_scans'],
                    'mobile_scans' => $s['mobile_scans'],
                    'mobile_percentage' => $s['mobile_percentage'],
                    'top_qr_name' => $s['top_qr']?->name ?? 'No scans yet',
                    'top_qr_url' => $s['top_qr'] ? route('qr.analytics.show', $s['top_qr']) : null,
                ];
            }
            $payload['india_map'] = $this->analyticsService->getIndiaMapData($filters);
            $payload['state_breakdown'] = $this->analyticsService->getStateBreakdown($filters, 36);
            $payload['city_breakdown'] = $this->analyticsService->getCityBreakdown($filters, 15);
            $payload['device_breakdown'] = $payload['device_breakdown'] ?? $this->analyticsService->getDeviceBreakdown($filters);
            $payload['os_breakdown'] = $payload['os_breakdown'] ?? $this->analyticsService->getOsBreakdown($filters, 8);
            $payload['browser_breakdown'] = $payload['browser_breakdown'] ?? $this->analyticsService->getBrowserBreakdown($filters, 6);
            $payload['top_qrs'] = $this->analyticsService->getTopQRCodes($filters, 10)->map(function ($item) {
                $q = $item['qr_code'];
                return [
                    'id' => $q->id,
                    'name' => $q->name,
                    'public_id' => $q->public_id,
                    'type' => strtoupper($q->type),
                    'mode' => ucfirst($q->mode),
                    'scans' => $item['scans'],
                    'unique_scans' => $item['unique_scans'],
                    'last_scanned' => $item['last_scanned_at']?->diffForHumans() ?? 'Never',
                    'url' => route('qr.analytics.show', $q),
                    'edit_url' => route('qr.edit', $q),
                ];
            })->values();
        }

        return response()->json($payload, 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
