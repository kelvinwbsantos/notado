<?php

namespace Database\Factories;

use App\Enums\Visibility;
use App\Models\Recognition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recognition>
 */
class RecognitionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'recipient_id' => User::factory(),
            'message' => fake()->paragraph(),
            'visibility' => Visibility::Team,
        ];
    }

    public function visibility(Visibility $visibility): static
    {
        return $this->state(fn (array $attributes) => ['visibility' => $visibility]);
    }
}
