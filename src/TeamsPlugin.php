<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams;

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Inventoros\Plugins\Teams\Console\FlushCommand;
use Inventoros\Plugins\Teams\Console\PruneCommand;
use Inventoros\Plugins\Teams\Events\HookListeners;
use Inventoros\Plugins\Teams\Http\Controllers\ActionsController;
use Inventoros\Plugins\Teams\Http\Controllers\PageProps;
use Inventoros\Plugins\Teams\Notify\Formatter;
use Inventoros\Plugins\Teams\Notify\Transport;
use Inventoros\Plugins\Teams\Support\Permissions;
use Inventoros\Plugins\Teams\Teams\AdaptiveCardFormatter;
use Inventoros\Plugins\Teams\Teams\TeamsTransport;

/**
 * Everything the plugin registers with Inventoros, in one place.
 *
 * Called once per application by the closure Plugin.php returns. Nothing here
 * may query the database at registration time: this runs on every request,
 * and before the installer has created any tables.
 *
 * Names follow the plugin route namespace: route names plg.teams.*, pages
 * under /p/teams, writes under /p/teams/actions. Core never registers routes
 * there, so the plugin cannot collide with a core route on any version.
 */
final class TeamsPlugin
{
    public const SLUG = 'teams';

    /** Route name prefix. */
    public const ROUTE = 'plg.teams.';

    /** URI prefix for pages and write routes. */
    public const URI = 'p/teams';

    /**
     * @param  array<string, mixed>  $manifest
     */
    public function __construct(
        private readonly string $slug,
        private readonly array $manifest,
        private readonly string $path,
    ) {}

    public function register(): void
    {
        $this->registerTranslations();
        $this->registerBindings();
        $this->registerPermissions();
        $this->registerRoutes();
        $this->registerPages();
        $this->registerNavigation();
        HookListeners::register();
        $this->registerCommands();
        $this->registerSchedule();
    }

    /**
     * Server strings (card text, flash messages) live in
     * lang/{locale}/messages.php: __('teams::messages.key').
     */
    private function registerTranslations(): void
    {
        app('translator')->addNamespace(self::SLUG, $this->path.'/lang');
    }

    /**
     * The Teams halves of the Notify layer.
     */
    private function registerBindings(): void
    {
        app()->bind(Formatter::class, AdaptiveCardFormatter::class);
        app()->bind(Transport::class, TeamsTransport::class);
    }

    private function registerPermissions(): void
    {
        if (! Permissions::canRegister()) {
            return;
        }

        foreach (Permissions::definitions() as $name => [$label, $description]) {
            register_permission($name, $label, $description, 'Microsoft Teams');
        }
    }

    /**
     * Writes are web-group routes under /p/teams/actions (session, CSRF,
     * two-factor), never on a URI a page uses. The plugin receives nothing
     * from Microsoft, so it has no inbound webhook routes.
     */
    private function registerRoutes(): void
    {
        Route::middleware(['web', 'auth', 'throttle:120,1'])
            ->prefix(self::URI.'/actions')
            ->name(self::ROUTE.'actions.')
            ->group(function (): void {
                Route::post('channels', [ActionsController::class, 'storeChannel'])->name('channels.store');
                Route::put('channels/{channel}', [ActionsController::class, 'updateChannel'])->whereNumber('channel')->name('channels.update');
                Route::delete('channels/{channel}', [ActionsController::class, 'destroyChannel'])->whereNumber('channel')->name('channels.destroy');
                Route::post('channels/{channel}/test', [ActionsController::class, 'testChannel'])->whereNumber('channel')->name('channels.test');

                Route::post('rules', [ActionsController::class, 'storeRule'])->name('rules.store');
                Route::put('rules/{rule}', [ActionsController::class, 'updateRule'])->whereNumber('rule')->name('rules.update');
                Route::delete('rules/{rule}', [ActionsController::class, 'destroyRule'])->whereNumber('rule')->name('rules.destroy');

                Route::post('deliveries/{delivery}/resend', [ActionsController::class, 'resend'])->whereNumber('delivery')->name('deliveries.resend');
                Route::post('deliveries/resend-dead', [ActionsController::class, 'resendDead'])->name('deliveries.resend-dead');
            });
    }

    private function registerPages(): void
    {
        register_page(self::ROUTE.'settings', 'Plugin::'.self::SLUG.'/Settings', [
            'uri' => self::URI,
            'title' => 'Microsoft Teams',
            'permission' => Permissions::manage(),
            'props' => fn ($request, $user) => PageProps::settings($user),
        ]);

        register_page(self::ROUTE.'rules', 'Plugin::'.self::SLUG.'/Rules', [
            'uri' => self::URI.'/rules',
            'title' => 'Microsoft Teams rules',
            'permission' => Permissions::manage(),
            'props' => fn ($request, $user) => PageProps::rules($user),
        ]);

        register_page(self::ROUTE.'log', 'Plugin::'.self::SLUG.'/DeliveryLog', [
            'uri' => self::URI.'/log',
            'title' => 'Microsoft Teams delivery log',
            'permission' => Permissions::viewLog(),
            'props' => fn ($request, $user) => PageProps::log($request, $user),
        ]);
    }

    private function registerNavigation(): void
    {
        register_menu_item([
            'label' => 'Microsoft Teams',
            'label_key' => 'plugins.teams.menu.settings',
            'route' => self::ROUTE.'settings',
            'permission' => Permissions::manage(),
            'position' => 910,
            'active_routes' => [self::ROUTE.'settings', self::ROUTE.'rules'],
        ]);

        if (Permissions::canRegister()) {
            register_menu_item([
                'label' => 'Teams log',
                'label_key' => 'plugins.teams.menu.log',
                'route' => self::ROUTE.'log',
                'permission' => Permissions::VIEW_LOG,
                'position' => 911,
            ]);
        }
    }

    private function registerCommands(): void
    {
        if (! app()->runningInConsole()) {
            return;
        }

        Artisan::starting(static function (Artisan $artisan): void {
            $artisan->resolveCommands(self::commands());
        });
    }

    /**
     * @return array<int, class-string>
     */
    public static function commands(): array
    {
        return [FlushCommand::class, PruneCommand::class];
    }

    /**
     * teams:flush every minute (digests, quiet hours, stalled retries);
     * teams:prune daily.
     */
    private function registerSchedule(): void
    {
        $define = static function (Schedule $schedule): void {
            $schedule->command('teams:flush')->everyMinute()->withoutOverlapping(5);
            $schedule->command('teams:prune')->dailyAt('04:40')->withoutOverlapping();
        };

        if (app()->resolved(Schedule::class)) {
            $define(app(Schedule::class));

            return;
        }

        app()->afterResolving(Schedule::class, $define);
    }
}
