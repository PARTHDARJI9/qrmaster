<?php

namespace App\Http\Controllers;

use App\Models\QRCode;
use App\Services\QR\QRScanTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class QRRedirectController extends Controller
{
    public function __construct(
        protected QRScanTrackingService $scanTrackingService
    ) {
    }

    /**
     * Resolve the public dynamic QR code and redirect to destination.
     */
    public function redirect(Request $request, string $publicId): View|Response|RedirectResponse
    {
        /** @var QRCode|null $qrCode */
        $qrCode = QRCode::where('public_id', $publicId)->first();

        // 1. Check existence
        if (! $qrCode) {
            return response()->view('qr.errors.not-found', [
                'publicId' => $publicId,
            ], 404);
        }

        // 2. Check if active status
        if ($qrCode->status === 'paused') {
            return response()->view('qr.errors.paused', [
                'qrCode' => $qrCode,
            ], 410);
        }

        if ($qrCode->status === 'archived') {
            return response()->view('qr.errors.archived', [
                'qrCode' => $qrCode,
            ], 410);
        }

        // 3. Check expiration
        if ($qrCode->isExpired()) {
            return response()->view('qr.errors.expired', [
                'qrCode' => $qrCode,
            ], 410);
        }

        // 4. Check scan limit
        if ($qrCode->isScanLimitReached()) {
            return response()->view('qr.errors.limit-reached', [
                'qrCode' => $qrCode,
            ], 410);
        }

        // 5. Check password protection
        if ($qrCode->hasPassword()) {
            $sessionKey = 'qr_verified_' . $qrCode->id;
            if (! $request->session()->get($sessionKey)) {
                return response()->view('qr.password-prompt', [
                    'qrCode' => $qrCode,
                ]);
            }
        }

        // 6. Safe destination resolution
        $destination = $qrCode->destination_url;
        if (empty($destination)) {
            // If static text or payload was set as fallback
            if (! empty($qrCode->content_payload)) {
                return response()->view('qr.payload-display', [
                    'qrCode' => $qrCode,
                ]);
            }
            return response()->view('qr.errors.not-found', ['publicId' => $publicId], 404);
        }

        // Prevent dangerous schemes
        $parsed = parse_url($destination);
        $scheme = strtolower($parsed['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            abort(400, 'Unsafe destination protocol detected.');
        }

        // 7. Record scan analytics
        $scanResult = $this->scanTrackingService->trackScan($qrCode, $request);

        // 8. Redirect and attach privacy-preserving visitor cookie
        $response = redirect()->away($destination, 302, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);

        if (! empty($scanResult['visitor_id'])) {
            app(\App\Services\VisitorService::class)->attachVisitorCookie($response, $scanResult['visitor_id']);
        }

        return $response;
    }

    /**
     * Verify the visitor password for a protected dynamic QR code.
     */
    public function verifyPassword(Request $request, string $publicId): View|Response|RedirectResponse
    {
        /** @var QRCode|null $qrCode */
        $qrCode = QRCode::where('public_id', $publicId)->first();

        if (! $qrCode) {
            return response()->view('qr.errors.not-found', ['publicId' => $publicId], 404);
        }

        if (! $qrCode->isActive()) {
            return redirect()->route('qr.redirect', $publicId);
        }

        if (! $qrCode->hasPassword()) {
            return redirect()->route('qr.redirect', $publicId);
        }

        // Throttle password attempts: 5 per minute per IP
        $throttleKey = 'qr_pwd:' . $qrCode->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'password' => "Too many incorrect attempts. Please wait {$seconds} seconds.",
            ]);
        }

        $password = $request->input('password', '');
        if (! is_string($password) || ! $qrCode->verifyPassword($password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors([
                'password' => 'Incorrect access password. Please try again.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put('qr_verified_' . $qrCode->id, true);

        return redirect()->route('qr.redirect', $publicId);
    }
}
