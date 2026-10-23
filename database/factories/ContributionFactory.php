<?php

namespace Database\Factories;

use App\Enums\ContributionKind;
use App\Models\Contribution;
use App\Models\JiraIssue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contribution>
 */
class ContributionFactory extends Factory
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
            'jira_issue_id' => JiraIssue::factory(),
            'kind' => fake()->randomElement(ContributionKind::cases()),
            'description' => fake()->sentence(6),
            'occurred_at' => now(),
        ];
    }
}
