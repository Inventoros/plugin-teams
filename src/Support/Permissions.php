<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Support;

use App\Models\User;
use App\Services\PluginUIService;

/**
 * The plugin's permissions.
 *
 *  - teams.manage    channels, rules, test messages, resending
 *  - teams.view_log  the delivery log (read only)
 *
 * Plugin permissions are named "{slug}.{ability}" (the ability may use
 * letters, digits and underscores). When the running Inventoros cannot
 * register plugin permissions (no register_permission()), both fall back to
 * the core edit_settings permission, so the plugin never grants more than
 * core already does.
 */
final class Permissions
{
    public const MANAGE = 'teams.manage';

    public const VIEW_LOG = 'teams.view_log';

    public const FALLBACK = 'edit_settings';

    public static function canRegister(): bool
    {
        return function_exists('register_permission');
    }

    /**
     * @return array<string, array{0: string, 1: string}> name => [label, description]
     */
    public static function definitions(): array
    {
        return [
            self::MANAGE => ['Manage Microsoft Teams', 'Add Teams channels, choose routing rules, send test messages and resend failed deliveries'],
            self::VIEW_LOG => ['View the Microsoft Teams delivery log', 'See which notifications were sent to Microsoft Teams and why any failed'],
        ];
    }

    public static function manage(): string
    {
        return self::canRegister() ? self::MANAGE : self::FALLBACK;
    }

    public static function viewLog(): string|array
    {
        return self::canRegister() ? [self::VIEW_LOG, self::MANAGE] : self::FALLBACK;
    }

    public static function canManage(?User $user): bool
    {
        return $user !== null && PluginUIService::allows($user, self::manage());
    }

    public static function canViewLog(?User $user): bool
    {
        return $user !== null && PluginUIService::allows($user, self::viewLog());
    }
}
