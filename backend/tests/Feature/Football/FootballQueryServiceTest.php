<?php

use App\Enums\DataSource;
use App\Exceptions\FootballApiHttpException;
use App\Exceptions\FootballUnavailableException;
use App\Integrations\Football\FootballApiQuota;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\ResourceSync;
use App\Services\Football\FootballQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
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
        'football.lock_wait_seconds' => 0,
        'football.ttl.championships' => 86400,
        'football.ttl.teams' => 86400,
        'football.ttl.championship_matches' => 600,
        'football.ttl.team_matches' => 600,
        'football.rate_limit.max_attempts' => 10,
        'football.rate_limit.decay_seconds' => 60,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));
});

function fakeFootballQueries(): void
{
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response(FootballApiFixtures::bsaTeams(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response(FootballApiFixtures::plMatches(), 200),
        'https://api.football-data.org/v4/teams/57/matches*' => Http::response(FootballApiFixtures::teamMatches(), 200),
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);
}

test('the first championships query synchronizes and the second uses cache', function () {
    fakeFootballQueries();
    $service = app(FootballQueryService::class);

    $first = $service->championships();
    $second = $service->championships();

    expect($first->source)->toBe(DataSource::Live)
        ->and($first->stale)->toBeFalse()
        ->and($first->data)->toHaveCount(2)
        ->and($second->source)->toBe(DataSource::Cache)
        ->and($second->stale)->toBeFalse();

    Http::assertSentCount(1);
});

test('expired cache allows a new synchronization', function () {
    fakeFootballQueries();
    config(['football.ttl.championships' => 60]);
    $service = app(FootballQueryService::class);

    $service->championships();
    $this->travel(61)->seconds();
    $service->championships();

    Http::assertSentCount(2);
});

test('a valid empty match window is cacheable and is not treated as failure', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response(FootballApiFixtures::emptyMatches(), 200),
    ]);

    $service = app(FootballQueryService::class);
    $first = $service->championshipMatches('PL');
    $second = $service->championshipMatches('PL');

    expect($first->data)->toHaveCount(0)
        ->and($first->stale)->toBeFalse()
        ->and($first->source)->toBe(DataSource::Live)
        ->and($second->source)->toBe(DataSource::Cache)
        ->and(ResourceSync::findByKey('championship:PL:matches')->records_count)->toBe(0);

    Http::assertSentCount(1);
});

test('fixtures and results reuse the same championship match synchronization', function () {
    fakeFootballQueries();
    $service = app(FootballQueryService::class);

    $fixtures = $service->championshipMatches('PL');
    $results = $service->championshipMatches('PL');

    expect($fixtures->data)->toHaveCount(3)
        ->and($results->data->pluck('external_id')->all())->toBe($fixtures->data->pluck('external_id')->all())
        ->and($fixtures->windowFrom?->toDateString())->toBe('2026-11-03')
        ->and($fixtures->windowTo?->toDateString())->toBe('2027-01-02');

    Http::assertSentCount(1);
});

test('an external failure does not refresh cache or last_synced_at', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::sequence()
            ->push(FootballApiFixtures::competitions(), 200)
            ->push('{"message":"error"}', 500),
    ]);

    $service = app(FootballQueryService::class);
    $service->championships();
    $syncedAt = ResourceSync::findByKey('championships')->last_synced_at->copy();
    Cache::forget(ResourceSync::freshCacheKey('championships'));

    $fallback = $service->championships();

    expect($fallback->stale)->toBeTrue()
        ->and($fallback->source)->toBe(DataSource::Database)
        ->and($fallback->data)->toHaveCount(2)
        ->and(ResourceSync::findByKey('championships')->last_synced_at->equalTo($syncedAt))->toBeTrue()
        ->and(Cache::has(ResourceSync::freshCacheKey('championships')))->toBeFalse();

    Http::assertSentCount(2);
});

test('distinct resources share the global request quota and a valid cache does not consume it', function () {
    config(['football.rate_limit.max_attempts' => 1]);
    fakeFootballQueries();
    $service = app(FootballQueryService::class);

    $service->championships();
    $service->championships();

    Http::assertSentCount(1);

    expect(fn () => $service->competitionTeams('PL'))
        ->toThrow(FootballUnavailableException::class);

    Http::assertSentCount(1);
});

