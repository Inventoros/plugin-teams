<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Console;

use Illuminate\Console\Command;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\RoutedEvent;

/**
 * Daily: drop delivery log rows and events older than the retention period.
 * Dead deliveries are kept three times as long, so they can still be
 * resent. Nothing outside the plugin's own tables is touched.
 */
final class PruneCommand extends Command
{
    protected $signature = 'teams:prune {--days=30 : Keep sent deliveries and events this many days}';

    protected $description = 'Prune old Microsoft Teams delivery log rows and events';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deliveries = Delivery::query()
            ->whereIn('status', [Delivery::SENT, Delivery::BATCHED])
            ->where('updated_at', '<', $cutoff)
            ->delete();

        $deliveries += Delivery::query()
            ->where('status', Delivery::DEAD)
            ->where('updated_at', '<', now()->subDays($days * 3))
            ->delete();

        $events = RoutedEvent::query()
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(function ($q): void {
                $q->selectRaw('1')->from('plg_teams_deliveries')->whereColumn('plg_teams_deliveries.event_id', 'plg_teams_events.id');
            })
            ->delete();

        $this->info("Pruned {$deliveries} deliveries and {$events} events.");

        return self::SUCCESS;
    }
}
