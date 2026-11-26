<?php

namespace Database\Factories;

use App\Models\Click;
use App\Models\UtmParameter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UtmParameter>
 */
class UtmParameterFactory extends Factory
{
    protected $model = UtmParameter::class;

    public function definition(): array
    {
        return [
            'click_id' => Click::factory(),
            'utm_source' => fake()->randomElement(['google', 'twitter', 'linkedin', 'newsletter']),
            'utm_medium' => fake()->randomElement(['cpc', 'social', 'email', 'referral']),
            'utm_campaign' => fake()->randomElement(['launch_2026', 'black_friday', 'summer_sale']),
            'utm_term' => fake()->optional()->word(),
            'utm_content' => fake()->optional()->word(),
        ];
    }
}
