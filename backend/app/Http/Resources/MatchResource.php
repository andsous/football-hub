<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'championship' => [
                'id' => $this->championship->id,
                'name' => $this->championship->name,
                'code' => $this->championship->code,
            ],
            'home_team' => [
                'id' => $this->homeTeam->id,
                'name' => $this->homeTeam->name,
                'crest_url' => $this->homeTeam->crest_url,
            ],
            'away_team' => [
                'id' => $this->awayTeam->id,
                'name' => $this->awayTeam->name,
                'crest_url' => $this->awayTeam->crest_url,
            ],
            'scheduled_at' => $this->scheduled_at->clone()->utc()->format('Y-m-d\TH:i:s\Z'),
            'status' => $this->status,
            'venue' => $this->venue,
            'score' => [
                'home' => $this->home_score,
                'away' => $this->away_score,
            ],
        ];
    }
}
