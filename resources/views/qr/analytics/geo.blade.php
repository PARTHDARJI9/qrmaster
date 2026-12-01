@extends('layouts.app')

@section('title', 'Geographic Analytics & India Map')

@push('styles')
<style>
    .qrm-geo-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .qrm-india-map-wrap {
        position: relative;
        background: radial-gradient(circle at 50% 42%, #f8fbff 0%, #eff6ff 100%);
        border: 1px solid #dbeafe;
        border-radius: 0.875rem;
        padding: 0.75rem;
        min-height: 430px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    #qrm-india-svg {
        width: 100%;
        max-width: 510px;
        height: auto;
        max-height: 460px;
        display: block;
    }
    .qrm-state-path {
        stroke: #ffffff;
        stroke-width: 1.1;
        stroke-linejoin: round;
        cursor: pointer;
        transition: fill 0.2s ease, stroke 0.2s ease, transform 0.2s ease, opacity 0.2s ease;
    }
    .qrm-state-path:hover {
        stroke: #1d4ed8;
        stroke-width: 2;
        filter: brightness(0.95);
    }
    .qrm-state-path.is-selected {
        stroke: #d97706 !important;
        stroke-width: 2.5 !important;
        fill: #f59e0b !important;
    }
    .qrm-map-tooltip {
        position: absolute;
        pointer-events: none;
        z-index: 30;
        background: rgba(15, 23, 42, 0.94);
        color: #ffffff;
        padding: 0.55rem 0.75rem;
        border-radius: 0.65rem;
        font-size: 0.76rem;
        line-height: 1.35;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.28);
        min-width: 165px;
        display: none;
        backdrop-filter: blur(6px);
    }
    .qrm-pulse-ring {
        transform-box: fill-box;
        transform-origin: center;
        animation: qrmPulseRing 2.1s infinite ease-out;
    }
    @keyframes qrmPulseRing {
        0% { transform: scale(0.9); opacity: 0.75; }
        70% { transform: scale(2.1); opacity: 0; }
        100% { transform: scale(2.1); opacity: 0; }
    }
    .qrm-scroll-panel {
        max-height: 415px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .qrm-scroll-panel::-webkit-scrollbar {
        width: 5px;
    }
    .qrm-scroll-panel::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 99px;
    }
    .qrm-state-row {
        cursor: pointer;
        border-radius: 0.65rem;
        padding: 0.55rem 0.65rem;
        transition: background 0.16s ease, border-color 0.16s ease;
        border: 1px solid transparent;
    }
    .qrm-state-row:hover {
        background: #f8fafc;
        border-color: #e2e8f0;
    }
    .qrm-state-row.is-selected {
        background: #eff6ff;
        border-color: #93c5fd;
    }
    .qrm-live-item {
        border-bottom: 1px solid #f1f5f9;
        padding: 0.65rem 0.5rem;
        transition: background 0.35s ease;
    }
    .qrm-live-item:last-child {
        border-bottom: none;
    }
    .qrm-live-item.is-fresh {
        background: #ecfdf5;
        border-radius: 0.5rem;
    }
    .qrm-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #10b981;
        display: inline-block;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: qrmLiveBeacon 1.8s infinite;
    }
    @keyframes qrmLiveBeacon {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .qrm-legend-chip {
        width: 14px;
        height: 10px;
        border-radius: 3px;
        display: inline-block;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    {{-- Header & Filters --}}
    <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h1 class="h3 fw-bold text-dark mb-0">
                    <i class="bi bi-geo-alt-fill text-primary me-1"></i>
                    Geographic Analytics
                </h1>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5">
                    <span class="qrm-live-dot"></span>
                    Live Sync (Zero Refresh)
                </span>
                <span id="qrm-geo-active-state-pill"
                      class="badge bg-warning-subtle text-dark border border-warning rounded-pill px-2.5 py-1 {{ $state ? 'd-inline-flex' : 'd-none' }} align-items-center gap-1.5"
                      style="cursor: pointer;"
                      onclick="window.qrmClearStateFilter()">
                    <i class="bi bi-funnel-fill text-warning"></i>
                    <span>State: <strong id="qrm-geo-active-state-name">{{ $state }}</strong></span>
                    <i class="bi bi-x-lg ms-1"></i>
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                India State Map, City &amp; Device insights, QR-wise rankings, and live real-time scan activity.
            </p>
        </div>

        {{-- Date Filter & QR Selector --}}
        <div class="d-flex flex-wrap align-items-center gap-2">
            @php
                $baseParams = array_filter([
                    'qr_code_id' => $qrCodeId,
                    'state' => $state,
                ]);
            @endphp
            <div class="btn-group btn-group-sm border rounded shadow-sm bg-white" role="group" aria-label="Date Range">
                <a href="{{ route('qr.analytics.geo', array_merge($baseParams, ['period' => 'today'])) }}"
                   class="btn {{ $period === 'today' ? 'btn-primary' : 'btn-light' }}">Today</a>
                <a href="{{ route('qr.analytics.geo', array_merge($baseParams, ['period' => '7d'])) }}"
                   class="btn {{ $period === '7d' ? 'btn-primary' : 'btn-light' }}">7 Days</a>
                <a href="{{ route('qr.analytics.geo', array_merge($baseParams, ['period' => '30d'])) }}"
                   class="btn {{ $period === '30d' ? 'btn-primary' : 'btn-light' }}">30 Days</a>
                <a href="{{ route('qr.analytics.geo', array_merge($baseParams, ['period' => '90d'])) }}"
                   class="btn {{ $period === '90d' ? 'btn-primary' : 'btn-light' }}">90 Days</a>
                <a href="{{ route('qr.analytics.geo', array_merge($baseParams, ['period' => 'all'])) }}"
                   class="btn {{ $period === 'all' ? 'btn-primary' : 'btn-light' }}">All Time</a>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm bg-white" data-bs-toggle="collapse" data-bs-target="#geoCustomDateFilter">
                <i class="bi bi-calendar3 me-1"></i> Custom
            </button>

            <select id="qrm-geo-qr-select" class="form-select form-select-sm shadow-sm bg-white" style="width: auto; max-width: 220px;" aria-label="Filter by QR Code">
                <option value="">All QR Codes</option>
                @foreach($qrCodes as $qrItem)
                    <option value="{{ $qrItem->id }}" {{ (int) $qrCodeId === (int) $qrItem->id ? 'selected' : '' }}>
                        {{ $qrItem->name }} ({{ number_format($qrItem->scan_count) }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Custom Date Range Form --}}
    <div class="collapse mb-4 {{ $period === 'custom' ? 'show' : '' }}" id="geoCustomDateFilter">
        <div class="qrm-geo-card p-3">
            <form method="GET" action="{{ route('qr.analytics.geo') }}" class="row g-2 align-items-end">
                <input type="hidden" name="period" value="custom">
                @if($qrCodeId)
                    <input type="hidden" name="qr_code_id" value="{{ $qrCodeId }}">
                @endif
                @if($state)
                    <input type="hidden" name="state" id="qrm-custom-form-state" value="{{ $state }}">
                @endif
                <div class="col-12 col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate ?? '' }}" required>
                </div>
                <div class="col-12 col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate ?? '' }}" required>
                </div>
                <div class="col-12 col-sm-4 col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Apply Custom</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="qrm-geo-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted fs-8 fw-semibold text-uppercase">Filtered Scans</span>
                    <span class="bg-primary-subtle text-primary rounded-circle p-2 d-inline-flex"><i class="bi bi-qr-code-scan"></i></span>
                </div>
                <div class="h3 fw-bold text-dark mt-2 mb-0" id="qrm-geo-total-scans">{{ number_format($summary['total_scans']) }}</div>
                <div class="fs-9 text-muted mt-1" id="qrm-geo-period-label">{{ ucfirst($period) }} range</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-geo-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-success fs-8 fw-semibold text-uppercase">Unique People</span>
                    <span class="bg-success-subtle text-success rounded-circle p-2 d-inline-flex"><i class="bi bi-people-fill"></i></span>
                </div>
                <div class="h3 fw-bold text-success mt-2 mb-0" id="qrm-geo-unique-scans">{{ number_format($summary['unique_scans']) }}</div>
                <div class="fs-9 text-muted mt-1"><span id="qrm-geo-mobile-pct">{{ $summary['mobile_percentage'] }}%</span> from mobile devices</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-geo-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-info fs-8 fw-semibold text-uppercase">Active States</span>
                    <span class="bg-info-subtle text-info rounded-circle p-2 d-inline-flex"><i class="bi bi-map-fill"></i></span>
                </div>
                <div class="h3 fw-bold text-dark mt-2 mb-0" id="qrm-geo-state-count">{{ count($stateBreakdown) }}</div>
                <div class="fs-9 text-muted mt-1 text-truncate">
                    Top: <strong id="qrm-geo-top-state">{{ $stateBreakdown[0]['state'] ?? 'No state data yet' }}</strong>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-geo-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-warning fs-8 fw-semibold text-uppercase">Top City</span>
                    <span class="bg-warning-subtle text-warning rounded-circle p-2 d-inline-flex"><i class="bi bi-buildings-fill"></i></span>
                </div>
                <div class="h4 fw-bold text-dark mt-2 mb-0 text-truncate" id="qrm-geo-top-city">{{ $cityBreakdown[0]['city'] ?? 'No city data' }}</div>
                <div class="fs-9 text-muted mt-1">
                    <span id="qrm-geo-top-city-scans">{{ isset($cityBreakdown[0]) ? number_format($cityBreakdown[0]['scans']) . ' scans' : 'Waiting for scans' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 1: 1. India Map & 2. State Analytics --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="qrm-geo-card p-3 p-lg-4 h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">
                            <i class="bi bi-map text-primary me-1"></i>
                            1. India Map — State-wise Scans
                        </h2>
                        <small class="text-muted fs-9">Hover any state for details · Click a state to filter Analytics</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="d-flex align-items-center gap-1 fs-9 text-muted bg-light border rounded-pill px-2.5 py-1">
                            <span>0</span>
                            <span class="qrm-legend-chip" style="background:#e2e8f0"></span>
                            <span class="qrm-legend-chip" style="background:#bfdbfe"></span>
                            <span class="qrm-legend-chip" style="background:#60a5fa"></span>
                            <span class="qrm-legend-chip" style="background:#2563eb"></span>
                            <span class="qrm-legend-chip" style="background:#1e3a8a"></span>
                            <span>Peak</span>
                        </div>
                        <button type="button" id="qrm-map-reset-btn" class="btn btn-light border btn-sm {{ $state ? '' : 'd-none' }}" onclick="window.qrmClearStateFilter()">
                            All India
                        </button>
                    </div>
                </div>

                <div class="qrm-india-map-wrap" id="qrm-india-map-wrap">
                    <svg id="qrm-india-svg" viewBox="0 0 600 660" role="img" aria-label="Interactive India State Scan Map">
                        <g id="qrm-india-paths"></g>
                        <g id="qrm-india-markers"></g>
                    </svg>
                    <div id="qrm-map-tooltip" class="qrm-map-tooltip"></div>
                    <div id="qrm-map-loading" class="text-muted small position-absolute">
                        <span class="spinner-border spinner-border-sm text-primary me-1"></span> Loading India vector map...
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="qrm-geo-card p-3 p-lg-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">
                            <i class="bi bi-pin-map-fill text-primary me-1"></i>
                            2. State Analytics
                        </h2>
                        <small class="text-muted fs-9">Ranked scan counts across states</small>
                    </div>
                    <input type="search" id="qrm-state-search" class="form-control form-control-sm" style="max-width: 160px;" placeholder="Search state...">
                </div>

                <div class="qrm-scroll-panel flex-grow-1 pe-1" id="qrm-state-list">
                    @forelse($stateBreakdown as $idx => $row)
                        <div class="qrm-state-row {{ $state === $row['state'] ? 'is-selected' : '' }}"
                             data-state-name="{{ $row['state'] }}"
                             onclick="window.qrmToggleStateFilter(@json($row['state']))">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <div class="d-flex align-items-center gap-2 min-width-0">
                                    <span class="badge {{ $idx < 3 ? 'bg-primary text-white' : 'bg-light text-dark border' }} rounded-pill fs-9">{{ $idx + 1 }}</span>
                                    <span class="fw-semibold text-dark text-truncate">{{ $row['state'] }}</span>
                                </div>
                                <div class="text-end flex-shrink-0 ms-2">
                                    <span class="fw-bold text-primary">{{ number_format($row['scans']) }}</span>
                                    <span class="text-muted fs-9 ms-1">({{ $row['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="progress" style="height: 6px; background: #eef2ff;">
                                <div class="progress-bar bg-primary rounded-pill" style="width: {{ max(4, min(100, $row['percentage'])) }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-geo fs-1 opacity-25 d-block mb-2"></i>
                            <div class="fw-semibold small">No state scan data recorded in this filter</div>
                            <div class="fs-9">Scan any Dynamic QR code to populate state analytics live.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: 3. City Analytics, 5. Device Analytics, 4. Live Scan Feed --}}
    <div class="row g-3 mb-4">
        {{-- 3. City Analytics --}}
        <div class="col-12 col-lg-4">
            <div class="qrm-geo-card p-3 p-lg-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">
                            <i class="bi bi-buildings text-info me-1"></i>
                            3. City Analytics
                        </h2>
                        <small class="text-muted fs-9">Top scanning cities &amp; hubs</small>
                    </div>
                    <span class="badge bg-info-subtle text-info rounded-pill fs-9" id="qrm-city-total-badge">{{ count($cityBreakdown) }} Cities</span>
                </div>
                <div class="qrm-scroll-panel flex-grow-1 pe-1" id="qrm-city-list">
                    @forelse($cityBreakdown as $idx => $cityRow)
                        <div class="py-2 border-bottom border-light">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <div class="min-width-0">
                                    <span class="fw-semibold text-dark">{{ $cityRow['city'] }}</span>
                                    @if(!empty($cityRow['state']))
                                        <span class="badge bg-light text-muted border fs-9 ms-1">{{ $cityRow['state'] }}</span>
                                    @endif
                                </div>
                                <div class="flex-shrink-0 ms-2">
                                    <span class="fw-bold text-dark">{{ number_format($cityRow['scans']) }}</span>
                                    <span class="text-muted fs-9 ms-1">{{ $cityRow['percentage'] }}%</span>
                                </div>
                            </div>
                            <div class="progress" style="height: 5px; background: #f1f5f9;">
                                <div class="progress-bar bg-info rounded-pill" style="width: {{ max(4, min(100, $cityRow['percentage'])) }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-building fs-1 opacity-25 d-block mb-2"></i>
                            <div class="fw-semibold small">No city data yet</div>
                            <div class="fs-9">City breakdown fills automatically as scans arrive.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 5. Device Analytics (Android, iPhone, Windows, etc.) --}}
        <div class="col-12 col-lg-4">
            <div class="qrm-geo-card p-3 p-lg-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">
                            <i class="bi bi-phone-fill text-success me-1"></i>
                            5. Device Analytics
                        </h2>
                        <small class="text-muted fs-9">Android, iPhone (iOS), Windows &amp; Desktop</small>
                    </div>
                </div>

                {{-- Category summary pills --}}
                <div class="row g-2 mb-3" id="qrm-device-category-pills">
                    @foreach($deviceBreakdown as $dev)
                        <div class="col-4">
                            <div class="bg-light border rounded-3 p-2 text-center">
                                <div class="fs-9 text-muted text-truncate">{{ $dev['category'] ?? 'Other' }}</div>
                                <div class="fw-bold text-dark">{{ number_format($dev['count']) }}</div>
                                <div class="fs-9 text-primary">{{ $dev['percentage'] }}%</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="qrm-scroll-panel flex-grow-1 pe-1" id="qrm-os-list">
                    @forelse($osBreakdown as $osRow)
                        @php
                            $osName = $osRow['os'];
                            $lowerOs = strtolower($osName);
                            $displayLabel = $lowerOs === 'ios' ? 'iPhone (iOS)' : $osName;
                            $icon = match(true) {
                                str_contains($lowerOs, 'android') => 'bi-android2 text-success',
                                str_contains($lowerOs, 'ios') || str_contains($lowerOs, 'mac') => 'bi-apple text-dark',
                                str_contains($lowerOs, 'window') => 'bi-windows text-primary',
                                str_contains($lowerOs, 'linux') => 'bi-terminal text-secondary',
                                default => 'bi-device-hdd text-muted',
                            };
                        @endphp
                        <div class="py-2 border-bottom border-light">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi {{ $icon }} fs-6"></i>
                                    <span class="fw-semibold text-dark">{{ $displayLabel }}</span>
                                </div>
                                <div>
                                    <span class="fw-bold text-dark">{{ number_format($osRow['count']) }}</span>
                                    <span class="text-muted fs-9 ms-1">({{ $osRow['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="progress" style="height: 5px; background: #f1f5f9;">
                                <div class="progress-bar bg-success rounded-pill" style="width: {{ max(4, min(100, $osRow['percentage'])) }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-laptop fs-1 opacity-25 d-block mb-2"></i>
                            <div class="fw-semibold small">No device scans yet</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 4. Live Scan Feed --}}
        <div class="col-12 col-lg-4">
            <div class="qrm-geo-card p-3 p-lg-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <span class="qrm-live-dot"></span>
                            4. Live Scan Feed
                        </h2>
                        <small class="text-muted fs-9">Incoming scan stream · auto-updates every 2.5s</small>
                    </div>
                    <span class="badge bg-light text-muted border fs-9" id="qrm-live-feed-updated">Live</span>
                </div>

                <div class="qrm-scroll-panel flex-grow-1 pe-1" id="qrm-geo-live-feed">
                    @forelse($recentScans as $scan)
                        <div class="qrm-live-item" data-scan-id="{{ $scan->id }}">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="fw-semibold text-dark text-truncate small">
                                    {{ $scan->qrCode->name ?? 'QR Code' }}
                                </div>
                                <span class="badge {{ $scan->is_unique ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill fs-9 flex-shrink-0">
                                    {{ $scan->is_unique ? 'New' : 'Repeat' }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mt-1 fs-9 text-muted">
                                <span>
                                    <i class="bi bi-geo-alt text-primary"></i>
                                    {{ $scan->city ?: 'Unknown City' }}{{ $scan->region ? ', ' . $scan->region : ($scan->country_code ? ' (' . strtoupper($scan->country_code) . ')' : '') }}
                                </span>
                                <span>
                                    {{ strtolower($scan->os ?? '') === 'ios' ? 'iPhone (iOS)' : ($scan->os ?? 'Unknown') }}
                                    · {{ $scan->browser ?? 'Browser' }}
                                </span>
                            </div>
                            <div class="fs-9 text-muted mt-0.5">
                                <i class="bi bi-clock me-1"></i>{{ $scan->scanned_at?->diffForHumans() ?? 'Just now' }}
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-broadcast fs-1 opacity-25 d-block mb-2"></i>
                            <div class="fw-semibold small">Waiting for incoming scans...</div>
                            <div class="fs-9">Scan a QR code from any mobile or desktop to watch it appear here live.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: 6. QR-wise Analytics --}}
    <div class="qrm-geo-card p-3 p-lg-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">
                    <i class="bi bi-trophy-fill text-warning me-1"></i>
                    6. QR-wise Analytics — Top Performing QR Codes
                </h2>
                <small class="text-muted fs-9">Ranked by scans matching active Date &amp; State filters</small>
            </div>
            <a href="{{ route('qr.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-grid me-1"></i> Open QR Library
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="fs-8 text-uppercase text-muted">
                        <th style="width: 48px;">#</th>
                        <th>QR Code</th>
                        <th>Type / Mode</th>
                        <th>Total Scans</th>
                        <th>Unique Visitors</th>
                        <th>Last Scanned</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="qrm-geo-top-qrs-body">
                    @forelse($topQRCodes as $index => $item)
                        @php $qr = $item['qr_code']; @endphp
                        <tr>
                            <td>
                                <span class="badge {{ $index < 3 ? 'bg-primary text-white' : 'bg-light text-dark border' }} rounded-pill">{{ $index + 1 }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $qr->name }}</div>
                                <code class="fs-9 text-muted">/r/{{ $qr->public_id }}</code>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border fs-9">{{ strtoupper($qr->type) }}</span>
                                <span class="badge {{ $qr->mode === 'dynamic' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }} fs-9">{{ ucfirst($qr->mode) }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-primary fs-6">{{ number_format($item['scans']) }}</span>
                            </td>
                            <td class="text-success fw-semibold">{{ number_format($item['unique_scans']) }}</td>
                            <td class="text-muted small">{{ $item['last_scanned_at']?->diffForHumans() ?? 'Never' }}</td>
                            <td class="text-end">
                                <a href="{{ route('qr.analytics.show', $qr) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-bar-chart"></i> View
                                </a>
                                <a href="{{ route('qr.edit', $qr) }}" class="btn btn-sm btn-light border">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No QR scan activity found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const svgUrl = @json(asset('assets/india-states-svg.json'));
    const geoBaseUrl = @json(route('qr.analytics.geo'));

    let stateFilter = @json($state);
    let qrFilter = @json($qrCodeId);
    const periodFilter = @json($period);
    const startDateFilter = @json($startDate);
    const endDateFilter = @json($endDate);

    let indiaMapData = @json($indiaMapData);
    let indiaGeoFeatures = [];
    let stateSearchTerm = '';
    const seenScanIds = new Set(@json($recentScans->pluck('id')->values()));

    function buildLiveQuery() {
        const params = new URLSearchParams();
        params.set('geo', '1');
        params.set('period', periodFilter || '30d');
        if (startDateFilter) params.set('start_date', startDateFilter);
        if (endDateFilter) params.set('end_date', endDateFilter);
        if (qrFilter) params.set('qr_code_id', String(qrFilter));
        if (stateFilter) params.set('state', stateFilter);
        return '?' + params.toString();
    }

    function syncUrlAndLiveQuery() {
        window.QRM_LIVE_QUERY = buildLiveQuery();

        const urlParams = new URLSearchParams();
        if (periodFilter) urlParams.set('period', periodFilter);
        if (startDateFilter) urlParams.set('start_date', startDateFilter);
        if (endDateFilter) urlParams.set('end_date', endDateFilter);
        if (qrFilter) urlParams.set('qr_code_id', String(qrFilter));
        if (stateFilter) urlParams.set('state', stateFilter);

        const nextUrl = geoBaseUrl + '?' + urlParams.toString();
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', nextUrl);
        }

        const pill = document.getElementById('qrm-geo-active-state-pill');
        const pillName = document.getElementById('qrm-geo-active-state-name');
        const resetBtn = document.getElementById('qrm-map-reset-btn');
        if (pill && pillName) {
            if (stateFilter) {
                pillName.textContent = stateFilter;
                pill.classList.remove('d-none');
                pill.classList.add('d-inline-flex');
            } else {
                pill.classList.add('d-none');
                pill.classList.remove('d-inline-flex');
            }
        }
        if (resetBtn) {
            resetBtn.classList.toggle('d-none', !stateFilter);
        }
    }

    window.qrmToggleStateFilter = function (stateName) {
        stateFilter = (stateFilter === stateName) ? null : stateName;
        syncUrlAndLiveQuery();
        paintIndiaMap();
        if (typeof window.qrmTriggerLivePoll === 'function') {
            window.qrmTriggerLivePoll();
        }
    };

    window.qrmClearStateFilter = function () {
        if (!stateFilter) return;
        stateFilter = null;
        syncUrlAndLiveQuery();
        paintIndiaMap();
        if (typeof window.qrmTriggerLivePoll === 'function') {
            window.qrmTriggerLivePoll();
        }
    };

    const qrSelect = document.getElementById('qrm-geo-qr-select');
    if (qrSelect) {
        qrSelect.addEventListener('change', function () {
            qrFilter = this.value ? parseInt(this.value, 10) : null;
            syncUrlAndLiveQuery();
            if (typeof window.qrmTriggerLivePoll === 'function') {
                window.qrmTriggerLivePoll();
            }
        });
    }

    const stateSearchInput = document.getElementById('qrm-state-search');
    if (stateSearchInput) {
        stateSearchInput.addEventListener('input', function () {
            stateSearchTerm = this.value.trim().toLowerCase();
            document.querySelectorAll('#qrm-state-list .qrm-state-row').forEach(row => {
                const name = (row.getAttribute('data-state-name') || '').toLowerCase();
                row.classList.toggle('d-none', stateSearchTerm !== '' && !name.includes(stateSearchTerm));
            });
        });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getStateFill(scans, maxScans) {
        if (!scans || scans <= 0) return '#e2e8f0';
        const ratio = maxScans > 0 ? (scans / maxScans) : 0;
        if (ratio >= 0.75) return '#1e3a8a';
        if (ratio >= 0.50) return '#2563eb';
        if (ratio >= 0.25) return '#60a5fa';
        return '#bfdbfe';
    }

    function paintIndiaMap() {
        const pathsGroup = document.getElementById('qrm-india-paths');
        const markersGroup = document.getElementById('qrm-india-markers');
        if (!pathsGroup || !markersGroup || !indiaGeoFeatures.length) return;

        let maxScans = 0;
        Object.values(indiaMapData || {}).forEach(item => {
            if ((item.scans || 0) > maxScans) maxScans = item.scans || 0;
        });

        pathsGroup.querySelectorAll('.qrm-state-path').forEach(pathEl => {
            const stName = pathEl.getAttribute('data-state');
            const stats = indiaMapData[stName] || { scans: 0 };
            pathEl.setAttribute('fill', getStateFill(stats.scans, maxScans));
            pathEl.classList.toggle('is-selected', stateFilter === stName);
        });

        markersGroup.innerHTML = '';
        indiaGeoFeatures.forEach(feat => {
            const stats = indiaMapData[feat.name];
            if (!stats || stats.scans <= 0) return;

            const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            g.style.pointerEvents = 'none';

            const pulse = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            pulse.setAttribute('cx', feat.cx);
            pulse.setAttribute('cy', feat.cy);
            pulse.setAttribute('r', '7');
            pulse.setAttribute('fill', stateFilter === feat.name ? '#f59e0b' : '#10b981');
            pulse.classList.add('qrm-pulse-ring');

            const dot = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            dot.setAttribute('cx', feat.cx);
            dot.setAttribute('cy', feat.cy);
            dot.setAttribute('r', '4.2');
            dot.setAttribute('fill', stateFilter === feat.name ? '#d97706' : '#059669');
            dot.setAttribute('stroke', '#ffffff');
            dot.setAttribute('stroke-width', '1.4');

            g.appendChild(pulse);
            g.appendChild(dot);
            markersGroup.appendChild(g);
        });
    }

    async function initIndiaMap() {
        const pathsGroup = document.getElementById('qrm-india-paths');
        const loadingEl = document.getElementById('qrm-map-loading');
        const tooltip = document.getElementById('qrm-map-tooltip');
        const mapWrap = document.getElementById('qrm-india-map-wrap');
        if (!pathsGroup) return;

        try {
            const res = await fetch(svgUrl, { cache: 'force-cache' });
            const json = await res.json();
            indiaGeoFeatures = Array.isArray(json.states) ? json.states : [];

            pathsGroup.innerHTML = '';
            indiaGeoFeatures.forEach(feat => {
                const pathEl = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                pathEl.setAttribute('d', feat.d);
                pathEl.setAttribute('data-state', feat.name);
                pathEl.classList.add('qrm-state-path');

                pathEl.addEventListener('mouseenter', function (ev) {
                    const stats = indiaMapData[feat.name] || { scans: 0, unique: 0, percentage: 0 };
                    tooltip.innerHTML = `
                        <div class="fw-bold text-white mb-1">${escapeHtml(feat.name)}</div>
                        <div class="d-flex justify-content-between gap-3"><span>Scans:</span><strong>${Number(stats.scans || 0).toLocaleString()}</strong></div>
                        <div class="d-flex justify-content-between gap-3"><span>Unique:</span><strong>${Number(stats.unique || 0).toLocaleString()}</strong></div>
                        <div class="d-flex justify-content-between gap-3"><span>Share:</span><strong>${stats.percentage || 0}%</strong></div>
                        <div class="text-info mt-1" style="font-size:0.68rem;">Click to ${stateFilter === feat.name ? 'clear filter' : 'filter state'}</div>
                    `;
                    tooltip.style.display = 'block';
                });

                pathEl.addEventListener('mousemove', function (ev) {
                    if (!mapWrap || !tooltip) return;
                    const rect = mapWrap.getBoundingClientRect();
                    let left = ev.clientX - rect.left + 14;
                    let top = ev.clientY - rect.top - 16;
                    if (left + 180 > rect.width) left = ev.clientX - rect.left - 185;
                    if (top < 6) top = 6;
                    tooltip.style.left = left + 'px';
                    tooltip.style.top = top + 'px';
                });

                pathEl.addEventListener('mouseleave', function () {
                    tooltip.style.display = 'none';
                });

                pathEl.addEventListener('click', function () {
                    window.qrmToggleStateFilter(feat.name);
                });

                pathsGroup.appendChild(pathEl);
            });

            if (loadingEl) loadingEl.classList.add('d-none');
            paintIndiaMap();
        } catch (err) {
            if (loadingEl) loadingEl.textContent = 'Could not load India map.';
        }
    }

    function renderStates(states) {
        const container = document.getElementById('qrm-state-list');
        if (!container) return;
        if (!Array.isArray(states) || states.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-geo fs-1 opacity-25 d-block mb-2"></i>
                    <div class="fw-semibold small">No state scan data recorded in this filter</div>
                    <div class="fs-9">Scan any Dynamic QR code to populate state analytics live.</div>
                </div>`;
            return;
        }
        container.innerHTML = states.map((row, idx) => {
            const hidden = stateSearchTerm !== '' && !row.state.toLowerCase().includes(stateSearchTerm) ? ' d-none' : '';
            const selected = stateFilter === row.state ? ' is-selected' : '';
            const badgeCls = idx < 3 ? 'bg-primary text-white' : 'bg-light text-dark border';
            const barW = Math.max(4, Math.min(100, row.percentage || 0));
            return `
                <div class="qrm-state-row${selected}${hidden}" data-state-name="${escapeHtml(row.state)}" onclick="window.qrmToggleStateFilter(${JSON.stringify(row.state).replace(/"/g, '&quot;')})">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div class="d-flex align-items-center gap-2 min-width-0">
                            <span class="badge ${badgeCls} rounded-pill fs-9">${idx + 1}</span>
                            <span class="fw-semibold text-dark text-truncate">${escapeHtml(row.state)}</span>
                        </div>
                        <div class="text-end flex-shrink-0 ms-2">
                            <span class="fw-bold text-primary">${Number(row.scans).toLocaleString()}</span>
                            <span class="text-muted fs-9 ms-1">(${row.percentage}%)</span>
                        </div>
                    </div>
                    <div class="progress" style="height: 6px; background: #eef2ff;">
                        <div class="progress-bar bg-primary rounded-pill" style="width: ${barW}%;"></div>
                    </div>
                </div>`;
        }).join('');
    }

    function renderCities(cities) {
        const container = document.getElementById('qrm-city-list');
        const badge = document.getElementById('qrm-city-total-badge');
        if (badge) badge.textContent = `${Array.isArray(cities) ? cities.length : 0} Cities`;
        if (!container) return;

        if (!Array.isArray(cities) || cities.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-building fs-1 opacity-25 d-block mb-2"></i>
                    <div class="fw-semibold small">No city data yet</div>
                    <div class="fs-9">City breakdown fills automatically as scans arrive.</div>
                </div>`;
            return;
        }
        container.innerHTML = cities.map(c => {
            const barW = Math.max(4, Math.min(100, c.percentage || 0));
            const stBadge = c.state ? `<span class="badge bg-light text-muted border fs-9 ms-1">${escapeHtml(c.state)}</span>` : '';
            return `
                <div class="py-2 border-bottom border-light">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div class="min-width-0">
                            <span class="fw-semibold text-dark">${escapeHtml(c.city)}</span>${stBadge}
                        </div>
                        <div class="flex-shrink-0 ms-2">
                            <span class="fw-bold text-dark">${Number(c.scans).toLocaleString()}</span>
                            <span class="text-muted fs-9 ms-1">${c.percentage}%</span>
                        </div>
                    </div>
                    <div class="progress" style="height: 5px; background: #f1f5f9;">
                        <div class="progress-bar bg-info rounded-pill" style="width: ${barW}%;"></div>
                    </div>
                </div>`;
        }).join('');
    }

    function renderDevices(deviceBreakdown, osBreakdown) {
        const pillsWrap = document.getElementById('qrm-device-category-pills');
        if (pillsWrap && Array.isArray(deviceBreakdown)) {
            pillsWrap.innerHTML = deviceBreakdown.map(d => `
                <div class="col-4">
                    <div class="bg-light border rounded-3 p-2 text-center">
                        <div class="fs-9 text-muted text-truncate">${escapeHtml(d.category || 'Other')}</div>
                        <div class="fw-bold text-dark">${Number(d.count).toLocaleString()}</div>
                        <div class="fs-9 text-primary">${d.percentage}%</div>
                    </div>
                </div>`).join('');
        }

        const osList = document.getElementById('qrm-os-list');
        if (!osList) return;
        if (!Array.isArray(osBreakdown) || osBreakdown.length === 0) {
            osList.innerHTML = `<div class="text-center py-5 text-muted"><i class="bi bi-laptop fs-1 opacity-25 d-block mb-2"></i><div class="fw-semibold small">No device scans yet</div></div>`;
            return;
        }
        osList.innerHTML = osBreakdown.map(row => {
            const lower = String(row.os || '').toLowerCase();
            const label = lower === 'ios' ? 'iPhone (iOS)' : (row.os || 'Unknown');
            let icon = 'bi-device-hdd text-muted';
            if (lower.includes('android')) icon = 'bi-android2 text-success';
            else if (lower.includes('ios') || lower.includes('mac')) icon = 'bi-apple text-dark';
            else if (lower.includes('window')) icon = 'bi-windows text-primary';
            else if (lower.includes('linux')) icon = 'bi-terminal text-secondary';
            const barW = Math.max(4, Math.min(100, row.percentage || 0));

            return `
                <div class="py-2 border-bottom border-light">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi ${icon} fs-6"></i>
                            <span class="fw-semibold text-dark">${escapeHtml(label)}</span>
                        </div>
                        <div>
                            <span class="fw-bold text-dark">${Number(row.count).toLocaleString()}</span>
                            <span class="text-muted fs-9 ms-1">(${row.percentage}%)</span>
                        </div>
                    </div>
                    <div class="progress" style="height: 5px; background: #f1f5f9;">
                        <div class="progress-bar bg-success rounded-pill" style="width: ${barW}%;"></div>
                    </div>
                </div>`;
        }).join('');
    }

    function renderLiveFeed(scans) {
        const container = document.getElementById('qrm-geo-live-feed');
        if (!container) return;
        if (!Array.isArray(scans) || scans.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-broadcast fs-1 opacity-25 d-block mb-2"></i>
                    <div class="fw-semibold small">Waiting for incoming scans...</div>
                </div>`;
            return;
        }

        container.innerHTML = scans.map(scan => {
            const isFresh = scan.id && !seenScanIds.has(scan.id);
            if (scan.id) seenScanIds.add(scan.id);
            const osLabel = String(scan.os || '').toLowerCase() === 'ios' ? 'iPhone (iOS)' : (scan.os || 'Unknown');
            const locCity = scan.city || 'Unknown City';
            const locRegion = scan.state ? `, ${scan.state}` : (scan.country_code ? ` (${scan.country_code})` : '');

            return `
                <div class="qrm-live-item${isFresh ? ' is-fresh' : ''}" data-scan-id="${scan.id}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="fw-semibold text-dark text-truncate small">${escapeHtml(scan.qr_name)}</div>
                        <span class="badge ${scan.is_unique ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'} rounded-pill fs-9 flex-shrink-0">
                            ${scan.is_unique ? 'New' : 'Repeat'}
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mt-1 fs-9 text-muted">
                        <span><i class="bi bi-geo-alt text-primary"></i> ${escapeHtml(locCity + locRegion)}</span>
                        <span>${escapeHtml(osLabel)} · ${escapeHtml(scan.browser || 'Browser')}</span>
                    </div>
                    <div class="fs-9 text-muted mt-0.5"><i class="bi bi-clock me-1"></i>${escapeHtml(scan.time_ago || 'Just now')}</div>
                </div>`;
        }).join('');
    }

    function renderTopQRs(qrs) {
        const tbody = document.getElementById('qrm-geo-top-qrs-body');
        if (!tbody) return;
        if (!Array.isArray(qrs) || qrs.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No QR scan activity found for the selected filter.</td></tr>`;
            return;
        }
        tbody.innerHTML = qrs.map((q, idx) => `
            <tr>
                <td><span class="badge ${idx < 3 ? 'bg-primary text-white' : 'bg-light text-dark border'} rounded-pill">${idx + 1}</span></td>
                <td>
                    <div class="fw-semibold text-dark">${escapeHtml(q.name)}</div>
                    <code class="fs-9 text-muted">/r/${escapeHtml(q.public_id)}</code>
                </td>
                <td>
                    <span class="badge bg-light text-dark border fs-9">${escapeHtml(q.type)}</span>
                    <span class="badge ${q.mode === 'Dynamic' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary'} fs-9">${escapeHtml(q.mode)}</span>
                </td>
                <td><span class="fw-bold text-primary fs-6">${Number(q.scans).toLocaleString()}</span></td>
                <td class="text-success fw-semibold">${Number(q.unique_scans).toLocaleString()}</td>
                <td class="text-muted small">${escapeHtml(q.last_scanned || 'Never')}</td>
                <td class="text-end">
                    <a href="${q.url}" class="btn btn-sm btn-outline-primary"><i class="bi bi-bar-chart"></i> View</a>
                    <a href="${q.edit_url}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i> Edit</a>
                </td>
            </tr>`).join('');
    }

    window.addEventListener('qrm:live-stats', function (e) {
        const data = e.detail;
        if (!data || typeof data.india_map === 'undefined') return;

        if (data.summary) {
            const totalEl = document.getElementById('qrm-geo-total-scans');
            const uniqueEl = document.getElementById('qrm-geo-unique-scans');
            const mobEl = document.getElementById('qrm-geo-mobile-pct');
            if (totalEl) totalEl.textContent = Number(data.summary.total_scans || 0).toLocaleString();
            if (uniqueEl) uniqueEl.textContent = Number(data.summary.unique_scans || 0).toLocaleString();
            if (mobEl) mobEl.textContent = (data.summary.mobile_percentage || 0) + '%';
        }

        indiaMapData = data.india_map || {};
        paintIndiaMap();

        if (Array.isArray(data.state_breakdown)) {
            const stateCountEl = document.getElementById('qrm-geo-state-count');
            const topStateEl = document.getElementById('qrm-geo-top-state');
            if (stateCountEl) stateCountEl.textContent = data.state_breakdown.length;
            if (topStateEl) topStateEl.textContent = data.state_breakdown[0]?.state || 'No state data yet';
            renderStates(data.state_breakdown);
        }

        if (Array.isArray(data.city_breakdown)) {
            const topCityEl = document.getElementById('qrm-geo-top-city');
            const topCityScansEl = document.getElementById('qrm-geo-top-city-scans');
            if (topCityEl) topCityEl.textContent = data.city_breakdown[0]?.city || 'No city data';
            if (topCityScansEl) {
                topCityScansEl.textContent = data.city_breakdown[0]
                    ? `${Number(data.city_breakdown[0].scans).toLocaleString()} scans`
                    : 'Waiting for scans';
            }
            renderCities(data.city_breakdown);
        }

        renderDevices(data.device_breakdown, data.os_breakdown);
        renderLiveFeed(data.recent_scans);
        if (Array.isArray(data.top_qrs)) renderTopQRs(data.top_qrs);

        const tsBadge = document.getElementById('qrm-live-feed-updated');
        if (tsBadge) {
            tsBadge.textContent = 'Synced ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
    });

    syncUrlAndLiveQuery();
    initIndiaMap();
});
</script>
@endpush
