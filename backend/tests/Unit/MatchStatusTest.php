<?php

use App\Enums\MatchStatus;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('only finished is a final result', function () {
    expect(MatchStatus::Finished->isFinalResult())->toBeTrue();

    foreach (MatchStatus::cases() as $status) {
        if ($status === MatchStatus::Finished) {
            continue;
        }

        expect($status->isFinalResult())->toBeFalse();
    }
});

test('timed and scheduled are upcoming candidates', function () {
    expect(MatchStatus::Timed->isUpcomingCandidate())->toBeTrue();
    expect(MatchStatus::Scheduled->isUpcomingCandidate())->toBeTrue();
    expect(MatchStatus::InPlay->isUpcomingCandidate())->toBeFalse();
    expect(MatchStatus::Awarded->isUpcomingCandidate())->toBeFalse();
});

test('unknown status is not classified as result or upcoming', function () {
    $home = Team::factory()->create();
    $away = Team::factory()->create();

    $match = FootballMatch::factory()->create([
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'status' => 'UNEXPECTED_STATUS',
        'scheduled_at' => Carbon::parse('2027-01-01 15:00:00', 'UTC'),
    ]);

    expect($match->matchStatus())->toBeNull()
        ->and($match->isFinalResult())->toBeFalse()
        ->and($match->isUpcoming(Carbon::parse('2026-12-03 00:00:00', 'UTC')))->toBeFalse();
});

test('timed match is upcoming only when scheduled in the future', function () {
    $now = Carbon::parse('2026-12-03 12:00:00', 'UTC');
    $home = Team::factory()->create();
    $away = Team::factory()->create();

    $future = FootballMatch::factory()->create([
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'status' => MatchStatus::Timed->value,
        'scheduled_at' => Carbon::parse('2026-12-03 20:00:00', 'UTC'),
    ]);

    $past = FootballMatch::factory()->create([
        'home_team_id' => $home->id,
        'away_team_id' => $away->id,
        'status' => MatchStatus::Timed->value,
        'scheduled_at' => Carbon::parse('2026-12-03 10:00:00', 'UTC'),
    ]);

    expect($future->isUpcoming($now))->toBeTrue()
        ->and($past->isUpcoming($now))->toBeFalse();
});

test('in play is not a final result', function () {
    $match = FootballMatch::factory()->create([
        'status' => MatchStatus::InPlay->value,
        'home_score' => 1,
        'away_score' => 0,
    ]);

    expect($match->isFinalResult())->toBeFalse();
});
