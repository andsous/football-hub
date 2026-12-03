<?php

use App\Enums\MatchStatus;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\ResourceSync;
use App\Models\Team;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('it persists championships teams and matches with relationships', function () {
    $championship = Championship::factory()->create([
        'external_id' => 2021,
        'code' => 'PL',
    ]);
    $home = Team::factory()->create(['external_id' => 64, 'name' => 'Liverpool FC']);
    $away = Team::factory()->create(['external_id' => 57, 'name' => 'Arsenal FC']);

    $match = FootballMatch::factory()->create([
        'external_id' => 560631,
        'championship_id' => $championship->id,
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'status' => MatchStatus::Finished->value,
        'home_score' => 0,
        'away_score' => 1,
    ]);

    expect($match->championship->is($championship))->toBeTrue()
        ->and($match->homeTeam->is($home))->toBeTrue()
        ->and($match->awayTeam->is($away))->toBeTrue()
        ->and($championship->matches)->toHaveCount(1)
        ->and($home->homeMatches)->toHaveCount(1)
        ->and($away->awayMatches)->toHaveCount(1);
});

test('it rejects duplicate external identifiers', function () {
    Championship::factory()->create(['external_id' => 2021]);

    Championship::factory()->create(['external_id' => 2021]);
})->throws(UniqueConstraintViolationException::class);

test('upsert updates existing match by external id without duplicating', function () {
    $championship = Championship::factory()->create();
    $home = Team::factory()->create();
    $away = Team::factory()->create();

    $payload = [
        'external_id' => 560662,
        'championship_id' => $championship->id,
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'scheduled_at' => '2026-12-03 20:00:00',
        'status' => MatchStatus::Timed->value,
        'venue' => null,
        'home_score' => null,
        'away_score' => null,
        'synced_at' => '2026-12-03 01:00:00',
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ];

    FootballMatch::query()->upsert([$payload], ['external_id'], [
        'scheduled_at',
        'status',
        'venue',
        'home_score',
        'away_score',
        'synced_at',
        'updated_at',
    ]);

    $payload['scheduled_at'] = '2026-12-03 21:00:00';
    $payload['status'] = MatchStatus::Finished->value;
    $payload['home_score'] = 2;
    $payload['away_score'] = 1;
    $payload['venue'] = 'Tottenham Hotspur Stadium';

    FootballMatch::query()->upsert([$payload], ['external_id'], [
        'scheduled_at',
        'status',
        'venue',
        'home_score',
        'away_score',
        'synced_at',
        'updated_at',
    ]);

    expect(FootballMatch::query()->count())->toBe(1);

    $match = FootballMatch::query()->where('external_id', 560662)->first();

    expect($match)->not->toBeNull()
        ->and($match->status)->toBe(MatchStatus::Finished->value)
        ->and($match->home_score)->toBe(2)
        ->and($match->away_score)->toBe(1)
        ->and($match->venue)->toBe('Tottenham Hotspur Stadium')
        ->and($match->scheduled_at->format('Y-m-d H:i:s'))->toBe('2026-12-03 21:00:00');
});

test('it preserves zero scores and null scores independently', function () {
    $draw = FootballMatch::factory()->create([
        'status' => MatchStatus::Finished->value,
        'home_score' => 0,
        'away_score' => 0,
    ]);
    $upcoming = FootballMatch::factory()->create([
        'status' => MatchStatus::Timed->value,
        'home_score' => null,
        'away_score' => null,
    ]);

    $draw->refresh();
    $upcoming->refresh();

    expect($draw->home_score)->toBe(0)
        ->and($draw->away_score)->toBe(0)
        ->and($upcoming->home_score)->toBeNull()
        ->and($upcoming->away_score)->toBeNull();
});

test('it allows a null venue', function () {
    $match = FootballMatch::factory()->create(['venue' => null]);

    expect($match->fresh()->venue)->toBeNull();
});

test('it stores scheduled_at in utc', function () {
    $scheduledAt = Carbon::parse('2026-12-03 20:00:00', 'UTC');

    $match = FootballMatch::factory()->create(['scheduled_at' => $scheduledAt]);
    $fresh = $match->fresh();

    expect(config('app.timezone'))->toBe('UTC')
        ->and($fresh->scheduled_at->equalTo($scheduledAt))->toBeTrue()
        ->and($fresh->scheduled_at->timezone->getName())->toBe('UTC');

    $raw = DB::table('matches')->where('id', $match->id)->value('scheduled_at');
    expect((string) $raw)->toStartWith('2026-12-03 20:00:00');
});

test('it records a successful empty synchronization', function () {
    expect(ResourceSync::query()->where('resource_key', 'championship:2013:matches')->exists())->toBeFalse();

    $sync = ResourceSync::markSuccessful('championship:2013:matches', 0);

    expect($sync->records_count)->toBe(0)
        ->and($sync->last_synced_at)->not->toBeNull()
        ->and(ResourceSync::query()->count())->toBe(1);

    ResourceSync::markSuccessful('championship:2013:matches', 0);

    expect(ResourceSync::query()->count())->toBe(1);
});
