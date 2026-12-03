<?php

namespace App\Enums;

enum DataSource: string
{
    case Cache = 'cache';
    case Live = 'live';
    case Database = 'database';
}
