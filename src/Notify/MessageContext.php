<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

/**
 * What a formatter may need beyond the event: who it is for and what the
 * destination supports.
 */
final class MessageContext
{
    public function __construct(
        public readonly string $organizationName,
        public readonly string $appUrl,
        public readonly bool $interactive = false,
        public readonly ?string $digestPeriod = null,
        public readonly ?string $logUrl = null,
    ) {}
}
