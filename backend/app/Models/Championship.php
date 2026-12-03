<?php

namespace App\Models;

use Database\Factories\ChampionshipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['external_id', 'name', 'code', 'emblem_url', 'country'])]
class Championship extends Model
{
    /** @use HasFactory<ChampionshipFactory> */
    use HasFactory;

    /**
     * @return HasMany<FootballMatch, $this>
     */
    public function matches(): HasMany
    {
        return $this->hasMany(FootballMatch::class);
    }
}
