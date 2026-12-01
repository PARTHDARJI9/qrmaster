@extends('layouts.app')

@section('title', 'QR Code Analytics')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    {{-- Header & Period Filter Strip --}}
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold text-dark mb-0">QR Code Analytics</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill">
                    {{ ucfirst($period) }} View
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Privacy-preserving scan tracking, device distribution, peak activity hours, and acquisition metrics.
            </p>
        </div>

        {{-- Date Range Selector --}}
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group btn-group-sm border rounded shadow-sm bg-white" role="group">
                <a href="{{ route('qr.analytics.index', ['period' => 'today']) }}"
                   class="btn {{ $period === 'today' ? 'btn-primary' : 'btn-light' }}">Today</a>
                <a href="{{ route('qr.analytics.index', ['period' => 'yesterday']) }}"
                   class="btn {{ $period === 'yesterday' ? 'btn-primary' : 'btn-light' }}">Yesterday</a>
                <a href="{{ route('qr.analytics.index', ['period' => '7d']) }}"
                   class="btn {{ $period === '7d' ? 'btn-primary' : 'btn-light' }}">7 Days</a>
                <a href="{{ route('qr.analytics.index', ['period' => '30d']) }}"
                   class="btn {{ $period === '30d' ? 'btn-primary' : 'btn-light' }}">30 Days</a>
                <a href="{{ route('qr.analytics.index', ['period' => '90d']) }}"
                   class="btn {{ $period === '90d' ? 'btn-primary' : 'btn-light' }}">90 Days</a>
                <a href="{{ route('qr.analytics.index', ['period' => 'all']) }}"
                   class="btn {{ $period === 'all' ? 'btn-primary' : 'btn-light' }}">All Time</a>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm" data-bs-toggle="collapse" data-bs-target="#customDateFilter">
                <i class="bi bi-calendar3 me-1"></i> Custom Range
            </button>

            <a href="{{ route('qr.analytics.geo', ['period' => $period]) }}" class="btn btn-primary btn-sm shadow-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-geo-alt-fill"></i>
                <span>India Geo Map</span>
            </a>

            <button type="button" onclick="window.location.reload()" class="btn btn-light border btn-sm shadow-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-arrow-clockwise text-primary"></i>
                <span>Refresh</span>
            </button>
        </div>
    </div>

    {{-- Custom Date Filter Dropdown Collapse --}}
    <div class="collapse mb-4 {{ $period === 'custom' ? 'show' : '' }}" id="customDateFilter">
        <div class="card border shadow-sm rounded-3 p-3 bg-white">
            <form method="GET" action="{{ route('qr.analytics.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="period" value="custom">
                <div class="col-12 col-sm-5 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate ?? '' }}" required>
                </div>
                <div class="col-12 col-sm-5 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate ?? '' }}" required>
                </div>
                <div class="col-12 col-sm-2 col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm">
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Overview KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted fs-8 fw-semibold text-uppercase">Total Scans</span>
                    <div class="bg-primary-subtle text-primary rounded-circle p-2 d-inline-flex">
                        <i class="bi bi-qr-code fs-6"></i>
                    </div>
                </div>
                <div id="qrm-analytics-total-scans" class="h3 fw-bold text-dark mt-2 mb-0">{{ number_format($summary['total_scans']) }}</div>
                <div class="fs-9 text-muted mt-1">Across all dynamic QR codes</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-success fs-8 fw-semibold text-uppercase">Unique Visitors</span>
                    <div class="bg-success-subtle text-success rounded-circle p-2 d-inline-flex">
                        <i class="bi bi-people fs-6"></i>
                    </div>
                </div>
                <div id="qrm-analytics-unique-scans" class="h3 fw-bold text-success mt-2 mb-0">{{ number_format($summary['unique_scans']) }}</div>
                <div class="fs-9 text-muted mt-1">Deduplicated HMAC visitor tokens</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-indigo fs-8 fw-semibold text-uppercase">Mobile Share</span>
                    <div class="bg-info-subtle text-info rounded-circle p-2 d-inline-flex">
                        <i class="bi bi-phone fs-6"></i>
                    </div>
                </div>
                <div id="qrm-analytics-mobile-pct" class="h3 fw-bold text-primary mt-2 mb-0">{{ $summary['mobile_percentage'] }}%</div>
                <div id="qrm-analytics-mobile-scans" class="fs-9 text-muted mt-1">{{ number_format($summary['mobile_scans']) }} mobile scans</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-warning fs-8 fw-semibold text-uppercase">Top Performer</span>
                    <div class="bg-warning-subtle text-warning rounded-circle p-2 d-inline-flex">
                        <i class="bi bi-trophy fs-6"></i>
                    </div>
                </div>
                <div id="qrm-analytics-top-name" class="h5 fw-bold text-dark mt-2 mb-0 text-truncate" title="{{ $summary['top_qr']?->name ?? 'None' }}">
                    {{ $summary['top_qr']?->name ?? 'No scans yet' }}
                </div>
                <div class="fs-9 text-muted mt-1">
                    @if ($summary['top_qr'])
                        <a href="{{ route('qr.analytics.show', $summary['top_qr']) }}" class="text-decoration-none">View detailed stats &rarr;</a>
                    @else
                        Awaiting initial scan
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Main Visualizations: Daily Scan Activity & Device Distribution --}}
    <div class="row g-4 mb-4">
        {{-- Daily Scan Activity Chart --}}
        <div class="col-12 col-xl-8">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Daily Scan Activity</h6>
                        <small class="text-muted">Total scans vs. unique visitors over time</small>
                    </div>
                    <span class="badge bg-light text-secondary border">Continuous Timeline</span>
                </div>
                <div class="card-body p-4">
                    <div style="height: 300px;">
                        <canvas id="qrScanTimelineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Device Category Donut Chart --}}
        <div class="col-12 col-xl-4">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Device Distribution</h6>
                    <small class="text-muted">Breakdown by scanning device type</small>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div style="height: 220px;" class="position-relative">
                        <canvas id="qrDeviceChart"></canvas>
                    </div>
                    <div class="mt-3 pt-3 border-top">
                        <div class="row g-2 text-center fs-8">
                            @foreach ($deviceBreakdown as $dev)
                                <div class="col-4">
                                    <div class="fw-bold text-dark">{{ $dev['percentage'] }}%</div>
                                    <div class="text-muted">{{ $dev['category'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secondary Visualizations: Peak Scanning Hours & OS/Browser Breakdown --}}
    <div class="row g-4 mb-4">
        {{-- Peak Scanning Hours (00:00 - 23:00) --}}
        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Peak Scanning Hours (00:00 - 23:00)</h6>
                    <small class="text-muted">Identify peak engagement hours throughout the day</small>
                </div>
                <div class="card-body p-4">
                    <div style="height: 240px;">
                        <canvas id="qrHourlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Operating System & Browser Breakdown --}}
        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0">Operating Systems &amp; Browsers</h6>
                    <small class="text-muted">Scanner user agents</small>
                </div>
                <div class="card-body p-4">
                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2">Operating Systems</h6>
                    <div class="mb-4">
                        @forelse ($osBreakdown as $os)
                            <div class="d-flex align-items-center justify-content-between mb-1.5 fs-8">
                                <span class="fw-medium text-dark">{{ $os['os'] }}</span>
                                <span class="text-muted">{{ $os['count'] }} scans ({{ $os['percentage'] }}%)</span>
                            </div>
                            <div class="progress mb-2.5" style="height: 6px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $os['percentage'] }}%"></div>
                            </div>
                        @empty
                            <div class="text-muted fs-8">No OS data captured in this period.</div>
                        @endforelse
                    </div>

                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2 pt-2 border-top">Browsers &amp; Scanner Apps</h6>
                    <div>
                        @forelse ($browserBreakdown as $b)
                            <div class="d-flex align-items-center justify-content-between mb-1.5 fs-8">
                                <span class="fw-medium text-dark">{{ $b['browser'] }}</span>
                                <span class="text-muted">{{ $b['count'] }} scans ({{ $b['percentage'] }}%)</span>
                            </div>
                            <div class="progress mb-2.5" style="height: 6px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: {{ $b['percentage'] }}%"></div>
                            </div>
                        @empty
                            <div class="text-muted fs-8">No browser data captured in this period.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Performing QR Codes & Channels --}}
    <div class="row g-4 mb-4">
        {{-- Top QR Codes Table --}}
        <div class="col-12 col-xl-8">
            <div class="card border shadow-sm rounded-3 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0">Top Performing QR Codes</h6>
                    <a href="{{ route('qr.library') }}" class="btn btn-xs btn-outline-primary">View All in Library</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light fs-8 text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">QR Code</th>
                                <th>Mode &amp; Type</th>
                                <th class="text-center">Total Scans</th>
                                <th class="text-center">Unique</th>
                                <th>Last Scanned</th>
                                <th class="text-end pe-4">Drilldown</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y fs-8">
                            @forelse ($topQRCodes as $item)
                                @php $q = $item['qr_code']; @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $q->name }}</div>
                                        <div class="text-muted font-monospace fs-9">/r/{{ $q->public_id }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border me-1">{{ strtoupper($q->type) }}</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ ucfirst($q->mode) }}</span>
                                    </td>
                                    <td class="text-center fw-bold text-dark">{{ number_format($item['scans']) }}</td>
                                    <td class="text-center text-success fw-semibold">{{ number_format($item['unique_scans']) }}</td>
                                    <td>
                                        <div class="text-dark">{{ $item['last_scanned_at']?->diffForHumans() ?? 'Never' }}</div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('qr.analytics.show', $q) }}" class="btn btn-outline-primary btn-xs">
                                            <i class="bi bi-graph-up me-1"></i> Analytics
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No QR code scan activity recorded in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Geography & Referrer Channels --}}
        <div class="col-12 col-xl-4">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Geography &amp; Referrers</h6>
                    <small class="text-muted">Origin country and incoming channels</small>
                </div>
                <div class="card-body p-4">
                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2">Top Countries</h6>
                    <div class="mb-4">
                        @forelse ($countryBreakdown as $c)
                            <div class="d-flex align-items-center justify-content-between mb-1.5 fs-8">
                                <span class="fw-medium text-dark"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ $c['country_code'] }}</span>
                                <span class="text-muted">{{ $c['count'] }} ({{ $c['percentage'] }}%)</span>
                            </div>
                        @empty
                            <div class="text-muted fs-8">GeoIP country resolution requires MaxMind/GeoIP configuration.</div>
                        @endforelse
                    </div>

                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2 pt-2 border-top">Referrer Channels</h6>
                    <div>
                        @forelse ($referrerBreakdown as $r)
                            <div class="d-flex align-items-center justify-content-between mb-1.5 fs-8">
                                <span class="fw-medium text-dark text-truncate" style="max-width: 180px;">{{ $r['domain'] }}</span>
                                <span class="text-muted">{{ $r['count'] }} scans</span>
                            </div>
                        @empty
                            <div class="text-muted fs-8">Direct device camera scans (no referrer).</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Scan Event Log --}}
    <div class="card border shadow-sm rounded-3 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0">Recent Scan Events</h6>
            <span class="badge bg-light text-muted border">Latest {{ $recentScans->count() }} Scans</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-8">
                <thead class="table-light text-uppercase text-muted">
                    <tr>
                        <th class="ps-4">Time</th>
                        <th>QR Code</th>
                        <th>Device &amp; OS</th>
                        <th>Browser</th>
                        <th>Country</th>
                        <th>Visitor Token</th>
                        <th class="text-center">Unique?</th>
                        <th class="text-end pe-4">Referrer</th>
                    </tr>
                </thead>
                <tbody id="qrm-analytics-recent-scans-tbody" class="divide-y">
                    @forelse ($recentScans as $scan)
                        <tr>
                            <td class="ps-4 text-nowrap">
                                <div class="fw-semibold text-dark">{{ $scan->scanned_at->format('M d, H:i:s') }}</div>
                                <small class="text-muted">{{ $scan->scanned_at->diffForHumans() }}</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $scan->qrCode->name ?? 'Deleted QR' }}</div>
                                <div class="text-muted font-monospace fs-9">/r/{{ $scan->qrCode->public_id ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ ucfirst($scan->device_category ?? 'Other') }}</span>
                                <span class="text-muted ms-1">{{ $scan->os ?? 'Unknown' }}</span>
                            </td>
                            <td>{{ $scan->browser ?? 'Unknown' }}</td>
                            <td>
                                @if ($scan->country_code)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ strtoupper($scan->country_code) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace text-muted fs-9" title="{{ $scan->visitor_hash }}">
                                    {{ substr($scan->visitor_hash, 0, 10) }}...
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($scan->is_unique)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Unique</span>
                                @else
                                    <span class="badge bg-light text-muted border">Repeat</span>
                                @endif
                            </td>
                            <td class="text-end pe-4 text-muted text-truncate" style="max-width: 140px;">
                                {{ $scan->referrer_domain ?: 'Camera Scan' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No recent scans logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Privacy Notice Strip --}}
    <div class="alert alert-light border rounded-3 d-flex align-items-center gap-3 p-3 text-muted fs-8 mb-0 shadow-xs">
        <i class="bi bi-shield-lock-fill text-primary fs-4"></i>
        <div>
            <strong class="text-dark">Privacy-Preserving Scan Architecture:</strong>
            Raw IP addresses are never logged or persisted in database tables. Unique visitor estimations rely on irreversible cryptographic HMAC SHA-256 signatures, ensuring complete compliance with privacy best practices.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
