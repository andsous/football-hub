<?php

$supported = array_values(array_filter(array_map(
    static fn (string $code): string => strtoupper(trim($code)),
    explode(',', (string) env('FOOTBALL_SUPPORTED_COMPETITIONS', 'PL,BSA')),
)));

return [

    'base_url' => rtrim((string) env('FOOTBALL_API_BASE_URL', 'https://api.football-data.org/v4'), '/'),

    'token' => env('FOOTBALL_API_TOKEN'),

    'timeout' => (int) env('FOOTBALL_API_TIMEOUT', 10),

    'connect_timeout' => (int) env('FOOTBALL_API_CONNECT_TIMEOUT', 3),

    'past_days' => (int) env('FOOTBALL_PAST_DAYS', 30),

    'future_days' => (int) env('FOOTBALL_FUTURE_DAYS', 30),

    'supported_competitions' => $supported !== [] ? $supported : ['PL', 'BSA'],

];
