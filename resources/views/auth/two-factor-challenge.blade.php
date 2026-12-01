<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>2FA Verification &middot; {{ config('app.name', 'QRMASTER') }}</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: radial-gradient(circle at 20% 20%, #f8fbff 0%, #eaf1fa 55%, #dde7f5 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .qrm-2fa-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 55px rgba(15, 23, 42, 0.09);
            border: 1px solid #e2eaf3;
        }
        .qrm-otp-input {
            border-radius: 9999px;
            font-size: 1.4rem;
            letter-spacing: 0.45rem;
            text-align: center;
            font-weight: 700;
            padding: 0.65rem 1rem;
        }
    </style>
</head>
<body>
    <div class="qrm-2fa-card p-4">
        <div class="text-center mb-3">
            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-2.5" style="width: 56px; height: 56px;">
                <i class="bi bi-shield-lock-fill fs-3"></i>
            </div>
            <h1 class="h5 fw-bold text-dark mb-1">Two-Factor Authentication</h1>
            <p class="text-muted small mb-0">
                Open <strong>Google Authenticator</strong> and enter your 6-digit login code.
            </p>
            <span class="badge bg-warning-subtle text-dark border border-warning rounded-pill mt-2" style="font-size: 0.72rem;">
                Challenge expires in <span id="qrm-2fa-timer">{{ gmdate('i:s', $remainingSeconds) }}</span>
            </span>
        </div>

        @if($errors->any())
            <div class="alert alert-danger small py-2 rounded-4 mb-3">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.verify') }}">
            @csrf
            <div id="totpModeWrap" class="mb-3">
                <label for="totp_code" class="form-label small fw-semibold text-secondary ps-2">6-Digit Authenticator Code</label>
                <input type="text"
                       id="totp_code"
                       name="code"
                       inputmode="numeric"
                       pattern="[0-9]*"
                       maxlength="6"
                       autocomplete="one-time-code"
                       autofocus
                       placeholder="000000"
                       class="form-control qrm-otp-input font-monospace">
            </div>

            <div id="recoveryModeWrap" class="mb-3 d-none">
                <label for="recovery_code" class="form-label small fw-semibold text-secondary ps-2">Backup Recovery Code</label>
                <input type="text"
                       id="recovery_code"
                       name="recovery_code"
                       placeholder="XXXX-XXXX"
                       class="form-control rounded-pill font-monospace text-uppercase text-center py-2">
            </div>

            <button type="submit" class="btn btn-primary w-100 rounded-pill py-2.5 fw-bold shadow-sm">
                <i class="bi bi-unlock-fill me-1"></i> Verify &amp; Sign In
            </button>

            <div class="d-flex align-items-center justify-content-between mt-3 pt-2.5 border-top small">
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="toggleRecoveryMode()">
                    Use a backup recovery code
                </button>
                <a href="{{ route('login') }}" class="text-muted text-decoration-none">Back to Login</a>
            </div>
        </form>
    </div>

    <script>
        function toggleRecoveryMode() {
            const totp = document.getElementById('totpModeWrap');
            const rec = document.getElementById('recoveryModeWrap');
            const totpInput = document.getElementById('totp_code');
            const recInput = document.getElementById('recovery_code');
            const usingRecovery = rec.classList.contains('d-none');
            totp.classList.toggle('d-none', usingRecovery);
            rec.classList.toggle('d-none', !usingRecovery);
            if (usingRecovery) {
                totpInput.value = '';
                recInput.focus();
            } else {
                recInput.value = '';
                totpInput.focus();
            }
        }

        let secLeft = {{ (int) $remainingSeconds }};
        const timerEl = document.getElementById('qrm-2fa-timer');
        setInterval(() => {
            if (secLeft > 0) secLeft--;
            const m = String(Math.floor(secLeft / 60)).padStart(2, '0');
            const s = String(secLeft % 60).padStart(2, '0');
            if (timerEl) timerEl.textContent = `${m}:${s}`;
        }, 1000);
    </script>
</body>
</html>
