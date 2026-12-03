<?php

use App\Integrations\Football\FootballApiQuota;
use App\Models\Championship;
use App\Models\Team;
use App\Services\Football\FootballQueryService;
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
        'football.supported_competitions' => ['BSA', 'PL', 'PD', 'BL1', 'SA'],
        'football.lock_wait_seconds' => 0,
        'football.rate_limit.max_attempts' => 10,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
});

function fakeExpandedCoverage(): void
{
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response(FootballApiFixtures::bsaTeams(), 200),
        'https://api.football-data.org/v4/competitions/PD/teams' => Http::response(FootballApiFixtures::pdTeams(), 200),
        'https://api.football-data.org/v4/competitions/BL1/teams' => Http::response(FootballApiFixtures::bl1Teams(), 200),
        'https://api.football-data.org/v4/competitions/SA/teams' => Http::response(FootballApiFixtures::saTeams(), 200),
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::coverageCompetitions(), 200),
    ]);
}

test('configurable coverage persists five championships and still excludes unlisted provider codes', function () {
    fakeExpandedCoverage();

    $this->getJson('/api/championships')
        ->assertOk()
        ->assertJsonPath('meta.complete', true)
        ->assertJsonCount(5, 'data')
        ->assertJsonMissing(['code' => 'CL'])
        ->assertJsonFragment(['code' => 'BSA'])
        ->assertJsonFragment(['code' => 'PL'])
        ->assertJsonFragment(['code' => 'PD'])
        ->assertJsonFragment(['code' => 'BL1'])
        ->assertJsonFragment(['code' => 'SA']);

    expect(Championship::query()->count())->toBe(5)
        ->and(Championship::query()->where('code', 'CL')->exists())->toBeFalse();
});

test('it synchronizes multiple team catalogs without per-club http calls', function () {
    fakeExpandedCoverage();

    app(FootballSyncService::class)->syncSupportedTeamCatalogs();

    expect(Team::query()->count())->toBe(6)
        ->and(Team::query()->pluck('external_id')->sort()->values()->all())->toBe([1, 57, 64, 77, 98, 1767]);

    Http::assertSentCount(6);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/teams/') && str_contains($request->url(), '/matches'));
});

test('global team search covers catalogs from distinct configured competitions', function () {
    fakeExpandedCoverage();

    $this->getJson('/api/teams/search?q=Milan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'AC Milan');

    $this->getJson('/api/teams/search?q=athletic')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Athletic Club');

    $this->getJson('/api/teams/search?q=Palmeiras')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'SE Palmeiras');

    $united = $this->getJson('/api/teams/search?q=Liverpool')->assertOk();
    expect($united->json('data'))->toHaveCount(1)
        ->and($united->json('data.0.id'))->toBe((int) Team::query()->where('external_id', 64)->value('id'));
});

test('five catalogs share the global quota and remaining catalogs stay usable when the quota is exhausted', function () {
    config(['football.rate_limit.max_attempts' => 3]);
    fakeExpandedCoverage();

    $snapshot = app(FootballQueryService::class)->teamCatalog();

    expect($snapshot->complete)->toBeFalse()
        ->and($snapshot->data)->not->toBeEmpty()
        ->and($snapshot->data->pluck('external_id')->unique()->count())->toBe($snapshot->data->count());

    Http::assertSentCount(3);
});

test('an unavailable championship catalog does not discard the other usable catalogs', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response(FootballApiFixtures::bsaTeams(), 200),
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/PD/teams' => Http::response('{"message":"error"}', 500),
        'https://api.football-data.org/v4/competitions/BL1/teams' => Http::response(FootballApiFixtures::bl1Teams(), 200),
        'https://api.football-data.org/v4/competitions/SA/teams' => Http::response(FootballApiFixtures::saTeams(), 200),
    ]);

    $search = $this->getJson('/api/teams/search?q=Milan')
        ->assertOk()
        ->assertJsonPath('meta.complete', false)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'AC Milan');

    expect($search->json('data.0.id'))->toBe((int) Team::query()->where('external_id', 98)->value('id'))
        ->and(Team::query()->where('external_id', 77)->exists())->toBeFalse()
        ->and(Team::query()->whereIn('external_id', [57, 64, 98, 1767, 1])->count())->toBe(5);
});

test('a later catalog sync upserts by external_id without duplicating teams', function () {
    fakeExpandedCoverage();

    app(FootballSyncService::class)->syncCompetitionTeams('SA');
    app(FootballSyncService::class)->syncCompetitionTeams('SA');

    expect(Team::query()->where('external_id', 98)->count())->toBe(1);
});
