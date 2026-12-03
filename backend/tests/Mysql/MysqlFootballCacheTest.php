<?php

use App\Enums\DataSource;
use App\Exceptions\FootballUnavailableException;
use App\Integrations\Football\FootballApiQuota;
use App\Models\ResourceSync;
use App\Services\Football\FootballQueryService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        'football.ttl.championships' => 60,
        'football.rate_limit.max_attempts' => 1,
        'football.rate_limit.decay_seconds' => 60,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
    Cache::flush();
    RateLimiter::clear(FootballApiQuota::ATTEMPTS_KEY);
});

test('database cache stores freshness without duplicating match collections', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);

    $service = app(FootballQueryService::class);
    $first = $service->championships();
    $second = $service->championships();

    expect($first->source)->toBe(DataSource::Live)
        ->and($second->source)->toBe(DataSource::Cache)
        ->and($second->data)->toHaveCount(2);

    $fresh = DB::connection('mysql_testing')->table('cache')->where('key', 'like', '%football:fresh:championships%')->first();
    expect($fresh)->not->toBeNull()
        ->and($fresh->value)->not->toContain('Premier League');

    Http::assertSentCount(1);
});

test('database cache expiration allows a new external call', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);

    $service = app(FootballQueryService::class);
    $service->championships();

    DB::connection('mysql_testing')->table('cache')->update([
        'expiration' => Carbon::now()->timestamp - 10,
    ]);

    $service->championships();

    Http::assertSentCount(2);
});

test('database locks prevent a redundant live synchronization', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);

    $service = app(FootballQueryService::class);
    $service->championships();
    Cache::forget(ResourceSync::freshCacheKey('championships'));

    $lock = Cache::lock(ResourceSync::syncLockKey('championships'), 30);
    expect($lock->get())->toBeTrue();

    try {
        $snapshot = $service->championships();
        expect($snapshot->stale)->toBeTrue()
            ->and($snapshot->source)->toBe(DataSource::Database);
        Http::assertSentCount(1);
    } finally {
        $lock->release();
    }
});

test('database quota is shared and blocks extra provider calls', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
    ]);

    $service = app(FootballQueryService::class);
    $service->championships();

    expect(fn () => $service->competitionTeams('PL'))
        ->toThrow(FootballUnavailableException::class);

    Http::assertSentCount(1);
});
