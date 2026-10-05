<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Inventoros\Plugins\Teams\Events\EventBuilder;
use Inventoros\Plugins\Teams\Notify\Router;

/**
 * Builds the event a hook announced, stores it once and creates its
 * deliveries. Idempotent: running it again for the same dedupe key routes
 * nothing (Router), so a retried job never sends twice.
 */
final class RouteEvent implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array<string, mixed>  $facts
     */
    public function __construct(
        public readonly string $type,
        public readonly int $organizationId,
        public readonly string $dedupeKey,
        public readonly array $facts,
        public readonly string $occurredAt,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(EventBuilder $builder, Router $router): void
    {
        $event = $builder->build($this->type, $this->organizationId, $this->dedupeKey, $this->facts, CarbonImmutable::parse($this->occurredAt));

        if ($event === null) {
            return;
        }

        foreach ($router->route($event) as $deliveryId) {
            SendDelivery::dispatch($deliveryId);
        }
    }
}
