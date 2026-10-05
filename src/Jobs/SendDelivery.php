<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Inventoros\Plugins\Teams\Notify\Sender;

/**
 * Sends one delivery. Retries are the delivery's own (Sender records each
 * attempt and its backoff in the log, then this job queues itself again with
 * that delay), so the job itself is tried once.
 */
final class SendDelivery implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $deliveryId) {}

    public function handle(Sender $sender): void
    {
        $delay = $sender->send($this->deliveryId);

        // The sync driver ignores delays: leave the retry to the scheduler's
        // flush (teams:flush), which picks it up once next_attempt_at passes.
        if ($delay !== null && config('queue.default') !== 'sync') {
            self::dispatch($this->deliveryId)->delay(now()->addSeconds($delay));
        }
    }
}
