<?php

use App\Exceptions\FootballApiHttpException;
use App\Exceptions\FootballApiInvalidResponseException;
use App\Exceptions\FootballApiMissingCredentialException;
use App\Exceptions\FootballApiTransportException;
use App\Integrations\Football\FootballApiQuota;
use App\Integrations\Football\FootballDataClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Fixtures\FootballApiFixtures;

beforeEach(function () {
    Http::preventStrayRequests();
    Cache::flush();
    RateLimiter::clear(FootballApiQuota::ATTEMPTS_KEY);
    config([
        'football.token' => 'test-token',
        'football.base_url' => 'https://api.football-data.org/v4',
        'football.timeout' => 10,
        'football.connect_timeout' => 3,
    ]);
});

test('it sends the auth token and requests json from the configured base url', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(FootballApiFixtures::competitions(), 200),
    ]);

    $result = app(FootballDataClient::class)->competitions();

    expect($result->body['competitions'])->toHaveCount(3);

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.football-data.org/v4/competitions'
            && $request->hasHeader('X-Auth-Token', 'test-token')
            && $request->hasHeader('Accept', 'application/json')
            && ! str_contains($request->url(), '/v4/v4');
    });
});

test('it builds competition team and match urls without duplicating the version prefix', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00', 'UTC'));

    Http::fake([
        'https://api.football-data.org/v4/competitions/PL/teams' => Http::response(FootballApiFixtures::plTeams(), 200),
        'https://api.football-data.org/v4/competitions/PL/matches*' => Http::response(FootballApiFixtures::plMatches(), 200),
        'https://api.football-data.org/v4/teams/57/matches*' => Http::response(FootballApiFixtures::teamMatches(), 200),
    ]);

    $client = app(FootballDataClient::class);
    $from = Carbon::parse('2026-11-03', 'UTC');
    $to = Carbon::parse('2027-01-02', 'UTC');

    $client->competitionTeams('PL');
    $client->competitionMatches('PL', $from, $to);
    $client->teamMatches(57, $from, $to);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.football-data.org/v4/competitions/PL/teams');
    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.football-data.org/v4/competitions/PL/matches?dateFrom=2026-11-03&dateTo=2027-01-02'
            && ! str_contains($request->url(), '/v4/v4');
    });
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.football-data.org/v4/teams/57/matches?dateFrom=2026-11-03&dateTo=2027-01-02');
});

test('it treats an empty competitions list as a valid response', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response([
            'count' => 0,
            'competitions' => [],
        ], 200),
    ]);

    $result = app(FootballDataClient::class)->competitions();

    expect($result->body['competitions'])->toBe([]);
});

test('it captures rate limit headers on http 429', function () {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response(
            '{"message":"You reached your request limit."}',
            429,
            [
                'X-Requests-Available-Minute' => '0',
                'X-RequestCounter-Reset' => '45',
            ],
        ),
    ]);

    try {
        app(FootballDataClient::class)->competitions();
        $this->fail('Expected HTTP exception.');
    } catch (FootballApiHttpException $exception) {
        expect($exception->statusCode)->toBe(429)
            ->and($exception->requestsAvailableMinute)->toBe(0)
            ->and($exception->requestCounterResetSeconds)->toBe(45);
    }
});

test('it fails when the token is missing without sending a request', function () {
    config(['football.token' => '']);
    Http::fake();

    expect(fn () => app(FootballDataClient::class)->competitions())
        ->toThrow(FootballApiMissingCredentialException::class);

    Http::assertNothingSent();
});

test('it wraps connection timeouts', function () {
    Http::fake(function () {
        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    expect(fn () => app(FootballDataClient::class)->competitions())
        ->toThrow(FootballApiTransportException::class);
});

test('it rejects invalid json and unexpected collections', function (string $body, string $url) {
    Http::fake([
        $url => Http::response($body, 200),
    ]);

    expect(fn () => app(FootballDataClient::class)->competitions())
        ->toThrow(FootballApiInvalidResponseException::class);
})->with([
    ['not-json', 'https://api.football-data.org/v4/competitions'],
    ['{"foo":1}', 'https://api.football-data.org/v4/competitions'],
]);

test('it maps client and server http failures', function (int $status) {
    Http::fake([
        'https://api.football-data.org/v4/competitions' => Http::response('{"message":"error"}', $status),
    ]);

    try {
        app(FootballDataClient::class)->competitions();
        $this->fail('Expected HTTP exception.');
    } catch (FootballApiHttpException $exception) {
        expect($exception->statusCode)->toBe($status);
    }
})->with([400, 401, 403, 404, 500]);
