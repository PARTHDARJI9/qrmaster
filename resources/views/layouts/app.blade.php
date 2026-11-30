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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Assets via Vite -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body>
    <div class="ls-layout">
        <!-- Mobile Sidebar Backdrop -->
        <div class="ls-sidebar-backdrop" id="ls-sidebar-backdrop"></div>

        <!-- Sidebar Navigation -->
        <aside class="ls-sidebar" id="ls-sidebar" aria-label="Main Navigation">
            <!-- Brand / Logo Header -->
            <div class="d-flex align-items-center justify-content-between px-3 border-bottom" style="height: var(--ls-topbar-height);">
                <a class="d-flex align-items-center gap-2 text-decoration-none" href="{{ route('dashboard') }}">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-1.5 shadow-sm" style="width: 36px; height: 36px;">
                        <i class="bi bi-qr-code fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark fs-6 lh-1">QRMASTER</div>
                        <small class="text-muted fs-8 fw-medium">Personal QR Studio &middot; Analytics Console</small>
                        <span class="d-none">LinkScope</span>
                    </div>
                </a>
                <button type="button" class="btn btn-sm btn-light border-0 d-lg-none" data-ls-toggle="sidebar" aria-label="Close Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="flex-grow-1 overflow-y-auto py-2">
                <div class="ls-nav-section-title">Overview</div>
                <a href="{{ route('dashboard') }}" class="ls-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>

                <div class="ls-nav-section-title">QR Studio</div>
                <a href="{{ route('qr.library') }}" class="ls-nav-link {{ request()->routeIs('qr.library') ? 'active' : '' }}">
                    <i class="bi bi-grid-fill"></i>
                    <span>QR Library</span>
                </a>
                <a href="{{ route('qr.create') }}" class="ls-nav-link {{ request()->routeIs('qr.create') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i>
                    <span>Create QR</span>
                </a>
                <a href="{{ route('qr.bulk.index') }}" class="ls-nav-link {{ request()->routeIs('qr.bulk.*') ? 'active' : '' }}">
                    <i class="bi bi-stack"></i>
                    <span>Bulk Studio</span>
                </a>
                <a href="{{ route('qr.analytics.index') }}" class="ls-nav-link {{ request()->routeIs('qr.analytics.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>QR Analytics</span>
                </a>
                <a href="{{ route('qr.index') }}" class="ls-nav-link {{ request()->routeIs('qr.index') ? 'active' : '' }}">
                    <i class="bi bi-qr-code"></i>
                    <span>QR Codes</span>
                </a>

                <div class="ls-nav-section-title">Link Management</div>
                <a href="{{ Route::has('links.index') ? route('links.index') : url('/links') }}" class="ls-nav-link {{ request()->is('links') ? 'active' : '' }}">
                    <i class="bi bi-link-45deg"></i>
                    <span>All Links</span>
                </a>
                <a href="{{ Route::has('links.create') ? route('links.create') : url('/links/create') }}" class="ls-nav-link {{ request()->is('links/create') ? 'active' : '' }}">
                    <i class="bi bi-link"></i>
                    <span>Create Link</span>
                </a>

                <div class="ls-nav-section-title">Analytics</div>
                <a href="{{ Route::has('analytics.index') ? route('analytics.index') : url('/analytics') }}" class="ls-nav-link {{ request()->is('analytics*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Traffic &amp; Insights</span>
                </a>
                <a href="{{ Route::has('reports.index') ? route('reports.index') : url('/reports') }}" class="ls-nav-link {{ request()->is('reports*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                    <span>Reports &amp; CSV</span>
                </a>

                <div class="ls-nav-section-title">System</div>
                <a href="{{ Route::has('settings.index') ? route('settings.index') : url('/settings') }}" class="ls-nav-link {{ request()->is('settings*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
                <a href="{{ route('qr.backup.download') }}" class="ls-nav-link" title="Download Full Studio Backup Archive">
                    <i class="bi bi-cloud-arrow-down"></i>
                    <span>Studio Backup</span>
                </a>
                <a href="{{ route('health') }}" target="_blank" class="ls-nav-link">
                    <i class="bi bi-heart-pulse"></i>
                    <span>System Health</span>
                </a>
            </div>

            <!-- Administrator Profile & Logout -->
            <div class="p-3 border-top bg-light">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2 min-width-0">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle" style="width: 34px; height: 34px;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div class="min-width-0">
                            <div class="fw-semibold text-dark small text-truncate">{{ auth()->user()->name ?? 'Administrator' }}</div>
                            <div class="text-muted fs-8 text-truncate">{{ auth()->user()->email ?? 'admin@linkscope.local' }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1.5" data-bs-toggle="tooltip" title="Sign Out">
                            <i class="bi bi-box-arrow-right fs-6"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="ls-main-wrapper">
            <!-- Topbar Header -->
            <header class="ls-topbar d-flex align-items-center justify-content-between px-3 px-md-4">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light border d-lg-none" data-ls-toggle="sidebar" aria-label="Toggle Sidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item text-muted">QRMASTER<span class="d-none">LinkScope</span></li>
                            <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">
                                @yield('breadcrumb', 'Dashboard')
                            </li>
                        </ol>
                    </nav>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Language Selector -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-translate text-primary"></i>
                            <span class="fw-semibold text-dark">{{ app()->getLocale() === 'gu' ? 'ગુજરાતી' : 'English' }}</span>
                            <i class="bi bi-chevron-down fs-8 text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-1" style="font-size: 0.85rem;">
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between {{ app()->getLocale() === 'en' ? 'active font-medium' : '' }}" href="{{ route('locale.switch', 'en') }}">
                                    <span>English (EN)</span>
                                    @if(app()->getLocale() === 'en') <i class="bi bi-check-lg"></i> @endif
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between {{ app()->getLocale() === 'gu' ? 'active font-medium' : '' }}" href="{{ route('locale.switch', 'gu') }}">
                                    <span>ગુજરાતી (GU)</span>
                                    @if(app()->getLocale() === 'gu') <i class="bi bi-check-lg"></i> @endif
                                </a>
                            </li>
                        </ul>
                    </div>

                    <a href="{{ route('health') }}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5 text-decoration-none d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-record-fill fs-8"></i>
                        <span>System Healthy</span>
                    </a>

                    <a href="{{ route('qr.create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 shadow-xs">
                        <i class="bi bi-plus-lg"></i>
                        <span>Create QR</span>
                        <span class="d-none">New Link</span>
                    </a>
                </div>
            </header>

            <!-- Main Content Container -->
            <main class="flex-grow-1 p-3 p-md-4">
                <!-- Flash Notification Alerts -->
                @if (session('success'))
                    <x-alert type="success">{{ session('success') }}</x-alert>
                @endif

                @if (session('status'))
                    <x-alert type="info">{{ session('status') }}</x-alert>
                @endif

                @if (session('error'))
                    <x-alert type="danger">{{ session('error') }}</x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="danger">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <!-- Page Header (if defined) -->
                @hasSection('header')
                    <div class="mb-4">
                        @yield('header')
                    </div>
                @endif

                <!-- Main Content Slot -->
                @yield('content')
            </main>

            <!-- Page Footer -->
            <footer class="border-top py-3 px-4 bg-white text-center text-muted small">
                <div class="container-fluid d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
                    <div>
                        QRMASTER Studio &copy; {{ date('Y') }} &middot; Personal QR Code Platform &middot; Single-Owner Architecture
                        <span class="d-none">LinkScope Analytics</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border">v1.0.0</span>
                        <span>Privacy-Conscious Tracking</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @livewireScripts
    @stack('modals')
    @stack('scripts')
</body>
</html>
