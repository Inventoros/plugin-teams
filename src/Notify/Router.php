<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\RoutedEvent;
use Inventoros\Plugins\Teams\Models\Rule;

/**
 * Stores an event once and creates one delivery per matching rule.
 *
 *  - The event is inserted with insertOrIgnore under the unique
 *    (organization_id, dedupe_key) index: a second copy of the same event
 *    (a hook fired twice, a retried job) inserts nothing and routes nothing.
 *  - Each delivery is pending (send now) or held until its digest window or
 *    quiet hours end. (rule_id, event_id) is unique as well.
 */
final class Router
{
    /**
     * @return array<int, int> ids of deliveries to send now
     */
    public function route(Event $event, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        $inserted = RoutedEvent::query()->insertOrIgnore([
            'organization_id' => $event->organizationId,
            'type' => $event->type,
            'dedupe_key' => mb_substr($event->dedupeKey, 0, 191),
            'payload' => json_encode($event->toArray(), JSON_THROW_ON_ERROR),
            'occurred_at' => $event->occurredAt->utc(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted === 0) {
            return [];
        }

        $stored = RoutedEvent::query()
            ->forOrganization($event->organizationId)
            ->where('dedupe_key', mb_substr($event->dedupeKey, 0, 191))
            ->firstOrFail();

        $rules = Rule::query()
            ->forOrganization($event->organizationId)
            ->where('is_active', true)
            ->with('channel')
            ->orderBy('id')
            ->get()
            ->filter(fn (Rule $rule): bool => $rule->channel !== null && $rule->channel->is_active && $rule->spec()->matches($event));

        $send = [];

        DB::transaction(function () use ($rules, $stored, $event, $now, &$send): void {
            foreach ($rules as $rule) {
                $after = $rule->spec()->deliverAfter($now);

                $delivery = Delivery::create([
                    'organization_id' => $event->organizationId,
                    'channel_id' => $rule->channel_id,
                    'rule_id' => $rule->id,
                    'event_id' => $stored->id,
                    'kind' => Delivery::KIND_EVENT,
                    'status' => $after === null ? Delivery::PENDING : Delivery::HELD,
                    'summary' => mb_substr($event->title, 0, 255),
                    'deliver_after' => $after,
                ]);

                if ($after === null) {
                    $send[] = $delivery->id;
                }
            }
        });

        return $send;
    }
}
