<?php

use App\Exceptions\FootballApiHttpException;
use App\Exceptions\FootballApiInvalidResponseException;
use App\Integrations\Football\FootballApiQuota;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\ResourceSync;
use App\Models\Team;
use App\Services\Football\FootballSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Fixtures\FootballApiFixtures;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Cache::flush();
    RateLimiter::clear(FootballApiQuota::ATTEMPTS_KEY);
    config([
        'football.token' => 'test-token',
        'football.base_url' => 'https://api.football-data.org/v4',
        'football.supported_competitions' => ['PL', 'BSA'],
        'football.past_days' => 30,
        'football.future_days' => 30,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
});

function fakeFootballCatalog(): void
{
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response(FootballApiFixtures::bsaTeams(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response(FootballApiFixtures::plMatches(), 200),
        'https://api.football-data.org/v4/teams/57/matches*' => Http::response(FootballApiFixtures::teamMatches(), 200),
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);
}

test('it persists only configured championships from the provider catalog', function () {
    fakeFootballCatalog();

    $count = app(FootballSyncService::class)->syncChampionships();

    expect($count)->toBe(2)
        ->and(Championship::query()->pluck('code')->sort()->values()->all())->toBe(['BSA', 'PL'])
        ->and(Championship::query()->where('code', 'CL')->exists())->toBeFalse();

    $sync = ResourceSync::query()->where('resource_key', 'championships')->first();
    expect($sync)->not->toBeNull()
        ->and($sync->records_count)->toBe(2)
        ->and($sync->last_synced_at->equalTo(now('UTC')))->toBeTrue();
});

test('it upserts teams from supported competition catalogs without per-team http calls', function () {
    fakeFootballCatalog();

    app(FootballSyncService::class)->syncSupportedTeamCatalogs();

    expect(Team::query()->count())->toBe(3)
        ->and(Team::query()->where('external_id', 57)->value('name'))->toBe('Arsenal FC')
        ->and(ResourceSync::query()->where('resource_key', 'championship:PL:teams')->value('records_count'))->toBe(2)
        ->and(ResourceSync::query()->where('resource_key', 'championship:BSA:teams')->value('records_count'))->toBe(1);

    Http::assertSentCount(3);
});

test('it persists championship matches with utc times and score semantics', function () {
    fakeFootballCatalog();
    app(FootballSyncService::class)->syncChampionships();
    app(FootballSyncService::class)->syncCompetitionMatches('PL');

    $finished = FootballMatch::query()->where('external_id', 560631)->first();
    $timed = FootballMatch::query()->where('external_id', 560662)->first();
    $draw = FootballMatch::query()->where('external_id', 560700)->first();

    expect(FootballMatch::query()->count())->toBe(3)
        ->and($finished->home_score)->toBe(0)
        ->and($finished->away_score)->toBe(1)
        ->and($finished->status)->toBe('FINISHED')
        ->and($finished->scheduled_at->timezone->getName())->toBe('UTC')
        ->and($finished->scheduled_at->toDateTimeString())->toBe('2026-11-08 20:00:00')
        ->and($timed->home_score)->toBeNull()
        ->and($timed->away_score)->toBeNull()
        ->and($draw->home_score)->toBe(0)
        ->and($draw->away_score)->toBe(0)
        ->and($finished->venue)->toBeNull();
});

test('it updates existing matches without duplicating and preserves a stored venue when the list omits it', function () {
    $updated = FootballApiFixtures::plMatches();
    $updated['matches'][1]['utcDate'] = '2026-12-03T21:00:00Z';
    $updated['matches'][1]['status'] = 'FINISHED';
    $updated['matches'][1]['score']['fullTime'] = ['home' => 2, 'away' => 1];

    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::plMatches(), 200)
            ->push($updated, 200),
    ]);

    app(FootballSyncService::class)->syncChampionships();
    app(FootballSyncService::class)->syncCompetitionMatches('PL');

    $match = FootballMatch::query()->where('external_id', 560662)->first();
    $match->update(['venue' => 'Emirates Stadium']);

    app(FootballSyncService::class)->syncCompetitionMatches('PL');

    expect(FootballMatch::query()->count())->toBe(3);

    $match->refresh();
    expect($match->status)->toBe('FINISHED')
        ->and($match->home_score)->toBe(2)
        ->and($match->away_score)->toBe(1)
        ->and($match->scheduled_at->toDateTimeString())->toBe('2026-12-03 21:00:00')
        ->and($match->venue)->toBe('Emirates Stadium');
});

