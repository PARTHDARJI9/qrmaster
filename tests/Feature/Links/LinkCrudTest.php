<?php

namespace Tests\Feature\Links;

use App\Models\Link;
use App\Models\LinkTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LinkCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    /**
     * Test guests cannot access any link management route.
     */
    public function test_guests_cannot_access_link_management(): void
    {
        $link = Link::factory()->create();

        $this->get('/links')->assertRedirect(route('login'));
        $this->get('/links/create')->assertRedirect(route('login'));
        $this->post('/links', [])->assertRedirect(route('login'));
        $this->get("/links/{$link->id}")->assertRedirect(route('login'));
        $this->get("/links/{$link->id}/edit")->assertRedirect(route('login'));
        $this->put("/links/{$link->id}", [])->assertRedirect(route('login'));
        $this->delete("/links/{$link->id}")->assertRedirect(route('login'));
    }

    /**
     * Test admin can view links index page.
     */
    public function test_admin_can_view_links_index(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => 'Sample Marketing Link',
            'slug' => 'sample-marketing',
        ]);

        $response = $this->actingAs($this->admin)->get('/links');

        $response->assertStatus(200);
        $response->assertSee('Links Management');
        $response->assertSee('Sample Marketing Link');
        $response->assertSee('sample-marketing');
    }

    /**
     * Test admin can create a short link with an auto-generated random slug.
     */
    public function test_admin_can_create_link_with_auto_generated_slug(): void
    {
        $response = $this->actingAs($this->admin)->post('/links', [
            'title' => 'Google Search',
            'original_url' => 'https://www.google.com',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('links', [
            'user_id' => $this->admin->id,
            'title' => 'Google Search',
            'original_url' => 'https://www.google.com',
            'status' => 'active',
        ]);

        $link = Link::where('title', 'Google Search')->first();
        $this->assertNotNull($link);
        $this->assertNotEmpty($link->slug);
        $response->assertRedirect(route('links.show', $link));
    }

    /**
     * Test admin can create a link with a custom slug.
     */
    public function test_admin_can_create_link_with_custom_slug(): void
    {
        $response = $this->actingAs($this->admin)->post('/links', [
            'title' => 'Custom Campaign Link',
            'original_url' => 'https://example.com/promo',
            'slug' => 'promo-2026',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('links', [
            'slug' => 'promo-2026',
            'original_url' => 'https://example.com/promo',
        ]);

        $link = Link::where('slug', 'promo-2026')->first();
        $response->assertRedirect(route('links.show', $link));
    }

    /**
     * Test admin can create link with comma-separated tags.
     */
    public function test_admin_can_create_link_with_tags(): void
    {
        $this->actingAs($this->admin)->post('/links', [
            'title' => 'Tagged Link',
            'original_url' => 'https://example.com/tagged',
            'slug' => 'tagged-link',
            'status' => 'active',
            'tags' => 'Marketing, Promo, Social',
        ]);

        $link = Link::where('slug', 'tagged-link')->first();
        $this->assertNotNull($link);
        $this->assertCount(3, $link->tags);
        $this->assertTrue($link->tags->pluck('name')->contains('Marketing'));
        $this->assertTrue($link->tags->pluck('name')->contains('Promo'));
        $this->assertTrue($link->tags->pluck('name')->contains('Social'));
    }

    /**
     * Test admin can create a password-protected link.
     */
    public function test_admin_can_create_password_protected_link(): void
    {
        $this->actingAs($this->admin)->post('/links', [
            'title' => 'Secret Link',
            'original_url' => 'https://example.com/secret',
            'slug' => 'secret-vault',
            'status' => 'active',
            'password' => 'secretPassword123',
        ]);

        $link = Link::where('slug', 'secret-vault')->first();
        $this->assertNotNull($link);
        $this->assertTrue($link->isPasswordProtected());
        $this->assertTrue(Hash::check('secretPassword123', $link->password_hash));
    }

    /**
     * Test destination URL must be a valid HTTP or HTTPS URL.
     */
    public function test_destination_url_must_be_valid_http_or_https(): void
    {
        $invalidUrls = [
            'javascript:alert(1)',
            'data:text/html;base64,PHNjcmlwdD4=',
            'file:///etc/passwd',
            'ftp://ftp.example.com',
            'not-a-valid-url',
            'http:///missing-host',
        ];

        foreach ($invalidUrls as $url) {
            $response = $this->actingAs($this->admin)->post('/links', [
                'title' => 'Malicious Link',
                'original_url' => $url,
                'status' => 'active',
            ]);

            $response->assertSessionHasErrors('original_url');
        }

        $this->assertDatabaseCount('links', 0);
    }

    /**
     * Test duplicate slugs are rejected.
     */
    public function test_duplicate_slug_is_rejected(): void
    {
        Link::factory()->create(['slug' => 'taken-slug']);

        $response = $this->actingAs($this->admin)->post('/links', [
            'title' => 'Second Link',
            'original_url' => 'https://example.com',
            'slug' => 'taken-slug',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    /**
     * Test reserved system keywords cannot be used as slugs.
     */
    public function test_reserved_slugs_are_rejected(): void
    {
        $reserved = ['login', 'logout', 'dashboard', 'links', 'analytics', 'reports', 'settings', 'health'];

        foreach ($reserved as $slug) {
            $response = $this->actingAs($this->admin)->post('/links', [
                'title' => 'Reserved Slug Test',
                'original_url' => 'https://example.com',
                'slug' => $slug,
                'status' => 'active',
            ]);

            $response->assertSessionHasErrors('slug');
        }
    }

    /**
     * Test slug character validation (only alphanumeric, hyphen, underscore allowed).
     */
    public function test_invalid_slug_characters_are_rejected(): void
    {
        $invalidSlugs = [
            'has spaces',
            'has@symbol',
            'has/slash',
            'has?query',
            'has#hash',
        ];

        foreach ($invalidSlugs as $slug) {
            $response = $this->actingAs($this->admin)->post('/links', [
                'title' => 'Invalid Characters Test',
                'original_url' => 'https://example.com',
                'slug' => $slug,
                'status' => 'active',
            ]);

            $response->assertSessionHasErrors('slug');
        }
    }

    /**
     * Test admin can view link details.
     */
    public function test_admin_can_view_link_details(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => 'Link Details Test',
            'slug' => 'details-test',
            'original_url' => 'https://example.com/destination',
        ]);

        $response = $this->actingAs($this->admin)->get("/links/{$link->id}");

        $response->assertStatus(200);
        $response->assertSee('Link Details Test');
        $response->assertSee('details-test');
        $response->assertSee('https://example.com/destination');
    }

    /**
     * Test admin can update an existing link.
     */
    public function test_admin_can_update_link(): void
    {
        $link = Link::factory()->create([
            'user_id' => $this->admin->id,
            'title' => 'Original Title',
            'slug' => 'original-slug',
            'original_url' => 'https://example.com/original',
        ]);

        $response = $this->actingAs($this->admin)->put("/links/{$link->id}", [
            'title' => 'Updated Title',
            'slug' => 'updated-slug',
            'original_url' => 'https://example.com/updated',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('links.show', $link));

        $link->refresh();
        $this->assertSame('Updated Title', $link->title);
        $this->assertSame('updated-slug', $link->slug);
        $this->assertSame('https://example.com/updated', $link->original_url);
    }

    /**
     * Test admin can remove password protection from an existing link.
     */
    public function test_admin_can_remove_password_protection(): void
    {
        $link = Link::factory()->passwordProtected('existingPass')->create([
            'user_id' => $this->admin->id,
        ]);

        $this->assertTrue($link->isPasswordProtected());

        $this->actingAs($this->admin)->put("/links/{$link->id}", [
            'title' => $link->title,
            'original_url' => $link->original_url,
            'slug' => $link->slug,
            'status' => 'active',
            'remove_password' => '1',
        ]);

        $link->refresh();
        $this->assertFalse($link->isPasswordProtected());
        $this->assertNull($link->password_hash);
    }

    /**
     * Test admin can delete (soft delete) a link.
     */
    public function test_admin_can_delete_link(): void
    {
        $link = Link::factory()->create(['user_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->delete("/links/{$link->id}");

        $response->assertRedirect(route('links.index'));
        $this->assertSoftDeleted('links', ['id' => $link->id]);
    }

    /**
     * Test links search by title, slug, and destination URL.
     */
    public function test_links_search(): void
    {
        Link::factory()->create(['title' => 'Alpha Campaign', 'slug' => 'alpha']);
        Link::factory()->create(['title' => 'Beta Campaign', 'slug' => 'beta']);

        $response = $this->actingAs($this->admin)->get('/links?search=Alpha');
        $response->assertSee('Alpha Campaign');
        $response->assertDontSee('Beta Campaign');
    }

    /**
     * Test links filter by status.
     */
    public function test_links_filter_by_status(): void
    {
        Link::factory()->create(['title' => 'Active Item', 'status' => 'active']);
        Link::factory()->inactive()->create(['title' => 'Inactive Item']);

        $responseActive = $this->actingAs($this->admin)->get('/links?status=active');
        $responseActive->assertSee('Active Item');
        $responseActive->assertDontSee('Inactive Item');

        $responseInactive = $this->actingAs($this->admin)->get('/links?status=inactive');
        $responseInactive->assertSee('Inactive Item');
        $responseInactive->assertDontSee('Active Item');
    }
}
