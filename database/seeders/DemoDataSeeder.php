<?php

namespace Database\Seeders;

use App\Models\Click;
use App\Models\Link;
use App\Models\LinkTag;
use App\Models\QRCode as QRCodeModel;
use App\Models\User;
use App\Models\UtmParameter;
use App\Services\QRCodeService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds with rich sample links, UTM parameters, and clicks.
     */
    public function run(): void
    {
        $admin = User::first() ?? User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
        ]);

        // 1. Tags
        $tagMarketing = LinkTag::firstOrCreate(['name' => 'Marketing'], ['color' => '#2563eb']);
        $tagSocial = LinkTag::firstOrCreate(['name' => 'Social'], ['color' => '#10b981']);
        $tagDev = LinkTag::firstOrCreate(['name' => 'Developer'], ['color' => '#8b5cf6']);
        $tagNewsletter = LinkTag::firstOrCreate(['name' => 'Newsletter'], ['color' => '#f59e0b']);

        // 2. Links
        $linksData = [
            [
                'title' => 'GitHub Repository & Source Code',
                'slug' => 'github',
                'original_url' => 'https://github.com/laravel/laravel',
                'description' => 'Direct link to primary open-source repo.',
                'tags' => [$tagDev->id, $tagSocial->id],
            ],
            [
                'title' => 'Product Hunt Launch Showcase',
                'slug' => 'launch-2026',
                'original_url' => 'https://www.producthunt.com/posts/linkscope',
                'description' => 'Official product hunt featured launch post.',
                'tags' => [$tagMarketing->id],
            ],
            [
                'title' => 'Winter Promo Announcement & Discounts',
                'slug' => 'winter-promo',
                'original_url' => 'https://example.com/promo/winter',
                'description' => 'Seasonal holiday discounts and promotional package.',
                'tags' => [$tagMarketing->id, $tagNewsletter->id],
            ],
            [
                'title' => 'Documentation & API Guides',
                'slug' => 'docs-api',
                'original_url' => 'https://laravel.com/docs/12.x',
                'description' => 'Official technical API reference and architectural guides.',
                'tags' => [$tagDev->id],
            ],
            [
                'title' => 'Community Discord Channel',
                'slug' => 'discord-chat',
                'original_url' => 'https://discord.gg/laravel',
                'description' => 'Private community invite link.',
                'tags' => [$tagSocial->id],
            ],
        ];

        $qrService = app(QRCodeService::class);
        $links = [];

        foreach ($linksData as $data) {
            $link = Link::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'user_id' => $admin->id,
                    'title' => $data['title'],
                    'original_url' => $data['original_url'],
                    'description' => $data['description'],
                    'status' => 'active',
                    'total_clicks' => 0,
                ]
            );

            $link->tags()->sync($data['tags']);
            $links[] = $link;

            // Generate QR code record
            try {
                $qrService->saveQrCodeRecord($link, 'svg', 300);
            } catch (\Throwable) {
                // Ignore if storage write is mocked
            }
        }

        // 3. Generate Realistic Click Events over the past 14 days
        $devices = [
            ['type' => 'desktop', 'browser' => 'Chrome', 'os' => 'Windows', 'weight' => 45],
            ['type' => 'desktop', 'browser' => 'Safari', 'os' => 'macOS', 'weight' => 20],
            ['type' => 'mobile', 'browser' => 'Safari', 'os' => 'iOS', 'weight' => 20],
            ['type' => 'mobile', 'browser' => 'Chrome', 'os' => 'Android', 'weight' => 10],
            ['type' => 'tablet', 'browser' => 'Safari', 'os' => 'iPadOS', 'weight' => 5],
        ];

        $countries = [
            ['code' => 'US', 'name' => 'United States', 'city' => 'New York', 'region' => 'New York'],
            ['code' => 'GB', 'name' => 'United Kingdom', 'city' => 'London', 'region' => 'England'],
            ['code' => 'DE', 'name' => 'Germany', 'city' => 'Berlin', 'region' => 'Berlin'],
            ['code' => 'IN', 'name' => 'India', 'city' => 'Bengaluru', 'region' => 'Karnataka'],
            ['code' => 'CA', 'name' => 'Canada', 'city' => 'Toronto', 'region' => 'Ontario'],
            ['code' => 'FR', 'name' => 'France', 'city' => 'Paris', 'region' => 'Île-de-France'],
            ['code' => 'JP', 'name' => 'Japan', 'city' => 'Tokyo', 'region' => 'Tokyo'],
        ];

        $referrers = [
            ['domain' => 'twitter.com', 'url' => 'https://twitter.com/t.co/promo'],
            ['domain' => 'linkedin.com', 'url' => 'https://www.linkedin.com/feed/'],
            ['domain' => 'github.com', 'url' => 'https://github.com/trending'],
            ['domain' => 'google.com', 'url' => 'https://www.google.com/search?q=url+shortener'],
            ['domain' => 'producthunt.com', 'url' => 'https://www.producthunt.com/'],
            ['domain' => null, 'url' => null], // Direct traffic
        ];

        $campaigns = [
            ['source' => 'twitter', 'medium' => 'social', 'campaign' => 'launch_announcement'],
            ['source' => 'newsletter', 'medium' => 'email', 'campaign' => 'weekly_digest_42'],
            ['source' => 'linkedin', 'medium' => 'social', 'campaign' => 'engineering_blog'],
            ['source' => 'google', 'medium' => 'cpc', 'campaign' => 'search_branded'],
        ];

        // Seed 180 total clicks spread across 14 days
        $totalCreated = 0;

        for ($day = 13; $day >= 0; $day--) {
            $date = Carbon::now()->subDays($day);
            $dailyCount = rand(8, 22);

            for ($i = 0; $i < $dailyCount; $i++) {
                $targetLink = $links[array_rand($links)];
                $isBot = (rand(1, 100) <= 10); // 10% bot traffic

                $dev = $devices[array_rand($devices)];
                $geo = $countries[array_rand($countries)];
                $ref = $referrers[array_rand($referrers)];

                $visitorHash = hash('sha256', 'visitor_' . rand(1, 45));
                $ipHash = hash('sha256', 'ip_' . rand(1, 40));

                $clickedAt = $date->copy()->setTime(rand(0, 23), rand(0, 59), rand(0, 59));

                $click = Click::create([
                    'link_id' => $targetLink->id,
                    'visitor_hash' => $isBot ? null : $visitorHash,
                    'ip_hash' => $ipHash,
                    'country_code' => $isBot ? null : $geo['code'],
                    'country_name' => $isBot ? null : $geo['name'],
                    'region' => $isBot ? null : $geo['region'],
                    'city' => $isBot ? null : $geo['city'],
                    'device_type' => $isBot ? 'other' : $dev['type'],
                    'browser' => $isBot ? 'Googlebot' : $dev['browser'],
                    'browser_version' => $isBot ? '2.1' : rand(118, 126) . '.0',
                    'operating_system' => $isBot ? 'Crawler' : $dev['os'],
                    'referrer_url' => $ref['url'],
                    'referrer_domain' => $ref['domain'],
                    'is_bot' => $isBot,
                    'clicked_at' => $clickedAt,
                ]);

                // 40% of clicks have UTM parameters
                if (! $isBot && rand(1, 100) <= 45) {
                    $cmp = $campaigns[array_rand($campaigns)];
                    UtmParameter::create([
                        'click_id' => $click->id,
                        'utm_source' => $cmp['source'],
                        'utm_medium' => $cmp['medium'],
                        'utm_campaign' => $cmp['campaign'],
                    ]);
                }

                $targetLink->increment('total_clicks');
                $totalCreated++;
            }
        }
    }
}
