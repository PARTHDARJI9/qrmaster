<?php

namespace Database\Factories;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Click>
 */
class ClickFactory extends Factory
{
    protected $model = Click::class;

    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'visitor_hash' => hash('sha256', Str::random(32)),
            'ip_hash' => hash('sha256', Str::random(32)),
            'country_code' => fake()->countryCode(),
            'country_name' => fake()->country(),
            'region' => fake()->state(),
            'city' => fake()->city(),
            'device_type' => fake()->randomElement(['desktop', 'mobile', 'tablet']),
            'browser' => fake()->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
            'browser_version' => fake()->semver(),
            'operating_system' => fake()->randomElement(['Windows', 'macOS', 'Linux', 'iOS', 'Android']),
            'referrer_url' => fake()->optional()->url(),
            'referrer_domain' => fake()->optional()->domainName(),
            'is_bot' => false,
            'clicked_at' => now(),
        ];
    }

    public function bot(): static
    {
        return $this->state(fn () => [
            'is_bot' => true,
            'browser' => 'Googlebot',
            'device_type' => 'other',
        ]);
    }
}
