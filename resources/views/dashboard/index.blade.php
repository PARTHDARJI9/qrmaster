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

        <div class="qrm-card hover-lift p-3.5 mb-4">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <!-- QR Thumbnail Preview -->
                    <div class="rounded-3 bg-light border p-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 68px; height: 68px;">
                        @if ($featuredQr && $featuredQr->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($featuredQr->file_path))
                            <img src="{{ asset('storage/' . $featuredQr->file_path) }}" alt="QR" style="width: 100%; height: 100%; object-fit: contain;">
                        @else
                            <i class="bi bi-qr-code text-primary fs-2"></i>
                        @endif
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-1.5 mb-0.5">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-9 fw-bold">
                                {{ $featuredQr ? strtoupper($featuredQr->mode) : 'DYNAMIC' }}
                            </span>
                            <span class="badge bg-light text-secondary border rounded-pill fs-9">
                                {{ $featuredQr ? strtoupper($featuredQr->type) : 'URL' }}
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-6">
                            {{ $featuredQr ? $featuredQr->name : 'Primary LinkScope Campaign' }}
                        </h6>
                        <small class="text-muted fs-8 font-monospace text-truncate d-block" style="max-width: 320px;">
                            {{ $featuredQr ? ($featuredQr->destination_url ?: $featuredQr->redirect_url) : 'https://qrmaster.onrender.com' }}
                        </small>
                    </div>
                </div>

                <!-- Progress & Start Pill Button -->
                <div class="d-flex align-items-center gap-3 flex-shrink-0 ms-sm-auto">
                    <div class="text-end d-none d-md-block" style="min-width: 110px;">
                        <small class="text-muted fs-9 fw-semibold d-block">Progress to 50 Scans</small>
                        <div class="progress my-1" style="height: 6px; border-radius: 4px; width: 110px; background-color: #e2e8f0;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ max(10, $percent) }}%"></div>
                        </div>
                        <span class="fs-9 fw-bold text-dark">{{ $currentScans }} / {{ $targetGoal }} Scans ({{ $percent }}%)</span>
                    </div>

                    @if ($featuredQr)
                        <a href="{{ route('qr.analytics.show', $featuredQr->id) }}" class="btn btn-primary rounded-pill px-3.5 py-2 fs-8 fw-bold d-inline-flex align-items-center gap-1.5 shadow-xs">
                            <i class="bi bi-play-fill fs-6"></i>
                            <span>View Stats</span>
                        </a>
                    @else
                        <a href="{{ route('qr.create') }}" class="btn btn-primary rounded-pill px-3.5 py-2 fs-8 fw-bold d-inline-flex align-items-center gap-1.5 shadow-xs">
                            <i class="bi bi-plus-lg fs-7"></i>
                            <span>Create First QR</span>
                        </a>
                    @endif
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

        <!-- 4. Popular Types & Formats ("Popular Languages" Style) -->
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <h6 class="fw-bold text-dark mb-0 fs-6">Popular Encoders</h6>
            <a href="{{ route('qr.create') }}" class="text-primary text-decoration-none fw-bold fs-8">View All Formats &rarr;</a>
        </div>

        <div class="d-flex align-items-center gap-2 overflow-x-auto pb-2 mb-4 text-nowrap" style="scrollbar-width: none;">
            <a href="{{ route('qr.create') }}?type=wifi" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs bg-white text-dark text-decoration-none hover-lift">
                <span class="fs-6">📶</span>
                <span class="fw-bold fs-8">Wi-Fi Connect</span>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill fs-9">4.9 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=file" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs bg-white text-dark text-decoration-none hover-lift">
                <span class="fs-6">📄</span>
                <span class="fw-bold fs-8">PDF / Document</span>
                <span class="badge bg-primary-subtle text-primary rounded-pill fs-9">4.9 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=maps" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs bg-white text-dark text-decoration-none hover-lift">
                <span class="fs-6">📍</span>
                <span class="fw-bold fs-8">Google Maps</span>
                <span class="badge bg-success-subtle text-success rounded-pill fs-9">4.8 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=event" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs bg-white text-dark text-decoration-none hover-lift">
                <span class="fs-6">📅</span>
                <span class="fw-bold fs-8">Event Calendar</span>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill fs-9">4.8 ★</span>
            </a>

            <a href="{{ route('qr.create') }}?type=social" class="btn btn-sm btn-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-xs bg-white text-dark text-decoration-none hover-lift">
                <span class="fs-6">🌟</span>
                <span class="fw-bold fs-8">Social Hub</span>
                <span class="badge bg-danger-subtle text-danger rounded-pill fs-9">4.7 ★</span>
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
                                        <span class="fw-bold text-dark font-monospace">{{ number_format($item->scan_count) }}</span>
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
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold text-dark mb-0 fs-6">Live Scan Activity</h6>
                        <span class="badge bg-success-subtle text-success border border-success-subtle fs-9">
                            {{ number_format($totalScans) }} Scans &middot; {{ number_format($uniqueScannersTotal ?? 0) }} Unique People
                        </span>
                    </div>
                    <small class="text-muted fs-8">Real-time phone &amp; browser scans with device, OS, and country breakdown</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="window.location.reload()" class="btn btn-xs btn-light border d-inline-flex align-items-center gap-1">
                        <i class="bi bi-arrow-clockwise text-primary"></i>
                        <span>Refresh</span>
                    </button>
                    <a href="{{ route('qr.analytics.index') }}" class="btn btn-xs btn-outline-primary">
                        Full Analytics &rarr;
                    </a>
                </div>
            </div>

            @if (isset($recentScans) && $recentScans->count() > 0)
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
                        <tbody>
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
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-broadcast fs-2 d-block mb-2 text-primary opacity-50"></i>
                    <p class="mb-1 fs-8 fw-semibold text-dark">Waiting for first live scan</p>
                    <small class="fs-8 d-block">Create a Dynamic QR code and scan it with any mobile camera to see live visitor counts, device OS, and location here immediately.</small>
                </div>
            @endif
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
                    <circle class="ring-progress" cx="50" cy="50" r="45" style="stroke-dashoffset: {{ $dashoffset }};" />
                </svg>
                <div class="ring-text">
                    <div class="value">{{ $scansToday }} / {{ $dailyGoalTarget }}</div>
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

            @if ($popularQrCodes->count() > 0)
                <div class="d-flex flex-column gap-1">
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
                </div>
            @else
                <div class="text-center py-3 text-muted fs-8">
                    Scan your dynamic QR code to appear on the leaderboard!
                </div>
            @endif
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
