@extends('layouts.app')

@section('title', 'Traffic & Insights')
@section('breadcrumb', 'Analytics')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Traffic &amp; Behavioral Insights</h4>
        <p class="text-secondary small mb-0">
            @if ($selectedLink)
                Deep dive for link: <strong class="text-primary">{{ $selectedLink->title }}</strong> (<code>/{{ $selectedLink->slug }}</code>)
            @else
                Aggregated cross-link visitor metrics, geographic distributions, and UTM campaign results.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- Link Scope Filter Form -->
        <form method="GET" action="{{ route('analytics.index') }}" class="d-flex align-items-center gap-2">
            <input type="hidden" name="period" value="{{ $period }}">
            <select name="link_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 180px;">
                <option value="">&mdash; All Links &mdash;</option>
                @foreach ($availableLinks as $linkOpt)
                    <option value="{{ $linkOpt->id }}" {{ $linkId === $linkOpt->id ? 'selected' : '' }}>
                        {{ $linkOpt->title ?: $linkOpt->slug }} (/{{ $linkOpt->slug }})
                    </option>
                @endforeach
            </select>
        </form>

        <!-- Date Range Filter -->
        <div class="btn-group btn-group-sm bg-white shadow-xs rounded border" role="group">
            <a href="{{ route('analytics.index', ['period' => 'today', 'link_id' => $linkId]) }}" class="btn btn-sm {{ $period === 'today' ? 'btn-primary' : 'btn-light border-0' }}">Today</a>
            <a href="{{ route('analytics.index', ['period' => '7d', 'link_id' => $linkId]) }}" class="btn btn-sm {{ $period === '7d' ? 'btn-primary' : 'btn-light border-0' }}">7 Days</a>
            <a href="{{ route('analytics.index', ['period' => '30d', 'link_id' => $linkId]) }}" class="btn btn-sm {{ $period === '30d' ? 'btn-primary' : 'btn-light border-0' }}">30 Days</a>
            <a href="{{ route('analytics.index', ['period' => 'all', 'link_id' => $linkId]) }}" class="btn btn-sm {{ $period === 'all' ? 'btn-primary' : 'btn-light border-0' }}">All Time</a>
        </div>
    </div>
</div>
@endsection

@section('content')
<!-- KPI Metric Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Total Events"
            value="{{ number_format($summary['total_clicks']) }}"
            icon="bi-bar-chart-fill"
            icon-bg="bg-primary-subtle"
            icon-color="text-primary"
            badge-text="HTTP 302"
            badge-color="primary"
            subtext="All redirect attempts"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Human Visitors"
            value="{{ number_format($summary['human_clicks']) }}"
            icon="bi-person-check-fill"
            icon-bg="bg-success-subtle"
            icon-color="text-success"
            badge-text="Clean Traffic"
            badge-color="success"
            subtext="{{ number_format($summary['unique_visitors']) }} unique privacy-hashed"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Automated Bots"
            value="{{ number_format($summary['bot_clicks']) }}"
            icon="bi-robot"
            icon-bg="bg-warning-subtle"
            icon-color="text-warning"
            badge-text="{{ $summary['bot_percentage'] }}% of volume"
            badge-color="warning"
            subtext="Scanners, crawlers & bots"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Top Acquisition"
            value="{{ $summary['top_country']['code'] ?? 'N/A' }}"
            icon="bi-globe-americas"
            icon-bg="bg-info-subtle"
            icon-color="text-info"
            badge-text="{{ $summary['top_country']['clicks'] ?? 0 }} clicks"
            badge-color="info"
            subtext="{{ $summary['top_country']['name'] ?? 'No country data' }}"
        />
    </div>
</div>

<!-- Main Traffic Chart -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <div>
            <h5 class="card-title fw-bold mb-0 text-dark">Traffic Trend &amp; Bot Classification</h5>
            <small class="text-muted">Daily distribution of genuine human interactions vs bot crawler events</small>
        </div>
        <span class="badge bg-light text-secondary border font-monospace">{{ $period }}</span>
    </div>
    <div class="card-body p-4">
        @if ($summary['total_clicks'] > 0)
            <div style="height: 320px; position: relative;">
                <canvas id="analyticsTrendChart"></canvas>
            </div>
        @else
            <x-empty-state
                icon="bi-graph-up"
                title="No Traffic Recorded In Selected Range"
                description="Once traffic arrives, detailed daily trends and bot filters will render in this timeline."
            />
        @endif
    </div>
</div>

