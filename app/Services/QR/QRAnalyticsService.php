<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\QRScan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QRAnalyticsService
{
    /**
     * Resolve date range from query filter.
     *
     * @param  array{period?: string, start_date?: string|Carbon, end_date?: string|Carbon}  $filters
     * @return array{start: ?Carbon, end: Carbon, period: string}
     */
    public function resolveDateRange(array $filters = []): array
    {
        $period = $filters['period'] ?? '7d';
        $now = Carbon::now();

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $start = $filters['start_date'] instanceof Carbon
                ? $filters['start_date']->copy()->startOfDay()
                : Carbon::parse($filters['start_date'])->startOfDay();

            $end = $filters['end_date'] instanceof Carbon
                ? $filters['end_date']->copy()->endOfDay()
                : Carbon::parse($filters['end_date'])->endOfDay();

            return [
                'start' => $start,
                'end' => $end,
                'period' => 'custom',
            ];
        }

        return match ($period) {
            'today' => [
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'period' => 'today',
            ],
            'yesterday' => [
                'start' => $now->copy()->subDay()->startOfDay(),
                'end' => $now->copy()->subDay()->endOfDay(),
                'period' => 'yesterday',
            ],
            '30d' => [
                'start' => $now->copy()->subDays(29)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'period' => '30d',
            ],
            '90d' => [
                'start' => $now->copy()->subDays(89)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'period' => '90d',
            ],
            'all' => [
                'start' => null,
                'end' => $now->copy()->endOfDay(),
                'period' => 'all',
            ],
            default => [ // '7d'
                'start' => $now->copy()->subDays(6)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'period' => '7d',
            ],
        };
    }

    /**
     * Build base QRScan query with date range and optional QR scoping.
     *
     * @param  array{qr_code_id?: int, period?: string, start_date?: string, end_date?: string}  $filters
     */
    public function buildQuery(array $filters = []): Builder
    {
        $query = QRScan::query();

        if (! empty($filters['qr_code_id'])) {
            $query->where('qr_code_id', (int) $filters['qr_code_id']);
        }

        if (! empty($filters['state'])) {
            $query->where('region', (string) $filters['state']);
        }

        $range = $this->resolveDateRange($filters);
        if ($range['start'] !== null) {
            $query->whereBetween('scanned_at', [$range['start'], $range['end']]);
        } else {
            $query->where('scanned_at', '<=', $range['end']);
        }

        return $query;
    }

    /**
     * Get aggregate KPI summary metrics.
     *
     * @param  array{qr_code_id?: int, period?: string}  $filters
     * @return array{
     *     total_scans: int,
     *     unique_scans: int,
     *     repeat_scans: int,
     *     mobile_scans: int,
     *     mobile_percentage: float,
     *     top_qr: ?QRCode,
     *     top_country: ?string,
     *     top_referrer: ?string
     * }
     */
    public function getSummary(array $filters = []): array
    {
        $query = $this->buildQuery($filters);

        $totals = (clone $query)
            ->selectRaw("
                COUNT(*) as total_scans,
                COUNT(DISTINCT visitor_hash) as unique_scans,
                SUM(CASE WHEN device_category = 'mobile' THEN 1 ELSE 0 END) as mobile_scans
            ")
            ->first();

        $totalScans = (int) ($totals->total_scans ?? 0);
        $uniqueScans = (int) ($totals->unique_scans ?? 0);
        $repeatScans = max(0, $totalScans - $uniqueScans);
        $mobileScans = (int) ($totals->mobile_scans ?? 0);
        $mobilePercentage = $totalScans > 0 ? round(($mobileScans / $totalScans) * 100, 1) : 0.0;

        // Top QR code
        $topQr = null;
        if (empty($filters['qr_code_id'])) {
            $topQrId = (clone $query)
                ->select('qr_code_id', DB::raw('COUNT(*) as scans'))
                ->groupBy('qr_code_id')
                ->orderByDesc('scans')
                ->value('qr_code_id');

            if ($topQrId) {
                $topQr = QRCode::find($topQrId);
            }
        } else {
            $topQr = QRCode::find($filters['qr_code_id']);
        }

        // Top Country
        $topCountry = (clone $query)
            ->whereNotNull('country_code')
            ->select('country_code', DB::raw('COUNT(*) as count'))
            ->groupBy('country_code')
            ->orderByDesc('count')
            ->value('country_code');

        // Top Referrer
        $topReferrer = (clone $query)
            ->whereNotNull('referrer_domain')
            ->where('referrer_domain', '!=', '')
            ->select('referrer_domain', DB::raw('COUNT(*) as count'))
            ->groupBy('referrer_domain')
            ->orderByDesc('count')
            ->value('referrer_domain');

        return [
            'total_scans' => $totalScans,
            'unique_scans' => $uniqueScans,
            'repeat_scans' => $repeatScans,
            'mobile_scans' => $mobileScans,
            'mobile_percentage' => $mobilePercentage,
            'top_qr' => $topQr,
            'top_country' => $topCountry,
            'top_referrer' => $topReferrer,
        ];
    }

    /**
     * Get continuous time-series scan data for Chart.js line charts.
     *
     * @param  array{qr_code_id?: int, period?: string}  $filters
     * @return array{
     *     labels: list<string>,
     *     dates: list<string>,
     *     total: list<int>,
     *     unique: list<int>
     * }
     */
    public function getTimeSeries(array $filters = []): array
    {
        $range = $this->resolveDateRange($filters);
        $start = $range['start'] ?? Carbon::now()->subDays(6)->startOfDay();
        $end = $range['end'];

        $driver = DB::connection()->getDriverName();
        $dateExpr = match ($driver) {
            'sqlite' => "strftime('%Y-%m-%d', scanned_at)",
            'pgsql' => "TO_CHAR(scanned_at, 'YYYY-MM-DD')",
            default => 'DATE(scanned_at)',
        };

        $query = $this->buildQuery($filters);
        $rawRecords = $query
            ->select(
                DB::raw("{$dateExpr} as scan_date"),
                DB::raw('COUNT(*) as total_count'),
                DB::raw('COUNT(DISTINCT visitor_hash) as unique_count')
            )
            ->groupBy(DB::raw($dateExpr))
            ->get()
            ->keyBy('scan_date');

        $period = CarbonPeriod::create($start, '1 day', $end);
        $labels = [];
        $dates = [];
        $totalCounts = [];
        $uniqueCounts = [];

        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $dates[] = $dateStr;
            $labels[] = $date->format('M j');

            if (isset($rawRecords[$dateStr])) {
                $totalCounts[] = (int) $rawRecords[$dateStr]->total_count;
                $uniqueCounts[] = (int) $rawRecords[$dateStr]->unique_count;
            } else {
                $totalCounts[] = 0;
                $uniqueCounts[] = 0;
            }
        }

        return [
            'labels' => $labels,
            'dates' => $dates,
            'total' => $totalCounts,
            'unique' => $uniqueCounts,
        ];
    }

    /**
     * Get hourly distribution (0-23) of scans.
     *
     * @param  array{qr_code_id?: int, period?: string}  $filters
     * @return array{
     *     labels: list<string>,
     *     hours: list<int>,
     *     counts: list<int>
     * }
     */
    public function getHourlyDistribution(array $filters = []): array
    {
        $driver = DB::connection()->getDriverName();
        $hourExpr = match ($driver) {
            'sqlite' => "CAST(strftime('%H', scanned_at) AS INTEGER)",
            'pgsql' => 'CAST(EXTRACT(HOUR FROM scanned_at) AS INTEGER)',
            default => 'HOUR(scanned_at)',
        };

        $query = $this->buildQuery($filters);
        $raw = $query
            ->select(
                DB::raw("{$hourExpr} as scan_hour"),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy(DB::raw($hourExpr))
            ->get()
            ->keyBy('scan_hour');

        $labels = [];
        $hours = [];
        $counts = [];

        for ($h = 0; $h < 24; $h++) {
            $hours[] = $h;
            $labels[] = sprintf('%02d:00', $h);
            $counts[] = isset($raw[$h]) ? (int) $raw[$h]->count : 0;
        }

        return [
            'labels' => $labels,
            'hours' => $hours,
            'counts' => $counts,
        ];
    }

    /**
     * Get device category breakdown.
     *
     * @return list<array{category: string, count: int, percentage: float}>
     */
    public function getDeviceBreakdown(array $filters = []): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('device_category', DB::raw('COUNT(*) as count'))
            ->groupBy('device_category')
            ->orderByDesc('count')
            ->get();

        $total = $records->sum('count');

        return $records->map(function ($row) use ($total) {
            $cat = ucfirst($row->device_category ?: 'Unknown');
            $count = (int) $row->count;

            return [
                'category' => $cat,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get browser breakdown.
     *
     * @return list<array{browser: string, count: int, percentage: float}>
     */
    public function getBrowserBreakdown(array $filters = [], int $limit = 6): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('browser', DB::raw('COUNT(*) as count'))
            ->whereNotNull('browser')
            ->groupBy('browser')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $name = $row->browser ?: 'Other';
            $count = (int) $row->count;

            return [
                'browser' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get Operating System breakdown.
     *
     * @return list<array{os: string, count: int, percentage: float}>
     */
    public function getOsBreakdown(array $filters = [], int $limit = 6): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('os', DB::raw('COUNT(*) as count'))
            ->whereNotNull('os')
            ->groupBy('os')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $name = $row->os ?: 'Other';
            $count = (int) $row->count;

            return [
                'os' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get country breakdown.
     *
     * @return list<array{country_code: string, count: int, percentage: float}>
     */
    public function getCountryBreakdown(array $filters = [], int $limit = 6): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('country_code', DB::raw('COUNT(*) as count'))
            ->whereNotNull('country_code')
            ->groupBy('country_code')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->whereNotNull('country_code')->count();

        return $records->map(function ($row) use ($total) {
            $code = strtoupper($row->country_code);
            $count = (int) $row->count;

            return [
                'country_code' => $code,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get state / region breakdown (for India Map & State Analytics).
     *
     * @return list<array{state: string, scans: int, unique: int, percentage: float}>
     */
    public function getStateBreakdown(array $filters = [], int $limit = 36): array
    {
        $boolTrue = DB::connection()->getDriverName() === 'pgsql' ? 'TRUE' : '1';
        $query = $this->buildQuery($filters);
        $records = $query
            ->select(
                'region',
                DB::raw('COUNT(*) as scans'),
                DB::raw("SUM(CASE WHEN is_unique = {$boolTrue} THEN 1 ELSE 0 END) as unique_scans")
            )
            ->whereNotNull('region')
            ->where('region', '!=', '')
            ->groupBy('region')
            ->orderByDesc('scans')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)
            ->whereNotNull('region')
            ->where('region', '!=', '')
            ->count();

        return $records->map(function ($row) use ($total) {
            $scans = (int) $row->scans;

            return [
                'state' => (string) $row->region,
                'scans' => $scans,
                'unique' => (int) ($row->unique_scans ?? 0),
                'percentage' => $total > 0 ? round(($scans / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get city breakdown (for City Analytics).
     *
     * @return list<array{city: string, state: string, scans: int, unique: int, percentage: float}>
     */
    public function getCityBreakdown(array $filters = [], int $limit = 15): array
    {
        $boolTrue = DB::connection()->getDriverName() === 'pgsql' ? 'TRUE' : '1';
        $query = $this->buildQuery($filters);
        $records = $query
            ->select(
                'city',
                'region',
                DB::raw('COUNT(*) as scans'),
                DB::raw("SUM(CASE WHEN is_unique = {$boolTrue} THEN 1 ELSE 0 END) as unique_scans")
            )
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->groupBy('city', 'region')
            ->orderByDesc('scans')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->count();

        return $records->map(function ($row) use ($total) {
            $scans = (int) $row->scans;

            return [
                'city' => (string) $row->city,
                'state' => (string) ($row->region ?? ''),
                'scans' => $scans,
                'unique' => (int) ($row->unique_scans ?? 0),
                'percentage' => $total > 0 ? round(($scans / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get India state map data keyed by canonical state name (ignoring active single-state filter so full map stays shaded).
     *
     * @return array<string, array{scans: int, unique: int, percentage: float}>
     */
    public function getIndiaMapData(array $filters = []): array
    {
        $mapFilters = $filters;
        unset($mapFilters['state']);

        $breakdown = $this->getStateBreakdown($mapFilters, 50);
        $map = [];
        foreach ($breakdown as $row) {
            $map[$row['state']] = [
                'scans' => $row['scans'],
                'unique' => $row['unique'],
                'percentage' => $row['percentage'],
            ];
        }

        return $map;
    }

    /**
     * Get referrer domain breakdown.
     *
     * @return list<array{domain: string, count: int, percentage: float}>
     */
    public function getReferrerBreakdown(array $filters = [], int $limit = 6): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('referrer_domain', DB::raw('COUNT(*) as count'))
            ->groupBy('referrer_domain')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $domain = $row->referrer_domain ?: 'Direct / Camera Scan';
            $count = (int) $row->count;

            return [
                'domain' => $domain,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->toArray();
    }

    /**
     * Get top performing QR codes in the selected time period.
     *
     * @return Collection<int, array{qr_code: QRCode, scans: int, unique_scans: int}>
     */
    public function getTopQRCodes(array $filters = [], int $limit = 8): Collection
    {
        $query = $this->buildQuery($filters);
        $grouped = $query
            ->select(
                'qr_code_id',
                DB::raw('COUNT(*) as scans'),
                DB::raw('COUNT(DISTINCT visitor_hash) as unique_scans'),
                DB::raw('MAX(scanned_at) as last_scanned_at')
            )
            ->groupBy('qr_code_id')
            ->orderByDesc('scans')
            ->limit($limit)
            ->get();

        $qrIds = $grouped->pluck('qr_code_id');
        $qrCodes = QRCode::whereIn('id', $qrIds)->get()->keyBy('id');

        return $grouped->map(function ($row) use ($qrCodes) {
            $qr = $qrCodes->get($row->qr_code_id);

            return [
                'qr_code' => $qr,
                'scans' => (int) $row->scans,
                'unique_scans' => (int) $row->unique_scans,
                'last_scanned_at' => $row->last_scanned_at ? Carbon::parse($row->last_scanned_at) : null,
            ];
        })->filter(fn($item) => $item['qr_code'] !== null);
    }

    /**
     * Get paginated recent scan events.
     *
     * @param  array{qr_code_id?: int, period?: string}  $filters
     */
    public function getRecentScans(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildQuery($filters)
            ->with('qrCode')
            ->orderByDesc('scanned_at')
            ->paginate($perPage);
    }
}
