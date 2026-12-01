<?php

namespace App\Services;

use App\Models\Click;
use App\Models\Link;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Parse date range filters and return Carbon instances for start and end.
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
            '24h' => [
                'start' => $now->copy()->subHours(24),
                'end' => $now->copy(),
                'period' => '24h',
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
     * Build base Click query with standard filters (period, link_id, bots).
     *
     * @param  array{
     *     period?: string,
     *     start_date?: string|Carbon,
     *     end_date?: string|Carbon,
     *     link_id?: int,
     *     include_bots?: bool
     * }  $filters
     */
    public function buildQuery(array $filters = []): Builder
    {
        $query = Click::query();

        // 1. Link scoping
        if (! empty($filters['link_id'])) {
            $query->where('link_id', (int) $filters['link_id']);
        }

        // 2. Date range filtering
        $range = $this->resolveDateRange($filters);
        if ($range['start'] !== null) {
            $query->whereBetween('clicked_at', [$range['start'], $range['end']]);
        } else {
            $query->where('clicked_at', '<=', $range['end']);
        }

        // 3. Bot filtering (default to human-only unless explicitly requested)
        if (isset($filters['include_bots']) && $filters['include_bots'] === true) {
            // Include both human and bot clicks
        } elseif (isset($filters['only_bots']) && $filters['only_bots'] === true) {
            $query->where('is_bot', true);
        } else {
            $query->where('is_bot', false);
        }

        return $query;
    }

    /**
     * Retrieve aggregate summary KPIs for the dashboard or link detail.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return array{
     *     total_clicks: int,
     *     human_clicks: int,
     *     bot_clicks: int,
     *     unique_visitors: int,
     *     unique_ips: int,
     *     bot_percentage: float,
     *     top_country: ?array{code: string, name: string, clicks: int},
     *     top_referrer: ?array{domain: string, clicks: int}
     * }
     */
    public function getSummary(array $filters = []): array
    {
        // 1. Total and bot counts
        $driver = DB::connection()->getDriverName();
        $boolFalse = $driver === 'pgsql' ? 'FALSE' : '0';
        $boolTrue = $driver === 'pgsql' ? 'TRUE' : '1';

        $allClicksQuery = $this->buildQuery(array_merge($filters, ['include_bots' => true]));
        $totals = (clone $allClicksQuery)
            ->selectRaw("
                COUNT(*) as total_clicks,
                SUM(CASE WHEN is_bot = {$boolFalse} THEN 1 ELSE 0 END) as human_clicks,
                SUM(CASE WHEN is_bot = {$boolTrue} THEN 1 ELSE 0 END) as bot_clicks,
                COUNT(DISTINCT CASE WHEN is_bot = {$boolFalse} THEN visitor_hash END) as unique_visitors,
                COUNT(DISTINCT CASE WHEN is_bot = {$boolFalse} THEN ip_hash END) as unique_ips
            ")
            ->first();

        $totalClicks = (int) ($totals->total_clicks ?? 0);
        $humanClicks = (int) ($totals->human_clicks ?? 0);
        $botClicks = (int) ($totals->bot_clicks ?? 0);
        $uniqueVisitors = (int) ($totals->unique_visitors ?? 0);
        $uniqueIps = (int) ($totals->unique_ips ?? 0);

        $botPercentage = $totalClicks > 0
            ? round(($botClicks / $totalClicks) * 100, 1)
            : 0.0;

        // 2. Top Country (human clicks)
        $topCountry = $this->buildQuery($filters)
            ->whereNotNull('country_code')
            ->select('country_code', 'country_name', DB::raw('COUNT(*) as clicks'))
            ->groupBy('country_code', 'country_name')
            ->orderByDesc('clicks')
            ->first();

        // 3. Top Referrer domain (human clicks)
        $topReferrer = $this->buildQuery($filters)
            ->whereNotNull('referrer_domain')
            ->select('referrer_domain', DB::raw('COUNT(*) as clicks'))
            ->groupBy('referrer_domain')
            ->orderByDesc('clicks')
            ->first();

        return [
            'total_clicks' => $totalClicks,
            'human_clicks' => $humanClicks,
            'bot_clicks' => $botClicks,
            'unique_visitors' => $uniqueVisitors,
            'unique_ips' => $uniqueIps,
            'bot_percentage' => $botPercentage,
            'top_country' => $topCountry ? [
                'code' => $topCountry->country_code,
                'name' => $topCountry->country_name ?? $topCountry->country_code,
                'clicks' => (int) $topCountry->clicks,
            ] : null,
            'top_referrer' => $topReferrer ? [
                'domain' => $topReferrer->referrer_domain,
                'clicks' => (int) $topReferrer->clicks,
            ] : null,
        ];
    }

    /**
     * Generate daily timeseries for charting with zero-fill.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return array{
     *     labels: list<string>,
     *     dates: list<string>,
     *     human: list<int>,
     *     bots: list<int>,
     *     total: list<int>
     * }
     */
    public function getTimeSeries(array $filters = []): array
    {
        $range = $this->resolveDateRange($filters);
        $start = $range['start'] ?? Carbon::now()->subDays(6)->startOfDay();
        $end = $range['end'];

        $driver = DB::connection()->getDriverName();
        $dateExpr = $driver === 'sqlite' ? "strftime('%Y-%m-%d', clicked_at)" : ($driver === 'pgsql' ? "TO_CHAR(clicked_at, 'YYYY-MM-DD')" : 'DATE(clicked_at)');
        $boolFalse = $driver === 'pgsql' ? 'FALSE' : '0';
        $boolTrue = $driver === 'pgsql' ? 'TRUE' : '1';

        // 1. Fetch grouped click counts from DB
        $query = $this->buildQuery(array_merge($filters, ['include_bots' => true]));
        $rawRecords = $query
            ->select(
                DB::raw("{$dateExpr} as click_date"),
                DB::raw("SUM(CASE WHEN is_bot = {$boolFalse} THEN 1 ELSE 0 END) as human_count"),
                DB::raw("SUM(CASE WHEN is_bot = {$boolTrue} THEN 1 ELSE 0 END) as bot_count"),
                DB::raw('COUNT(*) as total_count')
            )
            ->groupBy(DB::raw($dateExpr))
            ->get()
            ->keyBy('click_date');

        // 2. Generate continuous date sequence
        $period = CarbonPeriod::create($start, '1 day', $end);
        $labels = [];
        $dates = [];
        $humanCounts = [];
        $botCounts = [];
        $totalCounts = [];

        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $dates[] = $dateStr;
            $labels[] = $date->format('M j'); // e.g., 'Nov 26'

            if (isset($rawRecords[$dateStr])) {
                $record = $rawRecords[$dateStr];
                $human = (int) $record->human_count;
                $bot = (int) $record->bot_count;
                $total = (int) $record->total_count;
            } else {
                $human = 0;
                $bot = 0;
                $total = 0;
            }

            $humanCounts[] = $human;
            $botCounts[] = $bot;
            $totalCounts[] = $total;
        }

        return [
            'labels' => $labels,
            'dates' => $dates,
            'human' => $humanCounts,
            'bots' => $botCounts,
            'total' => $totalCounts,
        ];
    }

    /**
     * Get device type breakdown.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{type: string, count: int, percentage: float}>
     */
    public function getDeviceBreakdown(array $filters = []): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('device_type', DB::raw('COUNT(*) as count'))
            ->groupBy('device_type')
            ->orderByDesc('count')
            ->get();

        $total = $records->sum('count');

        return $records->map(function ($row) use ($total) {
            $type = $row->device_type ?: 'Unknown';
            $count = (int) $row->count;

            return [
                'type' => ucfirst($type),
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get browser breakdown.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{name: string, count: int, percentage: float}>
     */
    public function getBrowserBreakdown(array $filters = [], int $limit = 5): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('browser', DB::raw('COUNT(*) as count'))
            ->groupBy('browser')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $name = $row->browser ?: 'Unknown';
            $count = (int) $row->count;

            return [
                'name' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get operating system breakdown.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{name: string, count: int, percentage: float}>
     */
    public function getOsBreakdown(array $filters = [], int $limit = 5): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select('operating_system', DB::raw('COUNT(*) as count'))
            ->groupBy('operating_system')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $name = $row->operating_system ?: 'Unknown';
            $count = (int) $row->count;

            return [
                'name' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get country distribution breakdown.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{code: string, name: string, count: int, percentage: float}>
     */
    public function getCountryBreakdown(array $filters = [], int $limit = 10): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->whereNotNull('country_code')
            ->select('country_code', 'country_name', DB::raw('COUNT(*) as count'))
            ->groupBy('country_code', 'country_name')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->whereNotNull('country_code')->count();

        return $records->map(function ($row) use ($total) {
            $code = strtoupper($row->country_code);
            $name = $row->country_name ?: $code;
            $count = (int) $row->count;

            return [
                'code' => $code,
                'name' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get referrer domain breakdown.
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{domain: string, count: int, percentage: float}>
     */
    public function getReferrerBreakdown(array $filters = [], int $limit = 10): array
    {
        $query = $this->buildQuery($filters);
        $records = $query
            ->select(
                DB::raw("COALESCE(referrer_domain, 'Direct / Direct Traffic') as domain"),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('domain')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = $this->buildQuery($filters)->count();

        return $records->map(function ($row) use ($total) {
            $count = (int) $row->count;

            return [
                'domain' => $row->domain,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get UTM campaign breakdown for a given dimension ('source', 'medium', 'campaign').
     *
     * @param  array{period?: string, link_id?: int}  $filters
     * @return list<array{name: string, count: int, percentage: float}>
     */
    public function getUtmBreakdown(array $filters = [], string $dimension = 'source', int $limit = 10): array
    {
        $column = match ($dimension) {
            'medium' => 'utm_parameters.utm_medium',
            'campaign' => 'utm_parameters.utm_campaign',
            default => 'utm_parameters.utm_source',
        };

        $baseQuery = $this->buildQuery($filters)
            ->join('utm_parameters', 'clicks.id', '=', 'utm_parameters.click_id')
            ->whereNotNull($column);

        $records = (clone $baseQuery)
            ->select($column . ' as utm_val', DB::raw('COUNT(*) as count'))
            ->groupBy($column)
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        $total = (clone $baseQuery)->count();

        return $records->map(function ($row) use ($total) {
            $name = (string) $row->utm_val;
            $count = (int) $row->count;

            return [
                'name' => $name,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Get top links ordered by human clicks during the filtered period.
     *
     * @param  array{period?: string}  $filters
     * @return list<array{
     *     id: int,
     *     slug: string,
     *     title: string,
     *     original_url: string,
     *     clicks_count: int,
     *     unique_visitors: int
     * }>
     */
    public function getTopLinks(array $filters = [], int $limit = 10): array
    {
        $range = $this->resolveDateRange($filters);

        $query = Link::query()
            ->join('clicks', 'links.id', '=', 'clicks.link_id')
            ->where('clicks.is_bot', false);

        if ($range['start'] !== null) {
            $query->whereBetween('clicks.clicked_at', [$range['start'], $range['end']]);
        } else {
            $query->where('clicks.clicked_at', '<=', $range['end']);
        }

        $records = $query
            ->select(
                'links.id',
                'links.slug',
                'links.title',
                'links.original_url',
                DB::raw('COUNT(clicks.id) as period_clicks'),
                DB::raw('COUNT(DISTINCT clicks.visitor_hash) as unique_visitors')
            )
            ->groupBy('links.id', 'links.slug', 'links.title', 'links.original_url')
            ->orderByDesc('period_clicks')
            ->limit($limit)
            ->get();

        return $records->map(fn ($link) => [
            'id' => $link->id,
            'slug' => $link->slug,
            'title' => $link->title ?: $link->slug,
            'original_url' => $link->original_url,
            'clicks_count' => (int) $link->period_clicks,
            'unique_visitors' => (int) $link->unique_visitors,
        ])->all();
    }

    /**
     * Get paginated recent clicks stream for live log or detail views.
     *
     * @param  array{period?: string, link_id?: int, include_bots?: bool}  $filters
     */
    public function getRecentClicks(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->buildQuery($filters)
            ->with(['link', 'utmParameter'])
            ->orderByDesc('clicked_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
