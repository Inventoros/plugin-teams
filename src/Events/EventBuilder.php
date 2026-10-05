<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Events;

use App\Models\Inventory\Product;
use App\Models\Inventory\ProductCategory;
use App\Models\Inventory\ProductVariant;
use App\Models\Inventory\StockAdjustment;
use App\Models\Inventory\StockAdjustmentRequest;
use App\Models\Inventory\StockTransfer;
use App\Models\Order\Order;
use App\Models\Order\ReturnOrder;
use App\Models\Purchasing\PurchaseOrder;
use App\Models\Shipping\Shipment;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Inventoros\Plugins\Teams\Notify\Event;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Throwable;

/**
 * Builds a full Event from the facts a hook callback captured: loads the
 * record (always inside the event's organization, never through the
 * signed-in user's scope, which a queue worker does not have), names,
 * amounts and the deep link back to Inventoros.
 *
 * Returns null when the record no longer exists in that organization.
 */
final class EventBuilder
{
    /**
     * @param  array<string, mixed>  $facts
     */
    public function build(string $type, int $organizationId, string $dedupeKey, array $facts, CarbonImmutable $occurredAt): ?Event
    {
        $make = fn (string $title, string $summary, ?string $url, array $fields, array $eventFacts, ?array $approval = null): Event => new Event(
            type: $type,
            organizationId: $organizationId,
            dedupeKey: $dedupeKey,
            title: $title,
            summary: $summary,
            url: $url,
            fields: array_filter(array_map(static fn ($v) => $v === null ? '' : (string) $v, $fields), static fn ($v) => $v !== ''),
            facts: $eventFacts,
            occurredAt: $occurredAt,
            approval: $approval,
        );

        return match ($type) {
            E::STOCK_LOW, E::STOCK_OUT => $this->productAlert($make, $type, $organizationId, $facts),
            E::STOCK_VARIANT_LOW => $this->variantAlert($make, $organizationId, $facts),
            E::STOCK_WAREHOUSE_LOW => $this->warehouseAlert($make, $organizationId, $facts),
            E::STOCK_ADJUSTED => $this->adjustment($make, $organizationId, $facts),
            E::ORDER_CREATED, E::ORDER_APPROVED, E::ORDER_SHIPPED, E::ORDER_CANCELLED => $this->order($make, $type, $organizationId, $facts),
            E::PO_SENT, E::PO_RECEIVED => $this->purchaseOrder($make, $type, $organizationId, $facts),
            E::APPROVAL_REQUESTED, E::APPROVAL_DECIDED => $this->approval($make, $type, $organizationId, $facts),
            E::RETURN_REQUESTED => $this->returnOrder($make, $organizationId, $facts),
            E::SHIPMENT_DELIVERED => $this->shipment($make, $organizationId, $facts),
            E::IMPORT_FINISHED => $this->import($make, $facts),
            default => null,
        };
    }

    private function productAlert(\Closure $make, string $type, int $org, array $facts): ?Event
    {
        $product = $this->find(Product::class, $org, $facts['product_id'] ?? null);
        if (! $product instanceof Product) {
            return null;
        }

        $stock = (int) ($facts['stock'] ?? $product->stock);
        $title = __($type === E::STOCK_OUT ? 'teams::messages.titles.out_of_stock' : 'teams::messages.titles.low_stock', ['name' => $product->name]);

        return $make(
            $title,
            __('teams::messages.summaries.on_hand', ['quantity' => $stock, 'minimum' => $facts['minimum'] ?? $product->min_stock ?? 0]),
            $this->route('products.show', $product->id),
            ['sku' => $product->sku, 'on_hand' => $stock, 'minimum' => $facts['minimum'] ?? $product->min_stock, 'category' => $this->categoryName($org, $product->category_id)],
            ['category_id' => $product->category_id !== null ? (int) $product->category_id : null, 'quantity' => $stock],
        );
    }

