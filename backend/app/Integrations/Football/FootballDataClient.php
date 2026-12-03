<?php

namespace App\Integrations\Football;

use App\Exceptions\FootballApiHttpException;
use App\Exceptions\FootballApiInvalidResponseException;
use App\Exceptions\FootballApiMissingCredentialException;
use App\Exceptions\FootballApiTransportException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class FootballDataClient
{
    public function __construct(
        private readonly FootballApiQuota $quota,
    ) {}

    public function competitions(): FootballApiResult
    {
        return $this->get('competitions', [], 'competitions');
    }

    public function competitionTeams(string $code): FootballApiResult
    {
        return $this->get('competitions/'.$code.'/teams', [], 'teams');
    }

    public function competitionMatches(string $code, Carbon $from, Carbon $to): FootballApiResult
    {
        return $this->get('competitions/'.$code.'/matches', [
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
        ], 'matches');
    }

    public function teamMatches(int $externalTeamId, Carbon $from, Carbon $to): FootballApiResult
    {
        return $this->get('teams/'.$externalTeamId.'/matches', [
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
        ], 'matches');
    }

    /**
     * @param  array<string, scalar>  $query
     */
    private function get(string $path, array $query, string $collectionKey): FootballApiResult
    {
        $this->assertCredential();
        $this->quota->assertCanRequest();

        try {
            $response = $this->request()->get($path, $query);
        } catch (ConnectionException $exception) {
            throw new FootballApiTransportException(
                'Football-Data.org connection failed.',
                previous: $exception,
            );
        }

        $available = $this->headerInt($response, 'X-Requests-Available-Minute');
        $reset = $this->headerInt($response, 'X-RequestCounter-Reset');

        if ($response->status() === 429) {
            $this->quota->activateProviderCooldown($reset, $response->header('Retry-After'));
        } elseif ($available === 0 && $reset !== null && $reset > 0) {
            $this->quota->activateProviderCooldown($reset);
        }

        if ($response->failed()) {
            throw new FootballApiHttpException(
                $response->status(),
                "Football-Data.org returned HTTP {$response->status()}.",
                requestsAvailableMinute: $available,
                requestCounterResetSeconds: $reset,
            );
        }

        $body = $this->decodeJsonObject($response);
        $collection = $body[$collectionKey] ?? null;

        if (! is_array($collection) || ! array_is_list($collection)) {
            throw new FootballApiInvalidResponseException(
                "Football-Data.org response is missing a valid {$collectionKey} collection.",
                requestsAvailableMinute: $available,
                requestCounterResetSeconds: $reset,
            );
        }

        return new FootballApiResult($body, $available, $reset);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl((string) config('football.base_url'))
            ->timeout((int) config('football.timeout'))
            ->connectTimeout((int) config('football.connect_timeout'))
            ->acceptJson()
            ->withHeaders([
                'X-Auth-Token' => (string) config('football.token'),
            ]);
    }

    private function assertCredential(): void
    {
        $token = config('football.token');

        if (! is_string($token) || trim($token) === '') {
            throw new FootballApiMissingCredentialException('Football-Data.org token is not configured.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(Response $response): array
    {
        $decoded = json_decode($response->body(), true);

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw new FootballApiInvalidResponseException('Football-Data.org returned invalid JSON.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function headerInt(Response $response, string $name): ?int
    {
        $value = $response->header($name);

        if ($value === '' || $value === '0') {
            return $value === '0' ? 0 : null;
        }

        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
