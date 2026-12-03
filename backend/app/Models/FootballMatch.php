<?php

namespace App\Models;

use App\Enums\MatchStatus;
use Database\Factories\FootballMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'external_id',
    'championship_id',
    'home_team_id',
    'away_team_id',
    'scheduled_at',
    'status',
    'venue',
    'home_score',
    'away_score',
    'synced_at',
])]
class FootballMatch extends Model
{
    /** @use HasFactory<FootballMatchFactory> */
    use HasFactory;

    protected $table = 'matches';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'synced_at' => 'datetime',
            'home_score' => 'integer',
            'away_score' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Championship, $this>
     */
    public function championship(): BelongsTo
    {
        return $this->belongsTo(Championship::class);
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function matchStatus(): ?MatchStatus
    {
        return MatchStatus::tryFrom($this->status);
    }

    public function isFinalResult(): bool
    {
        return $this->matchStatus()?->isFinalResult() === true;
    }

    public function isUpcoming(?Carbon $now = null): bool
    {
        if ($this->matchStatus()?->isUpcomingCandidate() !== true) {
            return false;
        }

        $now ??= Carbon::now('UTC');

        return $this->scheduled_at !== null
            && $this->scheduled_at->gt($now);
    }
}
