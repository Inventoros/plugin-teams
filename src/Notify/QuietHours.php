<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A daily quiet window ("22:00" to "07:00") in a timezone. Windows may cross
 * midnight. Equal start and end, or a missing bound, means no quiet hours.
 */
final class QuietHours
{
    private function __construct(
        private readonly ?int $start,
        private readonly ?int $end,
        private readonly string $timezone,
    ) {}

    public static function make(?string $start, ?string $end, string $timezone = 'UTC'): self
    {
        return new self(self::minutes($start), self::minutes($end), self::validTimezone($timezone));
    }

    public function enabled(): bool
    {
        return $this->start !== null && $this->end !== null && $this->start !== $this->end;
    }

    public function contains(CarbonInterface $moment): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $local = CarbonImmutable::instance($moment)->setTimezone($this->timezone);
        $minute = $local->hour * 60 + $local->minute;

        return $this->start < $this->end
            ? $minute >= $this->start && $minute < $this->end
            : $minute >= $this->start || $minute < $this->end;
    }

    /**
     * The first moment after $moment at which quiet hours end, in UTC.
     */
    public function endAfter(CarbonInterface $moment): CarbonImmutable
    {
        $local = CarbonImmutable::instance($moment)->setTimezone($this->timezone);
        $end = $local->setTime(intdiv((int) $this->end, 60), (int) $this->end % 60);

        if ($end->lessThanOrEqualTo($local)) {
            // The end time may not exist today. Reapply the selected
            // wall time on tomorrow's date instead of shifting it too.
            $end = $local->addDay()->setTime(intdiv((int) $this->end, 60), (int) $this->end % 60);
        }

        return $end->utc();
    }

    public static function minutes(?string $time): ?int
    {
        if ($time === null || preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $m) !== 1) {
            return null;
        }

        return (int) $m[1] * 60 + (int) $m[2];
    }

    public static function validTimezone(string $timezone): string
    {
        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'UTC';
    }
}
