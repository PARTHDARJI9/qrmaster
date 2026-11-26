<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Services\ClickTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class RedirectController extends Controller
{
    public function __construct(
        protected ClickTrackingService $trackingService
    ) {
    }

    /**
     * Resolve the short slug and execute safe HTTP 302 redirect.
     */
    public function show(Request $request, string $slug): View|Response|RedirectResponse
    {
        // Check against reserved slugs
        $reserved = config('linkscope.reserved_slugs', [
            'login', 'logout', 'dashboard', 'links', 'analytics', 'reports', 'settings', 'health', 'api', 'admin',
        ]);
        if (in_array(strtolower($slug), array_map('strtolower', $reserved), true)) {
            return response()->view('errors.link-not-found', ['slug' => $slug], 404);
        }

        /** @var Link|null $link */
        $link = Link::where('slug', $slug)->first();

        // 1. Check existence
        if (! $link) {
            return response()->view('errors.link-not-found', ['slug' => $slug], 404);
        }

        // 2. Check active status
        if ($link->status !== 'active') {
            return response()->view('errors.link-inactive', ['link' => $link], 410);
        }

        // 3. Check expiry
        if ($link->isExpired()) {
            return response()->view('errors.link-expired', ['link' => $link], 410);
        }

        // 4. Check password protection
        if ($link->isPasswordProtected()) {
            if (! $request->session()->get('link_verified_' . $link->id)) {
                return response()->view('links.password-prompt', ['link' => $link]);
            }
        }

        // 5. Track click and perform safe redirect
        return $this->performSafeRedirect($link, $request);
    }

    /**
     * Verify the visitor password for a protected link.
     */
    public function verifyPassword(Request $request, string $slug): View|Response|RedirectResponse
    {
        /** @var Link|null $link */
        $link = Link::where('slug', $slug)->first();

        if (! $link) {
            return response()->view('errors.link-not-found', ['slug' => $slug], 404);
        }

        if ($link->status !== 'active') {
            return response()->view('errors.link-inactive', ['link' => $link], 410);
        }

        if ($link->isExpired()) {
            return response()->view('errors.link-expired', ['link' => $link], 410);
        }

        if (! $link->isPasswordProtected()) {
            return $this->performSafeRedirect($link, $request);
        }

        // Rate limit password guessing attempts
        $throttleKey = 'link_pwd:' . $link->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'password' => "Too many incorrect attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $password = $request->input('password', '');

        if (! is_string($password) || ! Hash::check($password, $link->password_hash)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'password' => 'The password you entered is incorrect.',
            ]);
        }

        // Verification successful
        RateLimiter::clear($throttleKey);
        $request->session()->put('link_verified_' . $link->id, true);

        return $this->performSafeRedirect($link, $request);
    }

    /**
     * Perform click tracking and safe HTTP 302 redirect strictly to stored destination.
     */
    protected function performSafeRedirect(Link $link, Request $request): RedirectResponse
    {
        $destination = $link->original_url;

        // Security safeguard: ensure destination uses http or https
        $parsed = parse_url($destination);
        $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';

        if (! in_array($scheme, ['http', 'https'], true)) {
            abort(400, 'Invalid destination protocol scheme.');
        }

        // Track the click event
        $trackingResult = $this->trackingService->trackClick($link, $request);

        $statusCode = (int) config('linkscope.default_redirect_status', 302);
        $response = redirect()->away($destination, $statusCode);

        // Attach first-party visitor cookie
        $this->trackingService->attachVisitorCookie($response, $trackingResult['visitor_id']);

        return $response;
    }
}
