<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link Inactive &middot; {{ config('app.name', 'LinkScope Analytics') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 text-center">
                <div class="card shadow-sm border bg-white p-5">
                    <div class="d-inline-flex align-items-center justify-content-center bg-secondary-subtle text-secondary rounded-circle p-3 mb-3 mx-auto" style="width: 64px; height: 64px;">
                        <i class="bi bi-pause-circle fs-2"></i>
                    </div>

                    <h4 class="fw-bold text-dark mb-2">Link Inactive</h4>
                    <p class="text-secondary small mb-4">
                        This short link has been temporarily disabled or paused by the administrator. Redirects are not currently active.
                    </p>

                    <div>
                        <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                            <i class="bi bi-house"></i>
                            <span>Go to Homepage</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