    private function variantAlert(\Closure $make, int $org, array $facts): ?Event
    {
        $variant = $this->find(ProductVariant::class, $org, $facts['variant_id'] ?? null);
        if (! $variant instanceof ProductVariant) {
            return null;
        }

        $product = $this->find(Product::class, $org, $variant->product_id);
        $name = trim(($product?->name ?? '').' ('.$variant->title.')');
        $stock = (int) ($facts['stock'] ?? $variant->stock);

        return $make(
            __('teams::messages.titles.low_stock', ['name' => $name]),
            __('teams::messages.summaries.on_hand', ['quantity' => $stock, 'minimum' => $facts['minimum'] ?? $variant->min_stock ?? 0]),
            $product ? $this->route('products.show', $product->id) : null,
            ['sku' => $variant->sku ?? $product?->sku, 'on_hand' => $stock, 'minimum' => $facts['minimum'] ?? $variant->min_stock, 'category' => $this->categoryName($org, $product?->category_id)],
            ['category_id' => $product?->category_id !== null ? (int) $product->category_id : null, 'quantity' => $stock],
        );
    }

    private function warehouseAlert(\Closure $make, int $org, array $facts): ?Event
    {
        $product = $this->find(Product::class, $org, $facts['product_id'] ?? null);
        $warehouse = $this->find(Warehouse::class, $org, $facts['warehouse_id'] ?? null);
        if (! $product instanceof Product || ! $warehouse instanceof Warehouse) {
            return null;
        }

        $onHand = (int) ($facts['on_hand'] ?? 0);

        return $make(
            __('teams::messages.titles.warehouse_low_stock', ['name' => $product->name, 'warehouse' => $warehouse->name]),
            __('teams::messages.summaries.warehouse_on_hand', ['quantity' => $onHand, 'warehouse' => $warehouse->name]),
            $this->route('products.show', $product->id),
            ['sku' => $product->sku, 'warehouse' => $warehouse->name, 'on_hand' => $onHand, 'category' => $this->categoryName($org, $product->category_id)],
            ['warehouse_id' => (int) $warehouse->id, 'category_id' => $product->category_id !== null ? (int) $product->category_id : null, 'quantity' => $onHand],
        );
    }

    private function adjustment(\Closure $make, int $org, array $facts): ?Event
    {
        $adjustment = $this->find(StockAdjustment::class, $org, $facts['adjustment_id'] ?? null);
        if (! $adjustment instanceof StockAdjustment) {
            return null;
        }

        $product = $this->find(Product::class, $org, $adjustment->product_id);
        $variant = $adjustment->product_variant_id ? $this->find(ProductVariant::class, $org, $adjustment->product_variant_id) : null;
        $location = $adjustment->location_id ? $adjustment->location()->withoutGlobalScopes()->first() : null;
        $warehouseId = $location?->warehouse_id !== null ? (int) $location->warehouse_id : null;
        $warehouse = $warehouseId ? $this->find(Warehouse::class, $org, $warehouseId) : null;

        $quantity = (int) $adjustment->adjustment_quantity;
        $unit = $variant?->purchase_price ?? $variant?->price ?? $product?->purchase_price ?? $product?->price;
        $value = $unit !== null ? round(abs($quantity) * (float) $unit, 2) : null;
        $name = trim(($product?->name ?? '?').($variant ? ' ('.$variant->title.')' : ''));
        $signed = $quantity > 0 ? '+'.$quantity : (string) $quantity;

        return $make(
            __('teams::messages.titles.adjusted', ['name' => $name, 'quantity' => $signed]),
            __('teams::messages.summaries.adjusted', ['before' => $adjustment->quantity_before, 'after' => $adjustment->quantity_after]),
            $product ? $this->route('products.show', $product->id) : null,
            [
                'sku' => $variant?->sku ?? $product?->sku,
                'adjustment_type' => $adjustment->type,
                'reason' => $adjustment->reason,
                'location' => $location?->name,
                'warehouse' => $warehouse?->name,
                'value' => $value !== null ? $this->money($value, $product?->currency) : null,
                'by' => $adjustment->user_id ? $adjustment->user()->value('name') : null,
            ],
            [
                'warehouse_id' => $warehouseId,
                'category_id' => $product?->category_id !== null ? (int) $product->category_id : null,
                'quantity' => abs($quantity),
                'value' => $value,
            ],
        );
    }

