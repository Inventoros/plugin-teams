<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Support;

use App\Services\HookRegistry;
use Inventoros\Plugins\Teams\Notify\EventCatalog;

/**
 * Feature detection against the running Inventoros: which event types its
 * hooks can produce. Approval requests and decisions for purchase orders,
 * stock adjustments and transfers, and finished imports, need the
 * approval_requested, approval_decided and import_finished hooks
 * (Inventoros#252); sales order approvals work on every 2.0 core.
 */
final class CoreSupport
{
    public static function hasHook(string $hook): bool
    {
        try {
            return array_key_exists($hook, HookRegistry::getActions());
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Event types this core cannot fully produce, with the hook they need.
     *
     * @return array<string, string>
     */
    public static function limited(): array
    {
        $limited = [];

        if (! self::hasHook('approval_requested')) {
            $limited[EventCatalog::APPROVAL_REQUESTED] = 'approval_requested';
        }
        if (! self::hasHook('approval_decided')) {
            $limited[EventCatalog::APPROVAL_DECIDED] = 'approval_decided';
        }
        if (! self::hasHook('import_finished')) {
            $limited[EventCatalog::IMPORT_FINISHED] = 'import_finished';
        }

        return $limited;
    }
}
