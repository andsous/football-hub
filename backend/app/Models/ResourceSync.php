<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['resource_key', 'last_synced_at', 'records_count'])]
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
        ];
    }

    public static function markSuccessful(string $resourceKey, int $recordsCount, ?\DateTimeInterface $syncedAt = null): self
    {
        return static::query()->updateOrCreate(
            ['resource_key' => $resourceKey],
            [
                'last_synced_at' => $syncedAt ?? now('UTC'),
                'records_count' => $recordsCount,
            ],
        );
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
}
