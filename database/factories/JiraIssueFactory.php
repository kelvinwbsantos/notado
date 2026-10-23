<?php

namespace Database\Factories;

use App\Models\JiraIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JiraIssue>
 */
class JiraIssueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(100, 9999);

        return [
            'jira_id' => (string) (10000 + $number),
            'key' => 'PROD-'.$number,
            'summary' => fake()->sentence(5),
            'status' => 'Concluído',
            'resolved_at' => now(),
        ];
    }
}
