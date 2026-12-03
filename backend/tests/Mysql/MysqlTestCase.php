<?php

namespace Tests\Mysql;

use RuntimeException;
use Tests\TestCase;

abstract class MysqlTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'mysql_testing']);

        $database = (string) config('database.connections.mysql_testing.database');
        if ($database !== 'football_hub_testing') {
            throw new RuntimeException('MySQL tests must use football_hub_testing.');
        }

        $this->artisan('migrate:fresh', [
            '--database' => 'mysql_testing',
            '--force' => true,
        ]);
    }
}
