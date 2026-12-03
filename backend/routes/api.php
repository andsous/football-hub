<?php

use App\Http\Controllers\Api\ChampionshipController;
use App\Http\Controllers\Api\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
    ]);
});

Route::get('/championships', [ChampionshipController::class, 'index']);
Route::get('/championships/{id}/fixtures', [ChampionshipController::class, 'fixtures'])->whereNumber('id');
Route::get('/championships/{id}/results', [ChampionshipController::class, 'results'])->whereNumber('id');

Route::get('/teams/search', [TeamController::class, 'search']);
Route::get('/teams/{id}/fixtures', [TeamController::class, 'fixtures'])->whereNumber('id');
Route::get('/teams/{id}/results', [TeamController::class, 'results'])->whereNumber('id');