    private function order(\Closure $make, string $type, int $org, array $facts): ?Event
    {
        $order = $this->find(Order::class, $org, $facts['order_id'] ?? null);
        if (! $order instanceof Order) {
            return null;
        }

        $units = (int) $order->items()->sum('quantity');
        $warehouse = $order->warehouse_id ? $this->find(Warehouse::class, $org, $order->warehouse_id) : null;
        $key = match ($type) {
            E::ORDER_APPROVED => 'order_approved',
            E::ORDER_SHIPPED => 'order_shipped',
            E::ORDER_CANCELLED => 'order_cancelled',
            default => 'order_created',
        };

        return $make(
            __('teams::messages.titles.'.$key, ['number' => $order->order_number]),
            __('teams::messages.summaries.order', ['customer' => $order->customer_name ?: __('teams::messages.no_customer'), 'total' => $this->money((float) $order->total, $order->currency)]),
            $this->route('orders.show', $order->id),
            [
                'customer' => $order->customer_name,
                'total' => $this->money((float) $order->total, $order->currency),
                'units' => $units,
                'warehouse' => $warehouse?->name,
                'status' => $this->enum($order->status),
            ],
            ['warehouse_id' => $order->warehouse_id !== null ? (int) $order->warehouse_id : null, 'quantity' => $units, 'value' => (float) $order->total],
        );
    }

    private function purchaseOrder(\Closure $make, string $type, int $org, array $facts): ?Event
    {
        $po = $this->find(PurchaseOrder::class, $org, $facts['purchase_order_id'] ?? null);
        if (! $po instanceof PurchaseOrder) {
            return null;
        }

        $supplier = $po->supplier()->withoutGlobalScopes()->value('name');
        $units = (int) $po->items()->sum('quantity_ordered');

        return $make(
            __('teams::messages.titles.'.($type === E::PO_SENT ? 'po_sent' : 'po_received'), ['number' => $po->po_number]),
            __('teams::messages.summaries.purchase_order', ['supplier' => $supplier ?? '?', 'total' => $this->money((float) $po->total, $po->currency)]),
            $this->route('purchase-orders.show', $po->id),
            ['supplier' => $supplier, 'total' => $this->money((float) $po->total, $po->currency), 'units' => $units, 'expected' => $po->expected_date?->toDateString()],
            ['quantity' => $units, 'value' => (float) $po->total],
        );
    }

