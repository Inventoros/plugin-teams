<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Console;

use Illuminate\Console\Command;
use Inventoros\Plugins\Teams\Jobs\SendDelivery;
use Inventoros\Plugins\Teams\Notify\Flusher;

/**
 * Every minute: release digests and messages held for quiet hours, and
 * queue again any delivery a lost job left behind.
 */
final class FlushCommand extends Command
{
    protected $signature = 'teams:flush';

    protected $description = 'Send due Microsoft Teams digests and held messages, and requeue stalled deliveries';

    public function handle(Flusher $flusher): int
    {
        $ids = $flusher->flush();

        foreach ($ids as $id) {
            SendDelivery::dispatch($id);
        }

        $this->info(count($ids).' deliveries queued.');

        return self::SUCCESS;
    }
}
