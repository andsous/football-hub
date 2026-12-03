<?php

namespace App\Exceptions;

class FootballApiHttpException extends FootballApiException
{
    public function __construct(
        public readonly int $statusCode,
        string $message = '',
        ?\Throwable $previous = null,
        ?int $requestsAvailableMinute = null,
        ?int $requestCounterResetSeconds = null,
    ) {
        parent::__construct(
            $message !== '' ? $message : "Football-Data.org returned HTTP {$statusCode}.",
            $statusCode,
            $previous,
            $requestsAvailableMinute,
            $requestCounterResetSeconds,
        );
    }
}
