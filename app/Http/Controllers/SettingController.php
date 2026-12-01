<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Auth\TwoFactorService;
use App\Services\GeoIPService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected GeoIPService $geoIpService,
        protected TwoFactorService $twoFactorService
    ) {
    }

    /**
     * Display the settings and configuration page.
     */
    public function index(Request $request): View
    {
        $admin = $request->user();
        $geoipConfigured = $this->geoIpService->isConfigured();
        $geoipPath = $this->geoIpService->getDatabasePath();

        $hmacConfigured = ! empty(config('linkscope.hmac_secret'));
        $retentionDays = Setting::get('retention_days', config('linkscope.retention_days', 90));
        $defaultRedirectStatus = Setting::get('default_redirect_status', config('linkscope.default_redirect_status', 302));

        $twoFactorEnabled = $admin->hasTwoFactorEnabled();
        $twoFactorSecret = null;
        $twoFactorQrUri = null;
        if (! $twoFactorEnabled) {
            $twoFactorSecret = $request->session()->get('two_factor_setup_secret');
            if (! $twoFactorSecret) {
                $twoFactorSecret = $this->twoFactorService->generateSecret();
                $request->session()->put('two_factor_setup_secret', $twoFactorSecret);
            }
            $twoFactorQrUri = $this->twoFactorService->renderSetupQrDataUri($admin, $twoFactorSecret);
        }

        return view('settings.index', compact(
            'admin',
            'geoipConfigured',
            'geoipPath',
            'hmacConfigured',
            'retentionDays',
            'defaultRedirectStatus',
            'twoFactorEnabled',
            'twoFactorSecret',
            'twoFactorQrUri'
        ));
    }

    /**
     * Update administrator account details.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $admin = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $admin->id],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $admin->name = $validated['name'];
        $admin->email = $validated['email'];

        if (! empty($validated['new_password'])) {
            $admin->password = Hash::make($validated['new_password']);
        }

        $admin->save();

        return redirect()->route('settings.index')
            ->with('success', 'Administrator profile updated successfully.');
    }

    /**
     * Update system operational settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'retention_days' => ['required', 'integer', 'min:7', 'max:730'],
            'default_redirect_status' => ['required', 'integer', 'in:301,302,307,308'],
        ]);

        Setting::set('retention_days', $validated['retention_days']);
        Setting::set('default_redirect_status', $validated['default_redirect_status']);

        return redirect()->route('settings.index')
            ->with('success', 'System settings saved successfully.');
    }

    /**
     * Verify scanned 6-digit code and activate Google Authenticator 2FA.
     */
    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        $secret = (string) $request->session()->get('two_factor_setup_secret', '');
        if ($secret === '' || ! $this->twoFactorService->verifyCode($secret, (string) $request->input('code'), 1)) {
            return back()->withErrors(['two_factor_code' => 'Invalid 6-digit Authenticator code. Please scan the QR code and enter the current code.']);
        }

        $admin = $request->user();
        $admin->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $this->twoFactorService->generateRecoveryCodes(8),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_setup_secret');

        return redirect()->route('settings.index')
            ->with('success', 'Google Authenticator 2FA activated! Every login now requires your 6-digit authenticator code.');
    }

    /**
     * Regenerate single-use 2FA recovery codes.
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $admin = $request->user();
        if (! $admin->hasTwoFactorEnabled()) {
            return back();
        }

        $admin->forceFill([
            'two_factor_recovery_codes' => $this->twoFactorService->generateRecoveryCodes(8),
        ])->save();

        return redirect()->route('settings.index')
            ->with('success', 'Generated 8 fresh backup recovery codes.');
    }

    /**
     * Disable Google Authenticator 2FA after confirming administrator password.
     */
    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'disable_2fa_password' => ['required', 'current_password'],
        ]);

        $admin = $request->user();
        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');

        return redirect()->route('settings.index')
            ->with('success', 'Two-Factor Authentication has been disabled.');
    }
}
