<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\Backoff;
use Inventoros\Plugins\Teams\Notify\Event;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Notify\Flusher;
use Inventoros\Plugins\Teams\Notify\Router;
use Inventoros\Plugins\Teams\Notify\Sender;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * Retries with backoff, Retry-After on 429 (seconds or a date), permanent
 * failures (wrong signature, bad card, deleted workflow), redirects, the dead
 * letter and resending, the per-channel rate limit, and that a delivery is
 * claimed by one sender only.
 */
final class DeliveryTest extends TestCase
{
    use TeamsWorld;

    private function pendingDelivery(?Channel $channel = null): Delivery
    {
        $channel ??= $this->webhookChannel();
        if (! $channel->rules()->exists()) {
            $this->rule($channel, [E::STOCK_LOW]);
        }

        $event = new Event(E::STOCK_LOW, $this->organization->id, 'k:'.bin2hex(random_bytes(4)), 'Low stock: Bolt', '5 on hand', null, [], [], CarbonImmutable::now());
        [$id] = app(Router::class)->route($event);

        return Delivery::findOrFail($id);
    }

    private function send(Delivery $delivery): ?int
    {
        return app(Sender::class)->send($delivery->id);
    }

    public function test_a_server_error_is_retried_with_exponential_backoff(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('oops', 503)]);
        $delivery = $this->pendingDelivery();

        $this->assertSame(30, $this->send($delivery));
        $delivery->refresh();
        $this->assertSame(Delivery::RETRYING, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(503, $delivery->last_status_code);
        $this->assertEqualsWithDelta(now()->addSeconds(30)->timestamp, $delivery->next_attempt_at->timestamp, 2);

        $this->assertSame(120, $this->send($delivery));
        $this->assertSame(480, $this->send($delivery));
        $this->assertSame(1, $delivery->channel->fresh()->consecutive_failures > 0 ? 1 : 0);
    }

    public function test_a_429_waits_exactly_as_long_as_teams_asks(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('rate_limited', 429, ['Retry-After' => '17'])]);
        $delivery = $this->pendingDelivery();

        $this->assertSame(17, $this->send($delivery));
        $this->assertSame(Delivery::RETRYING, $delivery->fresh()->status);
        $this->assertSame(429, $delivery->fresh()->last_status_code);
    }

    public function test_retry_after_dates_are_always_interpreted_as_gmt(): void
    {
        $this->freezeTime();
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('', 429, ['Retry-After' => now()->addSeconds(90)->toRfc7231String()])]);
        $delivery = $this->pendingDelivery();
        $original = date_default_timezone_get();
        try {
            date_default_timezone_set('America/Toronto');
            $this->assertSame(90, $this->send($delivery));
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function test_a_retry_after_given_as_a_date_is_honoured(): void
    {
        $this->freezeTime();
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('', 429, ['Retry-After' => now()->addSeconds(90)->toRfc7231String()])]);
        $delivery = $this->pendingDelivery();

        $this->assertSame(90, $this->send($delivery));
        $this->assertSame(Delivery::RETRYING, $delivery->fresh()->status);
    }

    public function test_a_throttled_workflow_then_a_server_error_then_success(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::sequence()
            ->push(['error' => ['code' => 'WorkflowRequestsThrottled', 'message' => 'Rate limit is exceeded.']], 429, ['Retry-After' => '5'])
            ->push('', 502)
            ->push('', 202)]);
        $delivery = $this->pendingDelivery();

        $this->assertSame(5, $this->send($delivery));
        $this->assertSame('WorkflowRequestsThrottled', $delivery->fresh()->last_error);
        $this->assertSame(Backoff::delay(2), $this->send($delivery));
        $this->assertNull($this->send($delivery));
        $this->assertSame(Delivery::SENT, $delivery->fresh()->status);
        $this->assertSame(202, $delivery->fresh()->last_status_code);
        $this->assertSame(3, $delivery->fresh()->attempts);
        $this->assertSame(0, $delivery->channel->fresh()->consecutive_failures);
    }

    public function test_a_network_error_is_retried(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => fn () => throw new ConnectionException('timed out')]);
        $delivery = $this->pendingDelivery();

        $this->assertSame(30, $this->send($delivery));
        $this->assertSame('connection_failed', $delivery->fresh()->last_error);
        $this->assertNull($delivery->fresh()->last_status_code);
    }

    public function test_a_wrong_signature_is_permanent_and_keeps_only_the_error_code(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response(['error' => ['code' => 'DirectApiAuthorizationRequired', 'message' => 'The request must be authenticated. sig='.self::SIGNATURE]], 401)]);
        $delivery = $this->pendingDelivery();

        $this->assertNull($this->send($delivery));

        $delivery->refresh();
        $this->assertSame(Delivery::DEAD, $delivery->status);
        $this->assertSame(401, $delivery->last_status_code);
        $this->assertSame('DirectApiAuthorizationRequired', $delivery->last_error);
        $this->assertStringNotContainsString(self::SIGNATURE, (string) $delivery->channel->fresh()->last_error);
    }

    public function test_a_bad_card_is_permanent(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response(['error' => ['code' => 'InvalidRequestContent']], 400)]);
        $delivery = $this->pendingDelivery();

        $this->send($delivery);

        $this->assertSame(Delivery::DEAD, $delivery->fresh()->status);
        $this->assertSame('InvalidRequestContent', $delivery->fresh()->last_error);
    }

    public function test_a_redirect_is_never_followed(): void
    {
        Http::fake([
            '*.environment.api.powerplatform.com/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data']),
            '169.254.169.254/*' => Http::response('secret', 200),
        ]);
        $delivery = $this->pendingDelivery();

        $this->send($delivery);

        $this->assertSame(Delivery::DEAD, $delivery->fresh()->status);
        $this->assertSame('redirected', $delivery->fresh()->last_error);
        $this->assertCount(0, $this->teamsPosts('169.254.169.254'));
    }

    public function test_a_url_that_is_no_longer_valid_is_never_called(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        Channel::whereKey($channel->id)->update(['webhook_url' => encrypt('https://evil.example.com/workflows/x/triggers/manual/paths/invoke?sig=x', false)]);
        $delivery = $this->pendingDelivery($channel->fresh());

        $this->send($delivery);

        $this->assertSame(Delivery::DEAD, $delivery->fresh()->status);
        $this->assertSame('invalid_workflow_url', $delivery->fresh()->last_error);
        Http::assertNothingSent();
    }

    public function test_logic_apps_urls_are_delivered_too(): void
    {
        $this->fakeTeamsOk();
        $delivery = $this->pendingDelivery($this->webhookChannel(attributes: ['webhook_url' => self::LOGIC_WEBHOOK]));

        $this->assertNull($this->send($delivery));

        $this->assertSame(Delivery::SENT, $delivery->fresh()->status);
        $this->assertCount(1, $this->teamsPosts('.logic.azure.com'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->hasHeader('Content-Type', 'application/json'));
    }

    public function test_a_permanent_failure_goes_straight_to_the_dead_letter(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response(['error' => ['code' => 'WorkflowNotFound']], 404)]);
        $delivery = $this->pendingDelivery();

        $this->assertNull($this->send($delivery));

        $delivery->refresh();
        $this->assertSame(Delivery::DEAD, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('WorkflowNotFound', $delivery->last_error);
    }

    public function test_after_the_last_attempt_a_delivery_is_dead_and_can_be_resent(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::sequence()
            ->push('', 500)->push('', 500)->push('', 500)->push('', 500)->push('', 500)->push('', 500)
            ->push('', 202)]);
        $delivery = $this->pendingDelivery();

        for ($i = 1; $i < Backoff::MAX_ATTEMPTS; $i++) {
            $this->assertNotNull($this->send($delivery));
        }
        $this->assertNull($this->send($delivery));
        $this->assertSame(Delivery::DEAD, $delivery->fresh()->status);
        $this->assertSame(Backoff::MAX_ATTEMPTS, $delivery->fresh()->attempts);

        $this->assertTrue(Sender::resend($delivery->fresh()));
        $this->assertSame(Delivery::PENDING, $delivery->fresh()->status);
        $this->assertSame(0, $delivery->fresh()->attempts);

        $this->assertNull($this->send($delivery));
        $this->assertSame(Delivery::SENT, $delivery->fresh()->status);
    }

    public function test_only_dead_deliveries_can_be_resent_and_a_sent_one_is_never_sent_again(): void
    {
        $this->fakeTeamsOk();
        $delivery = $this->pendingDelivery();
        $this->send($delivery);

        $this->assertFalse(Sender::resend($delivery->fresh()));
        $this->assertNull($this->send($delivery));
        $this->assertCount(1, $this->teamsPosts());
    }

    public function test_the_channel_rate_limit_defers_without_spending_an_attempt(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel(attributes: ['rate_per_minute' => 2]);
        $deliveries = [$this->pendingDelivery($channel), $this->pendingDelivery($channel), $this->pendingDelivery($channel)];

        $this->assertNull($this->send($deliveries[0]));
        $this->assertNull($this->send($deliveries[1]));
        $wait = $this->send($deliveries[2]);

        $this->assertNotNull($wait);
        $this->assertGreaterThan(0, $wait);
        $this->assertSame(Delivery::RETRYING, $deliveries[2]->fresh()->status);
        $this->assertSame(0, $deliveries[2]->fresh()->attempts);
        $this->assertCount(2, $this->teamsPosts());

        RateLimiter::clear('plg:teams:rate:'.$channel->id);
        $this->assertNull($this->send($deliveries[2]));
        $this->assertCount(3, $this->teamsPosts());
    }

    public function test_the_scheduler_safety_net_requeues_due_retries_and_stalled_sends(): void
    {
        Http::fake(['*.environment.api.powerplatform.com/*' => Http::response('', 500)]);
        $retrying = $this->pendingDelivery();
        $this->send($retrying);
        $stalled = $this->pendingDelivery();
        Delivery::whereKey($stalled->id)->update(['status' => Delivery::SENDING, 'updated_at' => now()->subMinutes(20)]);

        $later = CarbonImmutable::now()->addMinutes(5);
        $first = app(Flusher::class)->flush($later);
        $this->assertContains($retrying->id, $first);
        $this->assertSame(Delivery::RETRYING, $stalled->fresh()->status);

        $second = app(Flusher::class)->flush($later->addMinutes(2));
        $this->assertContains($stalled->id, $second);
    }

    public function test_a_disabled_channel_kills_its_queued_deliveries(): void
    {
        $this->fakeTeamsOk();
        $delivery = $this->pendingDelivery();
        Channel::whereKey($delivery->channel_id)->update(['is_active' => false]);

        $this->send($delivery);

        $this->assertSame(Delivery::DEAD, $delivery->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_deleting_a_rule_keeps_its_log_rows(): void
    {
        $this->fakeTeamsOk();
        $delivery = $this->pendingDelivery();
        $this->send($delivery);

        Rule::query()->delete();

        $this->assertNull($delivery->fresh()->rule_id);
        $this->assertSame(Delivery::SENT, $delivery->fresh()->status);
    }
}
