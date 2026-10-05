<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * Digest rules hold events and send one summary when the window ends; quiet
 * hours hold events and release them when they end. teams:flush does both.
 */
final class DigestAndQuietHoursTest extends TestCase
{
    use TeamsWorld;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function at(string $moment): void
    {
        Carbon::setTestNow(Carbon::parse($moment, 'UTC'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse($moment, 'UTC'));
    }

    public function test_an_hourly_digest_batches_events_into_one_message_when_the_hour_ends(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 12:10:00');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW, E::STOCK_OUT], ['digest' => 'hourly']);

        do_action('low_stock_alert', $this->product(attributes: ['name' => 'Bolt', 'stock' => 5]));
        do_action('low_stock_alert', $this->product(attributes: ['name' => 'Nut', 'stock' => 4]));
        do_action('out_of_stock_alert', $this->product(attributes: ['name' => 'Washer', 'stock' => 0]));

        $this->assertSame(3, Delivery::where('status', Delivery::HELD)->count());
        $this->assertCount(0, $this->teamsPosts(), 'nothing goes out during the window');

        $this->at('2026-10-05 12:59:00');
        Artisan::call('teams:flush');
        $this->assertCount(0, $this->teamsPosts());

        $this->at('2026-10-05 13:00:30');
        Artisan::call('teams:flush');

        $posts = $this->teamsPosts();
        $this->assertCount(1, $posts, 'one digest message');
        $this->assertSame('3 Inventoros updates', $this->fallback($posts[0]));
        $blocks = json_encode($this->card($posts[0]), JSON_UNESCAPED_UNICODE);
        foreach (['Bolt', 'Nut', 'Washer'] as $name) {
            $this->assertStringContainsString($name, $blocks);
        }
        $this->assertStringContainsString('2 Low stock, 1 Out of stock', $blocks);

        $digest = Delivery::where('kind', Delivery::KIND_DIGEST)->sole();
        $this->assertSame(Delivery::SENT, $digest->status);
        $this->assertSame(3, Delivery::where('status', Delivery::BATCHED)->where('digest_id', $digest->id)->count());

        Artisan::call('teams:flush');
        $this->assertCount(1, $this->teamsPosts(), 'flushing again sends nothing more');
    }

    public function test_a_daily_digest_waits_for_its_hour_in_the_rule_time_zone(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 10:00:00');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['digest' => 'daily', 'digest_hour' => 8, 'timezone' => 'America/Toronto']);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));

        // 08:00 in Toronto (EDT) is 12:00 UTC.
        $this->assertSame('2026-10-05 12:00', Delivery::sole()->deliver_after->utc()->format('Y-m-d H:i'));

        $this->at('2026-10-05 12:00:10');
        Artisan::call('teams:flush');

        $this->assertCount(1, $this->teamsPosts());
        $this->assertSame('1 Inventoros update', $this->fallback($this->teamsPosts()[0]));
    }

    public function test_quiet_hours_hold_a_message_and_release_it_as_sent_when_they_end(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 23:30:00');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['quiet_start' => '22:00', 'quiet_end' => '07:00']);

        do_action('low_stock_alert', $this->product(attributes: ['name' => 'Bolt', 'stock' => 5]));

        $held = Delivery::sole();
        $this->assertSame(Delivery::HELD, $held->status);
        $this->assertSame('2026-10-06 07:00', $held->deliver_after->utc()->format('Y-m-d H:i'));
        $this->assertCount(0, $this->teamsPosts());

        $this->at('2026-10-06 07:00:05');
        Artisan::call('teams:flush');

        // One held event is sent as itself, not as a digest of one.
        $posts = $this->teamsPosts();
        $this->assertCount(1, $posts);
        $this->assertStringContainsString('Low stock: Bolt', $this->fallback($posts[0]));
        $this->assertSame(Delivery::SENT, $held->fresh()->status);
        $this->assertSame(0, Delivery::where('kind', Delivery::KIND_DIGEST)->count());
    }

    public function test_several_events_held_by_quiet_hours_go_out_together(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 23:30:00');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['quiet_start' => '22:00', 'quiet_end' => '07:00']);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));
        do_action('low_stock_alert', $this->product(attributes: ['stock' => 3]));

        $this->at('2026-10-06 07:01:00');
        Artisan::call('teams:flush');

        $this->assertCount(1, $this->teamsPosts());
        $this->assertSame('2 Inventoros updates', $this->fallback($this->teamsPosts()[0]));
    }

    public function test_outside_quiet_hours_messages_go_at_once(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 12:00:00');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['quiet_start' => '22:00', 'quiet_end' => '07:00']);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));

        $this->assertCount(1, $this->teamsPosts());
        $this->assertSame(Delivery::SENT, Delivery::sole()->status);
    }

    public function test_digests_of_different_rules_and_organizations_stay_apart(): void
    {
        $this->fakeTeamsOk();
        $this->at('2026-10-05 12:10:00');
        $other = $this->makeOrganization('Globex');
        $this->rule($this->webhookChannel(), [E::STOCK_LOW], ['digest' => 'hourly']);
        $this->rule($this->webhookChannel($other, ['webhook_url' => self::LOGIC_WEBHOOK]), [E::STOCK_LOW], ['digest' => 'hourly']);

        do_action('low_stock_alert', $this->product(attributes: ['stock' => 5]));
        do_action('low_stock_alert', $this->product($other, ['stock' => 5]));
        do_action('low_stock_alert', $this->product($other, ['stock' => 4]));

        $this->at('2026-10-05 13:00:30');
        Artisan::call('teams:flush');

        $this->assertSame(2, Delivery::where('kind', Delivery::KIND_DIGEST)->count());
        $texts = collect($this->teamsPosts())->map(fn ($r) => parse_url($r->url(), PHP_URL_HOST).' '.$this->fallback($r))->sort()->values()->all();
        $this->assertSame([
            parse_url(self::WEBHOOK, PHP_URL_HOST).' 1 Inventoros update',
            parse_url(self::LOGIC_WEBHOOK, PHP_URL_HOST).' 2 Inventoros updates',
        ], $texts);
    }
}
