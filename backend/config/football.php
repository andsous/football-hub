<?php

$supported = array_values(array_filter(array_map(
    static fn (string $code): string => strtoupper(trim($code)),
    explode(',', (string) env('FOOTBALL_SUPPORTED_COMPETITIONS', 'BSA,PL,PD,BL1,SA')),
)));

return [

    'base_url' => rtrim((string) env('FOOTBALL_API_BASE_URL', 'https://api.football-data.org/v4'), '/'),

    'token' => env('FOOTBALL_API_TOKEN'),

    'timeout' => (int) env('FOOTBALL_API_TIMEOUT', 10),

    'connect_timeout' => (int) env('FOOTBALL_API_CONNECT_TIMEOUT', 3),

    'past_days' => (int) env('FOOTBALL_PAST_DAYS', 30),

    'future_days' => (int) env('FOOTBALL_FUTURE_DAYS', 30),

    'supported_competitions' => $supported !== [] ? $supported : ['BSA', 'PL', 'PD', 'BL1', 'SA'],

    'ttl' => [
        'championships' => (int) env('FOOTBALL_CACHE_TTL_CHAMPIONSHIPS', 86400),
        'teams' => (int) env('FOOTBALL_CACHE_TTL_TEAMS', 86400),
        'championship_matches' => (int) env('FOOTBALL_CACHE_TTL_CHAMPIONSHIP_MATCHES', 600),
        'team_matches' => (int) env('FOOTBALL_CACHE_TTL_TEAM_MATCHES', 600),
    ],

    'rate_limit' => [
        'max_attempts' => (int) env('FOOTBALL_API_RATE_LIMIT', 10),
        'decay_seconds' => (int) env('FOOTBALL_API_RATE_DECAY', 60),
    ],

    'lock_seconds' => (int) env('FOOTBALL_SYNC_LOCK_SECONDS', 30),

    'lock_wait_seconds' => (int) env('FOOTBALL_SYNC_LOCK_WAIT_SECONDS', 1),

    'search' => [
        'query_max_length' => (int) env('FOOTBALL_SEARCH_QUERY_MAX_LENGTH', 64),
        'limit' => (int) env('FOOTBALL_SEARCH_LIMIT', 20),
    ],

];
