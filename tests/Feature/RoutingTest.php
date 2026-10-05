<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use App\Models\Inventory\StockAdjustment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inventoros\Plugins\Teams\Jobs\RouteEvent;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\RoutedEvent;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * From a core hook to a Teams message: the hook queues the work, the event
 * is stored once, matching rules get one delivery each, and the delivery is
 * posted. HTTP is faked.
 */
final class RoutingTest extends TestCase
{
    use TeamsWorld;

    public function test_a_low_stock_alert_reaches_the_rule_channel_with_a_deep_link(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        $this->rule($channel, [E::STOCK_LOW]);
        $product = $this->product(attributes: ['name' => 'Hex bolt M8', 'stock' => 20, 'min_stock' => 10]);

        StockAdjustment::adjust(product: $product, quantity: -15, type: 'damage', reason: 'Broken', actor: $this->admin);

        $posts = $this->teamsPosts();
        $this->assertCount(1, $posts);
        // Guzzle drops the default :443 the URL carries.
        $this->assertSame(str_replace(':443/', '/', self::WEBHOOK), $posts[0]->url());
        $this->assertStringContainsString('Low stock: Hex bolt M8', $this->fallback($posts[0]));
        $this->assertStringContainsString(route('products.show', $product->id), json_encode($this->card($posts[0]), JSON_UNESCAPED_SLASHES));

        $delivery = Delivery::sole();
        $this->assertSame(Delivery::SENT, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertNotNull($channel->fresh()->last_success_at);
    }

    public function test_the_same_event_fired_twice_is_routed_and_sent_once(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        $this->rule($channel, [E::STOCK_LOW]);
        $product = $this->product(attributes: ['stock' => 5, 'min_stock' => 10]);

        // Core fires low_stock_alert from the product and the variant observer
        // for one change; a plugin can see the same alert twice.
        do_action('low_stock_alert', $product);
        do_action('low_stock_alert', $product);

        $this->assertSame(1, RoutedEvent::count());
        $this->assertSame(1, Delivery::count());
        $this->assertCount(1, $this->teamsPosts());
    }

    public function test_a_retried_route_job_routes_nothing_twice(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        $this->rule($channel, [E::ORDER_CREATED]);
        $order = $this->order();

        $job = new RouteEvent(E::ORDER_CREATED, $this->organization->id, E::ORDER_CREATED.':'.$order->id, ['order_id' => $order->id], now()->toIso8601String());
        dispatch_sync($job);
        dispatch_sync($job);

        $this->assertSame(1, Delivery::count());
        $this->assertCount(1, $this->teamsPosts());
    }

    public function test_every_matching_rule_gets_its_own_delivery(): void
    {
        $this->fakeTeamsOk();
        $first = $this->webhookChannel(attributes: ['name' => 'Ops']);
        $second = $this->webhookChannel(attributes: ['name' => 'Buyers', 'webhook_url' => self::LOGIC_WEBHOOK]);
        $this->rule($first, [E::STOCK_OUT]);
        $this->rule($second, [E::STOCK_OUT, E::STOCK_LOW]);
        $this->rule($second, [E::ORDER_CREATED]);

        do_action('out_of_stock_alert', $this->product(attributes: ['stock' => 0]));

        $this->assertSame(2, Delivery::count());
        $this->assertCount(2, $this->teamsPosts());
    }

    public function test_nothing_is_queued_when_no_rule_wants_the_event(): void
    {
        Queue::fake();
        $this->rule($this->webhookChannel(), [E::ORDER_CREATED]);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));

        Queue::assertNothingPushed();
        $this->assertSame(0, RoutedEvent::count());
    }

    public function test_inactive_rules_and_channels_route_nothing(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['is_active' => false]);
        $this->rule($this->webhookChannel(attributes: ['is_active' => false]), [E::STOCK_LOW]);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));

        $this->assertSame(0, Delivery::count());
        Http::assertNothingSent();
    }

    public function test_events_of_one_organization_never_reach_another_organizations_channels(): void
    {
        $this->fakeTeamsOk();
        $other = $this->makeOrganization('Globex');
        $this->rule($this->webhookChannel($other), [E::STOCK_LOW]);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));

        $this->assertSame(0, Delivery::count());
        $this->assertSame(0, RoutedEvent::count());
        Http::assertNothingSent();
    }

    public function test_a_teams_outage_never_breaks_the_core_action_that_fired_the_hook(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('', 500)]);
        $this->rule($this->webhookChannel(), [E::STOCK_LOW]);
        $product = $this->product(attributes: ['stock' => 20, 'min_stock' => 10]);

        $adjustment = StockAdjustment::adjust(product: $product, quantity: -15, type: 'damage', reason: 'Broken', actor: $this->admin);

        $this->assertNotNull($adjustment->id);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(Delivery::RETRYING, Delivery::sole()->status);
    }

    public function test_order_lifecycle_events_are_announced_once_each(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        $this->rule($channel, [E::ORDER_CREATED, E::ORDER_SHIPPED, E::ORDER_CANCELLED]);
        $order = $this->order();

        do_action('order_created', $order, $this->admin);
        do_action('order_status_changed', $order, 'pending', 'shipped', $this->admin);
        do_action('order_status_changed', $order, 'pending', 'shipped', $this->admin);
        do_action('order_status_changed', $order, 'shipped', 'cancelled', $this->admin);
        do_action('order_status_changed', $order, 'pending', 'processing', $this->admin);

        $this->assertSame([E::ORDER_CREATED, E::ORDER_SHIPPED, E::ORDER_CANCELLED], RoutedEvent::orderBy('id')->pluck('type')->all());
        $this->assertCount(3, $this->teamsPosts());
    }

    public function test_a_purchase_order_is_announced_as_sent_once(): void
    {
        $this->fakeTeamsOk();
        $this->rule($this->webhookChannel(), [E::PO_SENT]);
        $po = $this->purchaseOrder(['status' => 'draft']);

        do_action('purchase_order_updated', $po, $this->admin);
        $po->forceFill(['status' => 'sent'])->saveQuietly();
        do_action('purchase_order_updated', $po, $this->admin);
        do_action('purchase_order_updated', $po, $this->admin);

        $this->assertSame(1, RoutedEvent::where('type', E::PO_SENT)->count());
        $this->assertCount(1, $this->teamsPosts());
    }

    private function order(): \App\Models\Order\Order
    {
        return \App\Models\Order\Order::withoutEvents(fn () => \App\Models\Order\Order::create([
            'organization_id' => $this->organization->id,
            'order_number' => 'ORD-'.random_int(1000, 9999),
            'source' => 'manual',
            'customer_name' => 'Jane Doe',
            'status' => 'pending',
            'subtotal' => 100, 'tax' => 0, 'shipping' => 0, 'total' => 100,
            'currency' => 'USD',
            'order_date' => now(),
        ]));
    }

    private function purchaseOrder(array $attributes): \App\Models\Purchasing\PurchaseOrder
    {
        $supplier = \App\Models\Inventory\Supplier::create([
            'organization_id' => $this->organization->id, 'name' => 'Bolt Supply', 'is_active' => true,
        ]);

        return \App\Models\Purchasing\PurchaseOrder::withoutEvents(fn () => \App\Models\Purchasing\PurchaseOrder::create($attributes + [
            'organization_id' => $this->organization->id,
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-'.random_int(1000, 9999),
            'order_date' => now(),
            'subtotal' => 500, 'tax' => 0, 'shipping' => 0, 'total' => 500,
            'currency' => 'USD',
        ]));
    }
}
