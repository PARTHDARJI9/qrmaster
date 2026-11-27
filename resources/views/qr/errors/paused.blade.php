<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Code Paused &middot; QRMASTER</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-box { max-width: 440px; width: 100%; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 40px 32px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); }
        .icon-circle { width: 56px; height: 56px; border-radius: 50%; background: #fffbeb; color: #f59e0b; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="card-box text-center">
        <div class="icon-circle">
            <i class="bi bi-pause-circle"></i>
        </div>
        <h4 class="fw-bold text-dark mb-1">QR Code Temporarily Paused</h4>
        <p class="text-muted small mb-4">
            The owner of <strong>{{ $qrCode->name }}</strong> has temporarily paused this QR code. Please check back later.
        </p>
        <span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill">Status: Paused</span>
    </div>
</body>
</html>
