<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Inventoros\Plugins\Teams\Models\Channel;

/**
 * Sends one formatted message to one channel. Implementations never throw
 * for HTTP or network failures: they classify them as a DeliveryResult.
 */
interface Transport
{
    /**
     * @param  array<string, mixed>  $message
     */
    public function send(Channel $channel, array $message): DeliveryResult;
}
