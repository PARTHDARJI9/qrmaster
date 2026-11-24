<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard &middot; {{ config('app.name', 'LinkScope Analytics') }}</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="{{ route('dashboard') }}">
                <i class="bi bi-link-45deg fs-4"></i>
                <span>LinkScope</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-7">Console</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-secondary small d-none d-sm-inline">
                    <i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name }} ({{ auth()->user()->email }})
                </span>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 py-5">
        <div class="container">
            <div class="card p-4 border bg-white mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-shield-check text-success me-2"></i>Administrator Authentication Verified
                    </h5>
                    <span class="badge bg-success-subtle text-success">Milestone 02: Active</span>
                </div>
                <p class="text-secondary mb-3">
                    Welcome to the LinkScope Analytics admin shell. You are securely authenticated as <strong>{{ auth()->user()->name }}</strong>.
                </p>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted">Account Status</div>
                            <div class="fw-semibold text-success"><i class="bi bi-check-circle me-1"></i>Active Administrator</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted">Last Successful Login</div>
                            <div class="fw-semibold text-dark">{{ auth()->user()->last_login_at?->toIso8601String() ?? 'First Session' }}</div>
                        </div>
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
