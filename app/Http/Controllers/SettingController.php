<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GeoIPService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected GeoIPService $geoIpService)
    {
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

        return view('settings.index', compact(
            'admin',
            'geoipConfigured',
            'geoipPath',
            'hmacConfigured',
            'retentionDays',
            'defaultRedirectStatus'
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
}
