<?php

namespace Database\Factories;

use App\Enums\MatchStatus;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FootballMatch>
 */
class FootballMatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => fake()->unique()->numberBetween(500000, 599999),
            'championship_id' => Championship::factory(),
            'home_team_id' => Team::factory(),
            'away_team_id' => Team::factory(),
            'scheduled_at' => now('UTC')->addDay(),
            'status' => MatchStatus::Timed->value,
            'venue' => null,
            'home_score' => null,
            'away_score' => null,
            'synced_at' => now('UTC'),
        ];
    }
}
