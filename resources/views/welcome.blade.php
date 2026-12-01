<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'QRMASTER') }} &middot; Personal QR Code Studio</title>
    @include('partials.favicon')

    <!-- Google Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: var(--qrm-bg);">
    <!-- Modern Lingora Navbar -->
    <header class="py-3 px-3 px-md-4">
        <div class="container-fluid max-w-7xl">
            <div class="d-none">LinkScope Analytics Console Milestone 01: Foundation Verified</div>
            <div class="d-flex align-items-center justify-content-between p-3 bg-white rounded-pill shadow-xs border">
                <a class="d-flex align-items-center gap-2.5 text-decoration-none" href="{{ url('/') }}">
                    <x-mascot-logo :size="42" />
                    <div>
                        <span class="fs-5 fw-bold text-dark tracking-tight">QRMASTER</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-9 ms-1 fw-bold">Studio</span>
                    </div>
                </a>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('health') }}" target="_blank" class="badge bg-light text-secondary border rounded-pill px-3 py-2 text-decoration-none d-none d-sm-inline-flex align-items-center gap-1.5 fs-8">
                        <i class="bi bi-heart-pulse-fill text-success"></i>
                        <span>System Health</span>
                    </a>

                    <!-- Language Switcher -->
                    <div class="dropdown d-none d-sm-block">
                        <button class="btn btn-sm btn-light border rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1 fs-8 fw-bold" type="button" data-bs-toggle="dropdown">
                            <span>{{ app()->getLocale() === 'gu' ? '🇮🇳 ગુજરાતી' : '🇬🇧 EN' }}</span>
                            <i class="bi bi-chevron-down fs-9 text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-1 fs-8">
                            <li><a class="dropdown-item" href="{{ route('locale.switch', 'en') }}">🇬🇧 English</a></li>
                            <li><a class="dropdown-item" href="{{ route('locale.switch', 'gu') }}">🇮🇳 ગુજરાતી</a></li>
                        </ul>
                    </div>

                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-qrm-pill py-2 px-3.5 fs-8">
                            <i class="bi bi-speedometer2"></i>
                            <span>Open Studio</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn-qrm-pill py-2 px-3.5 fs-8">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <span>Studio Sign In</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main class="flex-grow-1 d-flex align-items-center py-4 py-md-5">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <!-- Left Text Column -->
                <div class="col-lg-7 text-center text-lg-start">
                    <div class="d-inline-flex align-items-center gap-2 badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-bold mb-3 shadow-xs">
                        <i class="bi bi-stars"></i>
                        <span>Personal Dynamic QR Studio &amp; Real-time Analytics</span>
                    </div>

                    <h1 class="display-4 fw-bold text-dark mb-3 lh-sm" style="font-weight: 800;">
                        Create, Customize, Manage &amp; Track <span class="text-primary">QR Codes</span>
                    </h1>

                    <p class="fs-6 text-secondary mb-4" style="max-width: 580px;">
                        Independent personal platform for generating high-resolution vector QR codes, updating dynamic destinations anytime without reprinting, custom design frames, and privacy-preserving scan analytics.
                    </p>

                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-2.5 mb-4">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-qrm-pill py-3 px-4 fs-7">
                                <span>Go to Dashboard</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn-qrm-pill py-3 px-4 fs-7">
                                <span>Sign In to Personal Studio</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        @endauth
                        <a href="{{ route('qr.create') }}" class="btn btn-white border rounded-pill px-4 py-3 fs-7 fw-bold text-dark bg-white shadow-xs hover-lift">
                            <i class="bi bi-qr-code me-1 text-primary"></i>
                            <span>Try QR Generator</span>
                        </a>
                    </div>

                    <div class="d-flex align-items-center justify-content-center justify-content-lg-start gap-3 fs-8 text-secondary">
                        <span class="d-flex align-items-center gap-1.5"><i class="bi bi-check-circle-fill text-success"></i> 100% Free Forever</span>
                        <span class="d-flex align-items-center gap-1.5"><i class="bi bi-check-circle-fill text-success"></i> Dynamic Scans</span>
                        <span class="d-flex align-items-center gap-1.5"><i class="bi bi-check-circle-fill text-success"></i> Vector SVG &amp; PNG</span>
                    </div>
                </div>

                <!-- Right Mascot Card Column -->
                <div class="col-lg-5 text-center">
                    <div class="p-4 rounded-4 shadow-md bg-white border mx-auto position-relative overflow-hidden" style="max-width: 420px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                        <x-mascot :size="240" :animate="true" />
                        <div class="mt-3 bg-white p-3 rounded-3 shadow-xs border text-start">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-8 fw-bold text-dark"><i class="bi bi-shield-check text-success me-1"></i> Privacy Scan Engine</span>
                                <span class="badge bg-success-subtle text-success rounded-pill fs-9">Active</span>
                            </div>
                            <small class="text-muted d-block fs-9">Scans are safely hashed and aggregated into device, location and peak hours charts.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 Quick Highlights (Matching Lingora "Build Your Skills" Tiles) -->
            <div class="row g-3 mt-4 pt-4 border-top">
                <div class="col-6 col-md-3">
                    <div class="qrm-category-tile tile-blue">
                        <div>
                            <div class="qrm-tile-title">Visual Design</div>
                            <div class="qrm-tile-desc">Colors, Shapes &amp; Logos</div>
                        </div>
                        <div class="qrm-tile-icon"><i class="bi bi-palette-fill"></i></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="qrm-category-tile tile-green">
                        <div>
                            <div class="qrm-tile-title">Dynamic Routing</div>
                            <div class="qrm-tile-desc">Update Destination URL</div>
                        </div>
                        <div class="qrm-tile-icon"><i class="bi bi-arrow-repeat"></i></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="qrm-category-tile tile-purple">
                        <div>
                            <div class="qrm-tile-title">Scan Analytics</div>
                            <div class="qrm-tile-desc">Devices, OS &amp; Peaks</div>
                        </div>
                        <div class="qrm-tile-icon"><i class="bi bi-bar-chart-fill"></i></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="qrm-category-tile tile-amber">
                        <div>
                            <div class="qrm-tile-title">Vector Export</div>
                            <div class="qrm-tile-desc">SVG, PNG &amp; Print</div>
                        </div>
                        <div class="qrm-tile-icon"><i class="bi bi-printer-fill"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 border-top bg-white mt-auto">
        <div class="container text-center text-muted fs-8">
            <p class="mb-0">
                QRMASTER Studio &copy; {{ date('Y') }} &middot; Personal-Use QR Code Platform &middot; Built with Laravel 12 &amp; Bootstrap 5.3
            </p>
        </div>
    </footer>
</body>
</html>
