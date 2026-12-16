<?php

namespace Database\Factories;

use App\Enums\ActivityPriority;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->unique()->words(4, true)),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement(Activity::CATEGORIES),
            'priority' => ActivityPriority::Normal,
            'is_active' => true,
            'created_by' => User::factory(),
            'created_at' => now()->subMonth(),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
