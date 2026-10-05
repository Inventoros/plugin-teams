<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Teams;

use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Notify\DeliveryResult;
use Inventoros\Plugins\Teams\Notify\Transport;

/**
 * Sends to a channel's Workflows webhook.
 */
final class TeamsTransport implements Transport
{
    public function __construct(private readonly TeamsApi $api) {}

    public function send(Channel $channel, array $message): DeliveryResult
    {
        if ($channel->kind !== Channel::KIND_WORKFLOW || ! $channel->webhook_url) {
            return DeliveryResult::permanent(null, 'not_configured');
        }

        return $this->api->postWorkflow((string) $channel->webhook_url, $message);
    }
}
