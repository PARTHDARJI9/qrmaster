@extends('layouts.app')

@section('title', $qrCode->name . ' - Analytics')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    {{-- Breadcrumb & Back Button --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 fs-8">
                <li class="breadcrumb-item"><a href="{{ route('qr.library') }}" class="text-decoration-none">QR Library</a></li>
                <li class="breadcrumb-item"><a href="{{ route('qr.analytics.index') }}" class="text-decoration-none">Analytics</a></li>
                <li class="breadcrumb-item active text-truncate" style="max-width: 250px;">{{ $qrCode->name }}</li>
            </ol>
        </nav>
        <a href="{{ route('qr.library') }}" class="btn btn-light btn-sm border shadow-xs d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Library</span>
        </a>
    </div>

    {{-- QR Profile Header Card --}}
    <div class="card border shadow-sm rounded-4 bg-white p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-start gap-4">
            {{-- QR Thumbnail --}}
            <div class="p-2 border rounded-3 bg-light text-center flex-shrink-0 shadow-xs" style="width: 130px; height: 130px;">
                @if ($qrThumbnail)
                    <img src="{{ $qrThumbnail }}" alt="{{ $qrCode->name }}" class="img-fluid rounded bg-white p-1" style="max-width: 110px; max-height: 110px;">
                @else
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                        <i class="bi bi-qr-code fs-1"></i>
                    </div>
                @endif
            </div>

            {{-- QR Info & Badges --}}
            <div class="flex-grow-1 min-width-0">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="badge {{ $qrCode->isDynamic() ? 'bg-primary' : 'bg-secondary' }} rounded-pill px-2.5 py-1">
                        {{ ucfirst($qrCode->mode) }} QR
                    </span>
                    <span class="badge bg-light text-dark border px-2.5 py-1 text-uppercase fs-9">
                        {{ $qrCode->type }}
                    </span>
                    @if ($qrCode->status === 'active')
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">Active</span>
                    @elseif ($qrCode->status === 'paused')
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1">Paused</span>
                    @elseif ($qrCode->status === 'archived')
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1">Archived</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1">{{ ucfirst($qrCode->status) }}</span>
                    @endif

                    @if ($qrCode->folder)
                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                            <i class="bi bi-folder-fill me-1"></i>{{ $qrCode->folder->name }}
                        </span>
                    @endif
                </div>

                <h1 class="h4 fw-bold text-dark text-truncate mb-2" title="{{ $qrCode->name }}">
                    {{ $qrCode->name }}
                </h1>

                {{-- Destination Details --}}
                <div class="fs-8 text-muted mb-3">
                    @if ($qrCode->isDynamic())
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="text-primary fw-medium font-monospace">/r/{{ $qrCode->public_id }}</span>
                            <span>&rarr;</span>
                            <a href="{{ $qrCode->destination_url }}" target="_blank" class="text-decoration-none text-dark fw-semibold text-truncate" style="max-width: 480px;">
                                {{ $qrCode->destination_url }}
                                <i class="bi bi-box-arrow-up-right fs-9 ms-1 text-muted"></i>
                            </a>
                        </div>
                    @else
                        <div><strong class="text-dark">Payload:</strong> {{ $qrCode->content_payload }}</div>
                    @endif
                </div>

                {{-- Quick Header Actions --}}
                <div class="d-flex align-items-center gap-2 flex-wrap pt-2 border-top">
                    <a href="{{ route('qr.edit', $qrCode) }}" class="btn btn-primary btn-xs shadow-xs">
                        <i class="bi bi-sliders me-1"></i> Edit QR &amp; Design
                    </a>
                    <a href="{{ route('qr.export.show', $qrCode) }}" class="btn btn-outline-primary btn-xs shadow-xs">
                        <i class="bi bi-printer me-1"></i> Export &amp; Print
                    </a>
                    <a href="{{ route('qr.download.file', [$qrCode, 'svg']) }}" class="btn btn-outline-secondary btn-xs shadow-xs">
                        <i class="bi bi-download me-1"></i> SVG
                    </a>
                    <a href="{{ route('qr.download.file', [$qrCode, 'png']) }}" class="btn btn-outline-secondary btn-xs shadow-xs">
                        <i class="bi bi-file-earmark-image me-1"></i> PNG
                    </a>
                    @if ($qrCode->isDynamic())
                        <button type="button" class="btn btn-light btn-xs border shadow-xs" data-bs-toggle="modal" data-bs-target="#editDestModal">
                            <i class="bi bi-link-45deg me-1"></i> Quick Update URL
                        </button>
                    @endif
                    <button type="button" onclick="window.location.reload()" class="btn btn-light btn-xs border shadow-xs ms-auto">
                        <i class="bi bi-arrow-clockwise text-primary me-1"></i> Refresh Counts
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Period Filter Toolbar for this QR --}}
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-1.5 flex-wrap">
            <span class="text-muted fs-8 fw-semibold me-1">Timeframe:</span>
            <div class="btn-group btn-group-sm border rounded shadow-sm bg-white" role="group">
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => 'today']) }}" class="btn {{ $period === 'today' ? 'btn-primary' : 'btn-light' }}">Today</a>
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => 'yesterday']) }}" class="btn {{ $period === 'yesterday' ? 'btn-primary' : 'btn-light' }}">Yesterday</a>
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => '7d']) }}" class="btn {{ $period === '7d' ? 'btn-primary' : 'btn-light' }}">7 Days</a>
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => '30d']) }}" class="btn {{ $period === '30d' ? 'btn-primary' : 'btn-light' }}">30 Days</a>
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => '90d']) }}" class="btn {{ $period === '90d' ? 'btn-primary' : 'btn-light' }}">90 Days</a>
                <a href="{{ route('qr.analytics.show', [$qrCode, 'period' => 'all']) }}" class="btn {{ $period === 'all' ? 'btn-primary' : 'btn-light' }}">All Time</a>
            </div>
        </div>
        <span class="badge bg-light text-muted border px-2.5 py-1">
            Created {{ $qrCode->created_at->format('M d, Y') }} ({{ $qrCode->created_at->diffForHumans() }})
        </span>
    </div>

    {{-- Individual KPI Stats for this QR --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="text-muted fs-8 fw-semibold text-uppercase">Scans in Period</div>
                <div id="qrm-show-period-scans" class="h3 fw-bold text-dark mt-2 mb-0">{{ number_format($summary['total_scans']) }}</div>
                <div id="qrm-show-lifetime-scans" class="fs-9 text-muted mt-1">Lifetime total: {{ number_format($qrCode->scan_count) }} scans</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="text-success fs-8 fw-semibold text-uppercase">Unique Visitors</div>
                <div id="qrm-show-unique-scans" class="h3 fw-bold text-success mt-2 mb-0">{{ number_format($summary['unique_scans']) }}</div>
                <div class="fs-9 text-muted mt-1">Distinct cryptographic visitor tokens</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="text-primary fs-8 fw-semibold text-uppercase">Mobile Scans</div>
                <div id="qrm-show-mobile-pct" class="h3 fw-bold text-primary mt-2 mb-0">{{ $summary['mobile_percentage'] }}%</div>
                <div id="qrm-show-mobile-scans" class="fs-9 text-muted mt-1">{{ number_format($summary['mobile_scans']) }} mobile interactions</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="text-secondary fs-8 fw-semibold text-uppercase">Scan Limit</div>
                @if ($qrCode->scan_limit)
                    <div class="h3 fw-bold text-dark mt-2 mb-0">{{ $qrCode->scan_count }} / {{ $qrCode->scan_limit }}</div>
                    <div class="progress mt-2" style="height: 6px;">
                        @php $pct = min(100, round(($qrCode->scan_count / $qrCode->scan_limit) * 100)); @endphp
                        <div class="progress-bar bg-warning" style="width: {{ $pct }}%"></div>
                    </div>
                @else
                    <div class="h3 fw-bold text-dark mt-2 mb-0">&infin;</div>
                    <div class="fs-9 text-muted mt-1">Unlimited scans allowed</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Main Visualizations: Daily Scan Line Chart & Device Category --}}
    <div class="row g-4 mb-4">
        {{-- Scan Activity Timeline --}}
        <div class="col-12 col-xl-8">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Daily Scan Activity for this QR Code</h6>
                    <small class="text-muted">Total scans and unique visitor trendline</small>
                </div>
                <div class="card-body p-4">
                    <div style="height: 280px;">
                        <canvas id="qrSingleTimelineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Device Distribution Donut --}}
        <div class="col-12 col-xl-4">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Device Breakdown</h6>
                    <small class="text-muted">Scanning hardware</small>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div style="height: 200px;">
                        <canvas id="qrSingleDeviceChart"></canvas>
                    </div>
                    <div class="mt-3 pt-3 border-top text-center fs-8">
                        @foreach ($deviceBreakdown as $dev)
                            <span class="badge bg-light text-dark border me-1">{{ $dev['category'] }}: {{ $dev['count'] }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secondary Row: Hourly Heatmap & OS/Browser Breakdown --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Peak Scanning Hours (24-Hour Cycle)</h6>
                    <small class="text-muted">Distribution of scans across the day</small>
                </div>
                <div class="card-body p-4">
                    <div style="height: 220px;">
                        <canvas id="qrSingleHourlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">Operating Systems &amp; Browsers</h6>
                    <small class="text-muted">Visitor platform insights</small>
                </div>
                <div class="card-body p-4">
                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2">Operating Systems</h6>
                    <div class="mb-3">
                        @forelse ($osBreakdown as $os)
                            <div class="d-flex align-items-center justify-content-between mb-1 fs-8">
                                <span>{{ $os['os'] }}</span>
                                <span class="text-muted">{{ $os['count'] }} ({{ $os['percentage'] }}%)</span>
                            </div>
                            <div class="progress mb-2" style="height: 5px;">
                                <div class="progress-bar bg-primary" style="width: {{ $os['percentage'] }}%"></div>
                            </div>
                        @empty
                            <div class="text-muted fs-8">No OS data recorded.</div>
                        @endforelse
                    </div>

                    <h6 class="fs-8 fw-semibold text-uppercase text-muted mb-2 pt-2 border-top">Browsers</h6>
                    <div>
                        @forelse ($browserBreakdown as $b)
                            <div class="d-flex align-items-center justify-content-between mb-1 fs-8">
                                <span>{{ $b['browser'] }}</span>
                                <span class="text-muted">{{ $b['count'] }} ({{ $b['percentage'] }}%)</span>
                            </div>
                            <div class="progress mb-2" style="height: 5px;">
                                <div class="progress-bar bg-info" style="width: {{ $b['percentage'] }}%"></div>
                            </div>
                        @empty
                            <div class="text-muted fs-8">No browser data recorded.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Paginated Recent Scan Log Table for this QR --}}
    <div class="card border shadow-sm rounded-3 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0">Detailed Scan Log for "{{ $qrCode->name }}"</h6>
            <span id="qrm-show-log-badge" class="badge bg-light text-muted border">Showing {{ $recentScans->count() }} Scans</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-8">
                <thead class="table-light text-uppercase text-muted">
                    <tr>
                        <th class="ps-4">Timestamp</th>
                        <th>Device &amp; OS</th>
                        <th>Browser</th>
                        <th>Country</th>
                        <th>Visitor Token</th>
                        <th class="text-center">Unique Visitor?</th>
                        <th class="text-end pe-4">Referrer</th>
                    </tr>
                </thead>
                <tbody id="qrm-show-recent-scans-tbody" class="divide-y">
                    @forelse ($recentScans as $scan)
                        <tr>
                            <td class="ps-4 text-nowrap">
                                <div class="fw-semibold text-dark">{{ $scan->scanned_at->format('M d, Y H:i:s') }}</div>
                                <small class="text-muted">{{ $scan->scanned_at->diffForHumans() }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ ucfirst($scan->device_category ?? 'Other') }}</span>
                                <span class="text-muted ms-1">{{ $scan->os ?? 'Unknown' }}</span>
                            </td>
                            <td>{{ $scan->browser ?? 'Unknown' }}</td>
                            <td>
                                @if ($scan->country_code)
                                    <span class="badge bg-light text-dark border">{{ strtoupper($scan->country_code) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace text-muted fs-9" title="{{ $scan->visitor_hash }}">
                                    {{ substr($scan->visitor_hash, 0, 12) }}...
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
                            <td colspan="7" class="text-center text-muted py-5">
                                No scan records found for this QR code in the selected date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($recentScans->hasPages())
            <div class="card-footer bg-white border-top py-2 px-4 d-flex justify-content-end">
                {{ $recentScans->links() }}
            </div>
        @endif
    </div>

    {{-- Edit Destination Modal for Dynamic QR --}}
    @if ($qrCode->isDynamic())
        <div class="modal fade" id="editDestModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <form method="POST" action="{{ route('qr.destination.update', $qrCode) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-bottom px-4 py-3">
                            <h5 class="modal-title fw-bold">Update Destination URL</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <p class="text-muted small mb-3">
                                Changing the destination updates where users land when scanning <code>/r/{{ $qrCode->public_id }}</code>. The physical printed QR code does not change.
                            </p>
                            <label class="form-label small fw-semibold text-muted">New Destination URL</label>
                            <input type="url" name="destination_url" class="form-control" value="{{ $qrCode->destination_url }}" required>
                        </div>
                        <div class="modal-footer border-top px-4 py-2.5 bg-light">
                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Save Destination</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
window.QRM_LIVE_QUERY = @json('?charts=1&qr_code_id=' . $qrCode->id . '&period=' . urlencode($period) . ($startDate ? '&start_date=' . urlencode($startDate) : '') . ($endDate ? '&end_date=' . urlencode($endDate) : ''));

document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    let singleTimelineChart = null;
    let singleDeviceChart = null;
    let singleHourlyChart = null;

    // 1. Single QR Timeline Chart
    const timeCtx = document.getElementById('qrSingleTimelineChart');
    if (timeCtx) {
        singleTimelineChart = new Chart(timeCtx, {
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
                    },
                    {
                        label: 'Unique Visitors',
                        data: @json($timeSeries['unique']),
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderDash: [4, 4],
                        borderWidth: 2,
                        pointRadius: 2.5,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Single QR Device Donut
    const devCtx = document.getElementById('qrSingleDeviceChart');
    if (devCtx) {
        const dData = @json($deviceBreakdown);
        singleDeviceChart = new Chart(devCtx, {
            type: 'doughnut',
            data: {
                labels: dData.map(d => d.category),
                datasets: [{
                    data: dData.map(d => d.count),
                    backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#64748b'],
                    borderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                cutout: '70%',
            }
        });
    }

    // 3. Single QR Hourly Distribution Bar Chart
    const hourCtx = document.getElementById('qrSingleHourlyChart');
    if (hourCtx) {
        singleHourlyChart = new Chart(hourCtx, {
            type: 'bar',
            data: {
                labels: @json($hourly['labels']),
                datasets: [{
                    data: @json($hourly['counts']),
                    backgroundColor: 'rgba(37, 99, 235, 0.65)',
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Real-time zero-refresh live stats listener for this QR code
    window.addEventListener('qrm:live-stats', function (e) {
        const data = e.detail;
        if (!data || !data.summary) return;

        const elPeriod = document.getElementById('qrm-show-period-scans');
        const elLifetime = document.getElementById('qrm-show-lifetime-scans');
        const elUnique = document.getElementById('qrm-show-unique-scans');
        const elMobPct = document.getElementById('qrm-show-mobile-pct');
        const elMobScans = document.getElementById('qrm-show-mobile-scans');
        const elBadge = document.getElementById('qrm-show-log-badge');

        if (elPeriod) elPeriod.textContent = Number(data.summary.total_scans || 0).toLocaleString();
        if (elLifetime) elLifetime.textContent = `Lifetime total: ${Number(data.qr_scan_count || 0).toLocaleString()} scans`;
        if (elUnique) elUnique.textContent = Number(data.summary.unique_scans || 0).toLocaleString();
        if (elMobPct) elMobPct.textContent = `${data.summary.mobile_percentage || 0}%`;
        if (elMobScans) elMobScans.textContent = `${Number(data.summary.mobile_scans || 0).toLocaleString()} mobile interactions`;

        if (singleTimelineChart && data.time_series) {
            singleTimelineChart.data.labels = data.time_series.labels;
            singleTimelineChart.data.datasets[0].data = data.time_series.total;
            singleTimelineChart.data.datasets[1].data = data.time_series.unique;
            singleTimelineChart.update('none');
        }

        if (singleDeviceChart && Array.isArray(data.device_breakdown)) {
            singleDeviceChart.data.labels = data.device_breakdown.map(d => d.category);
            singleDeviceChart.data.datasets[0].data = data.device_breakdown.map(d => d.count);
            singleDeviceChart.update('none');
        }

        if (singleHourlyChart && data.hourly) {
            singleHourlyChart.data.labels = data.hourly.labels;
            singleHourlyChart.data.datasets[0].data = data.hourly.counts;
            singleHourlyChart.update('none');
        }

        const tbody = document.getElementById('qrm-show-recent-scans-tbody');
        if (tbody && Array.isArray(data.recent_scans) && data.recent_scans.length > 0) {
            if (elBadge) elBadge.textContent = `Showing ${data.recent_scans.length} Scans`;
            tbody.innerHTML = data.recent_scans.map(scan => `
                <tr>
                    <td class="ps-4 text-nowrap">
                        <div class="fw-semibold text-dark">${escapeHtml(scan.exact_time)}</div>
                        <small class="text-muted">${escapeHtml(scan.time_ago)}</small>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">${escapeHtml(scan.device_category)}</span>
                        <span class="text-muted ms-1">${escapeHtml(scan.os)}</span>
                    </td>
                    <td>${escapeHtml(scan.browser)}</td>
                    <td>
                        ${scan.country_code ? `<span class="badge bg-light text-dark border">${escapeHtml(scan.country_code)}</span>` : '<span class="text-muted">-</span>'}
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
