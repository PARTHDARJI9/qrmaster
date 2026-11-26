<?php

namespace Tests\Feature\Security;

use App\Models\Click;
use App\Models\Link;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'email' => 'admin@linkscope.local',
            'password' => Hash::make('CorrectPassword123!'),
            'is_active' => true,
        ]);
    }

    public function test_public_registration_endpoint_returns_404(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(404);

        $postResponse = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@evil.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $postResponse->assertStatus(404);
    }

    public function test_guest_is_redirected_to_login_on_all_protected_endpoints(): void
    {
        $protectedRoutes = [
            '/dashboard',
            '/links',
            '/links/create',
            '/analytics',
            '/qr',
            '/reports',
            '/settings',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }

    public function test_inactive_admin_blocked_from_login(): void
    {
        $inactiveAdmin = User::factory()->inactive()->create([
            'email' => 'inactive@linkscope.local',
            'password' => Hash::make('ValidPassword123!'),
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@linkscope.local',
            'password' => 'ValidPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_rate_limiting_triggers_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email' => 'admin@linkscope.local',
                'password' => 'wrong-pass',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // 6th attempt should be rate limited
        $response = $this->post('/login', [
            'email' => 'admin@linkscope.local',
            'password' => 'wrong-pass',
        ]);

        $response->assertSessionHasErrors('email');
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Too many login attempts', $errors[0]);
    }

    public function test_open_redirect_prevention(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'slug' => 'safe-link',
            'original_url' => 'https://legitimate.org/docs',
            'status' => 'active',
        ]);

        // Attempting to override destination via query parameters must be ignored
        $response = $this->get('/safe-link?url=https://evil.com&redirect_to=https://attacker.org');

        $response->assertStatus(302);
        $response->assertRedirect('https://legitimate.org/docs');
    }

    public function test_all_reserved_slugs_are_rejected_from_link_creation(): void
    {
        $reservedSlugs = config('linkscope.reserved_slugs', []);
        $this->assertNotEmpty($reservedSlugs);

        foreach ($reservedSlugs as $slug) {
            $response = $this->actingAs($this->admin)->post('/links', [
                'title' => 'Test Reserved ' . $slug,
                'slug' => $slug,
                'original_url' => 'https://example.com',
                'status' => 'active',
            ]);

            $response->assertSessionHasErrors('slug');
        }
    }

    public function test_raw_ip_is_never_stored_in_clicks_table(): void
    {
        $columns = Schema::getColumnListing('clicks');

        // Verify no raw IP address columns exist
        $this->assertNotContains('ip', $columns);
        $this->assertNotContains('ip_address', $columns);
        $this->assertNotContains('client_ip', $columns);
        $this->assertNotContains('remote_addr', $columns);

        // Verify only cryptographically hashed IP column exists
        $this->assertContains('ip_hash', $columns);
        $this->assertContains('visitor_hash', $columns);
    }

    public function test_admin_can_update_profile_and_password(): void
    {
        $response = $this->actingAs($this->admin)->put('/settings/profile', [
            'name' => 'Updated Admin',
            'email' => 'newadmin@linkscope.local',
            'current_password' => 'CorrectPassword123!',
            'new_password' => 'BrandNewPassword999!',
            'new_password_confirmation' => 'BrandNewPassword999!',
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('success');

        $this->admin->refresh();
        $this->assertSame('Updated Admin', $this->admin->name);
        $this->assertSame('newadmin@linkscope.local', $this->admin->email);
        $this->assertTrue(Hash::check('BrandNewPassword999!', $this->admin->password));
    }

    public function test_admin_can_update_operational_settings(): void
    {
        $response = $this->actingAs($this->admin)->put('/settings', [
            'default_redirect_status' => 307,
            'retention_days' => 180,
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('success');

        $this->assertSame('307', Setting::get('default_redirect_status'));
        $this->assertSame('180', Setting::get('retention_days'));
    }
}
