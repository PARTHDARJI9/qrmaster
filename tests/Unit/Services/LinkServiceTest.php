<?php

namespace Tests\Unit\Services;

use App\Models\Link;
use App\Models\User;
use App\Services\LinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LinkService $linkService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->linkService = new LinkService();
    }

    /**
     * Test generate unique slug produces expected length and valid characters.
     */
    public function test_generate_unique_slug_creates_valid_slug(): void
    {
        $slug = $this->linkService->generateUniqueSlug(6);

        $this->assertIsString($slug);
        $this->assertSame(6, strlen($slug));
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_\-]+$/', $slug);
        $this->assertTrue($this->linkService->isSlugAvailable($slug));
    }

    /**
     * Test reserved slugs are detected as unavailable.
     */
    public function test_is_slug_available_rejects_reserved_slugs(): void
    {
        $this->assertFalse($this->linkService->isSlugAvailable('login'));
        $this->assertFalse($this->linkService->isSlugAvailable('dashboard'));
        $this->assertFalse($this->linkService->isSlugAvailable('HEALTH'));
    }

    /**
     * Test existing slugs in database are detected as unavailable.
     */
    public function test_is_slug_available_rejects_existing_slugs(): void
    {
        $user = User::factory()->create();
        Link::factory()->create(['user_id' => $user->id, 'slug' => 'taken-slug']);

        $this->assertFalse($this->linkService->isSlugAvailable('taken-slug'));
        $this->assertTrue($this->linkService->isSlugAvailable('available-slug'));
    }

    /**
     * Test tag synchronization properly formats and saves tags.
     */
    public function test_sync_tags_processes_comma_separated_strings(): void
    {
        $user = User::factory()->create();
        $link = Link::factory()->create(['user_id' => $user->id]);

        $this->linkService->syncTags($link, 'Design, UX, Frontend');

        $link->refresh();
        $this->assertCount(3, $link->tags);
        $this->assertTrue($link->tags->pluck('name')->contains('Design'));
        $this->assertTrue($link->tags->pluck('name')->contains('UX'));
        $this->assertTrue($link->tags->pluck('name')->contains('Frontend'));
    }
}
