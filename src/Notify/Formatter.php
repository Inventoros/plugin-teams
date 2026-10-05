<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

/**
 * Turns events into the chat platform's message format (Slack Block Kit,
 * Teams Adaptive Cards). The only Notify piece a new platform must write,
 * together with its Transport.
 */
interface Formatter
{
    /**
     * @return array<string, mixed>
     */
    public function event(Event $event, MessageContext $context): array;

    /**
     * @param  array<int, Event>  $events  oldest first
     * @return array<string, mixed>
     */
    public function digest(array $events, MessageContext $context): array;

    /**
     * @return array<string, mixed>
     */
    public function test(MessageContext $context): array;
}
