<?php

namespace Database\Factories;

use App\Models\Link;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Link>
 */
class LinkFactory extends Factory
{
    protected $model = Link::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'original_url' => fake()->url(),
            'slug' => Str::lower(fake()->unique()->bothify('link-????-####')),
            'description' => fake()->optional()->paragraph(),
            'status' => 'active',
            'expires_at' => null,
            'password_hash' => null,
            'total_clicks' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'status' => 'inactive',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function passwordProtected(string $password = 'secret123'): static
    {
        return $this->state(fn () => [
            'password_hash' => bcrypt($password),
        ]);
    }
}
