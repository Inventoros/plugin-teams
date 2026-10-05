<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

/**
 * What a Transport reports for one send.
 *
 *  - ok          the platform accepted the message
 *  - retryable   a transient failure (429, 5xx, timeouts); $retryAfter is
 *                the platform's Retry-After in seconds, when it gave one
 *  - permanent   retrying cannot help (revoked webhook, bad token, channel
 *                not found, invalid payload)
 */
final class DeliveryResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly bool $retryable,
        public readonly ?int $statusCode,
        public readonly ?string $error,
        public readonly ?int $retryAfter,
    ) {}

    public static function ok(?int $statusCode = 200): self
    {
        return new self(true, false, $statusCode, null, null);
    }

    public static function retry(?int $statusCode, string $error, ?int $retryAfter = null): self
    {
        return new self(false, true, $statusCode, $error, $retryAfter);
    }

    public static function permanent(?int $statusCode, string $error): self
    {
        return new self(false, false, $statusCode, $error, null);
    }
}
