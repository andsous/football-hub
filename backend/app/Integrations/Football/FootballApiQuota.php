<?php

namespace App\Integrations\Football;

use App\Exceptions\FootballApiQuotaExceededException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class FootballApiQuota
{
    public const ATTEMPTS_KEY = 'football:api:requests';

    public const COOLDOWN_KEY = 'football:api:cooldown';

    public const LOCK_KEY = 'football:api:quota';

    public function assertCanRequest(): void
    {
        if (Cache::has(self::COOLDOWN_KEY)) {
            throw new FootballApiQuotaExceededException('Football-Data.org cooldown is active.');
        }

        $lock = Cache::lock(self::LOCK_KEY, 5);

        if (! $lock->get()) {
            throw new FootballApiQuotaExceededException('Football-Data.org quota lock is busy.');
        }

        try {
            if (RateLimiter::tooManyAttempts(self::ATTEMPTS_KEY, $this->maxAttempts())) {
                throw new FootballApiQuotaExceededException('Football-Data.org local request quota is exhausted.');
            }

            RateLimiter::hit(self::ATTEMPTS_KEY, $this->decaySeconds());
        } finally {
            $lock->release();
        }
    }

    public function activateProviderCooldown(?int $resetSeconds, mixed $retryAfter = null): void
    {
        $seconds = $this->cooldownSeconds($resetSeconds, $retryAfter);

        Cache::put(self::COOLDOWN_KEY, 1, $seconds);
    }

    public function remaining(): int
    {
        if (Cache::has(self::COOLDOWN_KEY)) {
            return 0;
        }

        return RateLimiter::remaining(self::ATTEMPTS_KEY, $this->maxAttempts());
    }

    private function cooldownSeconds(?int $resetSeconds, mixed $retryAfter): int
    {
        if (is_numeric($retryAfter)) {
            return max(1, (int) $retryAfter);
        }

        if (is_string($retryAfter) && trim($retryAfter) !== '') {
            try {
                $seconds = now('UTC')->diffInSeconds(Carbon::parse($retryAfter)->utc(), false);

                if ($seconds > 0) {
                    return $seconds;
                }
            } catch (\Throwable) {
                // Fall through to the observed reset header.
            }
        }

        if ($resetSeconds !== null && $resetSeconds > 0) {
            return $resetSeconds;
        }

        return $this->decaySeconds();
    }

    private function maxAttempts(): int
    {
        return (int) config('football.rate_limit.max_attempts');
    }

    private function decaySeconds(): int
    {
        return (int) config('football.rate_limit.decay_seconds');
    }
}
