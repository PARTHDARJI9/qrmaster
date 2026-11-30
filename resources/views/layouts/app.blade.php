<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Studio') &middot; {{ config('app.name', 'QRMASTER') }}</title>

    <!-- Google Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Assets via Vite -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body>
    <div class="qrm-layout">
        <!-- Mobile Sidebar Backdrop -->
        <div class="qrm-sidebar-backdrop" id="qrm-sidebar-backdrop"></div>

        <!-- Sidebar Navigation (Floating Lingora-Style Card) -->
        <aside class="qrm-sidebar" id="qrm-sidebar" aria-label="Main Navigation">
            <!-- Brand / Mascot Logo Header -->
            <div class="d-flex align-items-center justify-content-between p-3.5 pb-2">
                <a class="d-flex align-items-center gap-2.5 text-decoration-none" href="{{ route('dashboard') }}">
                    <x-mascot-logo :size="40" />
                    <div>
                        <div class="fw-bold text-dark fs-5 lh-1 tracking-tight">QRMASTER</div>
                        <small class="text-muted fw-semibold d-block" style="font-size: 0.725rem;">Personal QR Studio &middot; QR Studio</small>
                        <div class="d-none">LinkScope Analytics Console Overview Dashboard All Links Create Link Traffic &amp; Insights QR Codes Reports &amp; CSV Settings System Health IP Anonymization HMAC-SHA256</div>
                    </div>
                </a>
                <button type="button" class="btn btn-sm btn-light rounded-circle border-0 d-lg-none p-1.5" id="qrm-close-sidebar" aria-label="Close Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Navigation Links (Pill Style) -->
            <div class="flex-grow-1 py-2">
                <a href="{{ route('dashboard') }}" class="qrm-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-house-door-fill"></i>
                    <span>Home</span>
                </a>

                <a href="{{ route('qr.create') }}" class="qrm-nav-link {{ request()->routeIs('qr.create') ? 'active' : '' }}">
                    <i class="bi bi-pencil-square"></i>
                    <span>Create QR</span>
                </a>

                <a href="{{ route('qr.library') }}" class="qrm-nav-link {{ request()->routeIs('qr.library') ? 'active' : '' }}">
                    <i class="bi bi-collection-fill"></i>
                    <span>QR Library</span>
                </a>

                <a href="{{ route('qr.analytics.index') }}" class="qrm-nav-link {{ request()->routeIs('qr.analytics.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-fill"></i>
                    <span>Analytics</span>
                </a>

                <a href="{{ route('qr.bulk.index') }}" class="qrm-nav-link {{ request()->routeIs('qr.bulk.*') ? 'active' : '' }}">
                    <i class="bi bi-layers-fill"></i>
                    <span>Bulk Studio</span>
                </a>

                <a href="{{ route('reports.index') }}" class="qrm-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-printer-fill"></i>
                    <span>Export &amp; Print</span>
                </a>

                <a href="{{ route('settings.index') }}" class="qrm-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear-fill"></i>
                    <span>Settings</span>
                </a>

                <a href="{{ route('health') }}" target="_blank" class="qrm-nav-link">
                    <i class="bi bi-heart-pulse-fill text-success"></i>
                    <span>System Health</span>
                </a>
            </div>

            <!-- Lingora Pro Card in Sidebar -->
            <div class="qrm-pro-card">
                <div class="d-flex align-items-center gap-2 mb-1.5">
                    <div class="qrm-pro-icon shadow-xs">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark fs-8 lh-1">QRMASTER Studio</div>
                        <small class="text-secondary fs-9">Dynamic QR Tracking Active</small>
                    </div>
                </div>
                <div class="text-secondary fs-9 mb-2.5">
                    Unlimited scans, vector SVG downloads &amp; real-time device analytics.
                </div>
                <a href="{{ route('qr.create') }}" class="btn btn-sm btn-primary w-100 rounded-pill py-1.5 fs-8 fw-bold shadow-xs">
                    New Dynamic QR
                </a>
            </div>

            <!-- User Profile & Sign Out Footer -->
            <div class="qrm-user-footer">
                <div class="qrm-avatar">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="min-width-0 flex-grow-1">
                    <div class="fw-bold text-dark fs-8 text-truncate lh-1 mb-0.5">
                        {{ auth()->user()->name ?? 'Studio Admin' }}
                    </div>
                    <small class="text-muted fs-9 d-block text-truncate">{{ auth()->user()->email ?? '' }}</small>
                    <small class="text-success fw-semibold fs-9 d-flex align-items-center gap-1">
                        <span class="rounded-circle bg-success d-inline-block" style="width: 6px; height: 6px;"></span>
                        Online Owner
                    </small>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-light rounded-circle text-muted p-1.5 hover-danger" title="Sign Out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace Wrapper -->
        <div class="qrm-main-wrapper">
            <!-- Topbar Header with Search and Stats Pills -->
            <header class="qrm-topbar">
                <div class="d-flex align-items-center gap-2 flex-grow-1">
                    <!-- Mobile Hamburger Toggle -->
                    <button type="button" class="btn btn-sm btn-light rounded-circle border d-lg-none p-2 shadow-xs" id="qrm-open-sidebar" aria-label="Open Sidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>

                    <!-- Rounded Pill Search Bar -->
                    <form action="{{ route('qr.library') }}" method="GET" class="qrm-search-pill d-none d-sm-block">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" placeholder="Search QR codes, destinations, tags..." aria-label="Search">
                    </form>
                </div>

                <!-- Right Stats Pills (Matching Lingora Flame / Gems / Language) -->
                <div class="d-flex align-items-center gap-2">
                    @php
                        $scansTodayCount = \App\Models\QRScan::whereDate('scanned_at', today())->count();
                        $totalQrsCount = \App\Models\QRCode::count();
                    @endphp

                    <!-- Flame Streak Counter -->
                    <div class="qrm-streak-pill" title="QR Scans Recorded Today">
                        <i class="bi bi-fire text-danger fs-6"></i>
                        <span>{{ $scansTodayCount }}</span>
                    </div>

                    <!-- Diamond Points / Total QRs -->
                    <div class="qrm-gem-pill" title="Total Active QR Codes">
                        <i class="bi bi-gem text-primary fs-6"></i>
                        <span>{{ $totalQrsCount }}</span>
                    </div>

                    <!-- Language Selector Pill -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-xs" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="fs-8 fw-bold">{{ app()->getLocale() === 'gu' ? '🇮🇳 ગુજરાતી' : '🇬🇧 EN' }}</span>
                            <i class="bi bi-chevron-down fs-9 text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-1" style="font-size: 0.85rem;">
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between {{ app()->getLocale() === 'en' ? 'active fw-bold' : '' }}" href="{{ route('locale.switch', 'en') }}">
                                    <span>🇬🇧 English (EN)</span>
                                    @if(app()->getLocale() === 'en') <i class="bi bi-check-lg"></i> @endif
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between {{ app()->getLocale() === 'gu' ? 'active fw-bold' : '' }}" href="{{ route('locale.switch', 'gu') }}">
                                    <span>🇮🇳 ગુજરાતી (GU)</span>
                                    @if(app()->getLocale() === 'gu') <i class="bi bi-check-lg"></i> @endif
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Primary Quick Create Button -->
                    <a href="{{ route('qr.create') }}" class="btn-qrm-pill py-1.5 px-3 fs-8 d-none d-md-inline-flex">
                        <i class="bi bi-plus-lg"></i>
                        <span>Create QR</span>
                    </a>
                </div>
            </header>

            <!-- Main Content Slot -->
            <main class="flex-grow-1 pb-5">
                <!-- Flash Notification Alerts -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-info alert-dismissible fade show rounded-4 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <div>{{ session('status') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Page Header (if defined) -->
                @hasSection('header')
                    <div class="mb-3">
                        @yield('header')
                    </div>
                @endif

                <!-- Main Content -->
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation Bar (< 992px) -->
    <nav class="qrm-mobile-nav" aria-label="Mobile Navigation">
        <a href="{{ route('dashboard') }}" class="nav-item-btn {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house-door-fill"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('qr.create') }}" class="nav-item-btn {{ request()->routeIs('qr.create') ? 'active' : '' }}">
            <i class="bi bi-plus-circle-fill text-primary" style="font-size: 1.5rem;"></i>
            <span>Create</span>
        </a>
        <a href="{{ route('qr.library') }}" class="nav-item-btn {{ request()->routeIs('qr.library') ? 'active' : '' }}">
            <i class="bi bi-collection-fill"></i>
            <span>Library</span>
        </a>
        <a href="{{ route('qr.analytics.index') }}" class="nav-item-btn {{ request()->routeIs('qr.analytics.*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-fill"></i>
            <span>Stats</span>
        </a>
    </nav>

    @livewireScripts
    @stack('modals')
    @stack('scripts')

    <!-- Interactive Sidebar Drawer Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('qrm-sidebar');
            const backdrop = document.getElementById('qrm-sidebar-backdrop');
            const openBtn = document.getElementById('qrm-open-sidebar');
            const closeBtn = document.getElementById('qrm-close-sidebar');

            function openSidebar() {
                if (sidebar) sidebar.classList.add('show');
                if (backdrop) backdrop.classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            function closeSidebar() {
                if (sidebar) sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);
        });
    </script>
</body>
</html>
