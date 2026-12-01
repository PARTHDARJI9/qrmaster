<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected TwoFactorService $twoFactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'parmarparth1718@gmail.com',
            'password' => Hash::make('admin@123'),
            'is_active' => true,
        ]);

        $this->twoFactor = app(TwoFactorService::class);
    }

    public function test_totp_service_generates_and_verifies_rfc6238_6_digit_codes(): void
    {
        $secret = $this->twoFactor->generateSecret();
        $now = 1764579000;
        $code = $this->twoFactor->getCode($secret, $now);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($this->twoFactor->verifyCode($secret, $code, 1, $now));
        $this->assertTrue($this->twoFactor->verifyCode($secret, $code, 1, $now + 25)); // within +/- 1 step
        $this->assertFalse($this->twoFactor->verifyCode($secret, '000000', 0, $now));
    }

    public function test_owner_can_enroll_verify_and_disable_google_authenticator_2fa_in_settings(): void
    {
        $settings = $this->actingAs($this->admin)->get(route('settings.index'));
        $settings->assertStatus(200);
        $settings->assertSee('Two-Factor Authentication');
        $settings->assertSee('Google Authenticator QR Code');

        $secret = session('two_factor_setup_secret');
        $this->assertNotEmpty($secret);

        // Wrong code fails activation
        $this->actingAs($this->admin)
            ->post(route('settings.two-factor.confirm'), ['code' => '999999'])
            ->assertSessionHasErrors('two_factor_code');

        $this->assertFalse($this->admin->fresh()->hasTwoFactorEnabled());

        // Valid code activates 2FA with 8 recovery codes
        $validCode = $this->twoFactor->getCode($secret);
        $this->actingAs($this->admin)
            ->post(route('settings.two-factor.confirm'), ['code' => $validCode])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('success');

        $fresh = $this->admin->fresh();
        $this->assertTrue($fresh->hasTwoFactorEnabled());
        $this->assertCount(8, $fresh->two_factor_recovery_codes);

        // Disable requires valid current password
        $this->actingAs($fresh)
            ->delete(route('settings.two-factor.disable'), ['disable_2fa_password' => 'wrongpass'])
            ->assertSessionHasErrors('disable_2fa_password');

        $this->actingAs($fresh)
            ->delete(route('settings.two-factor.disable'), ['disable_2fa_password' => 'admin@123'])
            ->assertRedirect(route('settings.index'));

        $this->assertFalse($this->admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_login_requires_2fa_challenge_blocks_replay_and_supports_recovery_code(): void
    {
        $secret = $this->twoFactor->generateSecret();
        $recovery = $this->twoFactor->generateRecoveryCodes(4);

        $this->admin->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at' => now(),
        ])->save();

        // Step 1: Valid email + password redirects to /two-factor-challenge WITHOUT logging user in yet
        $loginResp = $this->post('/login', [
            'email' => 'parmarparth1718@gmail.com',
            'password' => 'admin@123',
        ]);
        $loginResp->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        // Dashboard remains blocked while 2FA is pending
        $this->get('/dashboard')->assertRedirect('/login');

        // Challenge screen renders
        $this->get(route('two-factor.challenge'))
            ->assertStatus(200)
            ->assertSee('Two-Factor Authentication');

        // Invalid TOTP code fails and keeps user guest
        $this->post(route('two-factor.verify'), ['code' => '111111'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // Valid 6-digit TOTP completes authentication
        $code = $this->twoFactor->getCode($secret);
        $verifyResp = $this->post(route('two-factor.verify'), ['code' => $code]);
        $verifyResp->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        // Replay of the exact same code fails cleanly on a new login attempt
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'parmarparth1718@gmail.com',
            'password' => 'admin@123',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // Backup recovery code unlocks login and gets consumed (single-use)
        $firstRecovery = $recovery[0];
        $this->post(route('two-factor.verify'), ['recovery_code' => $firstRecovery])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotContains($firstRecovery, $this->admin->fresh()->two_factor_recovery_codes);
    }
}
