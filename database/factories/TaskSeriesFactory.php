<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\TaskSeries;
use App\Modules\Tasks\Enums\TaskFrequency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskSeries>
 */
class TaskSeriesFactory extends Factory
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
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'frequency' => fake()->randomElement(TaskFrequency::cases())->value,
            'start_date' => now()->toDateString(),
            'start_time' => null,
            'ended_at' => null,
        ];
    }
}
