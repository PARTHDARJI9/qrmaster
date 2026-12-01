@extends('layouts.app')

@section('title', 'Secure Personal Sharing & Rotating QR')

@push('styles')
<style>
    .qrm-sec-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .qrm-sec-qr-stage {
        background: linear-gradient(180deg, #fdfcf8 0%, #f8fafc 100%);
        border: 1.5px dashed #bfdbfe;
        border-radius: 1rem;
        padding: 1.5rem;
        min-height: 310px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .qrm-sec-qr-frame {
        background: #ffffff;
        padding: 1rem;
        border-radius: 1rem;
        border: 1px solid #dbeafe;
        box-shadow: 0 10px 30px rgba(37, 99, 235, 0.08);
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .qrm-sec-qr-frame.is-rotating {
        opacity: 0.45;
        transform: scale(0.97);
    }
    .qrm-sec-thumb {
        width: 68px;
        height: 68px;
        border-radius: 0.75rem;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h1 class="h3 fw-bold text-dark mb-0">
                    <i class="bi bi-shield-lock-fill text-primary me-1.5"></i>
                    Secure Personal Sharing
                </h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">
                    Auto-Rotating 5-Min QR
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Private vault storage, temporary cryptographic tokens, SSRF-safe URL import, and protected viewer streaming.
            </p>
        </div>

        <button type="button"
                class="btn btn-primary btn-sm rounded-pill px-3.5 py-2 shadow-sm d-inline-flex align-items-center gap-1.5"
                data-bs-toggle="collapse"
                data-bs-target="#qrmSecUploadPanel"
                aria-expanded="{{ $documents->isEmpty() ? 'true' : 'false' }}">
            <i class="bi bi-cloud-arrow-up-fill"></i>
            <span>Upload / Import Document</span>
        </button>
    </div>

    {{-- Dashboard KPI Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="qrm-sec-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted fs-8 fw-semibold text-uppercase">Total Documents</span>
                    <span class="bg-primary-subtle text-primary rounded-circle p-2 d-inline-flex"><i class="bi bi-folder2-open"></i></span>
                </div>
                <div class="h3 fw-bold text-dark mt-2 mb-0">{{ number_format($stats['total_documents']) }}</div>
                <div class="fs-9 text-muted mt-1">Stored privately in encrypted vault disk</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-sec-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-success fs-8 fw-semibold text-uppercase">Active Sessions</span>
                    <span class="bg-success-subtle text-success rounded-circle p-2 d-inline-flex"><i class="bi bi-qr-code-scan"></i></span>
                </div>
                <div class="h3 fw-bold text-success mt-2 mb-0">{{ number_format($stats['active_sessions']) }}</div>
                <div class="fs-9 text-muted mt-1">Currently rotating live QR links</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-sec-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-warning fs-8 fw-semibold text-uppercase">Expired / Revoked QRs</span>
                    <span class="bg-warning-subtle text-warning rounded-circle p-2 d-inline-flex"><i class="bi bi-clock-history"></i></span>
                </div>
                <div class="h3 fw-bold text-dark mt-2 mb-0">{{ number_format($stats['expired_tokens']) }}</div>
                <div class="fs-9 text-muted mt-1">Automatically invalidated old tokens</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="qrm-sec-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-info fs-8 fw-semibold text-uppercase">Document Views</span>
                    <span class="bg-info-subtle text-info rounded-circle p-2 d-inline-flex"><i class="bi bi-eye-fill"></i></span>
                </div>
                <div class="h3 fw-bold text-dark mt-2 mb-0">{{ number_format($stats['total_views']) }}</div>
                <div class="fs-9 text-muted mt-1">Authorized scans &amp; protected views</div>
            </div>
        </div>
    </div>

    {{-- Collapsible Upload & URL Import Studio --}}
    <div class="collapse mb-4 {{ $documents->isEmpty() || $errors->any() ? 'show' : '' }}" id="qrmSecUploadPanel">
        <div class="qrm-sec-card p-4">
            <ul class="nav nav-pills gap-2 mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active btn-sm px-3" id="tab-upload-btn" data-bs-toggle="pill" data-bs-target="#tab-upload-pane" type="button" role="tab">
                        <i class="bi bi-file-earmark-arrow-up me-1"></i> Option A: Upload File
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link btn-sm px-3" id="tab-url-btn" data-bs-toggle="pill" data-bs-target="#tab-url-pane" type="button" role="tab">
                        <i class="bi bi-link-45deg me-1"></i> Option B: Import from URL (SSRF-Safe)
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                {{-- Option A: File Upload --}}
                <div class="tab-pane fade show active" id="tab-upload-pane" role="tabpanel">
                    <form method="POST" action="{{ route('secure-sharing.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Document Title (Optional)</label>
                                <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g., Passport Copy / Tax Return" value="{{ old('title') }}">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Select Image or Document <span class="text-danger">*</span></label>
                                <input type="file" name="document" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required>
                                <div class="form-text fs-9">Allowed: JPG, JPEG, PNG, WEBP, PDF, DOC/X, XLS/X, PPT/X, TXT, CSV (Max 15 MB, private disk).</div>
                            </div>

                            @include('secure-sharing.partials.security-fields', ['prefix' => 'up', 'session' => null])

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-sm px-4 shadow-sm">
                                    <i class="bi bi-shield-check me-1"></i> Upload Privately &amp; Generate 5-Min Rotating QR
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Option B: URL Import --}}
                <div class="tab-pane fade" id="tab-url-pane" role="tabpanel">
                    <form method="POST" action="{{ route('secure-sharing.import-url') }}">
                        @csrf
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="bi bi-shield-fill-check me-1"></i>
                            Files imported from URLs are checked against SSRF (private IPs, localhost &amp; unsafe redirects blocked), verified by magic bytes, and stored locally inside private storage. External URLs are never placed in the QR.
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Document Title (Optional)</label>
                                <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g., Remote Invoice PDF" value="{{ old('title') }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Remote Image / Document HTTPS URL <span class="text-danger">*</span></label>
                                <input type="url" name="source_url" class="form-control form-control-sm" placeholder="https://example.com/confidential-file.pdf" value="{{ old('source_url') }}" required>
                            </div>

                            @include('secure-sharing.partials.security-fields', ['prefix' => 'url', 'session' => null])

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-sm px-4 shadow-sm">
                                    <i class="bi bi-cloud-download me-1"></i> Securely Fetch &amp; Generate Rotating QR
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Active Document Sharing Workspace (Left: Details & Settings | Right: Live Rotating QR) --}}
    @if($selectedDocument)
        @php
            $session = $selectedDocument->activeSession;
        @endphp
        <div class="row g-4 mb-4">
            {{-- LEFT: Document Information, Replace & Security Controls --}}
            <div class="col-12 col-lg-6">
                <div class="qrm-sec-card p-4 mb-4">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        @if($selectedDocument->isImage())
                            <img src="{{ route('secure-sharing.owner-preview', $selectedDocument) }}" alt="{{ $selectedDocument->title }}" class="qrm-sec-thumb flex-shrink-0">
                        @else
                            <div class="qrm-sec-thumb d-flex align-items-center justify-content-center text-primary flex-shrink-0">
                                <i class="bi {{ $selectedDocument->isPdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-text-fill text-primary' }} fs-2"></i>
                            </div>
                        @endif
                        <div class="min-width-0 flex-grow-1">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <h2 class="h5 fw-bold text-dark mb-0 text-truncate">{{ $selectedDocument->title }}</h2>
                                <span id="qrm-sec-doc-status-badge" class="badge {{ $selectedDocument->status === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : ($selectedDocument->status === 'paused' ? 'bg-warning-subtle text-dark border border-warning' : 'bg-danger-subtle text-danger border border-danger-subtle') }}">
                                    {{ ucfirst($selectedDocument->status) }}
                                </span>
                            </div>
                            <div class="small text-muted text-truncate mt-1">
                                Original: <strong>{{ $selectedDocument->original_filename }}</strong> &middot;
                                {{ strtoupper($selectedDocument->extension) }} &middot;
                                {{ $selectedDocument->humanFileSize() }}
                            </div>
                            <div class="fs-9 text-muted font-monospace mt-1">
                                Checksum (SHA-256): {{ substr($selectedDocument->sha256_checksum, 0, 20) }}... &middot;
                                Uploaded {{ $selectedDocument->uploaded_at?->diffForHumans() }}
                            </div>
                        </div>
                    </div>

                    {{-- Replace File --}}
                    <form method="POST" action="{{ route('secure-sharing.replace', $selectedDocument) }}" enctype="multipart/form-data" class="p-2.5 bg-light border rounded-3">
                        @csrf
                        <label class="form-label fs-9 fw-semibold text-dark mb-1">Replace Document File (Private Vault)</label>
                        <div class="input-group input-group-sm">
                            <input type="file" name="replacement_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required>
                            <button type="submit" class="btn btn-outline-primary">Replace &amp; Rotate QR</button>
                        </div>
                    </form>
                </div>

                {{-- Security Settings Form --}}
                <div class="qrm-sec-card p-4">
                    <h6 class="fw-bold text-dark mb-3">
                        <i class="bi bi-sliders text-primary me-1.5"></i>
                        Security Controls &amp; Expiry Settings
                    </h6>
                    <form method="POST" action="{{ route('secure-sharing.settings', $selectedDocument) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            @include('secure-sharing.partials.security-fields', ['prefix' => 'edit', 'session' => $session])

                            @if($session && $session->hasPassword())
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" name="clear_password" value="1" class="form-check-input" id="clearDocPwd">
                                        <label class="form-check-label small text-danger" for="clearDocPwd">
                                            Remove existing password protection
                                        </label>
                                    </div>
                                </div>
                            @endif

                            <div class="col-12 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary btn-sm px-3.5">
                                    <i class="bi bi-check2-circle me-1"></i> Save Security Settings
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- RIGHT: Large Rotating QR Code Preview, Countdown & Quick Controls --}}
            <div class="col-12 col-lg-6">
                <div class="qrm-sec-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h6 fw-bold text-dark mb-0">
                                <i class="bi bi-qr-code text-primary me-1"></i>
                                Live Rotating Temporary QR
                            </h2>
                            <small class="text-muted fs-9">Token hashes stored securely · Automatic zero-reload rotation</small>
                        </div>
                        <span id="qrm-sec-token-id" class="badge bg-light text-dark border font-monospace fs-9">
                            Token: {{ $activeQr['token_identifier'] ?? 'Inactive' }}
                        </span>
                    </div>

                    <div class="qrm-sec-qr-stage mb-3 flex-grow-1">
                        <div id="qrm-sec-qr-box" class="qrm-sec-qr-frame {{ empty($activeQr['active']) ? 'd-none' : '' }}">
                            <img id="qrm-sec-qr-img"
                                 src="{{ $activeQr['qr_svg_data_uri'] ?? '' }}"
                                 alt="Temporary Rotating QR Code"
                                 style="width: 240px; height: 240px; display: block;">
                        </div>

                        <div id="qrm-sec-qr-inactive" class="text-center py-4 {{ !empty($activeQr['active']) ? 'd-none' : '' }}">
                            <i class="bi bi-pause-circle fs-1 text-warning d-block mb-2"></i>
                            <div class="fw-bold text-dark">QR Sharing is Currently {{ ucfirst($activeQr['status'] ?? 'Paused') }}</div>
                            <p class="text-muted small mb-0">Click "Start / Resume Sharing" below to issue a new temporary QR.</p>
                        </div>

                        {{-- Live Countdown & Next Refresh Indicator --}}
                        <div class="w-100 mt-3" style="max-width: 340px;">
                            <div class="d-flex align-items-center justify-content-between small mb-1">
                                <span class="text-muted fw-semibold">Token expires in:</span>
                                <span id="qrm-sec-countdown" class="fw-bold fs-6 text-primary font-monospace">--:--</span>
                            </div>
                            <div class="progress mb-2" style="height: 7px; background: #e2e8f0;">
                                <div id="qrm-sec-progress-bar" class="progress-bar bg-primary rounded-pill" style="width: 100%; transition: width 0.6s linear;"></div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between fs-9 text-muted">
                                <span>Next auto-refresh: <strong id="qrm-sec-next-refresh">{{ $activeQr['next_refresh_display'] ?? '--:--:--' }}</strong></span>
                                <span>Scans: <strong id="qrm-sec-scan-counter">{{ $activeQr['scans_used'] ?? 0 }}{{ !empty($activeQr['max_scans']) ? ' / ' . $activeQr['max_scans'] : ' (Unlimited)' }}</strong></span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Controls --}}
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center pt-1">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" id="qrm-sec-force-rotate-btn" class="btn btn-primary btn-sm">
                                <i class="bi bi-arrow-repeat me-1"></i> Generate New QR Now
                            </button>

                            @if($selectedDocument->status === 'active')
                                <form method="POST" action="{{ route('secure-sharing.pause', $selectedDocument) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm">
                                        <i class="bi bi-pause-fill me-1"></i> Pause Sharing
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('secure-sharing.resume', $selectedDocument) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-play-fill me-1"></i> Start / Resume
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('secure-sharing.revoke', $selectedDocument) }}" onsubmit="return confirm('Revoke access immediately? All active QR tokens and open viewer sessions will stop working.')">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-shield-x me-1"></i> Revoke Access
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('secure-sharing.destroy', $selectedDocument) }}" onsubmit="return confirm('Permanently delete this document and revoke all access?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light border text-danger btn-sm">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Documents Vault Cards --}}
    <div class="qrm-sec-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">
                    <i class="bi bi-collection text-primary me-1"></i>
                    Personal Secure Documents ({{ $documents->count() }})
                </h2>
                <small class="text-muted fs-9">Select any document to display its live rotating QR &amp; manage permissions</small>
            </div>
        </div>

        @if($documents->isEmpty())
            <div class="text-center py-4 text-muted">
                <i class="bi bi-file-earmark-lock fs-1 opacity-25 d-block mb-2"></i>
                <div class="fw-semibold">No confidential documents uploaded yet</div>
                <div class="small">Upload an image/PDF or import from a safe URL above to start your 5-minute rotating QR.</div>
            </div>
        @else
            <div class="row g-3">
                @foreach($documents as $doc)
                    @php
                        $s = $doc->activeSession;
                        $cardPreview = $cardQrPreviews[$doc->id] ?? null;
                        $rem = $cardPreview ? (int) ($cardPreview['remaining_seconds'] ?? 0) : 0;
                        $isSelected = $selectedDocument && $selectedDocument->id === $doc->id;
                    @endphp
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="border rounded-4 p-3 h-100 d-flex flex-column {{ $isSelected ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-white' }}">
                            <div class="d-flex align-items-start gap-2.5 mb-2.5">
                                @if($doc->isImage())
                                    <img src="{{ route('secure-sharing.owner-preview', $doc) }}" alt="{{ $doc->title }}" class="rounded-3 border flex-shrink-0" style="width: 48px; height: 48px; object-fit: cover;">
                                @else
                                    <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                                        <i class="bi {{ $doc->isPdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-text text-primary' }} fs-4"></i>
                                    </div>
                                @endif
                                <div class="min-width-0 flex-grow-1">
                                    <div class="fw-bold text-dark text-truncate">{{ $doc->title }}</div>
                                    <div class="fs-9 text-muted">
                                        {{ strtoupper($doc->extension) }} &middot; {{ $doc->humanFileSize() }} &middot; {{ $doc->uploaded_at?->format('M d, H:i') }}
                                    </div>
                                </div>
                                @if(!empty($cardPreview['qr_svg_data_uri']))
                                    <img src="{{ $cardPreview['qr_svg_data_uri'] }}" alt="QR Preview" class="rounded-2 border bg-white p-0.5 flex-shrink-0" style="width: 44px; height: 44px;">
                                @else
                                    <span class="badge {{ $doc->status === 'paused' ? 'bg-warning-subtle text-dark' : 'bg-danger-subtle text-danger' }} fs-9">
                                        {{ ucfirst($doc->status) }}
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex align-items-center justify-content-between fs-9 text-muted bg-light rounded-3 px-2.5 py-2 mb-3">
                                <span><i class="bi bi-eye me-1 text-primary"></i>{{ $doc->accesses_count }} accesses</span>
                                <span>
                                    <i class="bi bi-clock me-1 text-info"></i>
                                    @if($doc->status === 'active' && $rem > 0)
                                        {{ gmdate('i:s', $rem) }} left
                                    @elseif($doc->status === 'active')
                                        Ready to rotate
                                    @else
                                        {{ ucfirst($doc->status) }}
                                    @endif
                                </span>
                            </div>

                            <div class="mt-auto d-flex flex-wrap gap-1.5">
                                <a href="{{ route('secure-sharing.index', ['doc' => $doc->public_uuid]) }}" class="btn btn-sm {{ $isSelected ? 'btn-primary' : 'btn-outline-primary' }} flex-grow-1">
                                    <i class="bi bi-qr-code me-1"></i> {{ $isSelected ? 'Active QR' : 'Show QR' }}
                                </a>
                                <a href="{{ route('secure-sharing.index', ['doc' => $doc->public_uuid, 'history' => 'selected']) }}#qrm-sec-history-section" class="btn btn-sm btn-light border" title="View Access History">
                                    <i class="bi bi-clock-history"></i>
                                </a>
                                @if($doc->status === 'active')
                                    <form method="POST" action="{{ route('secure-sharing.pause', $doc) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-warning" title="Pause Sharing"><i class="bi bi-pause-fill"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('secure-sharing.resume', $doc) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-success" title="Start / Resume Sharing"><i class="bi bi-play-fill"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('secure-sharing.revoke', $doc) }}" onsubmit="return confirm('Revoke access immediately?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Revoke Access"><i class="bi bi-shield-x"></i></button>
                                </form>
                                <form method="POST" action="{{ route('secure-sharing.destroy', $doc) }}" onsubmit="return confirm('Delete document permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Recent Access History & Analytics --}}
    <div id="qrm-sec-history-section" class="qrm-sec-card p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">
                    <i class="bi bi-activity text-primary me-1"></i>
                    Access History &amp; Privacy Analytics
                </h2>
                <small class="text-muted fs-9">Tracks valid scans, expired attempts, unauthorized access, and protected document views (no raw IPs stored)</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-success-subtle text-success border border-success-subtle fs-9">Valid Scans: {{ $accessAnalytics['valid_scans'] ?? 0 }}</span>
                <span class="badge bg-warning-subtle text-dark border border-warning fs-9">Expired Attempts: {{ $accessAnalytics['expired_attempts'] ?? 0 }}</span>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-9">Unauthorized/Revoked: {{ $accessAnalytics['unauthorized_attempts'] ?? 0 }}</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-9">Document Views: {{ $accessAnalytics['document_views'] ?? 0 }}</span>
                @if($selectedDocument)
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('secure-sharing.index', ['doc' => $selectedDocument->public_uuid]) }}#qrm-sec-history-section" class="btn {{ ($historyScope ?? 'all') === 'all' ? 'btn-primary' : 'btn-light border' }}">All</a>
                        <a href="{{ route('secure-sharing.index', ['doc' => $selectedDocument->public_uuid, 'history' => 'selected']) }}#qrm-sec-history-section" class="btn {{ ($historyScope ?? 'all') === 'selected' ? 'btn-primary' : 'btn-light border' }}">Selected Doc</a>
                    </div>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="fs-8 text-uppercase text-muted">
                        <th>Time</th>
                        <th>Document</th>
                        <th>Token ID</th>
                        <th>Device / Browser</th>
                        <th>Approx. Location</th>
                        <th>Access Result</th>
                    </tr>
                </thead>
                <tbody id="qrm-sec-access-tbody">
                    @forelse($recentActivity as $event)
                        @php
                            $badgeClass = match($event->access_result) {
                                'valid_scan', 'document_viewed', 'document_downloaded' => 'bg-success-subtle text-success border border-success-subtle',
                                'password_required' => 'bg-info-subtle text-info border border-info-subtle',
                                'expired_qr', 'session_expired', 'paused_qr' => 'bg-warning-subtle text-dark border border-warning',
                                default => 'bg-danger-subtle text-danger border border-danger-subtle',
                            };
                        @endphp
                        <tr>
                            <td class="text-nowrap small">
                                <div class="fw-semibold text-dark">{{ $event->accessed_at?->format('M d, H:i:s') }}</div>
                                <div class="fs-9 text-muted">{{ $event->accessed_at?->diffForHumans() }}</div>
                            </td>
                            <td class="small fw-semibold text-dark">{{ $event->document->title ?? 'Deleted Document' }}</td>
                            <td><code class="fs-9 text-muted">{{ $event->token_identifier ?: '-' }}</code></td>
                            <td class="small text-muted">
                                {{ ucfirst($event->device_category ?: 'Other') }} &middot; {{ $event->browser ?: 'Unknown' }}
                            </td>
                            <td class="small text-muted">
                                {{ trim(implode(', ', array_filter([$event->city, $event->region, $event->country_code]))) ?: 'Private / Local' }}
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }} rounded-pill fs-9">
                                    {{ str_replace('_', ' ', ucfirst($event->access_result)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">No scan or viewer events recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@if($selectedDocument)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rotateEndpoint = @json(route('secure-sharing.rotate', $selectedDocument));
    const csrfToken = @json(csrf_token());

    let qrState = @json($activeQr);
    let expiresAtMs = qrState?.expires_at ? new Date(qrState.expires_at).getTime() : 0;
    let lifetimeSec = Number(qrState?.token_lifetime_seconds || 300);
    let serverOffsetMs = qrState?.server_now ? (new Date(qrState.server_now).getTime() - Date.now()) : 0;
    let rotationInFlight = false;

    const qrBox = document.getElementById('qrm-sec-qr-box');
    const qrImg = document.getElementById('qrm-sec-qr-img');
    const qrInactive = document.getElementById('qrm-sec-qr-inactive');
    const countdownEl = document.getElementById('qrm-sec-countdown');
    const progressEl = document.getElementById('qrm-sec-progress-bar');
    const nextRefreshEl = document.getElementById('qrm-sec-next-refresh');
    const tokenIdEl = document.getElementById('qrm-sec-token-id');
    const scanCounterEl = document.getElementById('qrm-sec-scan-counter');
    const forceBtn = document.getElementById('qrm-sec-force-rotate-btn');

    function applyQrPayload(data) {
        if (!data || !data.qr) return;
        qrState = data.qr;

        if (qrState.server_now) {
            serverOffsetMs = new Date(qrState.server_now).getTime() - Date.now();
        }
        lifetimeSec = Number(qrState.token_lifetime_seconds || 300);
        expiresAtMs = qrState.expires_at ? new Date(qrState.expires_at).getTime() : 0;

        if (qrState.active && qrState.qr_svg_data_uri) {
            if (qrImg) qrImg.src = qrState.qr_svg_data_uri;
            if (qrBox) qrBox.classList.remove('d-none');
            if (qrInactive) qrInactive.classList.add('d-none');
        } else {
            if (qrBox) qrBox.classList.add('d-none');
            if (qrInactive) qrInactive.classList.remove('d-none');
        }

        if (tokenIdEl) tokenIdEl.textContent = 'Token: ' + (qrState.token_identifier || 'Inactive');
        if (nextRefreshEl) nextRefreshEl.textContent = qrState.next_refresh_display || '--:--:--';
        if (scanCounterEl) {
            scanCounterEl.textContent = qrState.max_scans
                ? `${qrState.scans_used} / ${qrState.max_scans}`
                : `${qrState.scans_used} (Unlimited)`;
        }

        tickCountdown();
    }

    async function requestRotation(force = false) {
        if (rotationInFlight) return;
        if (!force && (!qrState || !qrState.active)) return;

        rotationInFlight = true;
        if (qrBox) qrBox.classList.add('is-rotating');

        try {
            const res = await fetch(rotateEndpoint + (force ? '?force=1' : ''), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store'
            });
            if (res.ok) {
                const payload = await res.json();
                applyQrPayload(payload);
            }
        } catch (err) {
            // Silent retry on next tick
        } finally {
            rotationInFlight = false;
            if (qrBox) qrBox.classList.remove('is-rotating');
        }
    }

    function tickCountdown() {
        if (!qrState || !qrState.active || !expiresAtMs) {
            if (countdownEl) countdownEl.textContent = 'Inactive';
            if (progressEl) progressEl.style.width = '0%';
            return;
        }

        const serverNowApprox = Date.now() + serverOffsetMs;
        const remainingSec = Math.max(0, Math.floor((expiresAtMs - serverNowApprox) / 1000));
        const mins = String(Math.floor(remainingSec / 60)).padStart(2, '0');
        const secs = String(remainingSec % 60).padStart(2, '0');

        if (countdownEl) countdownEl.textContent = `${mins}:${secs}`;
        if (progressEl) {
            const pct = lifetimeSec > 0 ? Math.min(100, Math.round((remainingSec / lifetimeSec) * 100)) : 0;
            progressEl.style.width = `${pct}%`;
        }

        if (remainingSec <= 0 && !rotationInFlight) {
            requestRotation(false);
        }
    }

    if (forceBtn) {
        forceBtn.addEventListener('click', function () {
            requestRotation(true);
        });
    }

    // Revalidate immediately against server clock if tab returns from sleep/inactivity
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            requestRotation(false);
        }
    });

    tickCountdown();
    setInterval(tickCountdown, 1000);
    // Background sync every 10s to refresh scan count and handle concurrent rotations gracefully
    setInterval(function () {
        if (!document.hidden) requestRotation(false);
    }, 10000);
});
</script>
@endpush
@endif
