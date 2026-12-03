<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $connection = getenv('DB_CONNECTION') ?: (string) ($_ENV['DB_CONNECTION'] ?? '');
        $database = getenv('DB_DATABASE') ?: (string) ($_ENV['DB_DATABASE'] ?? '');
        $token = getenv('FOOTBALL_API_TOKEN') ?: (string) ($_ENV['FOOTBALL_API_TOKEN'] ?? '');
        $mysqlTesting = getenv('MYSQL_TESTING_DATABASE') ?: (string) ($_ENV['MYSQL_TESTING_DATABASE'] ?? '');

        if ($database === 'football_hub' || ($connection === 'mysql' && $database !== ':memory:')) {
            throw new RuntimeException('Tests must not use the development database football_hub.');
        }

        if ($mysqlTesting === 'football_hub') {
            throw new RuntimeException('MySQL tests must not target football_hub.');
        }

        if ($token !== 'test-token') {
            throw new RuntimeException('Tests must not use the live Football-Data.org token.');
        }

        parent::setUp();
    }
}
