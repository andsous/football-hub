<?php

use Tests\Mysql\MysqlTestCase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature', 'Unit');

pest()->extend(MysqlTestCase::class)
    ->in('Mysql');
