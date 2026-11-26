@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Overview Dashboard</h4>
        <p class="text-secondary small mb-0">
            Welcome back, {{ auth()->user()->name }}. Real-time privacy-conscious link traffic &amp; analytics.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <!-- Date Period Filter -->
        <div class="btn-group btn-group-sm bg-white shadow-xs rounded border" role="group" aria-label="Date range selection">
            <a href="{{ route('dashboard', ['period' => 'today']) }}" class="btn btn-sm {{ $period === 'today' ? 'btn-primary' : 'btn-light border-0' }}">Today</a>
            <a href="{{ route('dashboard', ['period' => '7d']) }}" class="btn btn-sm {{ $period === '7d' ? 'btn-primary' : 'btn-light border-0' }}">7 Days</a>
            <a href="{{ route('dashboard', ['period' => '30d']) }}" class="btn btn-sm {{ $period === '30d' ? 'btn-primary' : 'btn-light border-0' }}">30 Days</a>
            <a href="{{ route('dashboard', ['period' => 'all']) }}" class="btn btn-sm {{ $period === 'all' ? 'btn-primary' : 'btn-light border-0' }}">All Time</a>
        </div>

        <a href="{{ route('qr.index') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 bg-white">
            <i class="bi bi-qr-code"></i>
            <span>QR Studio</span>
        </a>

        <a href="{{ route('links.create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm">
            <i class="bi bi-plus-lg"></i>
            <span>New Link</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<!-- KPI Metric Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Total Links"
            value="{{ number_format($totalLinks) }}"
            icon="bi-link-45deg"
            icon-bg="bg-primary-subtle"
            icon-color="text-primary"
            badge-text="{{ $activeLinks }} Active"
            badge-color="primary"
            subtext="{{ $expiredLinks }} Expired"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Total Clicks"
            value="{{ number_format($summary['total_clicks']) }}"
            icon="bi-cursor-fill"
            icon-bg="bg-info-subtle"
            icon-color="text-info"
            badge-text="HTTP 302"
            badge-color="info"
            subtext="{{ number_format($summary['human_clicks']) }} Human &middot; {{ number_format($summary['bot_clicks']) }} Bot"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Human Visitors"
            value="{{ number_format($summary['unique_visitors']) }}"
            icon="bi-people-fill"
            icon-bg="bg-success-subtle"
            icon-color="text-success"
            badge-text="HMAC Protected"
            badge-color="success"
            subtext="{{ number_format($summary['unique_ips']) }} Unique IPs (Hashed)"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Bot Traffic"
            value="{{ number_format($summary['bot_clicks']) }}"
            icon="bi-robot"
            icon-bg="bg-warning-subtle"
            icon-color="text-warning"
            badge-text="{{ $summary['bot_percentage'] }}% of traffic"
            badge-color="warning"
            subtext="Automated scanners & bots"
        />
    </div>
</div>

<!-- Charts Section: Line Chart + Doughnut Chart -->
<div class="row g-4 mb-4">
    <!-- Traffic Trend Line Chart -->
    <div class="col-lg-8">
        <x-card title="Traffic Trend" subtitle="Daily human visitors vs. automated bots ({{ $period }})">
            @if ($summary['total_clicks'] > 0)
                <div style="height: 300px; position: relative;">
                    <canvas id="trafficTrendChart"></canvas>
                </div>
            @else
                <x-empty-state
                    icon="bi-graph-up"
                    title="No Traffic Recorded In This Period"
                    description="When visitors click your short links, daily traffic volume and bot filters will render here in real time."
                >
                    <a href="{{ route('links.create') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-circle"></i>
                        <span>Create Short Link</span>
                    </a>
                </x-empty-state>
            @endif
        </x-card>
    </div>

    <!-- Device Types Doughnut Chart -->
    <div class="col-lg-4">
        <x-card title="Device Distribution" subtitle="Visitor hardware breakdown">
            @if (count($devices) > 0)
                <div style="height: 220px; position: relative;" class="mb-3">
                    <canvas id="deviceBreakdownChart"></canvas>
                </div>
                <div class="list-group list-group-flush small">
                    @foreach ($devices as $dev)
                        <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                            <span class="text-dark fw-medium">{{ $dev['type'] }}</span>
                            <span class="badge bg-light text-secondary border font-monospace">{{ $dev['count'] }} ({{ $dev['percentage'] }}%)</span>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state
                    icon="bi-laptop"
                    title="No Device Data"
                    description="Device analytics will appear once traffic is received."
                />
            @endif
        </x-card>
    </div>
</div>

