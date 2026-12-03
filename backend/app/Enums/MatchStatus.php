<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Scheduled = 'SCHEDULED';
    case Timed = 'TIMED';
    case InPlay = 'IN_PLAY';
    case Paused = 'PAUSED';
    case ExtraTime = 'EXTRA_TIME';
    case PenaltyShootout = 'PENALTY_SHOOTOUT';
    case Finished = 'FINISHED';
    case Suspended = 'SUSPENDED';
    case Postponed = 'POSTPONED';
    case Cancelled = 'CANCELLED';
    case Awarded = 'AWARDED';

    /**
     * Observed in authenticated Football-Data.org v4 responses (phase 04).
     *
     * @return list<self>
     */
    public static function observed(): array
    {
        return [
            self::Finished,
            self::Timed,
            self::InPlay,
        ];
    }

    public function isFinalResult(): bool
    {
        return $this === self::Finished;
    }

    public function isUpcomingCandidate(): bool
    {
        return $this === self::Timed || $this === self::Scheduled;
    }
}
