<?php

namespace App\Services\Football;

use App\Exceptions\FootballApiInvalidResponseException;
use App\Integrations\Football\FootballDataClient;
use App\Integrations\Football\FootballPayloadNormalizer;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\ResourceSync;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FootballSyncService
{
    public function __construct(
        private readonly FootballDataClient $client,
        private readonly FootballPayloadNormalizer $normalizer,
    ) {}

    public function syncChampionships(): int
    {
        $result = $this->client->competitions();

        $rows = [];
        foreach ($result->body['competitions'] as $raw) {
            if (! is_array($raw)) {
                throw new FootballApiInvalidResponseException('Competition item is not an object.');
            }

            $normalized = $this->normalizer->championship($raw);
            if ($normalized === null) {
                throw new FootballApiInvalidResponseException('Competition item is missing required identifiers.');
            }

            if (! $this->isSupportedCode($normalized['code'])) {
                continue;
            }

            $rows[] = $normalized;
        }

        return DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $this->persistChampionship($row);
            }

            ResourceSync::markSuccessful(
                ResourceSync::championshipsKey(),
                count($rows),
                syncedIds: array_column($rows, 'external_id'),
            );

            return count($rows);
        });
    }

    public function syncSupportedTeamCatalogs(): void
    {
        $this->syncChampionships();

        foreach ($this->supportedCodes() as $code) {
            $this->syncCompetitionTeams($code);
        }
    }

    public function syncCompetitionTeams(string $code): int
    {
        $code = strtoupper($code);
        $this->assertSupportedCode($code);

        $result = $this->client->competitionTeams($code);

        $rows = [];
        foreach ($result->body['teams'] as $raw) {
            if (! is_array($raw)) {
                throw new FootballApiInvalidResponseException('Team item is not an object.');
            }

            $normalized = $this->normalizer->team($raw);
            if ($normalized === null) {
                throw new FootballApiInvalidResponseException('Team item is missing required identifiers.');
            }

            $rows[] = $normalized;
        }

        return DB::transaction(function () use ($code, $rows) {
            foreach ($rows as $row) {
                $this->persistTeam($row);
            }

            ResourceSync::markSuccessful(
                ResourceSync::championshipTeamsKey($code),
                count($rows),
                syncedIds: array_column($rows, 'external_id'),
            );

            return count($rows);
        });
    }

    public function syncCompetitionMatches(string $code): int
    {
        $code = strtoupper($code);
        $this->assertSupportedCode($code);

        [$from, $to] = $this->matchWindow();
        $result = $this->client->competitionMatches($code, $from, $to);

        $context = is_array($result->body['competition'] ?? null)
            ? $this->normalizer->championship($result->body['competition'])
            : null;

        if ($context !== null && $context['code'] !== $code) {
            throw new FootballApiInvalidResponseException('Competition payload does not match the requested championship.');
        }

        return $this->persistMatches(
            $result->body['matches'],
            ResourceSync::championshipMatchesKey($code),
            $code,
            $from,
            $to,
        );
    }

    public function syncTeamMatches(int $externalTeamId): int
    {
        [$from, $to] = $this->matchWindow();
        $result = $this->client->teamMatches($externalTeamId, $from, $to);

        return $this->persistMatches(
            $result->body['matches'],
            ResourceSync::teamMatchesKey($externalTeamId),
            null,
            $from,
            $to,
        );
    }

    /**
     * Matches absent from a later date-window response are kept.
     * A bounded GET is not a full catalog; missing rows are not deletions.
     *
     * @param  list<mixed>  $rawMatches
     */
    private function persistMatches(
        array $rawMatches,
        string $syncKey,
        ?string $contextCode,
        Carbon $windowFrom,
        Carbon $windowTo,
    ): int {
        $normalized = [];
        foreach ($rawMatches as $raw) {
            if (! is_array($raw)) {
                throw new FootballApiInvalidResponseException('Match item is not an object.');
            }

            $item = $this->normalizer->match($raw);
            if ($item === null) {
                throw new FootballApiInvalidResponseException('Match item is missing required identifiers.');
            }

            if ($contextCode !== null) {
                if ($item['competition_code'] !== null && $item['competition_code'] !== $contextCode) {
                    continue;
                }
            }

            $normalized[] = $item;
        }

        $syncedAt = now('UTC');

        return DB::transaction(function () use ($normalized, $syncKey, $contextCode, $windowFrom, $windowTo, $syncedAt) {
            $count = 0;

            $ids = [];

            foreach ($normalized as $item) {
                $championship = $this->resolveChampionship($item, $contextCode);
                if ($championship === null) {
                    continue;
                }

                $home = $this->persistTeam($item['home_team']);
                $away = $this->persistTeam($item['away_team']);

                $this->persistMatch($item, $championship, $home, $away, $syncedAt);
                $ids[] = $item['external_id'];
                $count++;
            }

            ResourceSync::markSuccessful($syncKey, $count, $syncedAt, $windowFrom, $windowTo, $ids);

            return $count;
        });
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveChampionship(array $item, ?string $contextCode): ?Championship
    {
        if ($contextCode !== null) {
            $existing = Championship::query()->where('code', $contextCode)->first();
            if ($existing !== null) {
                if ($item['competition_external_id'] !== null
                    && $item['competition_external_id'] !== $existing->external_id) {
                    return null;
                }

                return $existing;
            }
        }

        $competition = is_array($item['competition'] ?? null) ? $item['competition'] : [];
        $normalized = $this->normalizer->championship($competition);
        if ($normalized === null || ! $this->isSupportedCode($normalized['code'])) {
            return null;
        }

        return $this->persistChampionship($normalized);
    }

    /**
     * @param  array{external_id: int, name: string, code: string, emblem_url: ?string, country: ?string}  $row
     */
    private function persistChampionship(array $row): Championship
    {
        return Championship::query()->updateOrCreate(
            ['external_id' => $row['external_id']],
            [
                'name' => $row['name'],
                'code' => $row['code'],
                'emblem_url' => $row['emblem_url'],
                'country' => $row['country'],
            ],
        );
    }

    /**
     * @param  array{external_id: int, name: string, short_name: ?string, crest_url: ?string}  $row
     */
    private function persistTeam(array $row): Team
    {
        $attributes = ['name' => $row['name']];

        if ($row['short_name'] !== null) {
            $attributes['short_name'] = $row['short_name'];
        }

        if ($row['crest_url'] !== null) {
            $attributes['crest_url'] = $row['crest_url'];
        }

        return Team::query()->updateOrCreate(
            ['external_id' => $row['external_id']],
            $attributes,
        );
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function persistMatch(
        array $item,
        Championship $championship,
        Team $home,
        Team $away,
        Carbon $syncedAt,
    ): FootballMatch {
        $attributes = [
            'championship_id' => $championship->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => $item['scheduled_at'],
            'status' => $item['status'],
            'home_score' => $item['home_score'],
            'away_score' => $item['away_score'],
            'synced_at' => $syncedAt,
        ];

        if ($item['venue_present'] === true) {
            $attributes['venue'] = $item['venue'];
        }

        return FootballMatch::query()->updateOrCreate(
            ['external_id' => $item['external_id']],
            $attributes,
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function matchWindow(): array
    {
        $now = Carbon::now('UTC');

        return [
            $now->copy()->subDays((int) config('football.past_days')),
            $now->copy()->addDays((int) config('football.future_days')),
        ];
    }

    /**
     * @return list<string>
     */
    public function supportedCodes(): array
    {
        /** @var list<string> $codes */
        $codes = config('football.supported_competitions');

        return $codes;
    }

    private function isSupportedCode(string $code): bool
    {
        return in_array(strtoupper($code), $this->supportedCodes(), true);
    }

    private function assertSupportedCode(string $code): void
    {
        if (! $this->isSupportedCode($code)) {
            throw new InvalidArgumentException("Championship {$code} is outside the configured coverage.");
        }
    }
}
