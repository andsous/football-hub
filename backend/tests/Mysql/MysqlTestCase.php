<?php

namespace Tests\Mysql;

use Tests\TestCase;

abstract class MysqlTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'mysql_testing']);

        $this->artisan('migrate:fresh', [
            '--database' => 'mysql_testing',
            '--force' => true,
        ]);
    }
}
