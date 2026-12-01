@php
    $selLifetime = (int) ($session?->token_lifetime_seconds ?? 300);
    $selViewerLifetime = (int) ($session?->viewer_session_lifetime_seconds ?? 300);
    $selAccessMode = $session?->access_mode ?? 'view_only';
    $curMaxScans = $session?->max_scans;
    $selPreset = match(true) {
        $curMaxScans === null => 'unlimited',
        in_array((int) $curMaxScans, [1, 5, 10], true) => (string) $curMaxScans,
        default => 'custom',
    };
@endphp

<div class="col-6 col-md-3">
    <label for="{{ $prefix }}_token_lifetime" class="form-label fs-9 fw-semibold text-dark mb-1">QR Lifetime</label>
    <select id="{{ $prefix }}_token_lifetime" name="token_lifetime_seconds" class="form-select form-select-sm">
        <option value="60" {{ $selLifetime === 60 ? 'selected' : '' }}>1 Minute</option>
        <option value="180" {{ $selLifetime === 180 ? 'selected' : '' }}>3 Minutes</option>
        <option value="300" {{ $selLifetime === 300 ? 'selected' : '' }}>5 Minutes (Default)</option>
        <option value="600" {{ $selLifetime === 600 ? 'selected' : '' }}>10 Minutes</option>
        <option value="900" {{ $selLifetime === 900 ? 'selected' : '' }}>15 Minutes</option>
    </select>
</div>

<div class="col-6 col-md-3">
    <label for="{{ $prefix }}_max_scans" class="form-label fs-9 fw-semibold text-dark mb-1">Max Scans</label>
    <select id="{{ $prefix }}_max_scans" name="max_scans_preset" class="form-select form-select-sm"
            onchange="document.getElementById('{{ $prefix }}_custom_scans_wrap').classList.toggle('d-none', this.value !== 'custom')">
        <option value="unlimited" {{ $selPreset === 'unlimited' ? 'selected' : '' }}>Unlimited (During Validity)</option>
        <option value="1" {{ $selPreset === '1' ? 'selected' : '' }}>1 Scan Only</option>
        <option value="5" {{ $selPreset === '5' ? 'selected' : '' }}>5 Scans</option>
        <option value="10" {{ $selPreset === '10' ? 'selected' : '' }}>10 Scans</option>
        <option value="custom" {{ $selPreset === 'custom' ? 'selected' : '' }}>Custom Limit</option>
    </select>
    <div id="{{ $prefix }}_custom_scans_wrap" class="mt-1 {{ $selPreset === 'custom' ? '' : 'd-none' }}">
        <input type="number" name="max_scans_custom" min="1" max="10000" class="form-control form-control-sm" placeholder="Custom count" value="{{ $curMaxScans }}">
    </div>
</div>

<div class="col-6 col-md-3">
    <label for="{{ $prefix }}_access_mode" class="form-label fs-9 fw-semibold text-dark mb-1">Document Access</label>
    <select id="{{ $prefix }}_access_mode" name="access_mode" class="form-select form-select-sm">
        <option value="view_only" {{ $selAccessMode === 'view_only' ? 'selected' : '' }}>View Only (Protected)</option>
        <option value="allow_download" {{ $selAccessMode === 'allow_download' ? 'selected' : '' }}>Allow Download</option>
    </select>
</div>

<div class="col-6 col-md-3">
    <label for="{{ $prefix }}_viewer_expiry" class="form-label fs-9 fw-semibold text-dark mb-1">Viewer Session Expiry</label>
    <select id="{{ $prefix }}_viewer_expiry" name="viewer_session_lifetime_seconds" class="form-select form-select-sm">
        <option value="60" {{ $selViewerLifetime === 60 ? 'selected' : '' }}>1 Minute</option>
        <option value="300" {{ $selViewerLifetime === 300 ? 'selected' : '' }}>5 Minutes</option>
        <option value="600" {{ $selViewerLifetime === 600 ? 'selected' : '' }}>10 Minutes</option>
        <option value="900" {{ $selViewerLifetime === 900 ? 'selected' : '' }}>15 Minutes</option>
    </select>
</div>

<div class="col-md-6">
    <label for="{{ $prefix }}_password" class="form-label fs-9 fw-semibold text-dark mb-1">Optional Viewing Password</label>
    <input id="{{ $prefix }}_password" type="password" name="password" class="form-control form-control-sm" placeholder="{{ ($session && $session->hasPassword()) ? 'Leave blank to keep existing password' : 'Optional min 4 chars' }}">
</div>

<div class="col-md-6">
    <label for="{{ $prefix }}_expires_at" class="form-label fs-9 fw-semibold text-dark mb-1">Overall Document Sharing Expiry (Optional)</label>
    <input id="{{ $prefix }}_expires_at" type="datetime-local" name="expires_at" class="form-control form-control-sm"
           value="{{ $session?->expires_at ? $session->expires_at->format('Y-m-d\TH:i') : '' }}">
</div>
