@extends('layouts.app')

@section('title', 'System Settings')
@section('breadcrumb', 'Settings')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">System Settings &amp; Security Controls</h4>
        <p class="text-secondary small mb-0">
            Manage administrator credentials, privacy safeguards, redirect defaults, and data retention windows.
        </p>
    </div>
</div>
@endsection

@section('content')
<div class="row g-4 mb-4">
    <!-- Left Column: Administrator Profile Form -->
    <div class="col-lg-6">
        <x-card title="Administrator Profile" subtitle="Account credentials and authentication">
            <form method="POST" action="{{ route('settings.profile.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold text-dark small">Administrator Name</label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-control form-control-sm @error('name') is-invalid @enderror"
                        value="{{ old('name', $admin->name) }}"
                        required
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold text-dark small">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control form-control-sm @error('email') is-invalid @enderror"
                        value="{{ old('email', $admin->email) }}"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-4 text-muted">
                <h6 class="fw-bold text-dark fs-7 mb-2">Change Password</h6>
                <p class="text-muted fs-8 mb-3">Leave blank if you do not wish to update your current password.</p>

                <div class="mb-3">
                    <label for="current_password" class="form-label fw-semibold text-dark small">Current Password</label>
                    <input
                        type="password"
                        name="current_password"
                        id="current_password"
                        class="form-control form-control-sm @error('current_password') is-invalid @enderror"
                        autocomplete="current-password"
                    >
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label for="new_password" class="form-label fw-semibold text-dark small">New Password</label>
                        <input
                            type="password"
                            name="new_password"
                            id="new_password"
                            class="form-control form-control-sm @error('new_password') is-invalid @enderror"
                            autocomplete="new-password"
                        >
                        @error('new_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-6">
                        <label for="new_password_confirmation" class="form-label fw-semibold text-dark small">Confirm New Password</label>
                        <input
                            type="password"
                            name="new_password_confirmation"
                            id="new_password_confirmation"
                            class="form-control form-control-sm"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs">
                        <i class="bi bi-check2"></i>
                        <span>Save Profile Changes</span>
                    </button>
                </div>
            </form>
        </x-card>

        <!-- Reserved Keywords Inspection -->
        <x-card title="Reserved System Keywords" subtitle="URL slugs reserved for core routing">
            <p class="text-muted small mb-2">The following slugs cannot be allocated to custom short links to prevent route collisions:</p>
            <div class="d-flex flex-wrap gap-1.5">
                @foreach (config('linkscope.reserved_slugs', []) as $resSlug)
                    <span class="badge bg-light text-secondary border font-monospace fs-8">/{{ $resSlug }}</span>
                @endforeach
            </div>
        </x-card>

        <!-- QR Persistence & Backup / Restore -->
        @php
            $activeDriver = config('database.default');
            $sqlitePath = config('database.connections.sqlite.database', '');
            $isEphemeralContainerDb = $activeDriver === 'sqlite' && str_starts_with((string) $sqlitePath, '/var/www/');
        @endphp
        <x-card title="QR Data Persistence &amp; Backup" subtitle="Protect your live /r/{code} QR links &amp; scan counts across deploys">
            <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border mb-3 {{ $isEphemeralContainerDb ? 'bg-warning-subtle border-warning' : 'bg-success-subtle border-success-subtle' }}">
                <div>
                    <div class="fw-bold small text-dark">
                        {{ $isEphemeralContainerDb ? 'Temporary Container SQLite Active' : 'Persistent Database Active (' . strtoupper($activeDriver) . ')' }}
                    </div>
                    <small class="text-muted fs-8 d-block">
                        @if ($isEphemeralContainerDb)
                            Render Free containers reset SQLite on deploy. Set <code>DATABASE_URL</code> (PostgreSQL/MySQL) in Render Environment to keep all QRs &amp; counts permanently.
                        @else
                            Your QR codes, designs, and scan counts persist safely across every deploy.
                        @endif
                    </small>
                </div>
                <span class="badge {{ $isEphemeralContainerDb ? 'bg-warning text-dark' : 'bg-success text-white' }}">
                    {{ $isEphemeralContainerDb ? 'Action Needed' : 'Safe' }}
                </span>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('qr.backup.json') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-filetype-json"></i>
                    <span>Download Backup JSON</span>
                </a>
                <a href="{{ route('qr.backup.download') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-file-earmark-zip"></i>
                    <span>Download Full ZIP</span>
                </a>
            </div>

            <form method="POST" action="{{ route('qr.backup.restore') }}" enctype="multipart/form-data" class="p-3 bg-light border rounded-3">
                @csrf
                <label for="settings_backup_file" class="form-label small fw-semibold text-dark mb-1">Restore QRs &amp; Scan Counts from JSON Backup</label>
                <div class="input-group input-group-sm">
                    <input type="file" name="backup_file" id="settings_backup_file" accept=".json,application/json" class="form-control" required>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i>Restore Now
                    </button>
                </div>
                <div class="form-text fs-8">Preserves exact <code>/r/{code}</code> URLs, designs, and historical scan counts.</div>
            </form>
        </x-card>
    </div>

    <!-- Right Column: Privacy Architecture & Operational Defaults -->
    <div class="col-lg-6">
        <!-- Two-Factor Authentication (Google Authenticator 2FA) -->
        <x-card title="Two-Factor Authentication (Authenticator App)" subtitle="Require a 6-digit time-based code on every login">
            @if(!empty($twoFactorEnabled))
                <div class="d-flex align-items-center justify-content-between p-3 bg-success-subtle border border-success-subtle rounded-3 mb-3">
                    <div>
                        <div class="fw-bold text-dark small d-flex align-items-center gap-1.5">
                            <i class="bi bi-shield-fill-check text-success"></i>
                            <span>Google Authenticator 2FA is Active</span>
                        </div>
                        <small class="text-muted fs-8">Every login verifies a 6-digit TOTP code after password authentication.</small>
                    </div>
                    <span class="badge bg-success text-white">Enabled</span>
                </div>

                @if(is_array($admin->two_factor_recovery_codes) && count($admin->two_factor_recovery_codes) > 0)
                    <div class="p-3 bg-light border rounded-3 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold small text-dark">Backup Recovery Codes (Single-Use)</span>
                            <form method="POST" action="{{ route('settings.two-factor.recovery') }}">
                                @csrf
                                <button type="submit" class="btn btn-xs btn-outline-primary">Regenerate</button>
                            </form>
                        </div>
                        <div class="row g-1.5">
                            @foreach($admin->two_factor_recovery_codes as $recCode)
                                <div class="col-6 col-sm-3">
                                    <code class="d-block text-center bg-white border rounded py-1 fs-9 text-dark">{{ $recCode }}</code>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('settings.two-factor.disable') }}" class="p-3 border border-danger-subtle bg-danger-subtle bg-opacity-10 rounded-3">
                    @csrf
                    @method('DELETE')
                    <label for="disable_2fa_password" class="form-label small fw-semibold text-dark mb-1">Confirm Current Password to Disable 2FA</label>
                    <div class="input-group input-group-sm">
                        <input type="password" name="disable_2fa_password" id="disable_2fa_password" class="form-control @error('disable_2fa_password') is-invalid @enderror" placeholder="Current password" required>
                        <button type="submit" class="btn btn-danger">Disable 2FA</button>
                    </div>
                    @error('disable_2fa_password')
                        <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                    @enderror
                </form>
            @else
                <div class="alert alert-info small py-2 mb-3">
                    <i class="bi bi-phone me-1"></i>
                    Scan this QR code in <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong>, or <strong>Authy</strong>, then enter the 6-digit code to enable login verification.
                </div>

                <div class="row g-3 align-items-center mb-3">
                    <div class="col-sm-auto text-center">
                        @if(!empty($twoFactorQrUri))
                            <div class="p-2 bg-white border rounded-3 d-inline-block shadow-xs">
                                <img src="{{ $twoFactorQrUri }}" alt="Google Authenticator QR Code" style="width: 148px; height: 148px;">
                            </div>
                        @endif
                    </div>
                    <div class="col-sm">
                        <div class="small text-muted mb-1">Manual Setup Key (if camera unavailable):</div>
                        <code class="d-block bg-light border rounded-2 px-2.5 py-2 text-dark font-monospace fs-8 mb-3 text-break">{{ $twoFactorSecret ?? '' }}</code>

                        <form method="POST" action="{{ route('settings.two-factor.confirm') }}">
                            @csrf
                            <label for="setup_two_factor_code" class="form-label small fw-semibold text-dark mb-1">Enter 6-Digit Code from App</label>
                            <div class="input-group input-group-sm">
                                <input type="text"
                                       name="code"
                                       id="setup_two_factor_code"
                                       inputmode="numeric"
                                       maxlength="6"
                                       placeholder="123456"
                                       class="form-control font-monospace @error('two_factor_code') is-invalid @enderror"
                                       required>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-shield-check me-1"></i>Activate 2FA
                                </button>
                            </div>
                            @error('two_factor_code')
                                <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                            @enderror
                        </form>
                    </div>
                </div>
            @endif
        </x-card>

        <!-- Privacy Architecture Card -->
        <x-card title="Privacy & Security Safeguards" subtitle="Verified cryptographic tracking architecture">
            <div class="list-group list-group-flush small">
                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold text-dark">IP Anonymization Protocol</div>
                        <small class="text-muted">HMAC-SHA256 salted hash; zero raw IP addresses stored</small>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                </div>

                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold text-dark">HMAC Secret Derivation</div>
                        <small class="text-muted">
                            {{ $hmacConfigured ? 'Dedicated LINKSCOPE_HMAC_SECRET' : 'Fallback to application APP_KEY' }}
                        </small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Configured</span>
                </div>

                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold text-dark">Local GeoLite2 City Database</div>
                        <small class="text-muted font-monospace fs-8 text-truncate d-block" style="max-width: 280px;" title="{{ $geoipPath }}">
                            {{ $geoipPath }}
                        </small>
                    </div>
                    @if ($geoipConfigured)
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Loaded</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Optional</span>
                    @endif
                </div>

                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold text-dark">Access Control Level</div>
                        <small class="text-muted">Single Administrator mode; public registration closed (404)</small>
                    </div>
                    <span class="badge bg-info-subtle text-info border border-info-subtle">Restricted</span>
                </div>
            </div>
        </x-card>

        <!-- Operational Configuration Defaults Form -->
        <x-card title="Operational Defaults" subtitle="Redirection rules and event retention">
            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="default_redirect_status" class="form-label fw-semibold text-dark small">Default Redirect Status Code</label>
                    <select name="default_redirect_status" id="default_redirect_status" class="form-select form-select-sm">
                        <option value="302" {{ $defaultRedirectStatus == 302 ? 'selected' : '' }}>302 Found (Standard Temporary Redirect - Recommended for Analytics)</option>
                        <option value="301" {{ $defaultRedirectStatus == 301 ? 'selected' : '' }}>301 Moved Permanently (Cached aggressively by browsers)</option>
                        <option value="307" {{ $defaultRedirectStatus == 307 ? 'selected' : '' }}>307 Temporary Redirect (Preserves HTTP Method)</option>
                        <option value="308" {{ $defaultRedirectStatus == 308 ? 'selected' : '' }}>308 Permanent Redirect (Preserves HTTP Method)</option>
                    </select>
                    <div class="form-text fs-8">HTTP 302 is recommended so every visit hits the tracking engine before destination redirect.</div>
                </div>

                <div class="mb-3">
                    <label for="retention_days" class="form-label fw-semibold text-dark small">Click Event Retention Window (Days)</label>
                    <input
                        type="number"
                        name="retention_days"
                        id="retention_days"
                        class="form-control form-control-sm"
                        min="7"
                        max="730"
                        value="{{ $retentionDays }}"
                        required
                    >
                    <div class="form-text fs-8">Raw click events older than this threshold can be pruned in cleanup jobs (7 to 730 days).</div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs">
                        <i class="bi bi-save"></i>
                        <span>Save Preferences</span>
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
