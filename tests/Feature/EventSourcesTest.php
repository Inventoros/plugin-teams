<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use App\Models\Inventory\ProductLocation;
use App\Models\Inventory\StockAdjustment;
use App\Models\Inventory\Supplier;
use App\Models\Order\Order;
use App\Models\Purchasing\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use Inventoros\Plugins\Teams\Models\RoutedEvent;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Support\CoreSupport;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * What each core hook becomes: titles, facts for filters, approval
 * references for buttons, and the filters applied end to end.
 */
final class EventSourcesTest extends TestCase
{
    use TeamsWorld;

    public function test_stock_adjustments_carry_warehouse_quantity_and_value_for_threshold_rules(): void
    {
        $this->fakeTeamsOk();
        $warehouse = Warehouse::create(['organization_id' => $this->organization->id, 'name' => 'Main', 'code' => 'MAIN']);
        $bin = ProductLocation::create(['organization_id' => $this->organization->id, 'name' => 'A-1', 'code' => 'A1', 'warehouse_id' => $warehouse->id, 'is_active' => true]);
        $this->rule($this->webhookChannel(), [E::STOCK_ADJUSTED], ['filters' => ['warehouse_ids' => [$warehouse->id], 'min_quantity' => 20, 'min_value' => null]]);
        $product = $this->product(attributes: ['name' => 'Bolt', 'stock' => 100, 'purchase_price' => 3, 'location_id' => $bin->id, 'min_stock' => 0]);

        StockAdjustment::adjust(product: $product, quantity: -5, type: 'damage', reason: 'Small', actor: $this->admin, locationId: $bin->id);
        StockAdjustment::adjust(product: $product, quantity: -25, type: 'damage', reason: 'Forklift', actor: $this->admin, locationId: $bin->id);

        $posts = $this->teamsPosts();
        $this->assertCount(1, $posts, 'only the adjustment above the threshold');
        $this->assertStringContainsString('Stock adjusted: Bolt -25', $this->fallback($posts[0]));

        $event = RoutedEvent::where('type', E::STOCK_ADJUSTED)->latest('id')->first()->toEvent();
        $this->assertSame($warehouse->id, $event->fact('warehouse_id'));
        $this->assertSame(25, $event->fact('quantity'));
        $this->assertEquals(75.0, $event->fact('value'));
        $this->assertSame('Main', $event->fields['warehouse']);
    }

    public function test_a_category_filter_limits_low_stock_alerts(): void
    {
        $this->fakeTeamsOk();
        $fasteners = $this->category(name: 'Fasteners');
        $paint = $this->category(name: 'Paint');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['filters' => ['category_ids' => [$fasteners->id]]]);

        do_action('low_stock_alert', $this->product(attributes: ['name' => 'Bolt', 'stock' => 5, 'category_id' => $fasteners->id]));
        do_action('low_stock_alert', $this->product(attributes: ['name' => 'Blue', 'stock' => 5, 'category_id' => $paint->id]));

