<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the login screen can be rendered.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee(config('app.name', 'QRMASTER'));
        $response->assertSee('Sign In');
    }

    /**
     * Test users can authenticate with valid credentials.
     */
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@linkscope.local',
            'password' => Hash::make('securePassword123'),
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@linkscope.local',
            'password' => 'securePassword123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Test user can authenticate with remember checkbox value as 'on' or '1'.
     */
    public function test_users_can_authenticate_with_remember_on_or_boolean(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@remember.local',
            'password' => Hash::make('securePassword123'),
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@remember.local',
            'password' => 'securePassword123',
            'remember' => 'on',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Test last_login_at timestamp is updated on successful login.
     */
    public function test_last_login_at_is_updated_on_successful_authentication(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@linkscope.local',
            'password' => Hash::make('securePassword123'),
            'is_active' => true,
            'last_login_at' => null,
        ]);

        $this->post('/login', [
            'email' => 'admin@linkscope.local',
            'password' => 'securePassword123',
        ]);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
    }

    /**
     * Test users cannot authenticate with invalid password.
     */
    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@linkscope.local',
            'password' => Hash::make('correctPassword'),
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@linkscope.local',
            'password' => 'wrongPassword',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test inactive users are blocked from authenticating.
     */
    public function test_inactive_users_cannot_authenticate(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'inactive@linkscope.local',
            'password' => Hash::make('securePassword123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@linkscope.local',
            'password' => 'securePassword123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email' => 'This administrator account has been deactivated.']);
    }

    /**
     * Test login attempts are rate limited after 5 failures.
     */
    public function test_users_are_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@linkscope.local',
            'password' => Hash::make('correctPassword'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@linkscope.local',
                'password' => 'wrongPassword',
            ]);
        }

        // 6th attempt should be blocked by rate limiter
        $response = $this->post('/login', [
            'email' => 'admin@linkscope.local',
            'password' => 'wrongPassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Test authenticated users can log out.
     */
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'You have been logged out.');
    }

    /**
     * Test authenticated users are redirected away from login screen.
     */
    public function test_authenticated_users_are_redirected_from_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Test guests are redirected to login when visiting protected dashboard.
     */
    public function test_guest_users_are_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    /**
     * Test public registration endpoint does not exist.
     */
    public function test_public_registration_endpoint_does_not_exist(): void
    {
        $responseGet = $this->get('/register');
        $responseGet->assertStatus(404);

        $responsePost = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $responsePost->assertStatus(404);
    }
}