<!-- Multi-Dimension Analytics Tabs -->
<div class="row g-4 mb-4">
    <!-- Geography Breakdown -->
    <div class="col-lg-6">
        <x-card title="Geographic Distribution" subtitle="Top visitor countries via local GeoLite2">
            @if (count($countries) > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Country</th>
                                <th class="text-end">Clicks</th>
                                <th class="text-end" style="width: 40%;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($countries as $c)
                                <tr>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">{{ $c['code'] }}</span>
                                        <span class="fw-semibold text-dark">{{ $c['name'] }}</span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-dark">{{ number_format($c['count']) }}</td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center gap-2 justify-content-end">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $c['percentage'] }}%;"></div>
                                            </div>
                                            <span class="font-monospace text-muted fs-8" style="min-width: 45px;">{{ $c['percentage'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="bi-geo-alt" title="No Country Data" description="Country resolution requires visitors with public IP addresses." />
            @endif
        </x-card>
    </div>

    <!-- Platform & Hardware -->
    <div class="col-lg-6">
        <x-card title="Hardware & Platforms" subtitle="Operating systems & web browsers">
            <div class="row g-3">
                <div class="col-sm-6">
                    <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2">Operating Systems</h6>
                    <div class="list-group list-group-flush small">
                        @forelse ($os as $o)
                            <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                                <span class="text-dark fw-medium">{{ $o['name'] }}</span>
                                <span class="badge bg-light text-secondary border font-monospace">{{ $o['count'] }} ({{ $o['percentage'] }}%)</span>
                            </div>
                        @empty
                            <div class="text-muted small">No data.</div>
                        @endforelse
                    </div>
                </div>
                <div class="col-sm-6 border-start-sm">
                    <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2">Browsers</h6>
                    <div class="list-group list-group-flush small">
                        @forelse ($browsers as $b)
                            <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                                <span class="text-dark fw-medium">{{ $b['name'] }}</span>
                                <span class="badge bg-light text-secondary border font-monospace">{{ $b['count'] }} ({{ $b['percentage'] }}%)</span>
                            </div>
                        @empty
                            <div class="text-muted small">No data.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- UTM Campaign Breakdown & Acquisition Channels -->
<div class="row g-4 mb-4">
    <!-- Referrers -->
    <div class="col-lg-6">
        <x-card title="Traffic Channels & Referrers" subtitle="Inbound origin domains">
            @if (count($referrers) > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Referrer Domain</th>
                                <th class="text-end">Clicks</th>
                                <th class="text-end" style="width: 35%;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($referrers as $ref)
                                <tr>
                                    <td class="fw-medium text-dark text-truncate" style="max-width: 250px;">{{ $ref['domain'] }}</td>
                                    <td class="text-end font-monospace fw-bold text-dark">{{ number_format($ref['count']) }}</td>
                                    <td class="text-end">
                                        <span class="badge bg-light text-secondary border font-monospace">{{ $ref['percentage'] }}%</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="bi-compass" title="No Referrer Data" description="Direct visitors or missing referrers will appear here." />
            @endif
        </x-card>
    </div>

    <!-- UTM Campaigns -->
    <div class="col-lg-6">
        <x-card title="UTM Campaign Tracking" subtitle="Top campaign sources and mediums">
            <div class="row g-3">
                <div class="col-sm-6">
                    <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2">UTM Sources</h6>
                    <div class="list-group list-group-flush small">
                        @forelse ($utmSources as $src)
                            <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                                <span class="text-dark fw-medium text-truncate">{{ $src['name'] }}</span>
                                <span class="badge bg-light text-secondary border font-monospace">{{ $src['count'] }}</span>
                            </div>
                        @empty
                            <div class="text-muted small py-1">No UTM source parameters.</div>
                        @endforelse
                    </div>
                </div>
                <div class="col-sm-6 border-start-sm">
                    <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2">UTM Campaigns</h6>
                    <div class="list-group list-group-flush small">
                        @forelse ($utmCampaigns as $cmp)
                            <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                                <span class="text-dark fw-medium text-truncate">{{ $cmp['name'] }}</span>
                                <span class="badge bg-light text-secondary border font-monospace">{{ $cmp['count'] }}</span>
                            </div>
                        @empty
                            <div class="text-muted small py-1">No campaign parameters.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- Detailed Click Audit Log with Pagination -->
<x-card title="Live Click Audit Feed" subtitle="Chronological sequence of redirect events">
    @if ($clicks->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Target Link</th>
                        <th>Visitor Hash</th>
                        <th>Device &amp; OS</th>
                        <th>Browser</th>
                        <th>Country</th>
                        <th>Referrer</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clicks as $click)
                        <tr>
                            <td class="text-nowrap text-muted font-monospace fs-8">
                                {{ $click->clicked_at ? $click->clicked_at->format('M d, H:i:s') : 'N/A' }}
                            </td>
                            <td>
                                @if ($click->link)
                                    <a href="{{ route('links.show', $click->link) }}" class="fw-semibold text-dark text-decoration-none">
                                        /{{ $click->link->slug }}
                                    </a>
                                @else
                                    <span class="text-muted">[Deleted]</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border font-monospace fs-8" title="{{ $click->visitor_hash }}">
                                    {{ substr($click->visitor_hash ?? 'none', 0, 8) }}...
                                </span>
                            </td>
                            <td>
                                <span class="text-dark">{{ ucfirst($click->device_type ?? 'desktop') }}</span>
                                <small class="text-muted">({{ $click->operating_system ?? 'Unknown' }})</small>
                            </td>
                            <td>{{ $click->browser ?? 'Unknown' }}</td>
                            <td>
                                @if ($click->country_code)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $click->country_code }}</span>
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-truncate" style="max-width: 150px;" title="{{ $click->referrer_domain }}">
                                {{ $click->referrer_domain ?: 'Direct' }}
                            </td>
                            <td>
                                @if ($click->is_bot)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Bot</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Human</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top d-flex justify-content-end">
            {{ $clicks->links() }}
        </div>
    @else
        <x-empty-state icon="bi-activity" title="No Click Logs Available" description="Events will appear here as users access links." />
    @endif
</x-card>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const trendEl = document.getElementById('analyticsTrendChart');
    if (trendEl && window.Chart) {
        new Chart(trendEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: @json($timeseries['labels']),
                datasets: [
                    {
                        label: 'Human Visitors',
                        data: @json($timeseries['human']),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#2563eb',
                    },
                    {
                        label: 'Bot Crawlers',
                        data: @json($timeseries['bots']),
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 2,
                        tension: 0.35,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { boxWidth: 12, font: { size: 12 } }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endpush
