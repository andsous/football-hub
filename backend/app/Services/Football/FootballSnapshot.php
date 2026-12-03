<?php

namespace App\Services\Football;

use App\Enums\DataSource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class FootballSnapshot
{
    /**
     * @param  Collection<int, mixed>  $data
     */
    public function __construct(
        public readonly Collection $data,
        public readonly bool $stale,
        public readonly DataSource $source,
        public readonly ?Carbon $lastSyncedAt,
        public readonly ?Carbon $windowFrom = null,
        public readonly ?Carbon $windowTo = null,
        public readonly bool $complete = true,
    ) {}

    /**
     * @return array{data: list<mixed>, meta: array{stale: bool, source: string, last_synced_at: ?string, window_from: ?string, window_to: ?string, complete: bool}}
     */
    public function toArray(): array
    {
        return [
            'data' => $this->data->values()->all(),
            'meta' => [
                'stale' => $this->stale,
                'source' => $this->source->value,
                'last_synced_at' => $this->utcTimestamp($this->lastSyncedAt),
                'window_from' => $this->windowFrom?->toDateString(),
                'window_to' => $this->windowTo?->toDateString(),
                'complete' => $this->complete,
            ],
        ];
    }

    /**
     * @return array{stale: bool, source: string, last_synced_at: ?string, window_from: ?string, window_to: ?string, complete: bool}
     */
    public function meta(): array
    {
        return $this->toArray()['meta'];
    }

    private function utcTimestamp(?Carbon $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value->clone()->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
