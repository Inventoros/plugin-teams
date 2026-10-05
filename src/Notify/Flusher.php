<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inventoros\Plugins\Teams\Models\Delivery;

/**
 * Runs every minute from the scheduler.
 *
 *  - Held deliveries whose time has come are released: per rule and
 *    channel, one held event becomes a normal message (quiet hours ended);
 *    several, or any number under a digest rule, become one digest
 *    delivery that carries them (status batched, digest_id).
 *  - Safety net for lost queue jobs: retrying deliveries past their time,
 *    pending ones queued more than five minutes ago, and sending ones a
 *    crashed worker left behind are queued again. The Sender's claim makes
 *    a duplicate harmless.
 *
 * Returns the delivery ids to queue.
 */
final class Flusher
{
    public const DIGEST_LIMIT = 200;

    /**
     * @return array<int, int>
     */
    public function flush(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $send = [];

        $due = Delivery::query()
            ->where('status', Delivery::HELD)
            ->where('deliver_after', '<=', $now)
            ->with('rule')
            ->orderBy('id')
            ->limit(5000)
            ->get()
            ->groupBy(fn (Delivery $d): string => $d->organization_id.':'.$d->channel_id.':'.($d->rule_id ?? 0));

        foreach ($due as $group) {
            /** @var \Illuminate\Support\Collection<int, Delivery> $group */
            $first = $group->first();
            $digestRule = $first->rule !== null && $first->rule->spec()->isDigest();

            if ($group->count() === 1 && ! $digestRule) {
                $released = Delivery::query()->whereKey($first->id)->where('status', Delivery::HELD)
                    ->update(['status' => Delivery::PENDING, 'updated_at' => $now]);
                if ($released === 1) {
                    $send[] = $first->id;
                }

                continue;
            }

            foreach ($group->chunk(self::DIGEST_LIMIT) as $chunk) {
                $send[] = DB::transaction(function () use ($chunk, $first, $now): int {
                    $digest = Delivery::create([
                        'organization_id' => $first->organization_id,
                        'channel_id' => $first->channel_id,
                        'rule_id' => $first->rule_id,
                        'event_id' => null,
                        'kind' => Delivery::KIND_DIGEST,
                        'status' => Delivery::PENDING,
                        'summary' => trans_choice('teams::messages.digest.summary', $chunk->count(), ['count' => $chunk->count()]),
                    ]);

                    Delivery::query()
                        ->whereIn('id', $chunk->pluck('id'))
                        ->where('status', Delivery::HELD)
                        ->update(['status' => Delivery::BATCHED, 'digest_id' => $digest->id, 'updated_at' => $now]);

                    return $digest->id;
                });
            }
        }

        Delivery::query()
            ->where('status', Delivery::SENDING)
            ->where('updated_at', '<=', $now->subMinutes(15))
            ->update(['status' => Delivery::RETRYING, 'next_attempt_at' => $now, 'updated_at' => $now]);

        $stale = Delivery::query()
            ->where(function ($q) use ($now): void {
                $q->where(fn ($r) => $r->where('status', Delivery::RETRYING)->where('next_attempt_at', '<=', $now->subMinute()))
                    ->orWhere(fn ($p) => $p->where('status', Delivery::PENDING)->where('updated_at', '<=', $now->subMinutes(5)));
            })
            ->orderBy('id')
            ->limit(500)
            ->pluck('id')
            ->all();

        return array_values(array_unique([...$send, ...array_map('intval', $stale)]));
    }
}
