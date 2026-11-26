<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Console') &middot; {{ config('app.name', 'LinkScope Analytics') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Assets via Vite -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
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
                        <i class="bi bi-link-45deg fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark fs-6 lh-1">LinkScope</div>
                        <small class="text-muted fs-8 fw-medium">Analytics Console</small>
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

                <div class="ls-nav-section-title">Link Management</div>
                <a href="{{ Route::has('links.index') ? route('links.index') : url('/links') }}" class="ls-nav-link {{ request()->is('links') ? 'active' : '' }}">
                    <i class="bi bi-link-45deg"></i>
                    <span>All Links</span>
                </a>
                <a href="{{ Route::has('links.create') ? route('links.create') : url('/links/create') }}" class="ls-nav-link {{ request()->is('links/create') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i>
                    <span>Create Link</span>
                </a>

                <div class="ls-nav-section-title">Analytics</div>
                <a href="{{ Route::has('analytics.index') ? route('analytics.index') : url('/analytics') }}" class="ls-nav-link {{ request()->is('analytics*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Traffic &amp; Insights</span>
                </a>
                <a href="{{ Route::has('qr.index') ? route('qr.index') : url('/qr') }}" class="ls-nav-link {{ request()->is('qr*') ? 'active' : '' }}">
                    <i class="bi bi-qr-code"></i>
                    <span>QR Codes</span>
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
                            <li class="breadcrumb-item text-muted">LinkScope</li>
                            <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">
                                @yield('breadcrumb', 'Dashboard')
                            </li>
                        </ol>
                    </nav>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('health') }}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5 text-decoration-none d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-record-fill fs-8"></i>
                        <span>System Healthy</span>
                    </a>

                    <a href="{{ Route::has('links.create') ? route('links.create') : url('/links/create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i>
                        <span class="d-none d-sm-inline">New Link</span>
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
                        LinkScope Analytics &copy; {{ date('Y') }} &middot; Single-Admin Architecture
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border">v1.0.0</span>
                        <span>Privacy-Conscious Tracking</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
