<?php

namespace App\Services\QR;

use App\Models\SecureDocument;
use App\Models\SecureDocumentAccess;
use App\Models\SecureQRToken;
use App\Models\SecureSharingSession;
use App\Models\SecureViewerSession;
use App\Services\DeviceDetectionService;
use App\Services\GeoIPService;
use App\Services\VisitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SecureSharingService
{
    public const PREVIEW_CACHE_PREFIX = 'secure_qr_preview_token_';
    public const VIEWER_COOKIE_NAME = 'qrm_secure_viewer';

    public function __construct(
        protected QRGeneratorService $qrGenerator,
        protected VisitorService $visitorService,
        protected DeviceDetectionService $deviceService,
        protected GeoIPService $geoIpService,
        protected SecureDocumentStorageService $storageService
    ) {
    }

    /**
     * Create a sharing session for a document and issue the initial rotating QR token.
     *
     * @param  array<string, mixed>  $options
     * @return array{session: SecureSharingSession, qr_data: array<string, mixed>}
     */
    public function createSessionAndInitialQr(SecureDocument $document, array $options = []): array
    {
        $session = $this->createSession($document, $options);
        $qrData = $this->rotateToken($session, true);

        return [
            'session' => $session->fresh(),
            'qr_data' => $qrData,
        ];
    }

    /**
     * Create a sharing session record with validated lifetime and access policies.
     *
     * @param  array<string, mixed>  $options
     */
    public function createSession(SecureDocument $document, array $options = []): SecureSharingSession
    {
        $allowedLifetimes = (array) config('qrmaster.secure_sharing.allowed_token_lifetimes', [60, 180, 300, 600, 900]);
        $lifetime = (int) ($options['token_lifetime_seconds'] ?? config('qrmaster.secure_sharing.default_token_lifetime_seconds', 300));
        if (! in_array($lifetime, $allowedLifetimes, true)) {
            $lifetime = 300;
        }

        $allowedViewerLifetimes = (array) config('qrmaster.secure_sharing.allowed_viewer_lifetimes', [60, 300, 600, 900]);
        $viewerLifetime = (int) ($options['viewer_session_lifetime_seconds'] ?? config('qrmaster.secure_sharing.default_viewer_lifetime_seconds', 300));
        if (! in_array($viewerLifetime, $allowedViewerLifetimes, true)) {
            $viewerLifetime = 300;
        }

        $accessMode = in_array(($options['access_mode'] ?? 'view_only'), ['view_only', 'allow_download'], true)
            ? ($options['access_mode'] ?? 'view_only')
            : 'view_only';

        $maxScans = isset($options['max_scans']) && $options['max_scans'] !== '' && (int) $options['max_scans'] > 0
            ? (int) $options['max_scans']
            : null;

        $password = isset($options['password']) ? trim((string) $options['password']) : '';

        return SecureSharingSession::create([
            'secure_document_id' => $document->id,
            'status' => 'active',
            'token_lifetime_seconds' => $lifetime,
            'max_scans' => $maxScans,
            'scans_used' => 0,
            'access_mode' => $accessMode,
            'password_hash' => $password !== '' ? Hash::make($password) : null,
            'viewer_session_lifetime_seconds' => $viewerLifetime,
            'expires_at' => $options['expires_at'] ?? null,
        ]);
    }

    /**
     * Update security controls for an active/paused sharing session.
     *
     * @param  array<string, mixed>  $options
     */
    public function updateSettings(SecureSharingSession $session, array $options): SecureSharingSession
    {
        $allowedLifetimes = (array) config('qrmaster.secure_sharing.allowed_token_lifetimes', [60, 180, 300, 600, 900]);
        $allowedViewerLifetimes = (array) config('qrmaster.secure_sharing.allowed_viewer_lifetimes', [60, 300, 600, 900]);

        $updates = [];

        if (isset($options['token_lifetime_seconds']) && in_array((int) $options['token_lifetime_seconds'], $allowedLifetimes, true)) {
            $updates['token_lifetime_seconds'] = (int) $options['token_lifetime_seconds'];
        }

        if (isset($options['viewer_session_lifetime_seconds']) && in_array((int) $options['viewer_session_lifetime_seconds'], $allowedViewerLifetimes, true)) {
            $updates['viewer_session_lifetime_seconds'] = (int) $options['viewer_session_lifetime_seconds'];
        }

        if (array_key_exists('max_scans', $options)) {
            $val = $options['max_scans'];
            $updates['max_scans'] = ($val !== null && $val !== '' && (int) $val > 0) ? (int) $val : null;
        }

        if (isset($options['access_mode']) && in_array($options['access_mode'], ['view_only', 'allow_download'], true)) {
            $updates['access_mode'] = $options['access_mode'];
        }

        if (array_key_exists('expires_at', $options)) {
            $updates['expires_at'] = $options['expires_at'] ?: null;
        }

        if (! empty($options['clear_password'])) {
            $updates['password_hash'] = null;
        } elseif (! empty($options['password'])) {
            $updates['password_hash'] = Hash::make((string) $options['password']);
        }

        if (! empty($updates)) {
            $session->update($updates);
        }

        return $session->fresh();
    }

    /**
     * Atomically rotate (or return valid current) QR token without race conditions or duplicate active tokens.
     * Only cryptographic hashes are persisted in DB; owner preview token stays AES-encrypted in short-lived cache.
     *
     * @return array<string, mixed>
     */
    public function rotateToken(SecureSharingSession $session, bool $force = false): array
    {
        $lock = Cache::lock('secure_share_rotate_' . $session->id, 5);

        return $lock->block(3, function () use ($session, $force): array {
            $freshSession = SecureSharingSession::with('document')->findOrFail($session->id);
            $document = $freshSession->document;

            // Enforce overall sharing expiry on the server
            if ($freshSession->expires_at !== null && $freshSession->expires_at->isPast() && $freshSession->status === 'active') {
                $this->markExpired($freshSession);
                $freshSession->refresh();
            }

            if ($freshSession->status !== 'active' || $freshSession->revoked_at !== null || ! $document || $document->status !== 'active') {
                return $this->inactivePayload($freshSession);
            }

            if ($freshSession->max_scans !== null && $freshSession->scans_used >= $freshSession->max_scans) {
                return $this->inactivePayload($freshSession, 'limit_reached');
            }

            // If not forced, check if a valid unrevoked token + encrypted preview still exist
            if (! $force) {
                $existingToken = SecureQRToken::where('sharing_session_id', $freshSession->id)
                    ->whereNull('revoked_at')
                    ->where('expires_at', '>', now())
                    ->latest('id')
                    ->first();

                if ($existingToken) {
                    $cachedPlain = $this->getCachedPlainToken($freshSession->id, $existingToken->token_hash);
                    if ($cachedPlain !== null) {
                        return $this->buildActiveQrPayload($freshSession, $existingToken, $cachedPlain);
                    }
                }
            }

            // Atomic transaction: revoke every prior active token and issue exactly one fresh 256-bit token
            $plainToken = bin2hex(random_bytes(32)); // 64 hex chars, 256 bits entropy
            $tokenHash = hash('sha256', $plainToken);
            $tokenIdentifier = substr($tokenHash, 0, 12);
            $now = now();
            $expiresAt = $now->copy()->addSeconds($freshSession->token_lifetime_seconds);

            $newToken = DB::transaction(function () use ($freshSession, $tokenHash, $tokenIdentifier, $now, $expiresAt): SecureQRToken {
                SecureQRToken::where('sharing_session_id', $freshSession->id)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => $now]);

                $token = SecureQRToken::create([
                    'sharing_session_id' => $freshSession->id,
                    'token_hash' => $tokenHash,
                    'token_identifier' => $tokenIdentifier,
                    'scans_count' => 0,
                    'issued_at' => $now,
                    'expires_at' => $expiresAt,
                    'created_at' => $now,
                ]);

                $freshSession->update(['last_rotated_at' => $now]);

                return $token;
            });

            Cache::put(
                self::PREVIEW_CACHE_PREFIX . $freshSession->id,
                Crypt::encryptString(json_encode([
                    'hash' => $tokenHash,
                    'token' => $plainToken,
                ])),
                $expiresAt
            );

            return $this->buildActiveQrPayload($freshSession->fresh(), $newToken, $plainToken);
        });
    }

    /**
     * Get live status for the owner dashboard (auto-rotating safely on server clock expiry).
     *
     * @return array<string, mixed>
     */
    public function getOwnerQrStatus(SecureSharingSession $session): array
    {
        return $this->rotateToken($session, false);
    }

    public function pauseSession(SecureSharingSession $session): void
    {
        DB::transaction(function () use ($session): void {
            $now = now();
            $session->update(['status' => 'paused']);
            if ($session->document) {
                $session->document->update(['status' => 'paused']);
            }
            SecureQRToken::where('sharing_session_id', $session->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now]);
        });
        Cache::forget(self::PREVIEW_CACHE_PREFIX . $session->id);
    }

    public function resumeSession(SecureSharingSession $session): array
    {
        DB::transaction(function () use ($session): void {
            if ($session->document) {
                $session->document->update(['status' => 'active']);
            }
            $session->update([
                'status' => 'active',
                'revoked_at' => null,
            ]);
        });

        return $this->rotateToken($session->fresh(), true);
    }

    /**
     * Immediately revoke sharing: invalidates ALL outstanding QR tokens AND ALL active viewer sessions.
     */
    public function revokeSession(SecureSharingSession $session, bool $alsoExpireDocument = false): void
    {
        DB::transaction(function () use ($session, $alsoExpireDocument): void {
            $now = now();
            $newStatus = $alsoExpireDocument ? 'expired' : 'revoked';

            $session->update([
                'status' => $newStatus,
                'revoked_at' => $now,
            ]);

            if ($session->document) {
                $session->document->update(['status' => $newStatus]);
            }

            SecureQRToken::where('sharing_session_id', $session->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now]);

            SecureViewerSession::where('sharing_session_id', $session->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now]);
        });

        Cache::forget(self::PREVIEW_CACHE_PREFIX . $session->id);
    }

    public function deleteDocument(SecureDocument $document): void
    {
        DB::transaction(function () use ($document): void {
            $now = now();
            foreach ($document->sessions as $session) {
                Cache::forget(self::PREVIEW_CACHE_PREFIX . $session->id);
                $session->update(['status' => 'revoked', 'revoked_at' => $now]);
                SecureQRToken::where('sharing_session_id', $session->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
                SecureViewerSession::where('sharing_session_id', $session->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            }
            $document->update(['status' => 'revoked']);
            $document->delete();
        });

        $this->storageService->deleteStoredFile($document);
    }

    /**
     * Validate scanned temporary QR token on server clock & issue an independent Viewer Session if valid.
     *
     * @return array<string, mixed>
     */
    public function handleQrScan(string $plainToken, Request $request): array
    {
        $plainToken = trim($plainToken);
        if (strlen($plainToken) < 32 || ! preg_match('/^[a-fA-F0-9]+$/', $plainToken)) {
            $this->logAccess(null, null, null, null, $request, 'invalid_qr', 'Malformed token syntax');

            return ['authorized' => false, 'reason' => 'invalid_qr'];
        }

        $tokenHash = hash('sha256', $plainToken);

        $token = SecureQRToken::with(['session.document'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $token) {
            $this->logAccess(null, null, null, substr($tokenHash, 0, 12), $request, 'invalid_qr', 'Unknown token hash');

            return ['authorized' => false, 'reason' => 'invalid_qr'];
        }

        $session = $token->session;
        $document = $session?->document;

        // 1. Server-side check: token revoked?
        if ($token->revoked_at !== null) {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'revoked_qr', 'Token was revoked');

            return ['authorized' => false, 'reason' => 'revoked_qr'];
        }

        // 2. Server-side check: token expired (5-minute/configured lifetime)?
        if ($token->expires_at === null || $token->expires_at->isPast()) {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'expired_qr', 'Token lifetime elapsed');

            return ['authorized' => false, 'reason' => 'expired_qr'];
        }

        // 3. Check document & session status
        if (! $document || ! $session || $document->trashed()) {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'invalid_qr', 'Document removed');

            return ['authorized' => false, 'reason' => 'invalid_qr'];
        }

        if ($session->status === 'paused' || $document->status === 'paused') {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'paused_qr', 'Sharing is paused');

            return ['authorized' => false, 'reason' => 'paused_qr'];
        }

        if ($session->status === 'revoked' || $session->revoked_at !== null || $document->status === 'revoked') {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'revoked_qr', 'Session revoked');

            return ['authorized' => false, 'reason' => 'revoked_qr'];
        }

        if ($session->status === 'expired' || $document->status === 'expired' || ($session->expires_at !== null && $session->expires_at->isPast())) {
            if ($session->status === 'active') {
                $this->markExpired($session);
            }
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'expired_qr', 'Sharing window expired');

            return ['authorized' => false, 'reason' => 'expired_qr'];
        }

        // 4. Atomic scan-limit enforcement + Viewer Session issuance
        $plainViewerSecret = bin2hex(random_bytes(32));
        $viewerSecretHash = hash('sha256', $plainViewerSecret);
        $ipHash = $this->visitorService->hashIpAddress($request->ip());

        $viewerSession = DB::transaction(function () use ($session, $token, $document, $viewerSecretHash, $ipHash): ?SecureViewerSession {
            if ($session->max_scans !== null) {
                $updated = SecureSharingSession::where('id', $session->id)
                    ->where('status', 'active')
                    ->whereNull('revoked_at')
                    ->where('scans_used', '<', $session->max_scans)
                    ->increment('scans_used');

                if ($updated === 0) {
                    return null;
                }
            } else {
                SecureSharingSession::where('id', $session->id)->increment('scans_used');
            }

            SecureQRToken::where('id', $token->id)->increment('scans_count');

            return SecureViewerSession::create([
                'secure_document_id' => $document->id,
                'sharing_session_id' => $session->id,
                'qr_token_id' => $token->id,
                'session_token_hash' => $viewerSecretHash,
                'visitor_ip_hash' => $ipHash,
                'password_verified' => ! $session->hasPassword(),
                'authorized_at' => now(),
                'expires_at' => now()->addSeconds($session->viewer_session_lifetime_seconds),
                'last_accessed_at' => now(),
            ]);
        });

        if (! $viewerSession) {
            $this->logAccess($document, $session, $token, $token->token_identifier, $request, 'limit_reached', 'Maximum scans reached');

            return ['authorized' => false, 'reason' => 'limit_reached'];
        }

        $resultType = $session->hasPassword() ? 'password_required' : 'valid_scan';
        $this->logAccess($document, $session, $token, $token->token_identifier, $request, $resultType, 'Authorized viewer session created');

        return [
            'authorized' => true,
            'viewer_session' => $viewerSession,
            'plain_viewer_secret' => $plainViewerSecret,
            'requires_password' => $session->hasPassword(),
        ];
    }

    /**
     * Authorize an active viewer session independently of QR token rotation.
     *
     * @return array{valid: bool, reason?: string, viewer_session?: SecureViewerSession}
     */
    public function validateViewerSession(string $viewerUuid, Request $request): array
    {
        $viewerSession = SecureViewerSession::with(['document', 'sharingSession', 'qrToken'])
            ->where('viewer_uuid', $viewerUuid)
            ->first();

        if (! $viewerSession) {
            $this->logAccess(null, null, null, null, $request, 'unauthorized', 'Unknown viewer session UUID');

            return ['valid' => false, 'reason' => 'unauthorized'];
        }

        $cookieSecret = (string) ($request->cookie(self::VIEWER_COOKIE_NAME) ?? '');
        if ($cookieSecret === '' || ! hash_equals($viewerSession->session_token_hash, hash('sha256', $cookieSecret))) {
            $this->logAccess($viewerSession->document, $viewerSession->sharingSession, $viewerSession->qrToken, $viewerSession->qrToken?->token_identifier, $request, 'unauthorized', 'Missing or invalid viewer session cookie');

            return ['valid' => false, 'reason' => 'unauthorized', 'viewer_session' => $viewerSession];
        }

        if ($viewerSession->revoked_at !== null || $viewerSession->sharingSession?->status === 'revoked' || $viewerSession->sharingSession?->revoked_at !== null || $viewerSession->document?->status === 'revoked') {
            $this->logAccess($viewerSession->document, $viewerSession->sharingSession, $viewerSession->qrToken, $viewerSession->qrToken?->token_identifier, $request, 'revoked_qr', 'Viewer session revoked');

            return ['valid' => false, 'reason' => 'revoked', 'viewer_session' => $viewerSession];
        }

        if ($viewerSession->expires_at === null || $viewerSession->expires_at->isPast()) {
            $this->logAccess($viewerSession->document, $viewerSession->sharingSession, $viewerSession->qrToken, $viewerSession->qrToken?->token_identifier, $request, 'session_expired', 'Viewer session expired');

            return ['valid' => false, 'reason' => 'session_expired', 'viewer_session' => $viewerSession];
        }

        if (! $viewerSession->isValid()) {
            $this->logAccess($viewerSession->document, $viewerSession->sharingSession, $viewerSession->qrToken, $viewerSession->qrToken?->token_identifier, $request, 'unauthorized', 'Sharing inactive');

            return ['valid' => false, 'reason' => 'inactive', 'viewer_session' => $viewerSession];
        }

        $viewerSession->update(['last_accessed_at' => now()]);

        return ['valid' => true, 'viewer_session' => $viewerSession];
    }

    public function logViewerEvent(SecureViewerSession $viewerSession, Request $request, string $accessResult, ?string $details = null): void
    {
        $this->logAccess(
            $viewerSession->document,
            $viewerSession->sharingSession,
            $viewerSession->qrToken,
            $viewerSession->qrToken?->token_identifier,
            $request,
            $accessResult,
            $details
        );
    }

    protected function markExpired(SecureSharingSession $session): void
    {
        DB::transaction(function () use ($session): void {
            $now = now();
            $session->update(['status' => 'expired']);
            SecureQRToken::where('sharing_session_id', $session->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now]);
        });
        Cache::forget(self::PREVIEW_CACHE_PREFIX . $session->id);
    }

    protected function getCachedPlainToken(int $sessionId, string $expectedHash): ?string
    {
        $encrypted = Cache::get(self::PREVIEW_CACHE_PREFIX . $sessionId);
        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            $decoded = json_decode(Crypt::decryptString($encrypted), true);
            if (
                is_array($decoded)
                && ! empty($decoded['hash'])
                && ! empty($decoded['token'])
                && hash_equals($expectedHash, (string) $decoded['hash'])
            ) {
                return (string) $decoded['token'];
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildActiveQrPayload(SecureSharingSession $session, SecureQRToken $token, string $plainToken): array
    {
        $shareUrl = route('secure-share.scan', ['token' => $plainToken]);
        $qrSvg = $this->qrGenerator->generateSvg($shareUrl, [
            'size' => 280,
            'margin' => 2,
            'foreground_color' => '#0f172a',
            'background_color' => '#ffffff',
            'module_shape' => 'rounded',
            'eye_shape' => 'soft-rounded',
            'eye_color' => '#2563eb',
            'error_correction' => 'M',
        ]);

        $remainingSeconds = max(0, (int) now()->diffInSeconds($token->expires_at, false));

        return [
            'active' => true,
            'status' => $session->status,
            'session_uuid' => $session->session_uuid,
            'token_identifier' => $token->token_identifier,
            'issued_at' => $token->issued_at->toIso8601String(),
            'expires_at' => $token->expires_at->toIso8601String(),
            'next_refresh_display' => $token->expires_at->format('H:i:s'),
            'remaining_seconds' => $remainingSeconds,
            'token_lifetime_seconds' => $session->token_lifetime_seconds,
            'scans_used' => (int) $session->scans_used,
            'max_scans' => $session->max_scans,
            'access_mode' => $session->access_mode,
            'has_password' => $session->hasPassword(),
            'viewer_session_lifetime_seconds' => $session->viewer_session_lifetime_seconds,
            'qr_svg_data_uri' => 'data:image/svg+xml;base64,' . base64_encode($qrSvg),
            'server_now' => now()->toIso8601String(),
            'share_url' => $shareUrl,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function inactivePayload(SecureSharingSession $session, ?string $overrideStatus = null): array
    {
        return [
            'active' => false,
            'status' => $overrideStatus ?? $session->status,
            'session_uuid' => $session->session_uuid,
            'token_identifier' => null,
            'issued_at' => null,
            'expires_at' => null,
            'next_refresh_display' => null,
            'remaining_seconds' => 0,
            'token_lifetime_seconds' => $session->token_lifetime_seconds,
            'scans_used' => (int) $session->scans_used,
            'max_scans' => $session->max_scans,
            'access_mode' => $session->access_mode,
            'has_password' => $session->hasPassword(),
            'viewer_session_lifetime_seconds' => $session->viewer_session_lifetime_seconds,
            'qr_svg_data_uri' => null,
            'server_now' => now()->toIso8601String(),
        ];
    }

    /**
     * Record privacy-conscious access telemetry (never storing raw visitor IP permanently).
     */
    protected function logAccess(
        ?SecureDocument $document,
        ?SecureSharingSession $session,
        ?SecureQRToken $token,
        ?string $tokenIdentifier,
        Request $request,
        string $accessResult,
        ?string $details = null
    ): void {
        $ipHash = $this->visitorService->hashIpAddress($request->ip());
        $deviceInfo = $this->deviceService->parse($request->header('User-Agent'));
        $geo = $this->resolvePrivacyGeo($request);

        SecureDocumentAccess::create([
            'secure_document_id' => $document?->id,
            'sharing_session_id' => $session?->id,
            'qr_token_id' => $token?->id,
            'token_identifier' => $tokenIdentifier,
            'accessed_at' => now(),
            'ip_hash' => $ipHash,
            'country_code' => $geo['country_code'],
            'region' => $geo['region'],
            'city' => $geo['city'],
            'device_category' => $deviceInfo['device_type'] ?? 'other',
            'os' => $deviceInfo['operating_system'] ?? 'Unknown',
            'browser' => $deviceInfo['browser'] ?? 'Unknown',
            'access_result' => $accessResult,
            'details' => $details ? mb_substr($details, 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Approximate geo lookup (GeoLite2 -> CDN proxy headers -> cached public IP lookup in production).
     *
     * @return array{country_code: ?string, region: ?string, city: ?string}
     */
    protected function resolvePrivacyGeo(Request $request): array
    {
        $lookupIp = $request->ip();
        $geoData = $this->geoIpService->lookup($lookupIp);

        $countryCode = ! empty($geoData['country_code']) ? strtoupper(trim((string) $geoData['country_code'])) : null;
        $region = ! empty($geoData['region']) ? trim((string) $geoData['region']) : null;
        $city = ! empty($geoData['city']) ? trim((string) $geoData['city']) : null;

        if (empty($countryCode)) {
            $cfCountry = strtoupper(trim((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code', ''))));
            if ($cfCountry !== '' && strlen($cfCountry) === 2 && ! in_array($cfCountry, ['XX', 'T1'], true)) {
                $countryCode = $cfCountry;
            }
        }
        if (empty($region)) {
            $hdrRegion = trim((string) ($request->header('CF-Region') ?: $request->header('X-Region-Name', '')));
            if ($hdrRegion !== '') {
                $region = $hdrRegion;
            }
        }
        if (empty($city)) {
            $hdrCity = trim((string) ($request->header('CF-IPCity') ?: $request->header('X-City-Name', '')));
            if ($hdrCity !== '') {
                $city = urldecode($hdrCity);
            }
        }

        if (
            ! app()->runningUnitTests()
            && $lookupIp
            && filter_var($lookupIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && (empty($region) || empty($city) || empty($countryCode))
        ) {
            $remote = Cache::remember('qrm_sec_geo_' . md5($lookupIp), 86400, function () use ($lookupIp) {
                try {
                    $resp = Http::timeout(1.2)->get("http://ip-api.com/json/{$lookupIp}?fields=status,countryCode,regionName,city");
                    if ($resp->successful() && ($resp->json()['status'] ?? '') === 'success') {
                        $j = $resp->json();
                        return [
                            'country_code' => ! empty($j['countryCode']) ? strtoupper(trim((string) $j['countryCode'])) : null,
                            'region' => ! empty($j['regionName']) ? trim((string) $j['regionName']) : null,
                            'city' => ! empty($j['city']) ? trim((string) $j['city']) : null,
                        ];
                    }
                } catch (Throwable) {
                    return null;
                }

                return null;
            });

            if (is_array($remote)) {
                $countryCode = $countryCode ?: ($remote['country_code'] ?? null);
                $region = $region ?: ($remote['region'] ?? null);
                $city = $city ?: ($remote['city'] ?? null);
            }
        }

        return [
            'country_code' => $countryCode,
            'region' => $region ? mb_substr($region, 0, 100) : null,
            'city' => $city ? mb_substr($city, 0, 100) : null,
        ];
    }
}
