<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Illuminate\Support\Facades\Cache;
use Inventoros\Plugins\Teams\Models\Rule;

/**
 * Which event types an organization routes anywhere, cached, so a core hook
 * in an organization without a matching rule costs one cache read and queues
 * nothing. Forget it whenever a rule or channel changes.
 */
final class RuleIndex
{
    private const TTL = 600;

    public static function wants(int $organizationId, string $type): bool
    {
        return in_array($type, self::types($organizationId), true);
    }

    /**
     * @return array<int, string>
     */
    public static function types(int $organizationId): array
    {
        return Cache::remember(self::key($organizationId), self::TTL, static function () use ($organizationId): array {
            $types = [];

            Rule::query()
                ->forOrganization($organizationId)
                ->where('is_active', true)
                ->whereHas('channel', fn ($q) => $q->where('is_active', true))
                ->get(['id', 'events'])
                ->each(function (Rule $rule) use (&$types): void {
                    foreach ((array) $rule->events as $type) {
                        $types[(string) $type] = true;
                    }
                });

            return array_keys($types);
        });
    }

    public static function forget(int $organizationId): void
    {
        Cache::forget(self::key($organizationId));
    }

    private static function key(int $organizationId): string
    {
        return 'plg:teams:rules:'.$organizationId;
    }
}
