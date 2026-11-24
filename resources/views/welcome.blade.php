<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'LinkScope Analytics') }}</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="{{ url('/') }}">
                <i class="bi bi-link-45deg fs-4"></i>
                <span>LinkScope</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-7">Analytics</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('health') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-heart-pulse text-success"></i>
                    <span>Health Status</span>
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Sign In</span>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-medium mb-3">
                        Milestone 01: Foundation Verified
                    </span>
                    <h1 class="display-5 fw-bold text-dark mb-3">
                        Create. Track. Analyze. Optimize.
                    </h1>
                    <p class="lead text-secondary mb-4">
                        LinkScope Analytics is a personal URL shortener and advanced link analytics engine built with Laravel 12, MySQL 8, Bootstrap 5.3, Vite, and Chart.js.
                    </p>

                    <div class="card p-4 border text-start bg-white mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-check-circle-fill text-success me-2"></i>System Foundation Stack
                            </h6>
                            <span class="badge bg-success-subtle text-success">Active & Verified</span>
                        </div>
                        <div class="row g-3 small">
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-light">
                                    <div class="text-muted">Framework</div>
                                    <div class="fw-semibold text-dark">Laravel {{ Illuminate\Foundation\Application::VERSION }} (PHP {{ PHP_VERSION }})</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-light">
                                    <div class="text-muted">Database Engine</div>
                                    <div class="fw-semibold text-dark">{{ config('database.default') }} ({{ config('database.connections.' . config('database.default') . '.database') }})</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-light">
                                    <div class="text-muted">Frontend Asset Pipeline</div>
                                    <div class="fw-semibold text-dark">Vite + Bootstrap 5.3 + Sass</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-light">
                                    <div class="text-muted">Analytics Visualizer</div>
                                    <div class="fw-semibold text-dark">Chart.js (v4.6.1 Ready)</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2">
                        <a href="{{ route('health') }}" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-activity me-1"></i> Check Health Endpoint
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-3 bg-white border-top text-center text-muted small">
        <div class="container">
            LinkScope Analytics &copy; {{ date('Y') }} &middot; Single Admin &middot; Advanced Privacy-Conscious Analytics
        </div>
    </footer>
</body>
</html>
