<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'user_id' => fn (array $attributes): int => (int) Pet::query()
                ->whereKey($attributes['pet_id'])
                ->value('user_id'),
            'task_series_id' => null,
            'occurrence_number' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'scheduled_date' => now()->addDay()->toDateString(),
            'scheduled_time' => null,
            'status' => 'pending',
            'completed_at' => null,
            'cancelled_at' => null,
        ];
    }
}
