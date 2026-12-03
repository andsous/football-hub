<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => fake()->unique()->numberBetween(1, 99999),
            'name' => fake()->unique()->company().' FC',
            'short_name' => fake()->unique()->word(),
            'crest_url' => null,
        ];
    }
}
