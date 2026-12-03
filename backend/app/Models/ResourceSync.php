<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['resource_key', 'last_synced_at', 'records_count', 'window_from', 'window_to', 'synced_ids'])]
class ResourceSync extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
            'records_count' => 'integer',
            'window_from' => 'date',
            'window_to' => 'date',
            'synced_ids' => 'array',
        ];
    }

    /**
     * @param  list<int>|null  $syncedIds
     */
    public static function markSuccessful(
        string $resourceKey,
        int $recordsCount,
        ?\DateTimeInterface $syncedAt = null,
        ?\DateTimeInterface $windowFrom = null,
        ?\DateTimeInterface $windowTo = null,
        ?array $syncedIds = null,
    ): self {
        return static::query()->updateOrCreate(
            ['resource_key' => $resourceKey],
            [
                'last_synced_at' => $syncedAt ?? now('UTC'),
                'records_count' => $recordsCount,
                'window_from' => $windowFrom,
                'window_to' => $windowTo,
                'synced_ids' => $syncedIds ?? [],
            ],
        );
    }

    public static function findByKey(string $resourceKey): ?self
    {
        return static::query()->where('resource_key', $resourceKey)->first();
    }

    public static function championshipsKey(): string
    {
        return 'championships';
    }

    public static function championshipTeamsKey(string $code): string
    {
        return 'championship:'.strtoupper($code).':teams';
    }

    public static function championshipMatchesKey(string $code): string
    {
        return 'championship:'.strtoupper($code).':matches';
    }

    public static function teamMatchesKey(int $externalTeamId): string
    {
        return 'team:'.$externalTeamId.':matches';
    }

    public static function freshCacheKey(string $resourceKey): string
    {
        return 'football:fresh:'.$resourceKey;
    }

    public static function syncLockKey(string $resourceKey): string
    {
        return 'football:lock:'.$resourceKey;
    }
}
