<?php

namespace App\Exceptions;

use RuntimeException;

class FootballApiException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?int $requestsAvailableMinute = null,
        public readonly ?int $requestCounterResetSeconds = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
