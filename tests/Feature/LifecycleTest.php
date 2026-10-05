<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use App\Models\PermissionSet;
use App\Models\Plugin;
use App\Models\Role;
use App\Services\PluginService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Support\Migrations;
use Inventoros\Plugins\Teams\Support\Permissions;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

final class LifecycleTest extends TestCase
{
    use TeamsWorld;

    private const TABLES = ['plg_teams_channels', 'plg_teams_rules', 'plg_teams_events', 'plg_teams_deliveries'];

    public function test_activation_marks_the_plugin_active_and_creates_its_tables(): void
    {
        $this->assertTrue((bool) Plugin::where('slug', 'teams')->value('is_active'));

        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} should exist after activation");
        }
    }

    public function test_migrations_are_recorded_under_the_plugin_prefix(): void
    {
        $this->assertCount(4, DB::table('migrations')->where('migration', 'like', '%_plg_teams_%')->pluck('migration'));
        $this->assertCount(4, glob(Migrations::path().'/*_plg_teams_*.php'));
    }

    public function test_deactivating_keeps_the_data_and_reactivating_is_idempotent(): void
    {
        $rule = $this->rule($this->webhookChannel(), [E::STOCK_LOW]);

        $plugins = app(PluginService::class);
        $plugins->deactivatePlugin('teams');

        $this->assertFalse((bool) Plugin::where('slug', 'teams')->value('is_active'));
        $this->assertTrue(Schema::hasTable('plg_teams_rules'));

        $plugins->activatePlugin('teams');

        $this->assertNotNull(Rule::find($rule->id));
        $this->assertSame(self::WEBHOOK, Channel::sole()->webhook_url);
        $this->assertSame(4, DB::table('migrations')->where('migration', 'like', '%_plg_teams_%')->count());
    }

    public function test_uninstall_removes_only_what_the_plugin_created(): void
    {
        $product = $this->product();
        $this->rule($this->webhookChannel(), [E::STOCK_LOW]);

        $role = Role::where('slug', 'system-member')->firstOrFail();
        $role->update(['permissions' => ['view_products', Permissions::MANAGE, Permissions::VIEW_LOG, 'slack.manage']]);
        $set = PermissionSet::create([
            'organization_id' => $this->organization->id, 'name' => 'Teams people', 'permissions' => ['view_orders', Permissions::VIEW_LOG],
        ]);

        $coreMigrations = DB::table('migrations')->where('migration', 'not like', '%_plg_teams_%')->count();

        $this->runUninstallHook();

        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} should be dropped on uninstall");
        }

        $this->assertSame(0, DB::table('migrations')->where('migration', 'like', '%_plg_teams_%')->count());
        $this->assertSame($coreMigrations, DB::table('migrations')->count());
        $this->assertSame(['view_products', 'slack.manage'], $role->fresh()->permissions, 'other plugins keep their permissions');
        $this->assertSame(['view_orders'], $set->fresh()->permissions);
        $this->assertNotNull($product->fresh(), 'core data must survive uninstall');
        $this->assertSame(100, $product->fresh()->stock);
    }

    public function test_uninstall_is_safe_to_run_twice(): void
    {
        $this->runUninstallHook();
        $this->runUninstallHook();

        $this->assertFalse(Schema::hasTable('plg_teams_rules'));
    }

    /**
     * Run hooks/uninstall.php the way PluginService::deletePlugin() does,
     * without deleting the plugin folder the test suite is running from.
     */
    private function runUninstallHook(): void
    {
        (static function (string $file): void {
            require $file;
        })(dirname(__DIR__, 2).'/hooks/uninstall.php');
    }
}
