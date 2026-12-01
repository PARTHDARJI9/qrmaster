<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>QR Expired — QRMASTER Secure Sharing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border shadow-sm rounded-4 bg-white p-4 p-md-5 text-center" style="max-width: 460px; width: 100%;">
        <div class="bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 68px; height: 68px;">
            <i class="bi bi-shield-x fs-2"></i>
        </div>
        <h1 class="h5 fw-bold text-dark mb-2">{{ $headline ?? 'This QR Code has expired. Please scan the latest QR Code.' }}</h1>
        <p class="text-muted small mb-4">
            @if(($reason ?? '') === 'paused_qr')
                Document sharing has been temporarily paused by the owner.
            @elseif(($reason ?? '') === 'limit_reached')
                The maximum scan limit for this temporary sharing session has been reached.
            @elseif(($reason ?? '') === 'revoked_qr' || ($reason ?? '') === 'revoked')
                Access to this shared document has been revoked by the owner.
            @else
                For security, rotating QR tokens expire automatically after their configured lifetime.
            @endif
        </p>
        <div class="bg-light border rounded-3 p-2.5 small text-secondary">
            <i class="bi bi-qr-code-scan me-1 text-primary"></i>
            Request or scan the active rotating QR Code on the owner's screen.
        </div>
    </div>
</body>
</html>
