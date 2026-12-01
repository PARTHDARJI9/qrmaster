<?php

namespace App\Http\Controllers;

use App\Services\QR\SecureDocumentStorageService;
use App\Services\QR\SecureSharingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureShareViewerController extends Controller
{
    public function __construct(
        protected SecureSharingService $sharingService,
        protected SecureDocumentStorageService $storageService
    ) {
    }

    /**
     * Entry endpoint encoded inside the rotating temporary QR code:
     * GET /secure-share/{token}
     */
    public function scan(Request $request, string $token): RedirectResponse|Response
    {
        $result = $this->sharingService->handleQrScan($token, $request);

        if (empty($result['authorized'])) {
            $reason = $result['reason'] ?? 'expired_qr';
            $statusCode = match ($reason) {
                'limit_reached' => 429,
                'paused_qr' => 403,
                default => 410,
            };

            return response()->view('secure-sharing.expired', [
                'reason' => $reason,
                'headline' => 'This QR Code has expired. Please scan the latest QR Code.',
            ], $statusCode, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
                'Pragma' => 'no-cache',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        $viewerSession = $result['viewer_session'];
        $plainSecret = $result['plain_viewer_secret'];

        $cookie = cookie(
            name: SecureSharingService::VIEWER_COOKIE_NAME,
            value: $plainSecret,
            minutes: max(1, (int) ceil($viewerSession->sharingSession->viewer_session_lifetime_seconds / 60)),
            path: '/secure-share',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        return redirect()
            ->route('secure-share.viewer', ['viewerUuid' => $viewerSession->viewer_uuid])
            ->withCookie($cookie);
    }

    /**
     * Protected Document Viewer screen (enforces Viewer Session expiration independently from QR tokens).
     */
    public function viewer(Request $request, string $viewerUuid): Response
    {
        $check = $this->sharingService->validateViewerSession($viewerUuid, $request);

        if (empty($check['valid'])) {
            return response()->view('secure-sharing.expired', [
                'reason' => $check['reason'] ?? 'session_expired',
                'headline' => ($check['reason'] ?? '') === 'session_expired'
                    ? 'Your viewing session has expired. Please scan the latest QR Code.'
                    : 'This QR Code has expired. Please scan the latest QR Code.',
            ], 403, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
                'Pragma' => 'no-cache',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        $viewerSession = $check['viewer_session'];
        $document = $viewerSession->document;
        $sharing = $viewerSession->sharingSession;

        if (! $viewerSession->password_verified && $sharing->hasPassword()) {
            return response()->view('secure-sharing.password', [
                'viewerSession' => $viewerSession,
                'document' => $document,
            ], 200, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        $this->sharingService->logViewerEvent($viewerSession, $request, 'document_viewed', 'Protected viewer opened');

        return response()->view('secure-sharing.viewer', [
            'viewerSession' => $viewerSession,
            'document' => $document,
            'sharing' => $sharing,
            'streamUrl' => route('secure-share.stream', ['viewerUuid' => $viewerSession->viewer_uuid]),
            'downloadUrl' => $sharing->access_mode === 'allow_download'
                ? route('secure-share.stream', ['viewerUuid' => $viewerSession->viewer_uuid, 'download' => 1])
                : null,
            'remainingSeconds' => max(0, (int) now()->diffInSeconds($viewerSession->expires_at, false)),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Verify optional document access password for an active viewer session.
     */
    public function unlock(Request $request, string $viewerUuid): RedirectResponse|Response
    {
        $request->validate([
            'password' => ['required', 'string', 'max:100'],
        ]);

        $check = $this->sharingService->validateViewerSession($viewerUuid, $request);
        if (empty($check['valid'])) {
            return response()->view('secure-sharing.expired', [
                'reason' => $check['reason'] ?? 'session_expired',
                'headline' => 'This QR Code has expired. Please scan the latest QR Code.',
            ], 403);
        }

        $viewerSession = $check['viewer_session'];
        $sharing = $viewerSession->sharingSession;

        if (! $sharing->verifyPassword((string) $request->input('password'))) {
            $this->sharingService->logViewerEvent($viewerSession, $request, 'password_failed', 'Incorrect viewer password');

            return back()->withErrors(['password' => 'Incorrect document password. Please try again.']);
        }

        $viewerSession->update(['password_verified' => true]);

        return redirect()->route('secure-share.viewer', ['viewerUuid' => $viewerSession->viewer_uuid]);
    }

    /**
     * Application-controlled private document streaming endpoint (never exposes storage paths).
     */
    public function stream(Request $request, string $viewerUuid): StreamedResponse|Response
    {
        $check = $this->sharingService->validateViewerSession($viewerUuid, $request);
        if (empty($check['valid'])) {
            abort(403, 'Viewing session has expired or been revoked.');
        }

        $viewerSession = $check['viewer_session'];
        $sharing = $viewerSession->sharingSession;
        $document = $viewerSession->document;

        if (! $viewerSession->password_verified && $sharing->hasPassword()) {
            abort(403, 'Password verification required before streaming document.');
        }

        $asDownload = $request->boolean('download', false);
        if ($asDownload && $sharing->access_mode !== 'allow_download') {
            $this->sharingService->logViewerEvent($viewerSession, $request, 'unauthorized', 'Blocked download attempt in view-only mode');
            abort(403, 'Download is disabled for this view-only document.');
        }

        if ($asDownload) {
            $this->sharingService->logViewerEvent($viewerSession, $request, 'document_downloaded', 'Authorized download');
        }

        return $this->storageService->streamDocument($document, $asDownload);
    }
}
