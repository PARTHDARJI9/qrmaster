<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Password Required — QRMASTER Secure Sharing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border shadow-sm rounded-4 bg-white p-4" style="max-width: 420px; width: 100%;">
        <div class="text-center mb-3">
            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 58px; height: 58px;">
                <i class="bi bi-key-fill fs-3"></i>
            </div>
            <h1 class="h5 fw-bold text-dark mb-1">Protected Document</h1>
            <p class="text-muted small mb-0">Enter the document password to view <strong>{{ $document->title }}</strong>.</p>
        </div>

        @if($errors->has('password'))
            <div class="alert alert-danger small py-2">{{ $errors->first('password') }}</div>
        @endif

        <form method="POST" action="{{ route('secure-share.unlock', ['viewerUuid' => $viewerSession->viewer_uuid]) }}">
            @csrf
            <div class="mb-3">
                <label for="docPassword" class="form-label small fw-semibold">Document Password</label>
                <input type="password" id="docPassword" name="password" class="form-control" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-unlock-fill me-1"></i> Unlock Protected Viewer
            </button>
        </form>
    </div>
</body>
</html>
