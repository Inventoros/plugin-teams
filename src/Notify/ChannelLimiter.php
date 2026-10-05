<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Illuminate\Support\Facades\RateLimiter;
use Inventoros\Plugins\Teams\Models\Channel;

/**
 * Per-channel send rate (messages per minute, set on the channel), so a
 * burst of events never floods a channel or trips the platform's own limit.
 */
final class ChannelLimiter
{
    public function __construct(private readonly string $prefix = 'plg:teams:rate:') {}

    /**
     * Take one slot. Returns 0 when the message may go now, otherwise the
     * seconds until a slot frees up (nothing is taken then).
     */
    public function reserve(Channel $channel): int
    {
        $key = $this->prefix.$channel->id;
        $perMinute = max(1, (int) $channel->rate_per_minute);

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            return max(1, RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 60);

        return 0;
    }
}
