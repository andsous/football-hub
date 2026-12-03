<?php

declare(strict_types=1);

/**
 * Docker Compose exports DB_CONNECTION=mysql and CACHE_STORE=database.
 * PHPUnit <env> does not override existing variables unless force is honored.
 * Pin the testing process before Laravel boots so Feature tests never touch football_hub.
 */
$testingEnv = [
    'APP_ENV' => 'testing',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'FOOTBALL_API_TOKEN' => 'test-token',
    'FOOTBALL_SUPPORTED_COMPETITIONS' => 'PL,BSA',
    'MYSQL_TESTING_DATABASE' => 'football_hub_testing',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
];

foreach ($testingEnv as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require dirname(__DIR__).'/vendor/autoload.php';
