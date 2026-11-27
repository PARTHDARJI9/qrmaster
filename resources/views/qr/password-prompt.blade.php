<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Protected QR Code &middot; QRMASTER</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .protected-card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03);
            border: 1px solid #e2e8f0;
            padding: 36px 32px;
        }
        .icon-circle {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="protected-card text-center">
        <div class="icon-circle">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h4 class="fw-bold mb-1 text-dark">Password Protected QR</h4>
        <p class="text-muted small mb-4">
            The owner of <strong>{{ $qrCode->name }}</strong> has restricted access. Please enter the password to view the destination.
        </p>

        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 small text-start rounded-3 mb-3">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                {{ $errors->first('password') }}
            </div>
        @endif

        <form method="POST" action="{{ route('qr.redirect.verify', $qrCode->public_id) }}">
            @csrf
            <div class="mb-3 text-start">
                <label for="password" class="form-label small fw-semibold text-secondary">Access Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control border-start-0 ps-0"
                        placeholder="Enter password..."
                        required
                        autofocus
                    >
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                <span>Unlock Destination</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-muted fs-8">
            Secured by <strong>QRMASTER</strong> Personal Studio
        </div>
    </div>
</body>
</html>
