<?php

namespace App\Integrations\Football;

final class FootballApiResult
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        public readonly array $body,
        public readonly ?int $requestsAvailableMinute,
        public readonly ?int $requestCounterResetSeconds,
    ) {}
}
