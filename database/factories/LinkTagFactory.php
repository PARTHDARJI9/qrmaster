<?php

namespace Database\Factories;

use App\Models\LinkTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LinkTag>
 */
class LinkTagFactory extends Factory
{
    protected $model = LinkTag::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'color' => fake()->hexColor(),
        ];
    }
}
