<?php

namespace App\Services\Football;

use App\Enums\DataSource;
use App\Exceptions\FootballApiException;
use App\Exceptions\FootballApiHttpException;
use App\Exceptions\FootballApiMissingCredentialException;
use App\Exceptions\FootballApiQuotaExceededException;
use App\Exceptions\FootballUnavailableException;
use App\Models\Championship;
use App\Models\FootballMatch;
use App\Models\ResourceSync;
use App\Models\Team;
use Closure;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class FootballQueryService
{
    public function __construct(
        private readonly FootballSyncService $sync,
    ) {}

    public function championships(): FootballSnapshot
    {
        return $this->retrieve(
            ResourceSync::championshipsKey(),
            (int) config('football.ttl.championships'),
            fn () => $this->sync->syncChampionships(),
            fn () => $this->modelsByExternalIds(Championship::class, ResourceSync::championshipsKey(), 'code'),
        );
    }

    public function competitionTeams(string $code): FootballSnapshot
    {
        $code = strtoupper($code);

        return $this->retrieve(
            ResourceSync::championshipTeamsKey($code),
            (int) config('football.ttl.teams'),
            fn () => $this->sync->syncCompetitionTeams($code),
            fn () => $this->modelsByExternalIds(Team::class, ResourceSync::championshipTeamsKey($code), 'name'),
        );
    }

    public function teamCatalog(): FootballSnapshot
    {
        $teams = collect();
        $sources = [];
        $stale = false;
        $complete = true;
        $lastSyncedAt = null;

        foreach ($this->sync->supportedCodes() as $code) {
            try {
                $snapshot = $this->competitionTeams($code);
                $teams = $teams->concat($snapshot->data);
                $stale = $stale || $snapshot->stale;
                $complete = $complete && $snapshot->complete;
                $sources[] = $snapshot->source;
                if ($snapshot->lastSyncedAt !== null && ($lastSyncedAt === null || $snapshot->lastSyncedAt->greaterThan($lastSyncedAt))) {
                    $lastSyncedAt = $snapshot->lastSyncedAt;
                }
            } catch (FootballUnavailableException) {
                $complete = false;
            }
        }

        $teams = $teams->unique(fn (Team $team): int => $team->external_id)->values();

        if ($teams->isEmpty()) {
            throw new FootballUnavailableException('No usable team catalog is available.');
        }

        $source = $stale
            ? DataSource::Database
            : (in_array(DataSource::Live, $sources, true) ? DataSource::Live : DataSource::Cache);

        return new FootballSnapshot(
            $teams,
            $stale,
            $source,
            $lastSyncedAt,
            complete: $complete,
        );
    }

    public function searchTeams(string $query): FootballSnapshot
    {
        $catalog = $this->teamCatalog();
        $ids = $catalog->data->pluck('id');
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $pattern = '%'.$escaped.'%';

        $teams = Team::query()
            ->whereIn('id', $ids)
            ->where(function ($builder) use ($pattern): void {
                $builder->whereRaw('name LIKE ? ESCAPE ?', [$pattern, '\\'])
                    ->orWhereRaw('short_name LIKE ? ESCAPE ?', [$pattern, '\\']);
            })
            ->orderBy('name')
            ->orderBy('id')
            ->limit((int) config('football.search.limit'))
            ->get();

        return new FootballSnapshot(
            $teams,
            $catalog->stale,
            $catalog->source,
            $catalog->lastSyncedAt,
            complete: $catalog->complete,
        );
    }

    /**
     * Shared source for upcoming fixtures and recent results of a championship.
     */
    public function championshipMatches(string $code): FootballSnapshot
    {
        $code = strtoupper($code);

        return $this->retrieve(
            ResourceSync::championshipMatchesKey($code),
            (int) config('football.ttl.championship_matches'),
            fn () => $this->sync->syncCompetitionMatches($code),
            fn () => $this->modelsByExternalIds(
                FootballMatch::class,
                ResourceSync::championshipMatchesKey($code),
                'scheduled_at',
                ['championship', 'homeTeam', 'awayTeam'],
            ),
        );
    }

    public function teamMatches(int $externalTeamId): FootballSnapshot
    {
        return $this->retrieve(
            ResourceSync::teamMatchesKey($externalTeamId),
            (int) config('football.ttl.team_matches'),
            fn () => $this->sync->syncTeamMatches($externalTeamId),
            fn () => $this->modelsByExternalIds(
                FootballMatch::class,
                ResourceSync::teamMatchesKey($externalTeamId),
                'scheduled_at',
                ['championship', 'homeTeam', 'awayTeam'],
            ),
        );
    }

    /**
     * @param  Closure(): mixed  $synchronize
     * @param  Closure(): Collection<int, mixed>  $load
     */
    private function retrieve(string $resourceKey, int $ttl, Closure $synchronize, Closure $load): FootballSnapshot
    {
        if ($this->isFresh($resourceKey)) {
            return $this->fromStorage($resourceKey, $load, false, DataSource::Cache);
        }

        $lock = Cache::lock(
            ResourceSync::syncLockKey($resourceKey),
            (int) config('football.lock_seconds'),
        );

        $acquired = false;

        try {
            $acquired = $this->acquireLock($lock);
            if (! $acquired) {
                return $this->fallback($resourceKey, $load);
            }

            if ($this->isFresh($resourceKey)) {
                return $this->fromStorage($resourceKey, $load, false, DataSource::Cache);
            }

            try {
                $synchronize();
                Cache::put(ResourceSync::freshCacheKey($resourceKey), 1, $ttl);

                return $this->fromStorage($resourceKey, $load, false, DataSource::Live);
            } catch (FootballApiMissingCredentialException $exception) {
                throw $exception;
            } catch (FootballApiHttpException $exception) {
                if (in_array($exception->statusCode, [401, 403], true)) {
                    throw $exception;
                }

                return $this->fallback($resourceKey, $load);
            } catch (FootballApiQuotaExceededException|FootballApiException $exception) {
                return $this->fallback($resourceKey, $load);
            }
        } finally {
            if ($acquired) {
                $lock->release();
            }
        }
    }

    /**
     * @param  Closure(): Collection<int, mixed>  $load
     */
    private function fallback(string $resourceKey, Closure $load): FootballSnapshot
    {
        if (ResourceSync::findByKey($resourceKey) === null) {
            throw new FootballUnavailableException('No usable local football data is available.');
        }

        return $this->fromStorage($resourceKey, $load, true, DataSource::Database);
    }

    /**
     * @param  Closure(): Collection<int, mixed>  $load
     */
    private function fromStorage(
        string $resourceKey,
        Closure $load,
        bool $stale,
        DataSource $source,
    ): FootballSnapshot {
        $sync = ResourceSync::findByKey($resourceKey);

        return new FootballSnapshot(
            $load(),
            $stale,
            $source,
            $sync?->last_synced_at,
            $sync?->window_from,
            $sync?->window_to,
        );
    }

    private function acquireLock(Lock $lock): bool
    {
        $wait = (int) config('football.lock_wait_seconds');

        if ($wait <= 0) {
            return $lock->get();
        }

        try {
            return $lock->block($wait);
        } catch (LockTimeoutException) {
            return false;
        }
    }

    private function isFresh(string $resourceKey): bool
    {
        return Cache::has(ResourceSync::freshCacheKey($resourceKey));
    }

    /**
     * @param  class-string  $model
     * @param  list<string>  $with
     * @return Collection<int, mixed>
     */
    private function modelsByExternalIds(string $model, string $resourceKey, string $orderBy, array $with = []): Collection
    {
        $sync = ResourceSync::findByKey($resourceKey);
        $ids = $sync?->synced_ids ?? [];

        if ($ids === []) {
            return collect();
        }

        $query = $model::query()
            ->whereIn('external_id', $ids)
            ->orderBy($orderBy);

        if ($with !== []) {
            $query->with($with);
        }

        return $query->get();
    }
}
