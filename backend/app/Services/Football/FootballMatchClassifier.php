<?php

namespace App\Services\Football;

use App\Models\FootballMatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FootballMatchClassifier
{
    /**
     * @param  Collection<int, FootballMatch>  $matches
     * @return Collection<int, FootballMatch>
     */
    public function fixtures(Collection $matches, ?Carbon $now = null): Collection
    {
        $now ??= Carbon::now('UTC');

        return $matches
            ->filter(fn (FootballMatch $match): bool => $match->isUpcoming($now))
            ->sortBy(fn (FootballMatch $match): int => $match->scheduled_at->getTimestamp())
            ->values();
    }

    /**
     * @param  Collection<int, FootballMatch>  $matches
     * @return Collection<int, FootballMatch>
     */
    public function results(Collection $matches): Collection
    {
        return $matches
            ->filter(fn (FootballMatch $match): bool => $match->isFinalResult())
            ->sortByDesc(fn (FootballMatch $match): int => $match->scheduled_at->getTimestamp())
            ->values();
    }
}
