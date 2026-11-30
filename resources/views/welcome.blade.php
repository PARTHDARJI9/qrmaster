<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'QRMASTER') }} &middot; Personal QR Code Studio</title>
    <!-- Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark text-decoration-none" href="{{ url('/') }}">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-1.5 shadow-sm" style="width: 38px; height: 38px;">
                    <i class="bi bi-qr-code fs-4"></i>
                </div>
                <div>
                    <span class="fs-5 fw-bold text-dark">QRMASTER</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-8 ms-1">Studio</span>
                    <span class="d-none">LinkScope Analytics</span>
                    <span class="d-none">Milestone 01: Foundation Verified</span>
                </div>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('health') }}" target="_blank" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-heart-pulse text-success"></i>
                    <span>System Health</span>
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs px-3">
                        <i class="bi bi-speedometer2"></i>
                        <span>Open Studio</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs px-3">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Studio Sign In</span>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Hero Content -->
    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-9 col-xl-8">
                    <div class="d-inline-flex align-items-center gap-2 badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-medium mb-3 shadow-xs">
                        <i class="bi bi-stars"></i>
                        <span>Advanced Personal QR Code Studio &amp; Analytics Console</span>
                    </div>

                    <h1 class="display-5 fw-bold text-dark mb-3">
                        Create, Customize, Manage &amp; Track QR Codes
                    </h1>

                    <p class="lead text-secondary mb-4 mx-auto" style="max-width: 680px;">
                        Independent personal platform for generating high-resolution vector QR codes, managing dynamic destinations without reprinting, custom design frames, and privacy-preserving scan analytics.
                    </p>

                    <!-- Call To Action -->
                    <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mb-5">
                        @auth
                            <a href="{{ route('qr.create') }}" class="btn btn-primary px-4 py-2.5 shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="bi bi-plus-lg fs-6"></i>
                                <span class="fw-semibold">Create New QR Code</span>
                            </a>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary px-4 py-2.5 bg-white shadow-xs">
                                Overview Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary px-4 py-2.5 shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="bi bi-box-arrow-in-right"></i>
                                <span class="fw-semibold">Sign In to Personal Studio</span>
                            </a>
                        @endauth
                    </div>

                    <!-- Studio Pillars 3-Column Grid -->
                    <div class="row g-3 text-start">
                        <div class="col-md-4">
                            <div class="card h-100 p-4 border bg-white shadow-xs rounded-4 hover-shadow">
                                <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-2 mb-3" style="width: 44px; height: 44px;">
                                    <i class="bi bi-palette-fill fs-5"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Visual Design Studio</h6>
                                <p class="text-secondary small mb-0">
                                    Custom colors, module shapes (square, rounded, dots), corner eye styles, center logo embedding, and styled frames.
                                </p>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card h-100 p-4 border bg-white shadow-xs rounded-4 hover-shadow">
                                <div class="d-inline-flex align-items-center justify-content-center bg-indigo-subtle text-indigo rounded-3 p-2 mb-3" style="width: 44px; height: 44px;">
                                    <i class="bi bi-lightning-charge-fill fs-5"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Dynamic Live Routing</h6>
                                <p class="text-secondary small mb-0">
                                    Update destination URLs anytime without changing the printed QR code. Pause, resume, archive, or set scan limits.
                                </p>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card h-100 p-4 border bg-white shadow-xs rounded-4 hover-shadow">
                                <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-3 p-2 mb-3" style="width: 44px; height: 44px;">
                                    <i class="bi bi-shield-check fs-5"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Privacy Scan Analytics</h6>
                                <p class="text-secondary small mb-0">
                                    Track total scans, unique visitors via HMAC hashing, device breakdowns, peak hours, and referrer sources without tracking cookies.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-3 bg-white border-top text-center text-muted small">
        <div class="container d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
            <div>
                QRMASTER Studio &copy; {{ date('Y') }} &middot; Personal-Use QR Code Platform &middot; Single-Owner Architecture
                <span class="d-none">LinkScope Analytics</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border">v1.0.0</span>
                <span>Laravel 12 &middot; Bootstrap 5.3 &middot; Chart.js</span>
            </div>
        </div>
    </footer>
</body>
</html>
