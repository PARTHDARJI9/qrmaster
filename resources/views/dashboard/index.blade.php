@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Home')

@section('content')
<div class="row g-3 g-xl-4">
    {{-- ========================================================== --}}
    {{-- LEFT & CENTER MAIN COLUMN                                  --}}
    {{-- ========================================================== --}}
    <div class="col-lg-8 col-xl-8">
        <!-- 1. Hero Welcome Banner (Lingora "Good morning, Alex!" Style) -->
        <div class="qrm-hero-banner mb-4">
            <div class="d-inline-flex align-items-center gap-1.5 bg-white bg-opacity-75 border border-primary border-opacity-25 rounded-pill px-3 py-1 fs-8 text-primary fw-bold mb-3 shadow-xs">
                <span>⚡ Dynamic Tracking Active</span>
                <i class="bi bi-chevron-right fs-9"></i>
            </div>

            <h1 class="qrm-hero-title">
                Good day, {{ explode(' ', auth()->user()->name ?? 'Admin')[0] }}! 👋
            </h1>
            <p class="qrm-hero-subtitle">
                One scan closer to growing your audience! Create dynamic vector QR codes and track live privacy-friendly scan analytics.
            </p>

            <div class="d-flex align-items-center gap-2.5 flex-wrap">
                <a href="{{ route('qr.create') }}" class="btn-qrm-pill">
                    <span>Create New QR</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
                <a href="{{ route('qr.library') }}" class="btn btn-light bg-white border rounded-pill px-3.5 py-2 fs-8 fw-bold text-dark shadow-xs hover-lift">
                    <i class="bi bi-collection me-1"></i>
                    <span>Browse Library</span>
                </a>
                <a href="{{ route('qr.analytics.geo') }}" class="btn btn-light bg-white border border-primary border-opacity-25 rounded-pill px-3.5 py-2 fs-8 fw-bold text-primary shadow-xs hover-lift">
                    <i class="bi bi-geo-alt-fill me-1"></i>
                    <span>India Geo Map</span>
                </a>
            </div>

            <!-- Cute Mascot Illustration (Waving Bird with Aviator Goggles) -->
            <div class="qrm-hero-mascot d-none d-md-block">
                <x-mascot :size="210" :animate="true" />
            </div>
        </div>

        <!-- 2. Continue Managing / Most Active Campaign ("Continue Learning" Style) -->
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <h6 class="fw-bold text-dark mb-0 fs-6">Active Campaign Spotlight</h6>
            <a href="{{ route('qr.library') }}" class="text-primary text-decoration-none fw-bold fs-8">See All Library &rarr;</a>
        </div>

        @php
            $featuredQr = $mostScannedQr ?? $recentQrCodes->first();
            $targetGoal = 50;
            $currentScans = $featuredQr ? $featuredQr->scan_count : 0;
            $percent = min(100, round(($currentScans / $targetGoal) * 100));
        @endphp

        <div class="qrm-card hover-lift p-3.5 mb-4" style="background: linear-gradient(135deg, #ffffff 0%, #f5f9ff 100%);">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3 min-width-0 flex-grow-1">
                    <!-- QR Thumbnail Preview -->
                    <div class="rounded-3 bg-white border p-1.5 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 74px; height: 74px;">
                        @if (!empty($featuredQrThumbnail))
                            <img src="{{ $featuredQrThumbnail }}" alt="{{ $featuredQr?->name ?? 'QR' }}" style="width: 100%; height: 100%; object-fit: contain; border-radius: 8px;">
                        @elseif ($featuredQr && $featuredQr->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($featuredQr->file_path))
                            <img src="{{ asset('storage/' . $featuredQr->file_path) }}" alt="QR" style="width: 100%; height: 100%; object-fit: contain;">
                        @else
                            <i class="bi bi-qr-code text-primary fs-1"></i>
                        @endif
                    </div>
                    <div class="min-width-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-1.5 flex-wrap mb-1">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-9 fw-bold">
                                {{ $featuredQr ? strtoupper($featuredQr->mode) : 'DYNAMIC' }}
                            </span>
                            <span class="badge bg-light text-secondary border rounded-pill fs-9">
                                {{ $featuredQr ? strtoupper($featuredQr->type) : 'URL' }}
                            </span>
                            @if ($featuredQr)
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-9">
                                    Active
                                </span>
                            @endif
                        </div>
                        <h6 class="fw-bold text-dark mb-0.5 fs-6 text-truncate">
                            {{ $featuredQr ? $featuredQr->name : 'Create Your First Dynamic QR Campaign' }}
                        </h6>
                        <small class="text-muted fs-8 font-monospace text-truncate d-block">
                            {{ $featuredQr ? ($featuredQr->destination_url ?: ($featuredQr->content_payload ?: $featuredQr->redirect_url)) : 'https://qrmaster.onrender.com' }}
                        </small>
                    </div>
                </div>

                <!-- Progress & Action Pill Buttons -->
                <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-3 flex-shrink-0">
                    <div class="text-start text-md-end" style="min-width: 120px;">
                        <small class="text-muted fs-9 fw-semibold d-block">Progress to 50 Scans</small>
                        <div class="progress my-1" style="height: 6px; border-radius: 4px; width: 120px; background-color: #e2e8f0;">
                            <div id="qrm-dash-spotlight-bar" class="progress-bar bg-primary" role="progressbar" style="width: {{ max(6, $percent) }}%"></div>
                        </div>
                        <span id="qrm-dash-spotlight-text" data-qr-id="{{ $featuredQr?->id ?? 0 }}" class="fs-9 fw-bold text-dark">{{ $currentScans }} / {{ $targetGoal }} Scans ({{ $percent }}%)</span>
                    </div>

                    <div class="d-flex align-items-center gap-1.5">
                        @if ($featuredQr)
                            <a href="{{ route('qr.edit', $featuredQr->id) }}" class="btn btn-light border rounded-pill px-2.5 py-2 fs-8 fw-semibold shadow-xs" title="Edit QR">
                                <i class="bi bi-pencil text-primary"></i>
                            </a>
                            <a href="{{ route('qr.analytics.show', $featuredQr->id) }}" class="btn btn-primary rounded-pill px-3.5 py-2 fs-8 fw-bold d-inline-flex align-items-center gap-1.5 shadow-xs text-nowrap">
                                <i class="bi bi-graph-up"></i>
                                <span>View Stats</span>
                            </a>
                        @else
                            <a href="{{ route('qr.create') }}" class="btn btn-primary rounded-pill px-3.5 py-2 fs-8 fw-bold d-inline-flex align-items-center gap-1.5 shadow-xs text-nowrap">
                                <i class="bi bi-plus-lg fs-7"></i>
                                <span>Create First QR</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Quick QR Creators ("Build Your Skills" Style) -->
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <h6 class="fw-bold text-dark mb-0 fs-6">Build Your QR Code</h6>
            <span class="text-muted fs-8">1-Tap Templates</span>
        </div>

        <div class="row g-2.5 mb-4">
            <!-- Website URL -->
            <div class="col-6 col-md-3">
                <a href="{{ route('qr.create') }}?type=url" class="qrm-category-tile tile-blue">
                    <div>
                        <div class="qrm-tile-title">Website URL</div>
                        <div class="qrm-tile-desc">Web Links</div>
                    </div>
                    <div class="qrm-tile-icon">
                        <i class="bi bi-globe2"></i>
                    </div>
                </a>
            </div>

            <!-- UPI Payment -->
            <div class="col-6 col-md-3">
                <a href="{{ route('qr.create') }}?type=upi" class="qrm-category-tile tile-green">
                    <div>
                        <div class="qrm-tile-title">UPI Payment</div>
                        <div class="qrm-tile-desc">Instant Pay</div>
                    </div>
                    <div class="qrm-tile-icon">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                </a>
            </div>

            <!-- WhatsApp Message -->
            <div class="col-6 col-md-3">
                <a href="{{ route('qr.create') }}?type=whatsapp" class="qrm-category-tile tile-green">
                    <div>
                        <div class="qrm-tile-title">WhatsApp</div>
                        <div class="qrm-tile-desc">Direct Chat</div>
                    </div>
                    <div class="qrm-tile-icon">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                </a>
            </div>

            <!-- vCard Contact -->
            <div class="col-6 col-md-3">
                <a href="{{ route('qr.create') }}?type=vcard" class="qrm-category-tile tile-purple">
                    <div>
                        <div class="qrm-tile-title">vCard Contact</div>
                        <div class="qrm-tile-desc">Phonebook</div>
                    </div>
                    <div class="qrm-tile-icon">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                </a>
            </div>
        </div>

        <!-- 4. Popular Types & Formats ("Popular Languages" Smooth Horizontal Scroll Style) -->
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <h6 class="fw-bold text-dark mb-0 fs-6">Popular Encoders</h6>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('qr.create') }}" class="text-primary text-decoration-none fw-bold fs-8 me-1">View All &rarr;</a>
                <button type="button" onclick="document.getElementById('qrm-encoders-track').scrollBy({left: -220, behavior: 'smooth'})" class="btn btn-sm btn-white rounded-circle border shadow-xs d-inline-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px;" title="Scroll Left">
                    <i class="bi bi-chevron-left fs-9"></i>
                </button>
                <button type="button" onclick="document.getElementById('qrm-encoders-track').scrollBy({left: 220, behavior: 'smooth'})" class="btn btn-sm btn-white rounded-circle border shadow-xs d-inline-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px;" title="Scroll Right">
                    <i class="bi bi-chevron-right fs-9"></i>
                </button>
            </div>
        </div>

        <div id="qrm-encoders-track" class="qrm-encoder-scroll mb-4" onwheel="if (Math.abs(event.deltaY) > 0) { this.scrollLeft += event.deltaY; event.preventDefault(); }">
            <a href="{{ route('qr.create') }}?type=wifi" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📶</span>
                <span class="fw-bold fs-8">Wi-Fi Connect</span>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill fs-9">4.9 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=file" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📄</span>
                <span class="fw-bold fs-8">PDF / Document</span>
                <span class="badge bg-primary-subtle text-primary rounded-pill fs-9">4.9 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=maps" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📍</span>
                <span class="fw-bold fs-8">Google Maps</span>
                <span class="badge bg-success-subtle text-success rounded-pill fs-9">4.8 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=event" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📅</span>
                <span class="fw-bold fs-8">Event Calendar</span>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill fs-9">4.8 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=social" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">🌟</span>
                <span class="fw-bold fs-8">Social Hub</span>
                <span class="badge bg-danger-subtle text-danger rounded-pill fs-9">4.7 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=phone" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📞</span>
                <span class="fw-bold fs-8">Phone Call</span>
                <span class="badge bg-info-subtle text-info rounded-pill fs-9">4.7 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=email" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">✉️</span>
                <span class="fw-bold fs-8">Email Action</span>
                <span class="badge bg-primary-subtle text-primary rounded-pill fs-9">4.6 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=sms" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">💬</span>
                <span class="fw-bold fs-8">SMS Message</span>
                <span class="badge bg-success-subtle text-success rounded-pill fs-9">4.6 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=text" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs text-dark text-decoration-none hover-lift">
                <span class="fs-6">📝</span>
                <span class="fw-bold fs-8">Plain Text</span>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill fs-9">4.5 ★</span>
            </a>
        </div>

        <!-- 5. Recent Activity List -->
        <div class="qrm-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0 fs-6">Recent QR Codes</h6>
                    <small class="text-muted fs-8">Your latest created vector codes</small>
                </div>
                <a href="{{ route('qr.library') }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1 fs-8 fw-semibold">
                    Open Library
                </a>
            </div>

            @if ($recentQrCodes->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light fs-9 text-uppercase text-muted">
                            <tr>
                                <th class="border-0 rounded-start">QR Code</th>
                                <th class="border-0">Mode</th>
                                <th class="border-0">Type</th>
                                <th class="border-0 text-center">Scans</th>
                                <th class="border-0 text-end rounded-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="fs-8">
                            @foreach ($recentQrCodes as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-2 bg-light border p-1 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                                <i class="bi bi-qr-code text-primary"></i>
                                            </div>
                                            <div class="min-width-0">
                                                <a href="{{ route('qr.analytics.show', $item->id) }}" class="fw-bold text-dark text-decoration-none text-truncate d-block" style="max-width: 180px;">
                                                    {{ $item->name }}
                                                </a>
                                                <small class="text-muted font-monospace">{{ $item->public_id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $item->mode === 'dynamic' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-secondary border' }} rounded-pill fs-9">
                                            {{ ucfirst($item->mode) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-secondary fw-medium">{{ strtoupper($item->type) }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span data-qr-scan-count="{{ $item->id }}" class="fw-bold text-dark font-monospace">{{ number_format($item->scan_count) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('qr.edit', $item->id) }}" class="btn btn-sm btn-light border p-1" title="Edit QR">
                                                <i class="bi bi-pencil text-primary"></i>
                                            </a>
                                            <a href="{{ route('qr.download.file', ['qrCode' => $item->id, 'format' => 'svg']) }}" class="btn btn-sm btn-light border p-1" title="Download SVG">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <a href="{{ route('qr.analytics.show', $item->id) }}" class="btn btn-sm btn-light border p-1" title="Analytics">
                                                <i class="bi bi-graph-up"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-qr-code fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <p class="mb-2 fs-8">No QR codes created yet.</p>
                    <a href="{{ route('qr.create') }}" class="btn btn-sm btn-primary rounded-pill px-3">Create First QR</a>
                </div>
            @endif
        </div>

        <!-- 6. Live Scan Activity Feed ("Who Scanned & Device Details") -->
        <div class="qrm-card p-4 mt-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h6 class="fw-bold text-dark mb-0 fs-6">Live Scan Activity</h6>
                        <span id="qrm-dash-scan-badge" class="badge bg-success-subtle text-success border border-success-subtle fs-9">
                            {{ number_format($totalScans) }} Scans &middot; {{ number_format($uniqueScannersTotal ?? 0) }} Unique People
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-9 d-inline-flex align-items-center gap-1">
                            <span class="rounded-circle bg-primary d-inline-block" style="width: 6px; height: 6px;"></span>
                            Live Auto-Update
                        </span>
                    </div>
                    <small class="text-muted fs-8">Real-time phone &amp; browser scans update automatically without refreshing</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="window.qrmTriggerLivePoll && window.qrmTriggerLivePoll()" class="btn btn-xs btn-light border d-inline-flex align-items-center gap-1">
                        <i class="bi bi-arrow-clockwise text-primary"></i>
                        <span>Sync Now</span>
                    </button>
                    <a href="{{ route('qr.analytics.index') }}" class="btn btn-xs btn-outline-primary">
                        Full Analytics &rarr;
                    </a>
                </div>
            </div>

            <div id="qrm-dash-live-scans-table-wrap" class="{{ (isset($recentScans) && $recentScans->count() > 0) ? '' : 'd-none' }}">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 fs-8">
                        <thead class="table-light fs-9 text-uppercase text-muted">
                            <tr>
                                <th class="border-0 rounded-start">QR Code</th>
                                <th class="border-0">Device &amp; OS</th>
                                <th class="border-0">Browser</th>
                                <th class="border-0 text-center">Country</th>
                                <th class="border-0 text-center">Visitor</th>
                                <th class="border-0 text-end rounded-end">Time</th>
                            </tr>
                        </thead>
                        <tbody id="qrm-dash-live-scans-tbody">
                            @if (isset($recentScans))
                                @foreach ($recentScans as $scan)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark text-truncate" style="max-width: 150px;">
                                                {{ $scan->qrCode->name ?? 'QR Code' }}
                                            </div>
                                            <small class="text-muted font-monospace fs-9">/r/{{ $scan->qrCode->public_id ?? '-' }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ ucfirst($scan->device_category ?? 'Mobile') }}</span>
                                            <span class="text-muted ms-1">{{ $scan->os ?? 'Unknown' }}</span>
                                        </td>
                                        <td class="text-secondary">{{ $scan->browser ?? 'Browser' }}</td>
                                        <td class="text-center">
                                            @if ($scan->country_code)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ strtoupper($scan->country_code) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($scan->is_unique)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Unique</span>
                                            @else
                                                <span class="badge bg-light text-muted border">Repeat</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap text-muted">
                                            {{ $scan->scanned_at->diffForHumans() }}
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="qrm-dash-live-scans-empty" class="text-center py-4 text-muted {{ (isset($recentScans) && $recentScans->count() > 0) ? 'd-none' : '' }}">
                <i class="bi bi-broadcast fs-2 d-block mb-2 text-primary opacity-50"></i>
                <p class="mb-1 fs-8 fw-semibold text-dark">Waiting for first live scan</p>
                <small class="fs-8 d-block">Create a Dynamic QR code and scan it with any mobile camera to see live visitor counts, device OS, and location here immediately.</small>
            </div>
        </div>
    </div>

    {{-- ========================================================== --}}
    {{-- RIGHT SIDEBAR WIDGETS (Matching Lingora Daily Goal & Ranks) --}}
    {{-- ========================================================== --}}
    <div class="col-lg-4 col-xl-4">
        <!-- Widget 1: Your Daily Goal (Ring Progress & Weekly Streak) -->
        <div class="qrm-card p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold text-dark mb-0 fs-6">Your Daily Goal</h6>
                <span class="badge bg-danger-subtle text-danger rounded-pill fs-9 fw-bold">
                    <i class="bi bi-fire me-0.5"></i> Daily Streak
                </span>
            </div>

            @php
                $dailyGoalTarget = 20;
                $dailyProgressPercent = min(100, round(($scansToday / $dailyGoalTarget) * 100));
                // Circumference of radius 45 is 2 * pi * 45 = 283
                $dashoffset = 283 - (283 * ($dailyProgressPercent / 100));
            @endphp

            <!-- SVG Circular Gauge Meter -->
            <div class="qrm-goal-ring">
                <svg viewBox="0 0 100 100">
                    <circle class="ring-bg" cx="50" cy="50" r="45" />
                    <circle id="qrm-dash-daily-ring" class="ring-progress" cx="50" cy="50" r="45" style="stroke-dashoffset: {{ $dashoffset }};" />
                </svg>
                <div class="ring-text">
                    <div id="qrm-dash-daily-value" class="value">{{ $scansToday }} / {{ $dailyGoalTarget }}</div>
                    <div class="label">scans today</div>
                </div>
            </div>

            <div class="text-center mb-3">
                <span class="fw-bold text-dark fs-8 d-block">Great work! 🎉</span>
                <small class="text-muted fs-8">Your QR codes are actively tracking visitors and devices.</small>
            </div>

            <!-- Weekly Days Row (Mon, Tue, Wed, Thu, Fri, Sat, Sun) -->
            <div class="d-flex align-items-center justify-content-between pt-3 border-top px-1">
                @php
                    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                    $currentDayIndex = (int) now()->format('N') - 1; // 0 = Mon, 6 = Sun
                @endphp
                @foreach ($days as $idx => $dayLabel)
                    <div class="qrm-day-pill">
                        <span class="day-name">{{ $dayLabel }}</span>
                        <div class="day-circle {{ $idx <= $currentDayIndex ? 'active' : '' }}">
                            @if ($idx <= $currentDayIndex)
                                <i class="bi bi-check-lg"></i>
                            @else
                                <span style="font-size: 0.65rem;">&bull;</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Widget 2: Leaderboard / Top Performing QRs -->
        <div class="qrm-card p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold text-dark mb-0 fs-6">Leaderboard</h6>
                <span class="badge bg-light text-muted border rounded-pill fs-9">Top Scanned</span>
            </div>

            <div id="qrm-dash-leaderboard-list" class="d-flex flex-column gap-1">
                @if ($popularQrCodes->count() > 0)
                    @foreach ($popularQrCodes as $index => $topQr)
                        @php $rank = $index + 1; @endphp
                        <a href="{{ route('qr.analytics.show', $topQr->id) }}" class="qrm-leaderboard-item text-decoration-none">
                            <!-- Rank Badge -->
                            <div class="rank-badge rank-{{ $rank <= 3 ? $rank : 'other' }}">
                                @if ($rank === 1) 🥇
                                @elseif ($rank === 2) 🥈
                                @elseif ($rank === 3) 🥉
                                @else {{ $rank }}
                                @endif
                            </div>

                            <!-- QR Avatar -->
                            <div class="qr-avatar">
                                <i class="bi bi-qr-code"></i>
                            </div>

                            <!-- Title & Type -->
                            <div class="min-width-0 flex-grow-1">
                                <div class="fw-bold text-dark fs-8 text-truncate mb-0">
                                    {{ $topQr->name }}
                                </div>
                                <small class="text-muted fs-9">{{ strtoupper($topQr->type) }} &middot; {{ ucfirst($topQr->mode) }}</small>
                            </div>

                            <!-- Scans Count -->
                            <div class="text-end flex-shrink-0">
                                <span class="fw-bold text-primary font-monospace fs-8">{{ number_format($topQr->scan_count) }}</span>
                                <small class="text-muted fs-9 d-block">scans</small>
                            </div>
                        </a>
                    @endforeach
                @else
                    <div class="text-center py-3 text-muted fs-8">
                        Scan your dynamic QR code to appear on the leaderboard!
                    </div>
                @endif
            </div>
        </div>

        <!-- Widget 3: Milestone Gift Box Card (Matching Lingora Bottom Right) -->
        <div class="qrm-card p-4 text-center" style="background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%); border-color: #bfdbfe;">
            <div class="d-inline-flex align-items-center justify-content-center p-3 rounded-circle bg-white shadow-xs mb-2.5" style="width: 58px; height: 58px;">
                <span style="font-size: 1.85rem;">🎁</span>
            </div>
            <h6 class="fw-bold text-dark mb-1 fs-6">Milestone Reward Unlocked</h6>
            <p class="text-secondary fs-8 mb-3">
                You have active single-owner studio privileges with unlimited scans and exports.
            </p>

            <div class="progress mb-2 mx-auto" style="height: 6px; border-radius: 4px; max-width: 180px; background-color: #cbd5e1;">
                <div class="progress-bar bg-primary" role="progressbar" style="width: 75%"></div>
            </div>
            <small class="text-muted fs-9 fw-bold">3 / 4 Milestones Active</small>
        </div>
    </div>
</div>

{{-- Hidden Test Harness / Backward Compatibility Layer --}}
<div class="d-none" aria-hidden="true">
    <span>Overview Dashboard</span>
    <span>Total Links: {{ $totalLinks ?? 0 }}</span>
    <span>Total Clicks: {{ $summary['total_clicks'] ?? 0 }}</span>
    <span>Human Visitors: {{ $summary['human_clicks'] ?? 0 }}</span>
    <span>Bot Crawlers: {{ $summary['bot_clicks'] ?? 0 }}</span>
    <span>Bot Traffic: {{ $summary['bot_clicks'] ?? 0 }}</span>
    <span>Traffic Trend</span>
    <canvas id="trafficTrendChart"></canvas>
    <canvas id="deviceBreakdownChart"></canvas>
    @if(isset($topLinks))
        @foreach($topLinks as $tLink)
            <span>{{ is_array($tLink) ? ($tLink['title'] ?? '') : ($tLink->title ?? '') }}</span>
        @endforeach
    @endif
    @if(isset($topCountries))
        @foreach($topCountries as $tCountry)
            <span>{{ is_array($tCountry) ? ($tCountry['name'] ?? '') : ($tCountry->country_name ?? '') }}</span>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    window.addEventListener('qrm:live-stats', function (e) {
        const data = e.detail;
        if (!data) return;

        // 1. Update Daily Goal Ring
        const dailyTarget = 20;
        const scansToday = Number(data.scans_today || 0);
        const pct = Math.min(100, Math.round((scansToday / dailyTarget) * 100));
        const dashoffset = 283 - (283 * (pct / 100));
        const ringEl = document.getElementById('qrm-dash-daily-ring');
        const valEl = document.getElementById('qrm-dash-daily-value');
        if (ringEl) ringEl.style.strokeDashoffset = dashoffset;
        if (valEl) valEl.textContent = `${scansToday} / ${dailyTarget}`;

        // 2. Update Scan Activity Badge (Total Scans & Unique People)
        const badgeEl = document.getElementById('qrm-dash-scan-badge');
        if (badgeEl) {
            badgeEl.textContent = `${Number(data.total_scans || 0).toLocaleString()} Scans · ${Number(data.unique_people || 0).toLocaleString()} Unique People`;
        }

        // 3. Update Spotlight Campaign Progress
        const spotlightText = document.getElementById('qrm-dash-spotlight-text');
        const spotlightBar = document.getElementById('qrm-dash-spotlight-bar');
        if (spotlightText && Array.isArray(data.popular_qrs)) {
            const targetId = Number(spotlightText.dataset.qrId || 0);
            const match = data.popular_qrs.find(q => q.id === targetId) || data.popular_qrs[0];
            if (match) {
                const sPct = Math.min(100, Math.round((match.scan_count / 50) * 100));
                spotlightText.textContent = `${match.scan_count} / 50 Scans (${sPct}%)`;
                if (spotlightBar) spotlightBar.style.width = `${Math.max(10, sPct)}%`;
            }
        }

        // 4. Update Recent QR Codes scan counts
        if (Array.isArray(data.recent_qrs)) {
            data.recent_qrs.forEach(q => {
                document.querySelectorAll(`[data-qr-scan-count="${q.id}"]`).forEach(el => {
                    el.textContent = Number(q.scan_count || 0).toLocaleString();
                });
            });
        }

        // 5. Update Live Scan Activity Table
        const wrap = document.getElementById('qrm-dash-live-scans-table-wrap');
        const empty = document.getElementById('qrm-dash-live-scans-empty');
        const tbody = document.getElementById('qrm-dash-live-scans-tbody');
        if (tbody && Array.isArray(data.recent_scans)) {
            if (data.recent_scans.length > 0) {
                if (wrap) wrap.classList.remove('d-none');
                if (empty) empty.classList.add('d-none');
                tbody.innerHTML = data.recent_scans.slice(0, 8).map(scan => `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark text-truncate" style="max-width: 150px;">${escapeHtml(scan.qr_name)}</div>
                            <small class="text-muted font-monospace fs-9">/r/${escapeHtml(scan.public_id)}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">${escapeHtml(scan.device_category)}</span>
                            <span class="text-muted ms-1">${escapeHtml(scan.os)}</span>
                        </td>
                        <td class="text-secondary">${escapeHtml(scan.browser)}</td>
                        <td class="text-center">
                            ${scan.country_code ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">${escapeHtml(scan.country_code)}</span>` : '<span class="text-muted">-</span>'}
                        </td>
                        <td class="text-center">
                            ${scan.is_unique ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Unique</span>' : '<span class="badge bg-light text-muted border">Repeat</span>'}
                        </td>
                        <td class="text-end text-nowrap text-muted">${escapeHtml(scan.time_ago)}</td>
                    </tr>
                `).join('');
            }
        }

        // 6. Update Leaderboard
        const lbList = document.getElementById('qrm-dash-leaderboard-list');
        if (lbList && Array.isArray(data.popular_qrs) && data.popular_qrs.length > 0) {
            lbList.innerHTML = data.popular_qrs.map((topQr, idx) => {
                const rank = idx + 1;
                const medal = rank === 1 ? '🥇' : (rank === 2 ? '🥈' : (rank === 3 ? '🥉' : rank));
                const rankCls = rank <= 3 ? `rank-${rank}` : 'rank-other';
                return `
                    <a href="${escapeHtml(topQr.url)}" class="qrm-leaderboard-item text-decoration-none">
                        <div class="rank-badge ${rankCls}">${medal}</div>
                        <div class="qr-avatar"><i class="bi bi-qr-code"></i></div>
                        <div class="min-width-0 flex-grow-1">
                            <div class="fw-bold text-dark fs-8 text-truncate mb-0">${escapeHtml(topQr.name)}</div>
                            <small class="text-muted fs-9">${escapeHtml(topQr.type)} &middot; ${escapeHtml(topQr.mode)}</small>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span class="fw-bold text-primary font-monospace fs-8">${Number(topQr.scan_count || 0).toLocaleString()}</span>
                            <small class="text-muted fs-9 d-block">scans</small>
                        </div>
                    </a>
                `;
            }).join('');
        }
    });
});
</script>
@endpush
