<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

/**
 * Every event type a rule can route, its group, and the filters that make
 * sense for it. Chat-agnostic: copy as is.
 *
 * Filters:
 *  - warehouse  the event's warehouse is one of the chosen ones
 *  - category   the product's category is one of the chosen ones
 *  - quantity   units involved are at least the minimum (absolute value)
 *  - value      money involved is at least the minimum (absolute value)
 *
 * An event without the fact a filter needs (a product-wide low-stock alert
 * has no warehouse) does not pass that filter.
 */
final class EventCatalog
{
    public const STOCK_LOW = 'stock.low';

    public const STOCK_WAREHOUSE_LOW = 'stock.warehouse_low';

    public const STOCK_VARIANT_LOW = 'stock.variant_low';

    public const STOCK_OUT = 'stock.out';

    public const STOCK_ADJUSTED = 'stock.adjusted';

    public const ORDER_CREATED = 'order.created';

    public const ORDER_APPROVED = 'order.approved';

    public const ORDER_SHIPPED = 'order.shipped';

    public const ORDER_CANCELLED = 'order.cancelled';

    public const PO_SENT = 'purchase_order.sent';

    public const PO_RECEIVED = 'purchase_order.received';

    public const APPROVAL_REQUESTED = 'approval.requested';

    public const APPROVAL_DECIDED = 'approval.decided';

    public const RETURN_REQUESTED = 'return.requested';

    public const SHIPMENT_DELIVERED = 'shipment.delivered';

    public const IMPORT_FINISHED = 'import.finished';

    /**
     * type => [group, filters]
     *
     * @var array<string, array{0: string, 1: array<int, string>}>
     */
    private const TYPES = [
        self::STOCK_LOW => ['stock', ['category']],
        self::STOCK_WAREHOUSE_LOW => ['stock', ['warehouse', 'category']],
        self::STOCK_VARIANT_LOW => ['stock', ['category']],
        self::STOCK_OUT => ['stock', ['category']],
        self::STOCK_ADJUSTED => ['stock', ['warehouse', 'category', 'quantity', 'value']],
        self::ORDER_CREATED => ['orders', ['warehouse', 'quantity', 'value']],
        self::ORDER_APPROVED => ['orders', ['warehouse', 'quantity', 'value']],
        self::ORDER_SHIPPED => ['orders', ['warehouse', 'quantity', 'value']],
        self::ORDER_CANCELLED => ['orders', ['warehouse', 'quantity', 'value']],
        self::PO_SENT => ['purchasing', ['quantity', 'value']],
        self::PO_RECEIVED => ['purchasing', ['quantity', 'value']],
        self::APPROVAL_REQUESTED => ['approvals', ['warehouse', 'value']],
        self::APPROVAL_DECIDED => ['approvals', ['warehouse', 'value']],
        self::RETURN_REQUESTED => ['returns', ['warehouse', 'value']],
        self::SHIPMENT_DELIVERED => ['shipping', ['warehouse']],
        self::IMPORT_FINISHED => ['imports', []],
    ];

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return array_keys(self::TYPES);
    }

    public static function exists(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    public static function group(string $type): string
    {
        return self::TYPES[$type][0] ?? 'other';
    }

    /**
     * @return array<int, string>
     */
    public static function filtersFor(string $type): array
    {
        return self::TYPES[$type][1] ?? [];
    }

    /**
     * For the rule editor: [{type, group, filters}].
     *
     * @return array<int, array{type: string, group: string, filters: array<int, string>}>
     */
    public static function describe(): array
    {
        $out = [];

        foreach (self::TYPES as $type => [$group, $filters]) {
            $out[] = ['type' => $type, 'group' => $group, 'filters' => $filters];
        }

        return $out;
    }
}
