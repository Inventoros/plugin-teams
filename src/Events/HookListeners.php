<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Events;

use Inventoros\Plugins\Teams\Notify\EventCatalog as E;

/**
 * Core hooks to plugin events. Each callback reads a few attributes the
 * hook already handed over (no queries) and passes them to the Intake; the
 * queued RouteEvent job loads names and builds the message.
 *
 * Domain hooks (order_*, purchase_order_*, stock_changed, ...) fire after
 * commit from every surface: web, REST, GraphQL, MCP, imports and commands.
 * approval_requested, approval_decided and import_finished exist on cores
 * with Inventoros#252; on older cores those callbacks are simply never
 * called (see CoreSupport).
 *
 * Dedupe keys name one occurrence: an order is created once, a purchase
 * order is sent once, an approval request is identified by its request
 * time. Stock alerts carry the quantity and a 15-minute window.
 */
final class HookListeners
{
    private const ALERT_WINDOW = 900;

    public static function register(): void
    {
        add_action('low_stock_alert', static function ($product): void {
            self::stockAlert(E::STOCK_LOW, $product);
        });

        add_action('out_of_stock_alert', static function ($product): void {
            self::stockAlert(E::STOCK_OUT, $product);
        });

        add_action('variant_low_stock_alert', static function ($variant): void {
            $stock = (int) $variant->stock;
            $key = 'variant:'.$variant->id.':'.$stock;

            Intake::capture(E::STOCK_VARIANT_LOW, (int) $variant->organization_id, E::STOCK_VARIANT_LOW.':'.$key.':'.self::bucket(), [
                'variant_id' => (int) $variant->id,
                'product_id' => (int) $variant->product_id,
                'stock' => $stock,
                'minimum' => $variant->min_stock !== null ? (int) $variant->min_stock : null,
                'window_key' => $key,
            ], self::ALERT_WINDOW);
        });

        add_action('warehouse_low_stock_alert', static function ($product, $warehouse, $onHand): void {
            $key = 'product:'.$product->id.':warehouse:'.$warehouse->id.':'.(int) $onHand;

            Intake::capture(E::STOCK_WAREHOUSE_LOW, (int) $product->organization_id, E::STOCK_WAREHOUSE_LOW.':'.$key.':'.self::bucket(), [
                'product_id' => (int) $product->id,
                'warehouse_id' => (int) $warehouse->id,
                'on_hand' => (int) $onHand,
                'window_key' => $key,
            ], self::ALERT_WINDOW);
        });

        add_action('stock_adjusted', static function ($adjustment, $product = null): void {
            Intake::capture(E::STOCK_ADJUSTED, (int) $adjustment->organization_id, E::STOCK_ADJUSTED.':'.$adjustment->id, [
                'adjustment_id' => (int) $adjustment->id,
            ]);
        });

        add_action('order_created', static function ($order, $user = null): void {
            $organizationId = (int) $order->organization_id;
            Intake::capture(E::ORDER_CREATED, $organizationId, E::ORDER_CREATED.':'.$order->id, ['order_id' => (int) $order->id]);

            if (self::status($order->approval_status ?? null) === 'pending') {
                Intake::capture(E::APPROVAL_REQUESTED, $organizationId, E::APPROVAL_REQUESTED.':sales_order:'.$order->id, [
                    'approval_type' => 'sales_order',
                    'approval_id' => (int) $order->id,
                ]);
            }
        });

        add_action('order_approved', static function ($order, $user = null): void {
            $organizationId = (int) $order->organization_id;
            Intake::capture(E::ORDER_APPROVED, $organizationId, E::ORDER_APPROVED.':'.$order->id, ['order_id' => (int) $order->id]);
            self::salesOrderDecided($order, 'approved', $user);
        });

        add_action('order_rejected', static function ($order, $user = null): void {
            self::salesOrderDecided($order, 'rejected', $user);
        });

        add_action('order_status_changed', static function ($order, $old, $new, $user = null): void {
            $status = self::status($new);
            $type = match ($status) {
                'shipped' => E::ORDER_SHIPPED,
                'cancelled' => E::ORDER_CANCELLED,
                default => null,
            };

            if ($type !== null) {
                Intake::capture($type, (int) $order->organization_id, $type.':'.$order->id, ['order_id' => (int) $order->id]);
            }
        });

        $poSent = static function ($purchaseOrder, $user = null): void {
            if (self::status($purchaseOrder->status ?? null) === 'sent') {
                Intake::capture(E::PO_SENT, (int) $purchaseOrder->organization_id, E::PO_SENT.':'.$purchaseOrder->id, [
                    'purchase_order_id' => (int) $purchaseOrder->id,
                ]);
            }
        };
        add_action('purchase_order_created', $poSent);
        add_action('purchase_order_updated', $poSent);

        add_action('purchase_order_received', static function ($purchaseOrder, $user = null): void {
            Intake::capture(E::PO_RECEIVED, (int) $purchaseOrder->organization_id, E::PO_RECEIVED.':'.$purchaseOrder->id, [
                'purchase_order_id' => (int) $purchaseOrder->id,
            ]);
        });

        add_action('approval_requested', static function ($approval, $subject = null, $user = null): void {
            $type = (string) ($approval['type'] ?? '');
            $id = (int) ($approval['id'] ?? 0);

            Intake::capture(E::APPROVAL_REQUESTED, (int) ($subject?->organization_id ?? 0), E::APPROVAL_REQUESTED.':'.$type.':'.$id.':'.($approval['requested_at'] ?? ''), [
                'approval_type' => $type,
                'approval_id' => $id,
            ]);
        });

        add_action('approval_decided', static function ($approval, $subject = null, $decision = null, $user = null, $notes = null): void {
            $type = (string) ($approval['type'] ?? '');
            $id = (int) ($approval['id'] ?? 0);

            Intake::capture(E::APPROVAL_DECIDED, (int) ($subject?->organization_id ?? 0), E::APPROVAL_DECIDED.':'.$type.':'.$id.':'.($approval['approved_at'] ?? ''), [
                'approval_type' => $type,
                'approval_id' => $id,
                'decision' => (string) $decision,
                'decided_by' => $user?->name,
                'notes' => $notes,
            ]);
        });

        add_action('return_created', static function ($return, $user = null): void {
            Intake::capture(E::RETURN_REQUESTED, (int) $return->organization_id, E::RETURN_REQUESTED.':'.$return->id, ['return_id' => (int) $return->id]);
        });

        add_action('shipment_delivered', static function ($shipment): void {
            Intake::capture(E::SHIPMENT_DELIVERED, (int) $shipment->organization_id, E::SHIPMENT_DELIVERED.':'.$shipment->id, ['shipment_id' => (int) $shipment->id]);
        });

        add_action('import_finished', static function ($type, $organizationId, $user = null, $result = []): void {
            $result = (array) $result;
            $stats = array_filter((array) ($result['stats'] ?? []), static fn ($v) => is_int($v) || is_float($v));
            $key = E::IMPORT_FINISHED.':'.$type.':'.($user?->id ?? 0).':'.($result['status'] ?? '').':'.sha1(json_encode($stats).'|'.now()->format('YmdHi'));

            Intake::capture(E::IMPORT_FINISHED, (int) $organizationId, $key, [
                'import_type' => (string) $type,
                'status' => (string) ($result['status'] ?? 'completed'),
                'queued' => (bool) ($result['queued'] ?? false),
                'stats' => $stats,
                'user' => $user?->name,
            ]);
        });
    }

    private static function stockAlert(string $type, $product): void
    {
        $stock = (int) $product->stock;
        $key = 'product:'.$product->id.':'.$stock;

        Intake::capture($type, (int) $product->organization_id, $type.':'.$key.':'.self::bucket(), [
            'product_id' => (int) $product->id,
            'stock' => $stock,
            'minimum' => $product->min_stock !== null ? (int) $product->min_stock : null,
            'category_id' => $product->category_id !== null ? (int) $product->category_id : null,
            'window_key' => $key,
        ], self::ALERT_WINDOW);
    }

    private static function salesOrderDecided($order, string $decision, $user): void
    {
        Intake::capture(E::APPROVAL_DECIDED, (int) $order->organization_id, E::APPROVAL_DECIDED.':sales_order:'.$order->id.':'.$decision, [
            'approval_type' => 'sales_order',
            'approval_id' => (int) $order->id,
            'decision' => $decision,
            'decided_by' => $user?->name,
            'notes' => $order->approval_notes ?? null,
        ]);
    }

    private static function status(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }

    private static function bucket(): string
    {
        return (string) intdiv(time(), self::ALERT_WINDOW);
    }
}
