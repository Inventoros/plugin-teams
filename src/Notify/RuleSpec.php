<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * What a routing rule asks for, and when its messages go out. Chat-agnostic.
 *
 * Filters only apply to event types that carry the fact they test (see
 * EventCatalog): a rule for low stock and stock adjustments with a minimum
 * quantity of 50 sends every low-stock alert and only the adjustments of 50
 * units or more.
 */
final class RuleSpec
{
    public const DIGEST_OFF = 'off';

    public const DIGEST_HOURLY = 'hourly';

    public const DIGEST_DAILY = 'daily';

    public const DIGESTS = [self::DIGEST_OFF, self::DIGEST_HOURLY, self::DIGEST_DAILY];

    /**
     * @param  array<int, string>  $events
     * @param  array<int, int>  $warehouseIds
     * @param  array<int, int>  $categoryIds
     */
    public function __construct(
        public readonly array $events,
        public readonly array $warehouseIds = [],
        public readonly array $categoryIds = [],
        public readonly ?int $minQuantity = null,
        public readonly ?float $minValue = null,
        public readonly ?QuietHours $quietHours = null,
        public readonly string $digest = self::DIGEST_OFF,
        public readonly int $digestHour = 8,
        public readonly string $timezone = 'UTC',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $filters = (array) ($data['filters'] ?? []);
        $timezone = QuietHours::validTimezone((string) ($data['timezone'] ?? 'UTC'));
        $digest = in_array($data['digest'] ?? null, self::DIGESTS, true) ? $data['digest'] : self::DIGEST_OFF;

        return new self(
            events: array_values(array_filter(array_map('strval', (array) ($data['events'] ?? [])), EventCatalog::exists(...))),
            warehouseIds: array_values(array_map('intval', (array) ($filters['warehouse_ids'] ?? []))),
            categoryIds: array_values(array_map('intval', (array) ($filters['category_ids'] ?? []))),
            minQuantity: isset($filters['min_quantity']) && $filters['min_quantity'] !== '' ? max(0, (int) $filters['min_quantity']) : null,
            minValue: isset($filters['min_value']) && $filters['min_value'] !== '' ? max(0.0, (float) $filters['min_value']) : null,
            quietHours: QuietHours::make($data['quiet_start'] ?? null, $data['quiet_end'] ?? null, $timezone),
            digest: $digest,
            digestHour: max(0, min(23, (int) ($data['digest_hour'] ?? 8))),
            timezone: $timezone,
        );
    }

    public function matches(Event $event): bool
    {
        if (! in_array($event->type, $this->events, true)) {
            return false;
        }

        $applicable = EventCatalog::filtersFor($event->type);

        if ($this->warehouseIds !== [] && in_array('warehouse', $applicable, true)
            && ! in_array($event->fact('warehouse_id'), $this->warehouseIds, true)) {
            return false;
        }

        if ($this->categoryIds !== [] && in_array('category', $applicable, true)
            && ! in_array($event->fact('category_id'), $this->categoryIds, true)) {
            return false;
        }

        if ($this->minQuantity !== null && in_array('quantity', $applicable, true)) {
            $quantity = $event->fact('quantity');
            if ($quantity === null || abs($quantity) < $this->minQuantity) {
                return false;
            }
        }

        if ($this->minValue !== null && in_array('value', $applicable, true)) {
            $value = $event->fact('value');
            if ($value === null || abs((float) $value) < $this->minValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * When a matching event's message may go out: null for now, otherwise
     * the end of the digest window (moved past quiet hours) or the end of
     * the quiet hours $now falls in. UTC.
     */
    public function deliverAfter(CarbonInterface $now): ?CarbonImmutable
    {
        $now = CarbonImmutable::instance($now);
        $quiet = $this->quietHours;

        if ($this->digest !== self::DIGEST_OFF) {
            $at = $this->digestWindowEnd($now);

            return $quiet !== null && $quiet->contains($at) ? $quiet->endAfter($at) : $at;
        }

        if ($quiet !== null && $quiet->contains($now)) {
            return $quiet->endAfter($now);
        }

        return null;
    }

    public function digestWindowEnd(CarbonInterface $now): CarbonImmutable
    {
        $local = CarbonImmutable::instance($now)->setTimezone($this->timezone);

        if ($this->digest === self::DIGEST_HOURLY) {
            return $local->startOfHour()->addHour()->utc();
        }

        $at = $local->setTime($this->digestHour, 0);

        // A missing hour on a spring-forward day normalises to a later
        // time. Apply the requested hour afresh on tomorrow's date.
        return ($at->greaterThan($local) ? $at : $local->addDay()->setTime($this->digestHour, 0))->utc();
    }

    public function isDigest(): bool
    {
        return $this->digest !== self::DIGEST_OFF;
    }
}
