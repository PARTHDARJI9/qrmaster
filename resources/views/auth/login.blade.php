<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In &middot; {{ config('app.name', 'QRMASTER') }}</title>
    <!-- Google Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    <style>
        body {
            background: linear-gradient(180deg, #f0f4f9 0%, #e2eaf5 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, sans-serif;
        }
        .qrm-login-card {
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 16px 48px rgba(15, 23, 42, 0.08);
            border: 1px solid #e6edf5;
        }
        .qrm-input-pill {
            border-radius: 9999px !important;
            padding: 0.75rem 1.25rem;
            border: 1px solid #e2e8f0;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }
        .qrm-input-pill:focus {
            border-color: #1d68f2;
            box-shadow: 0 0 0 4px rgba(29, 104, 242, 0.15);
        }
        .qrm-login-btn {
            background: linear-gradient(135deg, #1d68f2 0%, #1557d0 100%);
            border-radius: 9999px;
            padding: 0.85rem 1.75rem;
            font-weight: 700;
            color: #ffffff;
            border: none;
            box-shadow: 0 6px 20px rgba(29, 104, 242, 0.35);
            transition: all 0.2s ease;
        }
        .qrm-login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(29, 104, 242, 0.45);
            color: #ffffff;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5 col-xl-4">
                <!-- Brand & Mascot Header -->
                <div class="text-center mb-4">
                    <div class="d-inline-block position-relative mb-2">
                        <div class="rounded-circle bg-white p-2 shadow-sm border border-primary-subtle d-inline-flex align-items-center justify-content-center" style="width: 84px; height: 84px;">
                            <x-mascot-logo width="68" height="68" />
                        </div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1">QRMASTER</h3>
                    <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1 bg-white border border-primary-subtle rounded-pill shadow-xs">
                        <span class="badge bg-primary rounded-circle p-1"></span>
                        <span class="small fw-semibold text-primary">Studio Owner Access</span>
                    </div>
                </div>

                <!-- Login Card -->
                <div class="qrm-login-card p-4 p-md-5 mb-3">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold text-dark mb-1">Welcome back! 👋</h4>
                        <p class="text-muted small mb-0">Personal QR Code Studio &middot; Enter credentials</p>
                    </div>

                    <!-- Status / Success Message -->
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 small rounded-4 mb-4" role="alert">
                            <i class="bi bi-check-circle-fill flex-shrink-0 text-success"></i>
                            <div>{{ session('status') }}</div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Error Alert -->
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 small rounded-4 mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 text-danger"></i>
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
                            <label for="email" class="form-label small fw-bold text-secondary ps-2">Email Address</label>
                            <div class="position-relative">
                                <input
                                    type="email"
                                    class="form-control qrm-input-pill @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    value="{{ old('email', 'parmarparth1718@gmail.com') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="parmarparth1718@gmail.com"
                                >
                            </div>
                        </div>

                        <!-- Password Field -->
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-bold text-secondary ps-2">Password</label>
                            <div class="position-relative">
                                <input
                                    type="password"
                                    class="form-control qrm-input-pill @error('password') is-invalid @enderror"
                                    id="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                >
                            </div>
                        </div>

                        <!-- Remember Me Checkbox -->
                        <div class="form-check mb-4 ps-4">
                            <input class="form-check-input rounded-circle" type="checkbox" name="remember" id="remember" value="1" {{ old('remember', true) ? 'checked' : '' }}>
                            <label class="form-check-label small text-secondary fw-medium" for="remember">
                                Keep me signed in
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid mb-2">
                            <button type="submit" class="btn qrm-login-btn d-flex align-items-center justify-content-center gap-2">
                                <span>Sign In to Studio</span>
                                <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-3 pt-3 border-top">
                        <small class="text-muted d-flex align-items-center justify-content-center gap-1.5">
                            <i class="bi bi-shield-check text-primary"></i>
                            <span>Single Admin System &middot; Protected Session</span>
                        </small>
                    </div>
                </div>

                <!-- Footer & Locale Note -->
                <div class="text-center text-muted small">
                    <p class="mb-1">&copy; {{ date('Y') }} QRMASTER Studio &middot; LinkScope Analytics</p>
                    <a href="{{ url('/') }}" class="text-decoration-none text-primary fw-semibold small">
                        <i class="bi bi-house me-1"></i>Back to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
