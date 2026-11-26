<?php

namespace Tests\Feature\Database;

use App\Models\Click;
use App\Models\Link;
use App\Models\LinkTag;
use App\Models\QRCode;
use App\Models\Setting;
use App\Models\User;
use App\Models\UtmParameter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user has many links relationship.
     */
    public function test_user_has_many_links_relationship(): void
    {
        $user = User::factory()->create();
        $links = Link::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(3, $user->links);
        $this->assertTrue($user->links->first()->is($links->first()));
        $this->assertTrue($links->first()->user->is($user));
    }

    /**
     * Test link belongs to user and has many clicks.
     */
    public function test_link_belongs_to_user_and_has_many_clicks(): void
    {
        $link = Link::factory()->create();
        $clicks = Click::factory()->count(4)->create(['link_id' => $link->id]);

        $this->assertCount(4, $link->clicks);
        $this->assertTrue($link->clicks->first()->link->is($link));
    }

    /**
     * Test link and tags many-to-many relationship with pivot.
     */
    public function test_link_and_tags_many_to_many_relationship(): void
    {
        $link = Link::factory()->create();
        $tag1 = LinkTag::factory()->create(['name' => 'Marketing', 'color' => '#1e40af']);
        $tag2 = LinkTag::factory()->create(['name' => 'Campaign', 'color' => '#10b981']);

        $link->tags()->attach([$tag1->id, $tag2->id]);

        $this->assertCount(2, $link->tags);
        $this->assertTrue($link->tags->contains($tag1));
        $this->assertTrue($link->tags->contains($tag2));
        $this->assertTrue($tag1->links->contains($link));

        // Duplicate attachment on unique(link_id, tag_id) must trigger QueryException
        $this->expectException(QueryException::class);
        $link->tags()->attach($tag1->id);
    }

    /**
     * Test link has many QR codes relationship.
     */
    public function test_link_has_many_qr_codes(): void
    {
        $link = Link::factory()->create();
        $qrCode = QRCode::factory()->create(['link_id' => $link->id]);

        $this->assertCount(1, $link->qrCodes);
        $this->assertTrue($link->qrCodes->first()->is($qrCode));
        $this->assertTrue($qrCode->link->is($link));
    }

    /**
     * Test click has one UTM parameter relationship.
     */
    public function test_click_has_one_utm_parameter(): void
    {
        $click = Click::factory()->create();
        $utm = UtmParameter::factory()->create([
            'click_id' => $click->id,
            'utm_source' => 'twitter',
            'utm_campaign' => 'spring_promo',
        ]);

        $this->assertNotNull($click->utmParameter);
        $this->assertSame('twitter', $click->utmParameter->utm_source);
        $this->assertSame('spring_promo', $click->utmParameter->utm_campaign);
        $this->assertTrue($utm->click->is($click));

        // Duplicate UTM parameter for the same click must violate unique constraint
        $this->expectException(QueryException::class);
        UtmParameter::factory()->create(['click_id' => $click->id]);
    }

    /**
     * Test link slug is enforced as unique.
     */
    public function test_link_slug_is_unique(): void
    {
        Link::factory()->create(['slug' => 'unique-target-slug']);

        $this->expectException(QueryException::class);
        Link::factory()->create(['slug' => 'unique-target-slug']);
    }

    /**
     * Test link active scope and helper methods.
     */
    public function test_link_active_scope_and_helpers(): void
    {
        $activeLink = Link::factory()->create([
            'status' => 'active',
            'expires_at' => null,
            'password_hash' => null,
        ]);

        $inactiveLink = Link::factory()->inactive()->create();

        $expiredLink = Link::factory()->create([
            'status' => 'active',
            'expires_at' => now()->subDay(),
        ]);

        $futureLink = Link::factory()->create([
            'status' => 'active',
            'expires_at' => now()->addDays(5),
            'password_hash' => bcrypt('password123'),
        ]);

        $activeLinks = Link::active()->get();

        $this->assertTrue($activeLinks->contains($activeLink));
        $this->assertTrue($activeLinks->contains($futureLink));
        $this->assertFalse($activeLinks->contains($inactiveLink));
        $this->assertFalse($activeLinks->contains($expiredLink));

        $this->assertTrue($activeLink->isActive());
        $this->assertFalse($activeLink->isExpired());
        $this->assertFalse($activeLink->isPasswordProtected());

        $this->assertTrue($expiredLink->isExpired());
        $this->assertFalse($expiredLink->isActive());

        $this->assertTrue($futureLink->isPasswordProtected());
        $this->assertTrue($futureLink->isActive());
    }

    /**
     * Test click human and bot scopes.
     */
    public function test_click_human_and_bot_scopes(): void
    {
        Click::factory()->count(3)->create(['is_bot' => false]);
        Click::factory()->count(2)->bot()->create();

        $this->assertSame(3, Click::human()->count());
        $this->assertSame(2, Click::bot()->count());
    }

    /**
     * Test settings get and set helpers.
     */
    public function test_settings_get_and_set_helper(): void
    {
        $this->assertNull(Setting::get('non_existent_key'));
        $this->assertSame('default_val', Setting::get('non_existent_key', 'default_val'));

        Setting::set('app_timezone', 'UTC');
        $this->assertSame('UTC', Setting::get('app_timezone'));

        Setting::set('app_timezone', 'America/New_York');
        $this->assertSame('America/New_York', Setting::get('app_timezone'));
        $this->assertSame(1, Setting::where('key', 'app_timezone')->count());
    }
}
