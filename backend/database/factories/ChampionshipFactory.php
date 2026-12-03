<?php

namespace Database\Factories;

use App\Models\Championship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Championship>
 */
class ChampionshipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => fake()->unique()->numberBetween(2000, 2999),
            'name' => 'Premier League',
            'code' => 'PL',
            'emblem_url' => 'https://crests.football-data.org/PL.png',
            'country' => 'England',
        ];
    }
}
