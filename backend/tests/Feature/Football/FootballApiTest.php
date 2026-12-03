<?php

use App\Integrations\Football\FootballApiQuota;
use App\Models\Championship;
use App\Models\ResourceSync;
use App\Models\Team;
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
        'football.lock_wait_seconds' => 0,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
});

function fakeFootballApi(?array $plTeams = null): void
{
    $plMatches = FootballApiFixtures::plMatches();
    $plMatches['matches'][] = FootballApiFixtures::inPlayMatch();
    $plMatches['matches'][] = FootballApiFixtures::postponedMatch();

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response($plTeams ?? FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response(FootballApiFixtures::bsaTeams(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response($plMatches, 200),
        'https://api.football-data.org/v4/teams/57/matches*' => Http::response(FootballApiFixtures::teamMatches(), 200),
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);
}

function plChampionshipId(): int
{
    return (int) Championship::query()->where('code', 'PL')->value('id');
}

function arsenalId(): int
{
    return (int) Team::query()->where('external_id', 57)->value('id');
}

test('it lists only supported championships with availability metadata', function () {
    fakeFootballApi();

    $this->getJson('/api/championships')
        ->assertOk()
        ->assertJsonPath('meta.stale', false)
        ->assertJsonPath('meta.source', 'live')
        ->assertJsonPath('meta.complete', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonMissing(['code' => 'CL'])
        ->assertJsonFragment(['code' => 'PL', 'name' => 'Premier League'])
        ->assertJsonFragment(['code' => 'BSA']);
});

test('championship fixtures and results share one match synchronization', function () {
    fakeFootballApi();
    $this->getJson('/api/championships')->assertOk();
    $id = plChampionshipId();

    $fixtures = $this->getJson("/api/championships/{$id}/fixtures")->assertOk();
    $results = $this->getJson("/api/championships/{$id}/results")->assertOk();

    $fixtures->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'TIMED')
        ->assertJsonPath('data.0.scheduled_at', '2026-12-03T20:00:00Z')
        ->assertJsonPath('data.0.score.home', null)
        ->assertJsonPath('data.0.score.away', null)
        ->assertJsonPath('data.0.venue', null)
        ->assertJsonPath('meta.window_from', '2026-11-03')
        ->assertJsonPath('meta.window_to', '2027-01-02');

    $results->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.status', 'FINISHED')
        ->assertJsonPath('data.0.scheduled_at', '2026-11-15T15:00:00Z')
        ->assertJsonPath('data.1.score.home', 0)
        ->assertJsonPath('data.1.score.away', 1);

    expect($results->json('data.0.score.home'))->toBe(0)
        ->and($results->json('data.0.score.away'))->toBe(0)
        ->and(collect($fixtures->json('data'))->pluck('status')->all())->not->toContain('POSTPONED')
        ->and(collect($results->json('data'))->pluck('status')->all())->not->toContain('IN_PLAY');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/competitions/PL/matches'));
    expect(collect(Http::recorded())->filter(
        fn ($pair) => str_contains($pair[0]->url(), '/competitions/PL/matches')
    ))->toHaveCount(1);
});

test('team fixtures and results use public ids from the catalog', function () {
    fakeFootballApi();
    $this->getJson('/api/teams/search?q=Arsenal')->assertOk();
    $id = arsenalId();

    $this->getJson("/api/teams/{$id}/fixtures")
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.team.id', $id)
        ->assertJsonPath('meta.team.name', 'Arsenal FC');

    $results = $this->getJson("/api/teams/{$id}/results")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.championship.code', 'PL')
        ->assertJsonPath('meta.team.id', $id);

    expect($results->json('data.0.home_team.id'))
        ->toBe((int) Team::query()->where('external_id', 64)->value('id'));
});

test('team search supports full partial and multiple matches without auto selection', function () {
    $plTeams = FootballApiFixtures::plTeams();
    $plTeams['teams'][] = [
        'id' => 66,
        'name' => 'Manchester United FC',
        'shortName' => 'Man United',
        'crest' => 'https://crests.football-data.org/66.png',
    ];
    $plTeams['teams'][] = [
        'id' => 67,
        'name' => 'Newcastle United FC',
        'shortName' => 'Newcastle',
        'crest' => 'https://crests.football-data.org/67.png',
    ];
    fakeFootballApi($plTeams);

    $this->getJson('/api/teams/search?q=Arsenal FC')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Arsenal FC');

    $united = $this->getJson('/api/teams/search?q=United')->assertOk();
    expect($united->json('data'))->toHaveCount(2)
        ->and($united->json('data.0.id'))->not->toBe($united->json('data.1.id'));

    $this->getJson('/api/teams/search?q=Palmeiras')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'SE Palmeiras');

    $this->getJson('/api/teams/search?q=xyzzy')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.stale', false);
});

test('team search rejects invalid queries and treats like wildcards as literals', function () {
    fakeFootballApi();

    $this->getJson('/api/teams/search')->assertUnprocessable()->assertJsonValidationErrors(['q']);
    $this->getJson('/api/teams/search?q=')->assertUnprocessable();
    $this->getJson('/api/teams/search?q='.str_repeat('a', 65))->assertUnprocessable();

    $this->getJson('/api/teams/search?q=%')
        ->assertOk()
        ->assertJsonCount(0, 'data');
    $this->getJson('/api/teams/search?q=_')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('a cached championships response does not call the provider again', function () {
    fakeFootballApi();

    $this->getJson('/api/championships')->assertOk()->assertJsonPath('meta.source', 'live');
    $this->getJson('/api/championships')->assertOk()->assertJsonPath('meta.source', 'cache');

    expect(collect(Http::recorded())->filter(
        fn ($pair) => $pair[0]->url() === 'https://api.football-data.org/v4/competitions'
    ))->toHaveCount(1);
});

test('fallback after provider failure returns stale data', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::sequence()
            ->push(FootballApiFixtures::competitions(), 200)
            ->push('{"message":"error"}', 500),
    ]);

    $this->getJson('/api/championships')->assertOk();
    Cache::forget(ResourceSync::freshCacheKey('championships'));

    $this->getJson('/api/championships')
        ->assertOk()
        ->assertJsonPath('meta.stale', true)
        ->assertJsonPath('meta.source', 'database')
        ->assertJsonCount(2, 'data');
});

