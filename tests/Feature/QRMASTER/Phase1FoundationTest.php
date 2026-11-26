<?php

namespace Tests\Feature\QRMASTER;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test QRMASTER studio configuration values are properly loaded.
     */
    public function test_qrmaster_configuration_is_loaded(): void
    {
        $this->assertSame('QRMASTER', config('qrmaster.name'));
        $this->assertSame('INR', config('qrmaster.currency.code'));
        $this->assertSame('₹', config('qrmaster.currency.symbol'));
        $this->assertSame('en', config('qrmaster.locales.default'));
        $this->assertSame('gu', config('qrmaster.locales.secondary'));
        $this->assertArrayHasKey('en', config('qrmaster.locales.supported'));
        $this->assertArrayHasKey('gu', config('qrmaster.locales.supported'));
        $this->assertSame('M', config('qrmaster.qr.default_error_correction'));
        $this->assertSame('r', config('qrmaster.qr.redirect_prefix'));
    }

    /**
     * Test health check endpoint reports QRMASTER app name in JSON and HTML.
     */
    public function test_health_endpoint_returns_qrmaster_brand(): void
    {
        // JSON API Mode
        $jsonResponse = $this->getJson('/health');
        $jsonResponse->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'app' => 'QRMASTER',
            ]);

        // HTML Browser Mode
        $htmlResponse = $this->get('/health');
        $htmlResponse->assertStatus(200)
            ->assertSee('QRMASTER')
            ->assertSee('Personal QR Studio');
    }

    /**
     * Test Artisan command qrmaster:create-owner provisions a single owner.
     */
    public function test_owner_creation_command_provisions_owner_account(): void
    {
        $this->artisan('qrmaster:create-owner', [
            '--name' => 'Studio Master',
            '--email' => 'owner@qrmaster.local',
            '--password' => 'OwnerMaster2026!',
            '--force' => true,
        ])
        ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'owner@qrmaster.local',
            'name' => 'Studio Master',
            'is_active' => true,
        ]);

        $owner = User::where('email', 'owner@qrmaster.local')->first();
        $this->assertNotNull($owner);
        $this->assertTrue(Hash::check('OwnerMaster2026!', $owner->password));
    }

    /**
     * Test Artisan command updates password for existing owner when --force is provided.
     */
    public function test_owner_creation_command_updates_existing_owner_with_force(): void
    {
        User::factory()->create([
            'email' => 'owner@qrmaster.local',
            'name' => 'Old Name',
            'password' => Hash::make('oldPassword123'),
        ]);

        $this->artisan('qrmaster:create-owner', [
            '--name' => 'Updated Owner',
            '--email' => 'owner@qrmaster.local',
            '--password' => 'newPassword2026!',
            '--force' => true,
        ])
        ->assertExitCode(0);

        $owner = User::where('email', 'owner@qrmaster.local')->first();
        $this->assertSame('Updated Owner', $owner->name);
        $this->assertTrue(Hash::check('newPassword2026!', $owner->password));
    }

    /**
     * Test registration is strictly closed and returns 404 for all methods.
     */
    public function test_public_registration_is_strictly_404(): void
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', ['email' => 'test@random.local'])->assertStatus(404);
    }

    /**
     * Test login view renders QRMASTER visual identity.
     */
    public function test_login_page_renders_qrmaster_branding(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('QRMASTER');
        $response->assertSee('Studio Owner Access');
        $response->assertSee('Personal QR Code Studio');
    }

    /**
     * Test dashboard layout renders QRMASTER navigation and language elements.
     */
    public function test_dashboard_renders_qrmaster_layout(): void
    {
        $owner = User::factory()->create([
            'name' => 'Prime Owner',
            'email' => 'prime@qrmaster.local',
        ]);

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('QRMASTER');
        $response->assertSee('Personal QR Studio');
        $response->assertSee('EN');
        $response->assertSee('ગુજરાતી');
        $response->assertSee('Create QR');
        $response->assertSee('QR Studio');
    }

    /**
     * Test custom Blade components render properly.
     */
    public function test_new_components_render_properly(): void
    {
        // Badge Component
        $badgeHtml = Blade::render('<x-badge color="indigo" :dot="true">Custom Badge</x-badge>');
        $this->assertStringContainsString('Custom Badge', $badgeHtml);
        $this->assertStringContainsString('bg-indigo-subtle', $badgeHtml);
        $this->assertStringContainsString('rounded-circle', $badgeHtml);

        // Loading Skeleton Component
        $skeletonHtml = Blade::render('<x-loading-skeleton type="card" :lines="4" />');
        $this->assertStringContainsString('placeholder-glow', $skeletonHtml);
        $this->assertStringContainsString('placeholder', $skeletonHtml);
    }
}
