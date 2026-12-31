<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Unit;

use Carbon\CarbonImmutable;
use Inventoros\Plugins\Teams\Notify\Event;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Notify\QuietHours;
use Inventoros\Plugins\Teams\Notify\RuleSpec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Rule matching, filters, quiet hours and digest windows: the chat-agnostic
 * Notify layer, without a database.
 */
final class RuleSpecTest extends TestCase
{
    private function event(string $type, array $facts = []): Event
    {
        return new Event($type, 1, $type.':1', 'Title', 'Summary', null, [], $facts, CarbonImmutable::parse('2026-10-05 12:00:00', 'UTC'));
    }

    public function test_a_rule_matches_only_its_event_types(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_LOW, E::ORDER_CREATED]]);

        $this->assertTrue($spec->matches($this->event(E::STOCK_LOW)));
        $this->assertTrue($spec->matches($this->event(E::ORDER_CREATED)));
        $this->assertFalse($spec->matches($this->event(E::STOCK_OUT)));
    }

    public function test_unknown_event_types_are_dropped_from_a_rule(): void
    {
        $this->assertSame([E::STOCK_LOW], RuleSpec::fromArray(['events' => [E::STOCK_LOW, 'stock.exploded']])->events);
    }

    public function test_warehouse_filter(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_WAREHOUSE_LOW], 'filters' => ['warehouse_ids' => [3, 4]]]);

        $this->assertTrue($spec->matches($this->event(E::STOCK_WAREHOUSE_LOW, ['warehouse_id' => 4])));
        $this->assertFalse($spec->matches($this->event(E::STOCK_WAREHOUSE_LOW, ['warehouse_id' => 5])));
        $this->assertFalse($spec->matches($this->event(E::STOCK_WAREHOUSE_LOW, ['warehouse_id' => null])), 'no warehouse does not pass a warehouse filter');
    }

    public function test_category_filter(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_LOW], 'filters' => ['category_ids' => ['7']]]);

        $this->assertTrue($spec->matches($this->event(E::STOCK_LOW, ['category_id' => 7])));
        $this->assertFalse($spec->matches($this->event(E::STOCK_LOW, ['category_id' => 8])));
    }

    public function test_minimum_quantity_and_value_use_absolute_amounts(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_ADJUSTED], 'filters' => ['min_quantity' => 50, 'min_value' => '100.50']]);

        $this->assertTrue($spec->matches($this->event(E::STOCK_ADJUSTED, ['quantity' => -60, 'value' => 120.0])));
        $this->assertFalse($spec->matches($this->event(E::STOCK_ADJUSTED, ['quantity' => 49, 'value' => 500.0])), 'below the quantity');
        $this->assertFalse($spec->matches($this->event(E::STOCK_ADJUSTED, ['quantity' => 60, 'value' => 100.49])), 'below the value');
        $this->assertFalse($spec->matches($this->event(E::STOCK_ADJUSTED, ['quantity' => 60])), 'no value does not pass a value filter');
    }

    public function test_filters_only_apply_to_event_types_that_carry_them(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_LOW, E::STOCK_ADJUSTED], 'filters' => ['min_quantity' => 50]]);

        $this->assertTrue($spec->matches($this->event(E::STOCK_LOW, ['quantity' => 3])), 'low stock has no quantity filter');
        $this->assertFalse($spec->matches($this->event(E::STOCK_ADJUSTED, ['quantity' => 3])));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: bool}>
     */
    public static function quietMoments(): array
    {
        return [
            'inside an overnight window, late' => ['22:00', '07:00', '23:30', true],
            'inside an overnight window, early' => ['22:00', '07:00', '06:59', true],
            'end is exclusive' => ['22:00', '07:00', '07:00', false],
            'outside an overnight window' => ['22:00', '07:00', '12:00', false],
            'inside a daytime window' => ['12:00', '13:00', '12:30', true],
            'outside a daytime window' => ['12:00', '13:00', '13:30', false],
            'equal bounds mean no quiet hours' => ['09:00', '09:00', '09:00', false],
        ];
    }

    #[DataProvider('quietMoments')]
    public function test_quiet_hours_contain(string $start, string $end, string $at, bool $quiet): void
    {
        $hours = QuietHours::make($start, $end, 'UTC');

        $this->assertSame($quiet, $hours->contains(CarbonImmutable::parse('2026-10-05 '.$at, 'UTC')));
    }

    public function test_an_overnight_window_ends_at_the_configured_time_after_a_skipped_hour(): void
    {
        $hours = QuietHours::make('22:00', '02:30', 'America/Toronto');
        $late = CarbonImmutable::parse('2026-03-08 23:00', 'America/Toronto');

        $this->assertSame('2026-03-09 06:30', $hours->endAfter($late)->format('Y-m-d H:i'));
    }

    public function test_quiet_hours_follow_the_rule_timezone(): void
    {
        // 03:00 UTC is 23:00 in Toronto (EDT, UTC-4) on the previous day.
        $hours = QuietHours::make('22:00', '07:00', 'America/Toronto');

        $this->assertTrue($hours->contains(CarbonImmutable::parse('2026-10-05 03:00', 'UTC')));
        $this->assertFalse($hours->contains(CarbonImmutable::parse('2026-10-05 16:00', 'UTC')));
        $this->assertSame('2026-10-05 11:00:00', $hours->endAfter(CarbonImmutable::parse('2026-10-05 03:00', 'UTC'))->format('Y-m-d H:i:s'));
    }

    public function test_an_event_in_quiet_hours_is_held_until_they_end(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_LOW], 'quiet_start' => '22:00', 'quiet_end' => '07:00']);

        $this->assertSame('2026-10-06 07:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 23:15', 'UTC'))?->format('Y-m-d H:i'));
        $this->assertNull($spec->deliverAfter(CarbonImmutable::parse('2026-10-05 12:00', 'UTC')), 'outside quiet hours it goes at once');
    }

    public function test_hourly_digest_windows_end_on_the_next_hour(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::ORDER_CREATED], 'digest' => 'hourly']);

        $this->assertSame('2026-10-05 13:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 12:01', 'UTC'))?->format('Y-m-d H:i'));
        $this->assertSame('2026-10-05 13:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 12:59', 'UTC'))?->format('Y-m-d H:i'));
    }

    public function test_daily_digest_goes_at_the_chosen_local_hour(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::ORDER_CREATED], 'digest' => 'daily', 'digest_hour' => 8, 'timezone' => 'Europe/Berlin']);

        // 05:00 UTC is 07:00 in Berlin (CEST): today at 08:00 local, 06:00 UTC.
        $this->assertSame('2026-10-05 06:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 05:00', 'UTC'))?->format('Y-m-d H:i'));
        // After 08:00 local it waits for tomorrow.
        $this->assertSame('2026-10-06 06:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 07:00', 'UTC'))?->format('Y-m-d H:i'));
    }

    public function test_the_daily_digest_returns_to_its_chosen_hour_after_the_spring_clock_change(): void
    {
        $spec = RuleSpec::fromArray(['digest' => 'daily', 'digest_hour' => 2, 'timezone' => 'America/Toronto']);

        // The missing 02:00 on March 8 must not shift March 9 to 03:00.
        $now = CarbonImmutable::parse('2026-03-08 16:00', 'UTC');
        $this->assertSame('2026-03-09 06:00', $spec->digestWindowEnd($now)->format('Y-m-d H:i'));
    }

    public function test_a_digest_due_in_quiet_hours_waits_for_them_to_end(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::ORDER_CREATED], 'digest' => 'hourly', 'quiet_start' => '22:00', 'quiet_end' => '06:00']);

        $this->assertSame('2026-10-06 06:00', $spec->deliverAfter(CarbonImmutable::parse('2026-10-05 22:10', 'UTC'))?->format('Y-m-d H:i'));
    }

    public function test_bad_input_falls_back_to_safe_defaults(): void
    {
        $spec = RuleSpec::fromArray(['events' => [E::STOCK_LOW], 'timezone' => 'Mars/Olympus', 'digest' => 'weekly', 'digest_hour' => 99, 'quiet_start' => '25:00', 'quiet_end' => '07:00']);

        $this->assertSame('UTC', $spec->timezone);
        $this->assertSame(RuleSpec::DIGEST_OFF, $spec->digest);
        $this->assertSame(23, $spec->digestHour);
        $this->assertFalse($spec->quietHours->enabled());
    }
}
