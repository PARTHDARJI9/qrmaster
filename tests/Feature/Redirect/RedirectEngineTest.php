<?php

namespace Tests\Feature\Redirect;

use App\Models\Link;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RedirectEngineTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    /**
     * Test valid active short link redirects via HTTP 302 to stored destination.
     */
    public function test_valid_active_link_redirects_with_http_302(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'slug' => 'active-target',
            'original_url' => 'https://example.com/target-landing-page',
            'status' => 'active',
            'expires_at' => null,
            'password_hash' => null,
        ]);

        $response = $this->get('/active-target');

        $response->assertStatus(302);
        $response->assertRedirect('https://example.com/target-landing-page');
    }

    /**
     * Test non-existent slug returns friendly 404 view.
     */
    public function test_non_existent_slug_returns_friendly_404(): void
    {
        $response = $this->get('/non-existent-random-slug-999');

        $response->assertStatus(404);
        $response->assertSee('Short Link Not Found');
        $response->assertSee('non-existent-random-slug-999');
    }

    /**
     * Test inactive link returns friendly inactive view.
     */
    public function test_inactive_link_returns_friendly_inactive_view(): void
    {
        $link = Link::factory()->inactive()->create([
            'user_id' => $this->admin->id,
            'slug' => 'paused-campaign',
            'original_url' => 'https://example.com/promo',
        ]);

        $response = $this->get('/paused-campaign');

        $response->assertStatus(410);
        $response->assertSee('Link Inactive');
        $response->assertSee('temporarily disabled');
    }

    /**
     * Test expired link returns friendly expired view.
     */
    public function test_expired_link_returns_friendly_expired_view(): void
    {
        $link = Link::factory()->expired()->create([
            'user_id' => $this->admin->id,
            'slug' => 'expired-deal',
            'original_url' => 'https://example.com/deal',
        ]);

        $response = $this->get('/expired-deal');

        $response->assertStatus(410);
        $response->assertSee('Link Has Expired');
    }

    /**
     * Test password protected link displays password prompt before redirecting.
     */
    public function test_password_protected_link_prompts_for_password(): void
    {
        $link = Link::factory()->passwordProtected('mySecretPass123')->create([
            'user_id' => $this->admin->id,
            'slug' => 'vault-link',
            'original_url' => 'https://example.com/confidential',
        ]);

        $response = $this->get('/vault-link');

        $response->assertStatus(200);
        $response->assertSee('Protected Short Link');
        $response->assertSee('Enter the password below to continue');
        $response->assertDontSee('https://example.com/confidential');
    }

    /**
     * Test password protected link rejects incorrect password.
     */
    public function test_password_protected_link_rejects_wrong_password(): void
    {
        $link = Link::factory()->passwordProtected('correctPassword')->create([
            'user_id' => $this->admin->id,
            'slug' => 'vault-link',
            'original_url' => 'https://example.com/confidential',
        ]);

        $response = $this->post('/vault-link', [
            'password' => 'wrongPassword',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertNull(session('link_verified_' . $link->id));
    }

    /**
     * Test password protected link redirects upon correct password submission and persists session.
     */
    public function test_password_protected_link_redirects_on_correct_password(): void
    {
        $link = Link::factory()->passwordProtected('correctPassword')->create([
            'user_id' => $this->admin->id,
            'slug' => 'vault-link',
            'original_url' => 'https://example.com/confidential',
        ]);

        $postResponse = $this->post('/vault-link', [
            'password' => 'correctPassword',
        ]);

        $postResponse->assertStatus(302);
        $postResponse->assertRedirect('https://example.com/confidential');
        $this->assertTrue(session('link_verified_' . $link->id));

        // Subsequent visit within the same session should redirect without re-prompting
        $getResponse = $this->get('/vault-link');
        $getResponse->assertStatus(302);
        $getResponse->assertRedirect('https://example.com/confidential');
    }

    /**
     * Test password verification rate limiting after 5 consecutive failures.
     */
    public function test_password_verification_rate_limiting(): void
    {
        $link = Link::factory()->passwordProtected('secret')->create([
            'user_id' => $this->admin->id,
            'slug' => 'vault-link',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/vault-link', ['password' => 'wrong']);
        }

        // 6th attempt should hit rate limiter
        $response = $this->post('/vault-link', ['password' => 'wrong']);
        $response->assertSessionHasErrors('password');
        $this->assertStringContainsString('Too many incorrect attempts', session('errors')->first('password'));
    }

    /**
     * Test open redirect protection: incoming redirect parameters are strictly ignored.
     */
    public function test_open_redirect_protection_strictly_targets_stored_url(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'slug' => 'secure-link',
            'original_url' => 'https://legitimate-destination.com/target',
            'status' => 'active',
        ]);

        // Attempt open redirect attack using common redirect query params
        $response = $this->get('/secure-link?redirect=https://evil.com&url=https://attacker.org&dest=https://phishing.com');

        $response->assertStatus(302);
        $response->assertRedirect('https://legitimate-destination.com/target');
    }

    /**
     * Test explicit routes take precedence over short slug route.
     */
    public function test_explicit_system_routes_take_precedence(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/health')->assertStatus(200);
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($this->admin)->get('/links')->assertStatus(200);
    }
}
