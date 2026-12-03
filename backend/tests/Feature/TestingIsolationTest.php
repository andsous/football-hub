<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('feature tests use isolated sqlite memory and array cache', function () {
    expect(getenv('DB_CONNECTION'))->toBe('sqlite')
        ->and(getenv('DB_DATABASE'))->toBe(':memory:')
        ->and(getenv('CACHE_STORE'))->toBe('array')
        ->and(getenv('FOOTBALL_API_TOKEN'))->toBe('test-token')
        ->and(getenv('FOOTBALL_SUPPORTED_COMPETITIONS'))->toBe('PL,BSA')
        ->and(getenv('MYSQL_TESTING_DATABASE'))->toBe('football_hub_testing')
        ->and(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:')
        ->and(config('cache.default'))->toBe('array')
        ->and(config('football.token'))->toBe('test-token');
});