window.QRM_LIVE_QUERY = @json('?charts=1&period=' . urlencode($period) . ($startDate ? '&start_date=' . urlencode($startDate) : '') . ($endDate ? '&end_date=' . urlencode($endDate) : ''));

document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    let timelineChart = null;
    let deviceChart = null;
    let hourlyChart = null;

    // 1. Scan Activity Timeline Chart (Line Chart)
    const timelineCtx = document.getElementById('qrScanTimelineChart');
    if (timelineCtx) {
        timelineChart = new Chart(timelineCtx, {
            type: 'line',
            data: {
                labels: @json($timeSeries['labels']),
                datasets: [
                    {
                        label: 'Total Scans',
                        data: @json($timeSeries['total']),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                    },
                    {
                        label: 'Unique Visitors',
                        data: @json($timeSeries['unique']),
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderDash: [4, 4],
                        borderWidth: 2,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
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

    // 2. Device Breakdown (Donut Chart)
    const deviceCtx = document.getElementById('qrDeviceChart');
    if (deviceCtx) {
        const deviceData = @json($deviceBreakdown);
        deviceChart = new Chart(deviceCtx, {
            type: 'doughnut',
            data: {
                labels: deviceData.map(d => d.category),
                datasets: [{
                    data: deviceData.map(d => d.count),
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
                cutout: '70%',
            }
        });
    }

    // 3. Hourly Scan Distribution (Bar Chart)
    const hourlyCtx = document.getElementById('qrHourlyChart');
    if (hourlyCtx) {
        hourlyChart = new Chart(hourlyCtx, {
            type: 'bar',
            data: {
                labels: @json($hourly['labels']),
                datasets: [{
                    label: 'Scans by Hour',
                    data: @json($hourly['counts']),
                    backgroundColor: 'rgba(37, 99, 235, 0.65)',
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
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

    // Real-time zero-refresh live stats listener
    window.addEventListener('qrm:live-stats', function (e) {
        const data = e.detail;
        if (!data || !data.summary) return;

        const elTotal = document.getElementById('qrm-analytics-total-scans');
        const elUnique = document.getElementById('qrm-analytics-unique-scans');
        const elMobPct = document.getElementById('qrm-analytics-mobile-pct');
        const elMobScans = document.getElementById('qrm-analytics-mobile-scans');
        const elTopName = document.getElementById('qrm-analytics-top-name');

        if (elTotal) elTotal.textContent = Number(data.summary.total_scans || 0).toLocaleString();
        if (elUnique) elUnique.textContent = Number(data.summary.unique_scans || 0).toLocaleString();
        if (elMobPct) elMobPct.textContent = `${data.summary.mobile_percentage || 0}%`;
        if (elMobScans) elMobScans.textContent = `${Number(data.summary.mobile_scans || 0).toLocaleString()} mobile scans`;
        if (elTopName) elTopName.textContent = data.summary.top_qr_name || 'No scans yet';

        if (timelineChart && data.time_series) {
            timelineChart.data.labels = data.time_series.labels;
            timelineChart.data.datasets[0].data = data.time_series.total;
            timelineChart.data.datasets[1].data = data.time_series.unique;
            timelineChart.update('none');
        }

        if (deviceChart && Array.isArray(data.device_breakdown)) {
            deviceChart.data.labels = data.device_breakdown.map(d => d.category);
            deviceChart.data.datasets[0].data = data.device_breakdown.map(d => d.count);
            deviceChart.update('none');
        }

        if (hourlyChart && data.hourly) {
            hourlyChart.data.labels = data.hourly.labels;
            hourlyChart.data.datasets[0].data = data.hourly.counts;
            hourlyChart.update('none');
        }

        const tbody = document.getElementById('qrm-analytics-recent-scans-tbody');
        if (tbody && Array.isArray(data.recent_scans) && data.recent_scans.length > 0) {
            tbody.innerHTML = data.recent_scans.slice(0, 10).map(scan => `
                <tr>
                    <td class="ps-4 text-nowrap">
                        <div class="fw-semibold text-dark">${escapeHtml(scan.exact_time)}</div>
                        <small class="text-muted">${escapeHtml(scan.time_ago)}</small>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">${escapeHtml(scan.qr_name)}</div>
                        <div class="text-muted font-monospace fs-9">/r/${escapeHtml(scan.public_id)}</div>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">${escapeHtml(scan.device_category)}</span>
                        <span class="text-muted ms-1">${escapeHtml(scan.os)}</span>
                    </td>
                    <td>${escapeHtml(scan.browser)}</td>
                    <td>
                        ${scan.country_code ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">${escapeHtml(scan.country_code)}</span>` : '<span class="text-muted">-</span>'}
                    </td>
                    <td><span class="font-monospace text-muted fs-9">${escapeHtml(scan.visitor_token)}</span></td>
                    <td class="text-center">
                        ${scan.is_unique ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Unique</span>' : '<span class="badge bg-light text-muted border">Repeat</span>'}
                    </td>
                    <td class="text-end pe-4 text-muted text-truncate" style="max-width: 140px;">${escapeHtml(scan.referrer)}</td>
                </tr>
            `).join('');
        }
    });
});
</script>
@endpush
