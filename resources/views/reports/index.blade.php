@extends('layouts.app')

@section('title', 'Reports & CSV Export')
@section('breadcrumb', 'Reports')

@section('header')
<div class="container-fluid px-3 px-lg-4 pt-3">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold text-dark mb-0">Reports &amp; Data Export Center</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fs-8">
                    CSV &amp; Security
                </span>
            </div>
            <p class="text-secondary small mb-0">
                Export raw click events, geographic metrics, UTM parameters, and short link catalogs with automatic CSV formula injection protection.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('qr.library') }}" class="btn btn-light border btn-sm shadow-xs">
                <i class="bi bi-collection me-1 text-primary"></i>QR Library
            </a>
            <a href="{{ route('qr.analytics.index') }}" class="btn btn-outline-primary btn-sm shadow-xs">
                <i class="bi bi-bar-chart-fill me-1"></i>QR Analytics
            </a>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="container-fluid px-3 px-lg-4 pb-4">
<!-- Quick Export Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100 border shadow-xs bg-white p-4 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle" style="width: 44px; height: 44px;">
                    <i class="bi bi-file-earmark-spreadsheet fs-5"></i>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Full Log</span>
            </div>
            <h6 class="fw-bold mb-1 text-dark">All-Time Click Events</h6>
            <p class="text-muted small mb-4">Complete chronological click records with visitor hashes, geo coordinates, and UTM campaign tags.</p>
            <div class="mt-auto">
                <a href="{{ route('reports.export.clicks', ['period' => 'all']) }}" class="btn btn-sm btn-primary w-100 py-2 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-xs">
                    <i class="bi bi-download"></i>
                    <span>Export All Clicks ({{ number_format($totalClicks) }})</span>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100 border shadow-xs bg-white p-4 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-inline-flex align-items-center justify-content-center bg-info-subtle text-info rounded-circle" style="width: 44px; height: 44px;">
                    <i class="bi bi-calendar3 fs-5"></i>
                </div>
                <span class="badge bg-info-subtle text-info border border-info-subtle">Recent</span>
            </div>
            <h6 class="fw-bold mb-1 text-dark">Last 30 Days Traffic</h6>
            <p class="text-muted small mb-4">Recent 30-day traffic events scoped for monthly performance reviews and marketing reporting.</p>
            <div class="mt-auto">
                <a href="{{ route('reports.export.clicks', ['period' => '30d']) }}" class="btn btn-sm btn-outline-info w-100 py-2 d-inline-flex align-items-center justify-content-center gap-1.5">
                    <i class="bi bi-download"></i>
                    <span>Export Last 30 Days</span>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100 border shadow-xs bg-white p-4 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle" style="width: 44px; height: 44px;">
                    <i class="bi bi-link-45deg fs-5"></i>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle">Catalog</span>
            </div>
            <h6 class="fw-bold mb-1 text-dark">Links Master Summary</h6>
            <p class="text-muted small mb-4">Full inventory of short links, destinations, active statuses, total clicks, and expiration rules.</p>
            <div class="mt-auto">
                <a href="{{ route('reports.export.links') }}" class="btn btn-sm btn-outline-success w-100 py-2 d-inline-flex align-items-center justify-content-center gap-1.5">
                    <i class="bi bi-download"></i>
                    <span>Export Links ({{ number_format($totalLinks) }})</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Custom Filtered Export Form -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <x-card class="h-100 mb-0" title="Custom Filtered CSV Export" subtitle="Select specific criteria for tailored reports">
            <form method="GET" action="{{ route('reports.export.clicks') }}">
                <div class="row g-3">
                    <!-- Period Selection -->
                    <div class="col-sm-6">
                        <label for="period" class="form-label fw-semibold text-dark small">Time Period</label>
                        <select name="period" id="period" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                            <option value="all">All Time</option>
                            <option value="today">Today Only</option>
                            <option value="7d">Last 7 Days</option>
                            <option value="30d">Last 30 Days</option>
                            <option value="90d">Last 90 Days</option>
                            <option value="custom">Custom Date Range</option>
                        </select>
                    </div>

                    <!-- Target Link Filter -->
                    <div class="col-sm-6">
                        <label for="link_id" class="form-label fw-semibold text-dark small">Link Filter</label>
                        <select name="link_id" id="link_id" class="form-select form-select-sm">
                            <option value="">&mdash; All Short Links &mdash;</option>
                            @foreach ($links as $link)
                                <option value="{{ $link->id }}">{{ $link->title ?: $link->slug }} (/{{ $link->slug }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Custom Dates (hidden by default) -->
                    <div class="col-sm-6 d-none" id="customStartDateWrapper">
                        <label for="start_date" class="form-label fw-semibold text-dark small">Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-sm-6 d-none" id="customEndDateWrapper">
                        <label for="end_date" class="form-label fw-semibold text-dark small">End Date</label>
                        <input type="date" name="end_date" id="end_date" class="form-control form-control-sm">
                    </div>

                    <!-- Include Bots Checkbox -->
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_bots" value="1" id="include_bots" checked>
                            <label class="form-check-label small text-secondary" for="include_bots">
                                Include automated bot and search crawler clicks (identified via bot heuristics)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs">
                        <i class="bi bi-file-earmark-arrow-down"></i>
                        <span>Generate &amp; Stream CSV</span>
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    <!-- Security & Safeguards Sidebar -->
    <div class="col-lg-4">
        <x-card class="h-100 mb-0" title="Export Protections" subtitle="Data safety and compliance rules">
            <div class="list-group list-group-flush small">
                <div class="list-group-item px-0 py-2.5">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-shield-check text-success fs-6"></i>
                        <span class="fw-semibold text-dark">Formula Injection Defense</span>
                    </div>
                    <p class="text-muted fs-8 mb-0">
                        Any cell value beginning with sensitive characters (<code>=</code>, <code>+</code>, <code>-</code>, <code>@</code>, tabs) is automatically escaped with a leading quote to neutralize Microsoft Excel / Spreadsheet DDE execution.
                    </p>
                </div>

                <div class="list-group-item px-0 py-2.5">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-eye-slash text-primary fs-6"></i>
                        <span class="fw-semibold text-dark">Zero Raw IP Storage</span>
                    </div>
                    <p class="text-muted fs-8 mb-0">
                        All exports contain cryptographically salted HMAC hashes only. Raw visitor IP addresses are never exported or stored.
                    </p>
                </div>

                <div class="list-group-item px-0 py-2.5">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-filetype-csv text-info fs-6"></i>
                        <span class="fw-semibold text-dark">Streaming Memory Shield</span>
                    </div>
                    <p class="text-muted fs-8 mb-0">
                        Datasets are streamed via chunked database cursors directly to the HTTP output buffer, ensuring zero server memory exhaustion even on large datasets.
                    </p>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- QR Studio Complete Backup & Restore -->
<div class="card border shadow-xs bg-white rounded-4 p-4">
    <div class="row g-3 align-items-center">
        <div class="col-lg-6">
            <h6 class="fw-bold text-dark mb-1">
                <i class="bi bi-shield-check text-primary me-1.5"></i>
                QR Code Studio Backup &amp; Instant Restore
            </h6>
            <p class="text-muted small mb-3">
                Save or migrate every QR Code (preserving exact <code>/r/{code}</code> URLs, visual styles, and scan counts) between local &amp; live deployments.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('qr.backup.json') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-filetype-json"></i>
                    <span>Export QR Backup (JSON)</span>
                </a>
                <a href="{{ route('qr.backup.download') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-file-earmark-zip"></i>
                    <span>Export Full Archive (ZIP)</span>
                </a>
            </div>
        </div>
        <div class="col-lg-6">
            <form method="POST" action="{{ route('qr.backup.restore') }}" enctype="multipart/form-data" class="p-3 bg-light border rounded-3">
                @csrf
                <label for="reports_backup_file" class="form-label small fw-semibold text-dark mb-1">Restore / Sync QR Backup JSON</label>
                <div class="input-group input-group-sm">
                    <input type="file" name="backup_file" id="reports_backup_file" accept=".json,application/json" class="form-control" required>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-arrow-repeat me-1"></i>Restore QRs
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
function toggleCustomDates(val) {
    const start = document.getElementById('customStartDateWrapper');
    const end = document.getElementById('customEndDateWrapper');
    if (val === 'custom') {
        start.classList.remove('d-none');
        end.classList.remove('d-none');
    } else {
        start.classList.add('d-none');
        end.classList.add('d-none');
    }
}
</script>
@endpush
