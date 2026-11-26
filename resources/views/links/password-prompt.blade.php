<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Password Required &middot; {{ config('app.name', 'LinkScope Analytics') }}</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 col-xl-4">
                <div class="card shadow-sm border bg-white p-4 text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning rounded-circle p-3 mb-3 mx-auto" style="width: 56px; height: 56px;">
                        <i class="bi bi-lock-fill fs-3"></i>
                    </div>

                    <h5 class="fw-bold text-dark mb-1">Protected Short Link</h5>
                    <p class="text-secondary small mb-4">
                        The administrator has secured this destination with a password. Enter the password below to continue.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger text-start small mb-3 py-2 px-3">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ url('/' . $link->slug) }}">
                        @csrf
                        <div class="mb-3 text-start">
                            <label for="password" class="form-label small fw-semibold text-dark">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-key"></i>
                                </span>
                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control border-start-0"
                                    placeholder="Enter access password..."
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm">
                                <i class="bi bi-unlock-fill"></i>
                                <span>Unlock &amp; Proceed</span>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="text-center mt-3">
                    <small class="text-muted">
                        LinkScope Analytics &copy; {{ date('Y') }} &middot; Secure Link Redirection
                    </small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
