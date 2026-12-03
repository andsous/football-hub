<?php

use App\Integrations\Football\FootballApiQuota;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Fixtures\FootballApiFixtures;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'cache.default' => 'database',
        'cache.stores.database.connection' => 'mysql_testing',
        'football.token' => 'test-token',
        'football.base_url' => 'https://api.football-data.org/v4',
        'football.supported_competitions' => ['PL', 'BSA'],
        'football.lock_wait_seconds' => 0,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
    Cache::flush();
    RateLimiter::clear(FootballApiQuota::ATTEMPTS_KEY);
});

test('mysql team search is case and accent insensitive over the supported catalog', function () {
    $bsa = FootballApiFixtures::bsaTeams();
    $bsa['teams'][] = [
        'id' => 1768,
        'name' => 'Grêmio FBPA',
        'shortName' => 'Grêmio',
        'crest' => null,
    ];

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response($bsa, 200),
    ]);

    $this->getJson('/api/teams/search?q=gremio')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Grêmio FBPA');

    $this->getJson('/api/teams/search?q=ARSENAL')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Arsenal FC');
});

test('mysql search covers additional configured competitions without depending on the default set', function () {
    config(['football.supported_competitions' => ['PL', 'PD', 'BL1']]);

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/PD/teams' => Http::response(FootballApiFixtures::pdTeams(), 200),
        'https://api.football-data.org/v4/competitions/BL1/teams' => Http::response(FootballApiFixtures::bl1Teams(), 200),
    ]);

    $this->getJson('/api/teams/search?q=koln')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', '1. FC Köln');

    $this->getJson('/api/teams/search?q=Athletic')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Athletic Club');
});
