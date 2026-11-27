<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $qrCode->name }} &middot; QRMASTER</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-box { max-width: 520px; width: 100%; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 40px 32px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); }
    </style>
</head>
<body>
    <div class="card-box text-center">
        <h4 class="fw-bold text-dark mb-2">{{ $qrCode->name }}</h4>
        <p class="text-muted small mb-3">Embedded QR Content</p>
        <div class="p-3 bg-light rounded-3 text-start font-monospace small border mb-3 text-break">
            {{ $qrCode->content_payload }}
        </div>
        <small class="text-muted">Powered by <strong>QRMASTER</strong> Personal Studio</small>
    </div>
</body>
</html>
