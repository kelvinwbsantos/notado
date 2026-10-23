<?php

namespace Database\Factories;

use App\Enums\ContributionKind;
use App\Enums\TriggerRule;
use App\Models\RecognitionTrigger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecognitionTrigger>
 */
class RecognitionTriggerFactory extends Factory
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
            'kind' => fake()->randomElement(ContributionKind::cases()),
            'rule' => TriggerRule::UnrecognizedContribution,
            'title' => fake()->sentence(5),
            'summary' => fake()->sentence(12),
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => ['resolved_at' => now()]);
    }
}