test('it does not create unsupported championships from team match lists', function () {
    fakeFootballCatalog();
    app(FootballSyncService::class)->syncChampionships();
    app(FootballSyncService::class)->syncTeamMatches(57);

    expect(FootballMatch::query()->where('external_id', 560631)->exists())->toBeTrue()
        ->and(FootballMatch::query()->where('external_id', 539001)->exists())->toBeFalse()
        ->and(Championship::query()->where('code', 'CL')->exists())->toBeFalse()
        ->and(ResourceSync::query()->where('resource_key', 'team:57:matches')->value('records_count'))->toBe(1);
});

test('it records metadata for a valid empty match window and does not delete older matches', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::plMatches(), 200)
            ->push(FootballApiFixtures::emptyMatches(), 200),
    ]);

    app(FootballSyncService::class)->syncChampionships();
    app(FootballSyncService::class)->syncCompetitionMatches('PL');

    expect(FootballMatch::query()->count())->toBe(3);

    $count = app(FootballSyncService::class)->syncCompetitionMatches('PL');

    expect($count)->toBe(0)
        ->and(FootballMatch::query()->count())->toBe(3)
        ->and(ResourceSync::query()->where('resource_key', 'championship:PL:matches')->value('records_count'))->toBe(0);
});

test('it does not update sync metadata when the provider fails after a successful run', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::sequence()
            ->push(FootballApiFixtures::competitions(), 200)
            ->push('{"message":"error"}', 500),
    ]);

    app(FootballSyncService::class)->syncChampionships();

    $first = ResourceSync::query()->where('resource_key', 'championships')->first();
    $firstSyncedAt = $first->last_synced_at->copy();

    Carbon::setTestNow(Carbon::parse('2026-12-03 16:00:00', 'UTC'));

    expect(fn () => app(FootballSyncService::class)->syncChampionships())
        ->toThrow(FootballApiHttpException::class);

    $first->refresh();
    expect($first->last_synced_at->equalTo($firstSyncedAt))->toBeTrue()
        ->and($first->records_count)->toBe(2)
        ->and(Championship::query()->count())->toBe(2);
});

test('it leaves persisted matches unchanged when a later payload is invalid', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::plMatches(), 200)
            ->push('{"foo":1}', 200),
    ]);

    app(FootballSyncService::class)->syncChampionships();
    app(FootballSyncService::class)->syncCompetitionMatches('PL');
    $syncedAt = ResourceSync::query()->where('resource_key', 'championship:PL:matches')->first()->last_synced_at;

    expect(fn () => app(FootballSyncService::class)->syncCompetitionMatches('PL'))
        ->toThrow(FootballApiInvalidResponseException::class);

    expect(FootballMatch::query()->where('external_id', 560631)->value('away_score'))->toBe(1)
        ->and(ResourceSync::query()->where('resource_key', 'championship:PL:matches')->first()->last_synced_at->equalTo($syncedAt))->toBeTrue();
});

test('it updates team names from a later catalog sync without duplicating rows', function () {
    $updated = FootballApiFixtures::plTeams();
    $updated['teams'][0]['name'] = 'Arsenal Football Club';
    $updated['teams'][0]['shortName'] = 'The Gunners';

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::sequence()
            ->push(FootballApiFixtures::plTeams(), 200)
            ->push($updated, 200),
    ]);

    app(FootballSyncService::class)->syncCompetitionTeams('PL');
    app(FootballSyncService::class)->syncCompetitionTeams('PL');

    expect(Team::query()->count())->toBe(2)
        ->and(Team::query()->where('external_id', 57)->value('name'))->toBe('Arsenal Football Club')
        ->and(Team::query()->where('external_id', 57)->value('short_name'))->toBe('The Gunners');
});

test('it refuses to request catalogs outside the configured coverage', function () {
    Http::fake();

    expect(fn () => app(FootballSyncService::class)->syncCompetitionTeams('CL'))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

test('it rejects a partially invalid match collection without recording success', function () {
    $payload = FootballApiFixtures::plMatches();
    $payload['matches'][] = ['id' => null, 'status' => 'FINISHED', 'utcDate' => '2026-11-08T20:00:00Z'];

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response($payload, 200),
    ]);

    expect(fn () => app(FootballSyncService::class)->syncCompetitionMatches('PL'))
        ->toThrow(FootballApiInvalidResponseException::class);

    expect(FootballMatch::query()->count())->toBe(0)
        ->and(ResourceSync::query()->where('resource_key', 'championship:PL:matches')->exists())->toBeFalse();
});
