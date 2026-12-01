<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Display the administrator login view.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $user = Auth::user();

        // If Google Authenticator 2FA is active, hold full login until TOTP/recovery code passes
        if ($user && $user->hasTwoFactorEnabled()) {
            $remember = $request->boolean('remember');
            $userId = $user->id;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->put([
                'two_factor.pending_user_id' => $userId,
                'two_factor.remember' => $remember,
                'two_factor.expires_at' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Show the 6-digit Authenticator verification screen after password check.
     */
    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $pendingId = $request->session()->get('two_factor.pending_user_id');
        $expiresAt = (int) $request->session()->get('two_factor.expires_at', 0);

        if (! $pendingId || $expiresAt < time()) {
            $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember', 'two_factor.expires_at']);

            return redirect()->route('login')->withErrors([
                'email' => 'Two-factor session expired. Please sign in again.',
            ]);
        }

        $remainingSeconds = max(0, $expiresAt - time());

        return view('auth.two-factor-challenge', compact('remainingSeconds'));
    }

    /**
     * Verify 6-digit TOTP code or single-use recovery code to complete login.
     */
    public function verifyTwoFactorChallenge(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $pendingId = $request->session()->get('two_factor.pending_user_id');
        $expiresAt = (int) $request->session()->get('two_factor.expires_at', 0);

        if (! $pendingId || $expiresAt < time()) {
            $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember', 'two_factor.expires_at']);

            return redirect()->route('login')->withErrors([
                'email' => 'Verification timed out. Please sign in again.',
            ]);
        }

        $rateKey = '2fa_verify:' . $pendingId . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return back()->withErrors([
                'code' => "Too many verification attempts. Please wait {$seconds} seconds.",
            ]);
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = User::find($pendingId);
        if (! $user || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember', 'two_factor.expires_at']);

            return redirect()->route('login');
        }

        $codeInput = trim((string) ($validated['code'] ?? ''));
        $recoveryInput = strtoupper(trim((string) ($validated['recovery_code'] ?? '')));
        $verified = false;

        if ($codeInput !== '') {
            $replayKey = '2fa_replay_' . $user->id . '_' . hash('sha256', $codeInput);
            if (! Cache::has($replayKey) && $twoFactor->verifyCode((string) $user->two_factor_secret, $codeInput, 1)) {
                Cache::put($replayKey, true, 60);
                $verified = true;
            }
        } elseif ($recoveryInput !== '') {
            $codes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
            $idx = array_search($recoveryInput, $codes, true);
            if ($idx !== false) {
                unset($codes[$idx]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                $verified = true;
            }
        }

        if (! $verified) {
            RateLimiter::hit($rateKey, 60);

            return back()->withErrors([
                'code' => 'Invalid authenticator or recovery code. Please check your app and try again.',
            ]);
        }

        RateLimiter::clear($rateKey);

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget(['two_factor.pending_user_id', 'two_factor.expires_at']);

        Auth::loginUsingId($user->id, $remember);
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
