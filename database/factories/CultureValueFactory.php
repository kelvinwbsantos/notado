<?php

namespace Database\Factories;

use App\Models\CultureValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CultureValue>
 */
class CultureValueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'position' => fake()->numberBetween(0, 10),
        ];
    }
}
