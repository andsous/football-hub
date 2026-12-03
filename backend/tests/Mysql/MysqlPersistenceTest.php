<?php

use App\Enums\MatchStatus;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('domain tables exist with unique external identifiers on mysql', function () {
    expect(config('database.default'))->toBe('mysql_testing')
        ->and(config('database.connections.mysql_testing.database'))->toBe('football_hub_testing');

    expect(Schema::hasTable('championships'))->toBeTrue()
        ->and(Schema::hasTable('teams'))->toBeTrue()
        ->and(Schema::hasTable('matches'))->toBeTrue()
        ->and(Schema::hasTable('resource_syncs'))->toBeTrue();

    $indexes = collect(DB::select('SHOW INDEX FROM teams'))
        ->pluck('Key_name')
        ->all();

    expect($indexes)->toContain('teams_external_id_unique');
});

test('teams table uses accent insensitive collation', function () {
    $row = DB::selectOne('
        SELECT TABLE_COLLATION
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ', ['teams']);

    expect($row->TABLE_COLLATION)->toBe('utf8mb4_0900_ai_ci');
});

test('mysql search is case and accent insensitive', function () {
    Team::query()->create([
        'external_id' => 1767,
        'name' => 'Grêmio FBPA',
        'short_name' => 'Grêmio',
        'crest_url' => null,
    ]);
    Team::query()->create([
        'external_id' => 275,
        'name' => 'SE Palmeiras',
        'short_name' => 'Palmeiras',
        'crest_url' => null,
    ]);
    Team::query()->create([
        'external_id' => 66,
        'name' => 'Manchester United FC',
        'short_name' => 'Man United',
        'crest_url' => null,
    ]);
    Team::query()->create([
        'external_id' => 67,
        'name' => 'Newcastle United FC',
        'short_name' => 'Newcastle',
        'crest_url' => null,
    ]);
    Team::query()->create([
        'external_id' => 341,
        'name' => 'Leeds United FC',
        'short_name' => 'Leeds United',
        'crest_url' => null,
    ]);

    expect(Team::query()->where('name', 'like', '%gremio%')->count())->toBe(1)
        ->and(Team::query()->where('name', 'like', '%PALMEIRAS%')->count())->toBe(1)
        ->and(Team::query()->where('name', 'like', '%Manchester%')->count())->toBe(1)
        ->and(Team::query()->where('name', 'like', '%United%')->count())->toBe(3);
});

test('mysql unique constraint and upsert behave as expected', function () {
    $championship = Championship::factory()->create(['external_id' => 2021]);
    $home = Team::factory()->create(['external_id' => 64]);
    $away = Team::factory()->create(['external_id' => 57]);

    $row = [
        'external_id' => 560631,
        'championship_id' => $championship->id,
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'scheduled_at' => '2026-11-01 16:30:00',
        'status' => MatchStatus::Timed->value,
        'venue' => null,
        'home_score' => null,
        'away_score' => null,
        'synced_at' => '2026-12-03 01:00:00',
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ];

    FootballMatch::query()->upsert([$row], ['external_id'], ['status', 'home_score', 'away_score', 'updated_at']);

    $row['status'] = MatchStatus::Finished->value;
    $row['home_score'] = 0;
    $row['away_score'] = 1;

    FootballMatch::query()->upsert([$row], ['external_id'], ['status', 'home_score', 'away_score', 'updated_at']);

    expect(FootballMatch::query()->count())->toBe(1)
        ->and(FootballMatch::query()->first()->home_score)->toBe(0)
        ->and(FootballMatch::query()->first()->away_score)->toBe(1);

    expect(fn () => Championship::factory()->create(['external_id' => 2021]))
        ->toThrow(UniqueConstraintViolationException::class);
});
