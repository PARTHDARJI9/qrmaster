<?php

namespace Tests\Feature\QR;

use App\Models\Link;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QRCodeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Link $link;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => 'Mobile App Promo',
            'slug' => 'app-promo',
        ]);
    }

    public function test_guest_is_redirected_from_qr_management(): void
    {
        $response = $this->get('/qr');
        $response->assertRedirect('/login');

        $previewResponse = $this->get("/qr/{$this->link->id}/preview");
        $previewResponse->assertRedirect('/login');

        $downloadResponse = $this->get("/qr/{$this->link->id}/download");
        $downloadResponse->assertRedirect('/login');
    }

    public function test_admin_can_view_qr_management_and_utm_builder(): void
    {
        $response = $this->actingAs($this->admin)->get('/qr');

        $response->assertStatus(200);
        $response->assertSee('QR Code Generator &amp; UTM Campaign Builder', false);
        $response->assertSee('Campaign UTM Builder');
        $response->assertSee('Live Vector QR Code');
        $response->assertSee('Quick QR Library');
        $response->assertSee($this->link->title);
        $response->assertSee("/{$this->link->slug}");
    }

    public function test_qr_preview_endpoint_returns_svg_image(): void
    {
        $response = $this->actingAs($this->admin)->get("/qr/{$this->link->id}/preview");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertStringContainsString('</svg>', $response->getContent());
    }

    public function test_qr_download_endpoint_returns_attachment(): void
    {
        $response = $this->actingAs($this->admin)->get("/qr/{$this->link->id}/download");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/svg+xml');
        $response->assertHeader('Content-Disposition', 'attachment; filename="qrcode-app-promo.svg"');
        $this->assertStringContainsString('<svg', $response->getContent());

        // Verify QR Code model record was stored in the database
        $this->assertDatabaseHas('qr_codes', [
            'link_id' => $this->link->id,
            'format' => 'svg',
        ]);
    }

    public function test_utm_builder_parameters_are_embedded_into_qr(): void
    {
        $response = $this->actingAs($this->admin)->get(
            "/qr?link_id={$this->link->id}&utm_source=twitter&utm_medium=social&utm_campaign=black_friday"
        );

        $response->assertStatus(200);
        $response->assertSee('utm_source=twitter');
        $response->assertSee('utm_medium=social');
        $response->assertSee('utm_campaign=black_friday');
    }

    public function test_qr_can_generate_direct_destination_url(): void
    {
        $response = $this->actingAs($this->admin)->get(
            "/qr?link_id={$this->link->id}&target_type=direct"
        );

        $response->assertStatus(200);
        $response->assertSee('Direct Original Link');
        $response->assertSee('Direct Link (No Localhost Dependency)');
        $response->assertSee($this->link->original_url);
    }

    public function test_qr_can_generate_short_tracked_slug_url(): void
    {
        $response = $this->actingAs($this->admin)->get(
            "/qr?link_id={$this->link->id}&target_type=short"
        );

        $response->assertStatus(200);
        $response->assertSee('Tracked Short Link');
        $response->assertSee("/{$this->link->slug}");
    }

    public function test_qr_download_with_direct_target_saves_static_mode(): void
    {
        $response = $this->actingAs($this->admin)->get(
            "/qr/{$this->link->id}/download?target_type=direct"
        );

        $response->assertStatus(200);
        $this->assertDatabaseHas('qr_codes', [
            'link_id' => $this->link->id,
            'mode' => 'static',
            'destination_url' => $this->link->original_url,
        ]);
    }
}
