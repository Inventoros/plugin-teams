<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

/**
 * Retry schedule for transient failures: 30 s, 2 min, 8 min, 32 min, then
 * hourly, for at most MAX_ATTEMPTS attempts in total. A Retry-After from the
 * platform (429) is honoured as given, capped at an hour.
 */
final class Backoff
{
    public const MAX_ATTEMPTS = 6;

    public const BASE_SECONDS = 30;

    public const CAP_SECONDS = 3600;

    /**
     * Seconds to wait after the $attempt-th attempt failed (1-based).
     */
    public static function delay(int $attempt, ?int $retryAfter = null): int
    {
        if ($retryAfter !== null && $retryAfter > 0) {
            return min($retryAfter, self::CAP_SECONDS);
        }

        $attempt = max(1, $attempt);

        return (int) min(self::CAP_SECONDS, self::BASE_SECONDS * (4 ** ($attempt - 1)));
    }

    public static function exhausted(int $attempts): bool
    {
        return $attempts >= self::MAX_ATTEMPTS;
    }
}