    private function approval(\Closure $make, string $type, int $org, array $facts): ?Event
    {
        $approvalType = (string) ($facts['approval_type'] ?? '');
        $model = match ($approvalType) {
            'purchase_order' => PurchaseOrder::class,
            'stock_adjustment' => StockAdjustmentRequest::class,
            'stock_transfer' => StockTransfer::class,
            'sales_order' => Order::class,
            default => null,
        };

        $subject = $model ? $this->find($model, $org, $facts['approval_id'] ?? null) : null;
        if ($subject === null) {
            return null;
        }

        try {
            $describe = app(ApprovalService::class)->describe($approvalType, $subject);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        $warehouseId = match ($approvalType) {
            'sales_order' => $subject->warehouse_id,
            'stock_adjustment' => $subject->location_id ? $subject->location()->withoutGlobalScopes()->value('warehouse_id') : null,
            'stock_transfer' => $subject->fromLocation()->withoutGlobalScopes()->value('warehouse_id'),
            default => null,
        };

        $what = (string) $describe['title'];
        $amount = $describe['amount'] ?? null;

        if ($type === E::APPROVAL_REQUESTED) {
            return $make(
                __('teams::messages.titles.approval_requested', ['what' => $what]),
                (string) ($describe['summary'] ?? ''),
                $approvalType === 'stock_adjustment' ? $this->route('approvals.index') : ($describe['url'] ?? null),
                ['requested_by' => $describe['requester'] ?? null, 'amount' => $amount !== null ? number_format((float) $amount, 2) : null, 'reference' => $describe['reference'] ?? null],
                ['warehouse_id' => $warehouseId !== null ? (int) $warehouseId : null, 'value' => $amount !== null ? (float) $amount : null],
                ['type' => $approvalType, 'id' => (int) $subject->getKey()],
            );
        }

        $decision = ($facts['decision'] ?? '') === 'rejected' ? 'rejected' : 'approved';

        return $make(
            __('teams::messages.titles.approval_'.$decision, ['what' => $what]),
            (string) ($describe['summary'] ?? ''),
            $describe['url'] ?? null,
            ['decided_by' => $facts['decided_by'] ?? null, 'notes' => $facts['notes'] ?? null, 'requested_by' => $describe['requester'] ?? null],
            ['warehouse_id' => $warehouseId !== null ? (int) $warehouseId : null, 'value' => $amount !== null ? (float) $amount : null],
        );
    }

    private function returnOrder(\Closure $make, int $org, array $facts): ?Event
    {
        $return = $this->find(ReturnOrder::class, $org, $facts['return_id'] ?? null);
        if (! $return instanceof ReturnOrder) {
            return null;
        }

        $order = $return->order_id ? $this->find(Order::class, $org, $return->order_id) : null;
        $units = (int) $return->items()->sum('quantity');
        $refund = $return->refund_amount !== null ? (float) $return->refund_amount : null;

        return $make(
            __('teams::messages.titles.return_requested', ['number' => $return->return_number]),
            __('teams::messages.summaries.return', ['order' => $order?->order_number ?? '?', 'reason' => $return->reason ?: '-']),
            $this->route('returns.show', $return->id),
            ['order' => $order?->order_number, 'customer' => $order?->customer_name, 'reason' => $return->reason, 'units' => $units ?: null, 'refund' => $refund !== null ? $this->money($refund, $order?->currency) : null],
            ['warehouse_id' => $order?->warehouse_id !== null ? (int) $order->warehouse_id : null, 'quantity' => $units, 'value' => $refund],
        );
    }

    private function shipment(\Closure $make, int $org, array $facts): ?Event
    {
        $shipment = $this->find(Shipment::class, $org, $facts['shipment_id'] ?? null);
        if (! $shipment instanceof Shipment) {
            return null;
        }

        $order = $shipment->order_id ? $this->find(Order::class, $org, $shipment->order_id) : null;

        return $make(
            __('teams::messages.titles.shipment_delivered', ['number' => $order?->order_number ?? '#'.$shipment->id]),
            __('teams::messages.summaries.shipment', ['carrier' => $shipment->carrier_name ?: ($shipment->carrier ?: '-'), 'tracking' => $shipment->tracking_number ?: '-']),
            $order ? $this->route('orders.show', $order->id) : null,
            ['customer' => $order?->customer_name, 'carrier' => $shipment->carrier_name ?: $shipment->carrier, 'tracking' => $shipment->tracking_number],
            ['warehouse_id' => $shipment->warehouse_id !== null ? (int) $shipment->warehouse_id : null],
        );
    }

    private function import(\Closure $make, array $facts): Event
    {
        $failed = ($facts['status'] ?? '') === 'failed';
        $what = __('teams::messages.imports.'.(in_array($facts['import_type'] ?? '', ['products', 'orders', 'users'], true) ? $facts['import_type'] : 'other'));
        $stats = (array) ($facts['stats'] ?? []);

        $fields = ['by' => $facts['user'] ?? null];
        foreach (['imported', 'updated', 'skipped', 'errors'] as $stat) {
            if (isset($stats[$stat])) {
                $fields[$stat] = (int) $stats[$stat];
            }
        }

        return $make(
            __('teams::messages.titles.import_'.($failed ? 'failed' : 'completed'), ['what' => $what]),
            $failed ? __('teams::messages.summaries.import_failed') : __('teams::messages.summaries.import_completed', ['imported' => (int) ($stats['imported'] ?? 0), 'updated' => (int) ($stats['updated'] ?? 0)]),
            $this->route('import-export.index'),
            $fields,
            [],
        );
    }

    /**
     * @param  class-string<Model>  $class
     */
    private function find(string $class, int $organizationId, mixed $id): ?Model
    {
        if (! is_numeric($id)) {
            return null;
        }

        return $class::query()->withoutGlobalScopes()->where('organization_id', $organizationId)->find((int) $id);
    }

    private function categoryName(int $org, mixed $categoryId): ?string
    {
        if (! is_numeric($categoryId)) {
            return null;
        }

        return ProductCategory::query()->withoutGlobalScopes()->where('organization_id', $org)->whereKey((int) $categoryId)->value('name');
    }

    private function route(string $name, mixed $parameter = null): ?string
    {
        try {
            return route($name, $parameter === null ? [] : [$parameter]);
        } catch (Throwable) {
            return null;
        }
    }

    private function money(float $amount, ?string $currency): string
    {
        return trim(($currency ?? '').' '.number_format($amount, 2));
    }

    private function enum(mixed $value): ?string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : ($value === null ? null : (string) $value);
    }
}