        $this->assertCount(1, $this->teamsPosts());
        $this->assertStringContainsString('Bolt', $this->fallback($this->teamsPosts()[0]));
    }

    public function test_warehouse_and_variant_low_stock_alerts(): void
    {
        $this->fakeTeamsOk();
        $warehouse = Warehouse::create(['organization_id' => $this->organization->id, 'name' => 'North', 'code' => 'N']);
        $this->rule($this->webhookChannel(), [E::STOCK_WAREHOUSE_LOW, E::STOCK_VARIANT_LOW]);
        $product = $this->product(attributes: ['name' => 'Shirt']);
        $variant = $product->variants()->create([
            'organization_id' => $this->organization->id, 'sku' => 'SH-L', 'title' => 'Large', 'option_values' => ['Size' => 'Large'], 'stock' => 2, 'min_stock' => 5, 'price' => 10, 'is_active' => true,
        ]);

        do_action('warehouse_low_stock_alert', $product, $warehouse, 3);
        do_action('variant_low_stock_alert', $variant);

        $texts = array_map(fn ($r) => $this->fallback($r), $this->teamsPosts());
        $this->assertContains('Low stock in North: Shirt: 3 on hand in North.', $texts);
        $this->assertContains('Low stock: Shirt (Large): 2 on hand (minimum 5).', $texts);
    }

    public function test_an_approval_request_links_to_the_request_without_approve_buttons(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::APPROVAL_REQUESTED]);
        $supplier = Supplier::create(['organization_id' => $this->organization->id, 'name' => 'Bolt Supply', 'is_active' => true]);
        $po = PurchaseOrder::create([
            'organization_id' => $this->organization->id, 'supplier_id' => $supplier->id, 'created_by' => $this->member->id,
            'po_number' => 'PO-1007', 'status' => 'draft', 'approval_status' => 'pending',
            'approval_requested_by' => $this->member->id, 'approval_requested_at' => now(),
            'order_date' => now(), 'subtotal' => 5000, 'tax' => 0, 'shipping' => 0, 'total' => 5000, 'currency' => 'USD',
        ]);

        // As core fires it (Inventoros#252) from ApprovalService.
        do_action('approval_requested', app(ApprovalService::class)->describe('purchase_order', $po), $po, $this->member);

        $event = RoutedEvent::sole()->toEvent();
        $this->assertSame(['type' => 'purchase_order', 'id' => $po->id], $event->approval);
        $this->assertSame('Approval needed: purchase order PO-1007', $event->title);
        $this->assertEquals(5000.0, $event->fact('value'));

        $card = $this->card($this->teamsPosts()[0]);
        $this->assertSame(['Action.OpenUrl'], array_column($card['actions'], 'type'), 'only a link: deciding happens in Inventoros');
        $this->assertSame('Review in Inventoros', $card['actions'][0]['title']);
        $this->assertStringNotContainsString('Action.Submit', json_encode($card));
        $this->assertStringNotContainsString('Action.Execute', json_encode($card));
    }

    public function test_a_sales_order_waiting_for_approval_is_an_approval_request_on_every_core(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::APPROVAL_REQUESTED, E::APPROVAL_DECIDED, E::ORDER_APPROVED]);
        $order = Order::withoutEvents(fn () => Order::create([
            'organization_id' => $this->organization->id, 'order_number' => 'ORD-77', 'source' => 'manual', 'customer_name' => 'Jane',
            'status' => 'pending', 'approval_status' => 'pending', 'created_by' => $this->member->id,
            'subtotal' => 900, 'tax' => 0, 'shipping' => 0, 'total' => 900, 'currency' => 'USD', 'order_date' => now(),
        ]));

        do_action('order_created', $order, $this->member);
        $order->forceFill(['approval_status' => 'approved'])->saveQuietly();
        do_action('order_approved', $order, $this->admin);

        $this->assertSame([E::APPROVAL_REQUESTED, E::ORDER_APPROVED, E::APPROVAL_DECIDED], RoutedEvent::orderBy('id')->pluck('type')->all());
        $this->assertSame(['type' => 'sales_order', 'id' => $order->id], RoutedEvent::where('type', E::APPROVAL_REQUESTED)->sole()->toEvent()->approval);
        $this->assertStringContainsString('Approved: sales order ORD-77', RoutedEvent::where('type', E::APPROVAL_DECIDED)->sole()->toEvent()->title);
    }

    public function test_a_finished_import_is_announced(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::IMPORT_FINISHED]);

        do_action('import_finished', 'products', $this->organization->id, $this->admin, ['status' => 'completed', 'queued' => true, 'stats' => ['imported' => 12, 'updated' => 3, 'errors' => 0]]);
        do_action('import_finished', 'orders', $this->organization->id, $this->admin, ['status' => 'failed', 'queued' => true, 'stats' => []]);

        $texts = array_map(fn ($r) => $this->fallback($r), $this->teamsPosts());
        $this->assertSame(['Product import finished: 12 created, 3 updated.', 'Order import failed: The import stopped with an error. Open Import/Export to see what happened.'], $texts);
    }

    public function test_events_whose_record_disappeared_are_dropped_quietly(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::RETURN_REQUESTED]);

        do_action('return_created', new \App\Models\Order\ReturnOrder(['organization_id' => $this->organization->id]), $this->admin);

        $this->assertSame(0, RoutedEvent::count());
    }

    public function test_core_support_reports_which_event_types_need_newer_hooks(): void
    {
        $limited = CoreSupport::limited();

        foreach (['approval_requested', 'approval_decided', 'import_finished'] as $hook) {
            $this->assertSame(! CoreSupport::hasHook($hook), in_array($hook, $limited, true));
        }
        $this->assertTrue(CoreSupport::hasHook('low_stock_alert'));
    }
}