<!-- Middle Section: Top Links & Geo/Referrer Breakdowns -->
<div class="row g-4 mb-4">
    <!-- Top Performing Links -->
    <div class="col-lg-8">
        <x-card title="Top Performing Links" subtitle="Ranked by human clicks in selected period">
            @if (count($topLinks) > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Short Link &amp; Title</th>
                                <th>Original URL</th>
                                <th class="text-end">Clicks</th>
                                <th class="text-end">Unique Visitors</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($topLinks as $link)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $link['title'] }}</div>
                                        <a href="{{ url('/' . $link['slug']) }}" target="_blank" class="font-monospace text-primary text-decoration-none">
                                            /{{ $link['slug'] }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="text-truncate d-inline-block text-muted" style="max-width: 240px;" title="{{ $link['original_url'] }}">
                                            {{ $link['original_url'] }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-dark font-monospace">
                                        {{ number_format($link['clicks_count']) }}
                                    </td>
                                    <td class="text-end text-muted font-monospace">
                                        {{ number_format($link['unique_visitors']) }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('links.show', $link['id']) }}" class="btn btn-sm btn-light border py-1 px-2" title="View details">
                                            <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state
                    icon="bi-link-45deg"
                    title="No Link Activity Yet"
                    description="Create short links and share them to track performance rankings."
                >
                    <a href="{{ route('links.create') }}" class="btn btn-sm btn-primary">Create Short Link</a>
                </x-empty-state>
            @endif
        </x-card>
    </div>

    <!-- Country & Referrers Card -->
    <div class="col-lg-4">
        <x-card title="Audience Insights" subtitle="Top countries &amp; traffic channels">
            <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2">Top Countries</h6>
            <div class="list-group list-group-flush small mb-3">
                @forelse ($topCountries as $c)
                    <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                        <span class="text-dark fw-medium">{{ $c['name'] }}</span>
                        <span class="badge bg-light text-secondary border font-monospace">{{ $c['count'] }} ({{ $c['percentage'] }}%)</span>
                    </div>
                @empty
                    <div class="text-muted small py-1">No geographic data recorded.</div>
                @endforelse
            </div>

            <h6 class="fw-bold fs-8 text-uppercase text-muted letter-spacing-1 mb-2 border-top pt-2">Top Referrers</h6>
            <div class="list-group list-group-flush small mb-3">
                @forelse ($topReferrers as $ref)
                    <div class="list-group-item px-0 py-1.5 d-flex align-items-center justify-content-between">
                        <span class="text-dark fw-medium text-truncate" style="max-width: 180px;" title="{{ $ref['domain'] }}">
                            {{ $ref['domain'] }}
                        </span>
                        <span class="badge bg-light text-secondary border font-monospace">{{ $ref['count'] }}</span>
                    </div>
                @empty
                    <div class="text-muted small py-1">No referrer sources recorded.</div>
                @endforelse
            </div>

            <!-- Privacy Safeguard Status -->
            <div class="pt-2 border-top small">
                <div class="d-flex align-items-center justify-content-between text-muted">
                    <span class="d-flex align-items-center gap-1.5">
                        <i class="bi bi-shield-check text-success"></i>
                        <span class="text-dark">IP Anonymization</span>
                    </span>
                    <span class="badge bg-success-subtle text-success border">HMAC-SHA256</span>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- Recent Clicks Activity Feed -->
<x-card title="Recent Traffic Activity" subtitle="Real-time log of recent redirect events">
    @if ($recentClicks->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Time</th>
                        <th>Target Link</th>
                        <th>Visitor Hash</th>
                        <th>Device &amp; OS</th>
                        <th>Browser</th>
                        <th>Location</th>
                        <th>Classification</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentClicks as $click)
                        <tr>
                            <td class="text-nowrap text-muted font-monospace fs-8">
                                {{ $click->clicked_at ? $click->clicked_at->diffForHumans() : 'Just now' }}
                            </td>
                            <td>
                                @if ($click->link)
                                    <a href="{{ route('links.show', $click->link) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $click->link->title ?: $click->link->slug }}
                                    </a>
                                @else
                                    <span class="text-muted">[Deleted Link]</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border font-monospace fs-8" title="{{ $click->visitor_hash }}">
                                    {{ substr($click->visitor_hash ?? 'unknown', 0, 8) }}...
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
                                    <span class="text-muted">{{ $click->country_name }}</span>
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($click->is_bot)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Bot / Crawler</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Human Visitor</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <x-empty-state
            icon="bi-activity"
            title="No Activity Yet"
            description="Recent visits will appear in this feed automatically as users interact with your links."
        />
    @endif
</x-card>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Line Chart: Traffic Trend
    const trendEl = document.getElementById('trafficTrendChart');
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

    // 2. Doughnut Chart: Device Breakdown
    const deviceEl = document.getElementById('deviceBreakdownChart');
    if (deviceEl && window.Chart && @json(count($devices)) > 0) {
        new Chart(deviceEl.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: @json(array_column($devices, 'type')),
                datasets: [{
                    data: @json(array_column($devices, 'count')),
                    backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 11 } }
                    }
                },
                cutout: '68%',
            }
        });
    }
});
</script>
@endpush
