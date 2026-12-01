<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $document->title }} — QRMASTER Secure Viewer</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .qrm-viewer-bar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        }
        .qrm-viewer-canvas {
            background: #fdfcf7;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            min-height: 70vh;
            position: relative;
            overflow: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
        }
        #qrm-viewer-img {
            max-width: 95%;
            max-height: 72vh;
            transition: transform 0.2s ease;
            border-radius: 0.5rem;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.12);
            pointer-events: none;
        }
        .qrm-pdf-frame {
            width: 100%;
            height: 74vh;
            border: none;
            border-radius: 0.75rem;
            background: #ffffff;
        }
    </style>
</head>
<body @if($sharing->access_mode === 'view_only') oncontextmenu="return false;" @endif>
    <header class="qrm-viewer-bar py-2.5 px-3 px-lg-4 sticky-top">
        <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2.5 min-width-0">
                <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                    <i class="bi bi-shield-lock-fill fs-5"></i>
                </div>
                <div class="min-width-0">
                    <div class="fw-bold text-dark text-truncate">{{ $document->title }}</div>
                    <div class="d-flex flex-wrap align-items-center gap-1.5 small text-muted" style="font-size: 0.75rem;">
                        <span class="badge bg-light text-dark border text-uppercase">{{ $document->extension }}</span>
                        <span>{{ $document->humanFileSize() }}</span>
                        <span>&middot;</span>
                        @if($sharing->access_mode === 'allow_download')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Download Allowed</span>
                        @else
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Protected View-Only</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-warning-subtle text-dark border border-warning px-2.5 py-1.5 rounded-pill">
                    <i class="bi bi-hourglass-split me-1 text-warning"></i>
                    Session expires in <strong id="qrm-viewer-countdown">--:--</strong>
                </span>

                @if($document->isImage())
                    <div class="btn-group btn-group-sm" role="group" aria-label="Image controls">
                        <button type="button" class="btn btn-light border" onclick="qrmZoom(-0.15)" title="Zoom Out"><i class="bi bi-zoom-out"></i></button>
                        <button type="button" class="btn btn-light border" onclick="qrmZoom(0.15)" title="Zoom In"><i class="bi bi-zoom-in"></i></button>
                        <button type="button" class="btn btn-light border" onclick="qrmRotate()" title="Rotate 90°"><i class="bi bi-arrow-clockwise"></i></button>
                    </div>
                @endif

                <button type="button" class="btn btn-light border btn-sm" onclick="qrmToggleFullscreen()" title="Fullscreen">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>

                @if($downloadUrl)
                    <a href="{{ $downloadUrl }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-download"></i>
                        <span>Download</span>
                    </a>
                @endif

                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="qrmCloseViewer()">
                    <i class="bi bi-x-lg"></i> Close
                </button>
            </div>
        </div>
    </header>

    <main class="container-fluid px-3 px-lg-4 py-3 flex-grow-1">
        <div id="qrm-viewer-stage" class="qrm-viewer-canvas p-3">
            @if($document->isImage())
                <img id="qrm-viewer-img"
                     src="{{ $streamUrl }}"
                     alt="{{ $document->title }}"
                     draggable="false"
                     oncontextmenu="return false;">
            @elseif($document->isPdf())
                <iframe class="qrm-pdf-frame"
                        src="{{ $streamUrl }}{{ $sharing->access_mode === 'view_only' ? '#toolbar=0&navpanes=0' : '' }}"
                        title="{{ $document->title }}"></iframe>
            @elseif($document->isInlinePreviewSupported())
                <iframe class="qrm-pdf-frame"
                        src="{{ $streamUrl }}"
                        title="{{ $document->title }}"></iframe>
            @else
                <div class="text-center p-4 bg-white border rounded-4 shadow-sm" style="max-width: 460px;">
                    <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="bi bi-file-earmark-richtext fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">{{ $document->title }}</h5>
                    <p class="text-muted small mb-3">
                        File Type: <strong>{{ strtoupper($document->extension) }}</strong> &middot; {{ $document->humanFileSize() }}
                    </p>
                    @if($downloadUrl)
                        <div class="alert alert-info small py-2 mb-3">
                            Browser inline preview is limited for <code>.{{ $document->extension }}</code> files. Use the authorized download button below.
                        </div>
                        <a href="{{ $downloadUrl }}" class="btn btn-primary btn-sm px-4">
                            <i class="bi bi-download me-1"></i> Download Document
                        </a>
                    @else
                        <div class="alert alert-warning small py-2 mb-0">
                            <i class="bi bi-lock-fill me-1"></i>
                            Direct download is disabled in <strong>View-Only</strong> mode and this office document type does not support inline browser rendering.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 px-1 text-muted" style="font-size: 0.74rem;">
            <span>
                <i class="bi bi-shield-check text-primary me-1"></i>
                Delivered through temporary session &middot; Valid until {{ $viewerSession->expires_at->format('H:i:s T') }}
            </span>
            <span>
                Note: Screen captures or camera photos cannot be prevented by web browsers.
            </span>
        </div>
    </main>

    <script>
        let currentScale = 1;
        let currentRotate = 0;

        function applyImgTransform() {
            const img = document.getElementById('qrm-viewer-img');
            if (!img) return;
            img.style.transform = `scale(${currentScale}) rotate(${currentRotate}deg)`;
        }

        function qrmZoom(delta) {
            currentScale = Math.max(0.5, Math.min(3.0, +(currentScale + delta).toFixed(2)));
            applyImgTransform();
        }

        function qrmRotate() {
            currentRotate = (currentRotate + 90) % 360;
            applyImgTransform();
        }

        function qrmToggleFullscreen() {
            const stage = document.getElementById('qrm-viewer-stage');
            if (!stage) return;
            if (!document.fullscreenElement) {
                stage.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        }

        function qrmCloseViewer() {
            document.body.innerHTML = '<div class="container py-5 text-center"><h4 class="fw-bold">Viewer Closed</h4><p class="text-muted">You may now close this tab safely.</p></div>';
            window.close();
        }

        // Countdown against server session expiry timestamp
        const sessionExpiresAt = new Date(@json($viewerSession->expires_at->toIso8601String())).getTime();
        const countdownEl = document.getElementById('qrm-viewer-countdown');

        function tickViewerExpiry() {
            const diffSec = Math.max(0, Math.floor((sessionExpiresAt - Date.now()) / 1000));
            const mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
            const secs = String(diffSec % 60).padStart(2, '0');
            if (countdownEl) countdownEl.textContent = `${mins}:${secs}`;
            if (diffSec <= 0) {
                window.location.reload();
            }
        }
        tickViewerExpiry();
        setInterval(tickViewerExpiry, 1000);
    </script>
</body>
</html>