test('local quota becomes available after the decay window', function () {
    config([
        'football.rate_limit.max_attempts' => 1,
        'football.rate_limit.decay_seconds' => 60,
        'football.ttl.championships' => 1,
    ]);
    fakeFootballQueries();
    $service = app(FootballQueryService::class);

    $service->championships();
    $this->travel(61)->seconds();
    $service->championships();

    Http::assertSentCount(2);
});

test('http 429 is not retried and later requests stay on cooldown', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(
            '{"message":"You reached your request limit."}',
            429,
            [
                'X-Requests-Available-Minute' => '0',
                'X-RequestCounter-Reset' => '60',
                'Retry-After' => '60',
            ],
        ),
    ]);

    $service = app(FootballQueryService::class);

    expect(fn () => $service->championships())->toThrow(FootballUnavailableException::class);
    expect(fn () => $service->championships())->toThrow(FootballUnavailableException::class);

    Http::assertSentCount(1);
});

test('timeout without local data is a controlled unavailability', function () {
    Http::fake(function () {
        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    expect(fn () => app(FootballQueryService::class)->championships())
        ->toThrow(FootballUnavailableException::class);
});

test('invalid json without local data is a controlled unavailability', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response('{"foo":1}', 200),
    ]);

    expect(fn () => app(FootballQueryService::class)->championships())
        ->toThrow(FootballUnavailableException::class);

    expect(Championship::query()->count())->toBe(0);
});

test('http 401 is not disguised as an empty catalog', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::sequence()
            ->push(FootballApiFixtures::competitions(), 200)
            ->push('{"message":"unauthorized"}', 401),
    ]);

    $service = app(FootballQueryService::class);
    $service->championships();
    Cache::forget(ResourceSync::freshCacheKey('championships'));

    expect(fn () => $service->championships())->toThrow(FootballApiHttpException::class);
    expect(Championship::query()->count())->toBe(2);
});

test('a previous empty synchronization remains usable as fallback', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::emptyMatches(), 200)
            ->push('{"message":"error"}', 500),
    ]);

    $service = app(FootballQueryService::class);
    $service->championshipMatches('PL');
    Cache::forget(ResourceSync::freshCacheKey('championship:PL:matches'));

    $fallback = $service->championshipMatches('PL');

    expect($fallback->stale)->toBeTrue()
        ->and($fallback->data)->toHaveCount(0)
        ->and($fallback->source)->toBe(DataSource::Database);
});

test('an unavailable competition does not discard the other team catalog', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/BSA/teams' => Http::response('{"message":"error"}', 500),
    ]);

    $snapshot = app(FootballQueryService::class)->teamCatalog();

    expect($snapshot->complete)->toBeFalse()
        ->and($snapshot->data->pluck('external_id')->sort()->values()->all())->toBe([57, 64])
        ->and($snapshot->stale)->toBeFalse();
});

test('a held lock uses local data instead of a second synchronization', function () {
    fakeFootballQueries();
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

test('locks are released after a failed synchronization', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response('{"message":"error"}', 500),
    ]);

    expect(fn () => app(FootballQueryService::class)->championships())
        ->toThrow(FootballUnavailableException::class);

    $lock = Cache::lock(ResourceSync::syncLockKey('championships'), 30);
    expect($lock->get())->toBeTrue();
    $lock->release();
});

test('a partially invalid payload does not replace a complete snapshot', function () {
    $invalid = FootballApiFixtures::plMatches();
    $invalid['matches'][] = ['id' => null, 'status' => 'FINISHED', 'utcDate' => '2026-11-08T20:00:00Z'];

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::sequence()
            ->push(FootballApiFixtures::plMatches(), 200)
            ->push($invalid, 200),
    ]);

    $service = app(FootballQueryService::class);
    $service->championshipMatches('PL');
    $syncedAt = ResourceSync::findByKey('championship:PL:matches')->last_synced_at->copy();
    $ids = ResourceSync::findByKey('championship:PL:matches')->synced_ids;
    Cache::forget(ResourceSync::freshCacheKey('championship:PL:matches'));

    $fallback = $service->championshipMatches('PL');

    expect($fallback->stale)->toBeTrue()
        ->and($fallback->data)->toHaveCount(3)
        ->and(ResourceSync::findByKey('championship:PL:matches')->last_synced_at->equalTo($syncedAt))->toBeTrue()
        ->and(ResourceSync::findByKey('championship:PL:matches')->synced_ids)->toBe($ids)
        ->and(FootballMatch::query()->count())->toBe(3);
});
