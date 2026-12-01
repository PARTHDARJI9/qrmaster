<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In &middot; {{ config('app.name', 'QRMASTER') }}</title>
    @include('partials.favicon')
    <!-- Google Fonts & Bootstrap 5.3 CDN Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    <style>
        html, body {
            height: 100%;
        }
        body {
            background: radial-gradient(circle at 20% 20%, #f8fbff 0%, #eaf1fa 55%, #dde7f5 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .qrm-login-shell {
            width: 100%;
            max-width: 840px;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 55px rgba(15, 23, 42, 0.09);
            border: 1px solid #e2eaf3;
            overflow: hidden;
        }
        .qrm-login-brand-pane {
            background: linear-gradient(155deg, #eff6ff 0%, #dbeafe 100%);
            border-right: 1px solid #dbeafe;
        }
        .qrm-input-pill {
            border-radius: 9999px !important;
            padding: 0.62rem 1.15rem;
            border: 1px solid #dbe3ee;
            font-size: 0.92rem;
            transition: all 0.2s ease;
        }
        .qrm-input-pill:focus {
            border-color: #1d68f2;
            box-shadow: 0 0 0 3px rgba(29, 104, 242, 0.14);
        }
        .qrm-login-btn {
            background: linear-gradient(135deg, #1d68f2 0%, #1557d0 100%);
            border-radius: 9999px;
            padding: 0.72rem 1.5rem;
            font-weight: 700;
            color: #ffffff;
            border: none;
            box-shadow: 0 6px 18px rgba(29, 104, 242, 0.32);
            transition: all 0.2s ease;
        }
        .qrm-login-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 22px rgba(29, 104, 242, 0.42);
            color: #ffffff;
        }
        .qrm-feature-chip {
            background: rgba(255, 255, 255, 0.78);
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 0.48rem 0.75rem;
            font-size: 0.78rem;
            color: #1e293b;
        }
        .qrm-pwd-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #64748b;
            padding: 0.2rem;
            cursor: pointer;
            z-index: 4;
        }
        .qrm-pwd-toggle:hover {
            color: #1d68f2;
        }
        @media (max-width: 767.98px) {
            .qrm-login-brand-pane {
                border-right: none;
                border-bottom: 1px solid #dbeafe;
            }
        }
    </style>
</head>
<body>
    <div class="qrm-login-shell">
        <div class="row g-0 align-items-stretch">
            <!-- Left Brand Summary Column (Desktop Fit Without Scroll) -->
            <div class="col-md-5 qrm-login-brand-pane p-4 d-flex flex-column justify-content-between text-center text-md-start">
                <div>
                    <div class="d-flex align-items-center justify-content-center justify-content-md-start gap-2.5 mb-3">
                        <div class="rounded-circle bg-white p-1.5 shadow-sm border border-primary-subtle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 58px; height: 58px;">
                            <x-mascot-logo width="46" height="46" />
                        </div>
                        <div class="text-start">
                            <h3 class="fw-bold text-dark mb-0 fs-5">QRMASTER</h3>
                            <span class="badge bg-white text-primary border border-primary-subtle rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                Studio Owner Access
                            </span>
                        </div>
                    </div>

                    <p class="text-secondary small mb-3 d-none d-md-block">
                        Personal QR Code Studio for vector QR designs, live India Geo analytics, and self-rotating secure document sharing.
                    </p>

                    <div class="d-none d-md-flex flex-column gap-2">
                        <div class="qrm-feature-chip d-flex align-items-center gap-2">
                            <i class="bi bi-qr-code-scan text-primary"></i>
                            <span class="fw-medium">Zero-Refresh Live Scan Tracking</span>
                        </div>
                        <div class="qrm-feature-chip d-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt-fill text-success"></i>
                            <span class="fw-medium">India State &amp; City Geo Map</span>
                        </div>
                        <div class="qrm-feature-chip d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock-fill text-indigo"></i>
                            <span class="fw-medium">5-Min Rotating Secure Document QR</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 mt-3 border-top border-primary-subtle d-none d-md-flex align-items-center justify-content-between small text-muted" style="font-size: 0.75rem;">
                    <span>&copy; {{ date('Y') }} QRMASTER</span>
                    <a href="{{ url('/') }}" class="text-decoration-none text-primary fw-semibold">
                        <i class="bi bi-house me-1"></i>Back to Homepage
                    </a>
                </div>
            </div>

            <!-- Right Login Form Column -->
            <div class="col-md-7 p-4 p-lg-4 d-flex flex-column justify-content-center bg-white">
                <div class="mb-3 text-center text-md-start">
                    <h4 class="fw-bold text-dark mb-1">Welcome back! 👋</h4>
                    <p class="text-muted small mb-0">Personal QR Code Studio &middot; Enter credentials</p>
                </div>

                <!-- Status / Success Message -->
                @if (session('status'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 small rounded-4 py-2 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill flex-shrink-0 text-success"></i>
                        <div>{{ session('status') }}</div>
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Error Alert -->
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 small rounded-4 py-2 mb-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0 text-danger"></i>
                        <div>
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <!-- Email Field -->
                    <div class="mb-2.5">
                        <label for="email" class="form-label small fw-bold text-secondary ps-2 mb-1">Email Address</label>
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

                    <!-- Password Field -->
                    <div class="mb-2.5">
                        <label for="password" class="form-label small fw-bold text-secondary ps-2 mb-1">Password</label>
                        <div class="position-relative">
                            <input
                                type="password"
                                class="form-control qrm-input-pill pe-5 @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                            >
                            <button type="button" class="qrm-pwd-toggle" onclick="toggleLoginPwd()" aria-label="Toggle password visibility">
                                <i id="qrm-pwd-eye" class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me Checkbox -->
                    <div class="form-check mb-3 ps-4">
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

                <div class="text-center mt-2.5 pt-2.5 border-top">
                    <small class="text-muted d-flex align-items-center justify-content-center gap-1.5" style="font-size: 0.78rem;">
                        <i class="bi bi-shield-check text-primary"></i>
                        <span>Single Admin System &middot; Protected Session</span>
                    </small>
                    <div class="d-md-none mt-2 small text-muted">
                        <a href="{{ url('/') }}" class="text-decoration-none text-primary fw-semibold">
                            <i class="bi bi-house me-1"></i>Back to Homepage
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleLoginPwd() {
            const input = document.getElementById('password');
            const eye = document.getElementById('qrm-pwd-eye');
            if (!input || !eye) return;
            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.remove('bi-eye');
                eye.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.remove('bi-eye-slash');
                eye.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>
