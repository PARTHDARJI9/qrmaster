<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In &middot; {{ config('app.name', 'QRMASTER') }}</title>
    <!-- Google Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 col-xl-4">
                <!-- Brand Header -->
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-3 shadow-sm mb-2" style="width: 52px; height: 52px;">
                        <i class="bi bi-qr-code fs-2"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-1">QRMASTER</h4>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-medium">
                        Studio Owner Access
                    </span>
                </div>

                <!-- Login Card -->
                <div class="card shadow-sm border-0 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="mb-4 text-center">
                            <h5 class="fw-semibold text-dark mb-1">Sign In</h5>
                            <p class="text-muted small mb-0">Enter your credentials to access your personal QR studio</p>
                        </div>

                        <!-- Status / Success Message -->
                        @if (session('status'))
                            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 small mb-4" role="alert">
                                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                                <div>{{ session('status') }}</div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <!-- General / Rate Limiting Error Alert -->
                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 small mb-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                                <div>
                                    @foreach ($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}" novalidate>
                            @csrf

                            <!-- Email Field -->
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-medium text-dark">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input
                                        type="email"
                                        class="form-control border-start-0 @error('email') is-invalid @enderror"
                                        id="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="email"
                                        placeholder="owner@qrmaster.local"
                                    >
                                </div>
                            </div>

                            <!-- Password Field -->
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-medium text-dark">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input
                                        type="password"
                                        class="form-control border-start-0 @error('password') is-invalid @enderror"
                                        id="password"
                                        name="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                                    >
                                </div>
                            </div>

                            <!-- Remember Me Checkbox -->
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-secondary" for="remember">
                                    Remember this browser
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary py-2 fw-medium d-flex align-items-center justify-content-center gap-2">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                    <span>Sign In</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer bg-light border-top px-4 py-3 text-center">
                        <small class="text-muted d-flex align-items-center justify-content-center gap-1">
                            <i class="bi bi-shield-lock text-primary"></i>
                            <span>Single administrator system &middot; Registration disabled</span>
                        </small>
                    </div>
                </div>

                <!-- Footer Note -->
                <div class="text-center mt-4">
                    <small class="text-muted">
                        QRMASTER &copy; {{ date('Y') }} &middot; Personal QR Code Studio
                    </small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