test('unavailable provider without local data returns 503', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response('{"message":"error"}', 500),
    ]);

    $this->getJson('/api/championships')
        ->assertStatus(503)
        ->assertJsonPath('message', 'Football data is temporarily unavailable.');
});

test('a valid empty match window stays a 200 with stale fallback', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::emptyMatches(), 200)
            ->push('{"message":"error"}', 500),
    ]);

    $this->getJson('/api/championships')->assertOk();
    $id = plChampionshipId();

    $this->getJson("/api/championships/{$id}/results")
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.stale', false);

    Cache::forget(ResourceSync::freshCacheKey('championship:PL:matches'));

    $this->getJson("/api/championships/{$id}/fixtures")
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.stale', true);
});

test('unknown championships and teams return 404 after a valid catalog', function () {
    fakeFootballApi();

    $this->getJson('/api/championships/99999/fixtures')
        ->assertNotFound()
        ->assertJsonPath('message', 'Championship not found.');

    $this->getJson('/api/teams/search?q=Arsenal')->assertOk();

    $this->getJson('/api/teams/99999/results')
        ->assertNotFound()
        ->assertJsonPath('message', 'Team not found.');
});

test('partial team catalog remains searchable and is marked incomplete', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response('{"message":"error"}', 500),
    ]);

    $this->getJson('/api/teams/search?q=Arsenal')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.complete', false);

    $this->getJson('/api/teams/search?q=Palmeiras')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.complete', false);
});

test('provider authentication failures are not returned as user unauthorized', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response('{"message":"restricted"}', 401),
    ]);

    $this->getJson('/api/championships')
        ->assertStatus(503)
        ->assertJsonPath('message', 'Football data is temporarily unavailable.')
        ->assertJsonMissing(['message' => 'restricted']);
});
