<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\User;
use App\Modules\Pets\Enums\PetSex;
use App\Modules\Pets\Enums\PetSpecies;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->firstName(),
            'species' => fake()->randomElement(PetSpecies::cases())->value,
            'breed' => fake()->optional()->word(),
            'birth_date' => fake()->optional()->dateTimeBetween('-15 years', 'now')->format('Y-m-d'),
            'sex' => fake()->optional()->randomElement(PetSex::cases())?->value,
            'weight' => fake()->optional()->randomFloat(2, 0.1, 100),
            'photo_path' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
