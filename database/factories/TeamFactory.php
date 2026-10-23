<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Produto', 'Operações', 'Experiência', 'Plataforma', 'Dados', 'Vendas']),
            'jira_project_key' => strtoupper(fake()->unique()->lexify('???')),
        ];
    }
}
