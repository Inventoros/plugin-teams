<?php

/**
 * Seeds the README screenshots and the browser test: run from the
 * Inventoros root after `php artisan db:seed --class=E2ETestSeeder` and
 * activating the plugin.
 *
 *     php plugins/teams/e2e/seed.php
 *
 * Adds three Teams channels, rules and a delivery log with every status to
 * the E2E organization. No request goes to Microsoft: the rows are written
 * directly, and the workflow URLs carry made-up signatures. Safe to run
 * again: it clears the plugin's own rows.
 */

declare(strict_types=1);

use App\Models\Auth\Organization;
use App\Models\Inventory\ProductCategory;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Console\Kernel;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\RoutedEvent;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;

$root = getcwd();
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

App\Models\System\SystemSetting::set('installed', true, 'boolean');

$user = User::where('email', 'e2e-test@inventoros.test')->firstOrFail();
$organization = Organization::findOrFail($user->organization_id);
$org = $organization->id;

foreach ([Delivery::class, RoutedEvent::class, Rule::class, Channel::class] as $model) {
    $model::query()->where('organization_id', $org)->delete();
}

$main = Warehouse::withoutGlobalScopes()->updateOrCreate(['organization_id' => $org, 'code' => 'TOR'], ['name' => 'Toronto DC', 'is_active' => true]);
$fasteners = ProductCategory::withoutGlobalScopes()->updateOrCreate(['organization_id' => $org, 'slug' => 'fasteners'], ['name' => 'Fasteners', 'is_active' => true]);

$workflow = static fn (string $id, string $sig): string => 'https://default7c1e2d3f4a5b.6c.environment.api.powerplatform.com/powerautomate/automations/direct/workflows/'
    .$id.'/triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig='.$sig;

$ops = Channel::create([
    'organization_id' => $org, 'name' => 'Warehouse Ops > Alerts',
    'webhook_url' => $workflow('5f0c9a1b2d3e4f5a6b7c8d9e0f1a2b3c', 'demoSignatureOpsQ7wR2tY5uI8oP1aS4dF6'), 'rate_per_minute' => 20,
    'is_active' => true, 'last_success_at' => now()->subMinutes(4),
]);
$approvals = Channel::create([
    'organization_id' => $org, 'name' => 'Management > Approvals',
    'webhook_url' => 'https://prod-27.canadacentral.logic.azure.com/workflows/8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c3d/triggers/manual/paths/invoke?api-version=2016-06-01&sig=demoSignatureApprovalsZx9Cv8Bn7Mm6',
    'rate_per_minute' => 30, 'is_active' => true, 'last_success_at' => now()->subMinutes(32),
]);
$buyers = Channel::create([
    'organization_id' => $org, 'name' => 'Purchasing > General',
    'webhook_url' => $workflow('1d2c3b4a5f6e7d8c9b0a1f2e3d4c5b6a', 'demoSignatureBuyersLk3Jh4Gf5Ds6Aq7W'), 'rate_per_minute' => 10,
    'is_active' => true, 'last_failure_at' => now()->subMinutes(12), 'consecutive_failures' => 2, 'last_error' => 'WorkflowRequestsThrottled',
]);

$rules = [
    Rule::create(['organization_id' => $org, 'channel_id' => $ops->id, 'name' => 'Stock alerts, Toronto', 'events' => [E::STOCK_LOW, E::STOCK_WAREHOUSE_LOW, E::STOCK_OUT],
        'filters' => ['warehouse_ids' => [$main->id], 'category_ids' => [], 'min_quantity' => null, 'min_value' => null],
        'quiet_start' => '22:00', 'quiet_end' => '07:00', 'timezone' => 'America/Toronto', 'digest' => 'off', 'digest_hour' => 8, 'is_active' => true]),
    Rule::create(['organization_id' => $org, 'channel_id' => $ops->id, 'name' => 'Large adjustments', 'events' => [E::STOCK_ADJUSTED],
        'filters' => ['warehouse_ids' => [], 'category_ids' => [$fasteners->id], 'min_quantity' => 50, 'min_value' => '500'],
        'timezone' => 'America/Toronto', 'digest' => 'off', 'digest_hour' => 8, 'is_active' => true]),
    Rule::create(['organization_id' => $org, 'channel_id' => $approvals->id, 'name' => 'Approvals', 'events' => [E::APPROVAL_REQUESTED, E::APPROVAL_DECIDED],
        'filters' => [], 'timezone' => 'America/Toronto', 'digest' => 'off', 'digest_hour' => 8, 'is_active' => true]),
    Rule::create(['organization_id' => $org, 'channel_id' => $buyers->id, 'name' => 'Purchasing daily digest', 'events' => [E::PO_SENT, E::PO_RECEIVED, E::RETURN_REQUESTED],
        'filters' => ['warehouse_ids' => [], 'category_ids' => [], 'min_quantity' => null, 'min_value' => '1000'],
        'timezone' => 'America/Toronto', 'digest' => 'daily', 'digest_hour' => 8, 'is_active' => true]),
];

$log = [
    [$ops, $rules[0], 'Low stock: Hex bolt M8', Delivery::SENT, 1, 202, null, 3],
    [$approvals, $rules[2], 'Approval needed: purchase order PO-20261005-0042', Delivery::SENT, 1, 202, null, 9],
    [$ops, $rules[1], 'Stock adjusted: Wood screw 4x40 -120', Delivery::SENT, 1, 202, null, 26],
    [$buyers, $rules[3], 'Purchase order PO-20261004-0038 received', Delivery::HELD, 0, null, null, 41],
    [$buyers, $rules[3], 'Purchase order PO-20261005-0041 sent', Delivery::RETRYING, 2, 429, 'WorkflowRequestsThrottled', 12],
    [$ops, $rules[0], 'Out of stock: Lock washer M6', Delivery::DEAD, 1, 404, 'WorkflowNotFound', 180],
    [$approvals, $rules[2], 'Rejected: stock adjustment request ADJ-REQ-17', Delivery::SENT, 1, 202, null, 240],
];

Delivery::create([
    'organization_id' => $org, 'channel_id' => $approvals->id, 'kind' => Delivery::KIND_TEST, 'status' => Delivery::SENT,
    'summary' => 'Inventoros is connected', 'attempts' => 1, 'last_status_code' => 202, 'sent_at' => now()->subHours(5),
])->forceFill(['created_at' => now()->subHours(5)])->save();

foreach (array_reverse($log) as [$channel, $rule, $summary, $status, $attempts, $code, $error, $minutesAgo]) {
    (new Delivery)->forceFill([
        'organization_id' => $org, 'channel_id' => $channel->id, 'rule_id' => $rule->id, 'kind' => Delivery::KIND_EVENT,
        'status' => $status, 'summary' => $summary, 'attempts' => $attempts, 'last_status_code' => $code, 'last_error' => $error,
        'deliver_after' => $status === Delivery::HELD ? now()->addDay()->setTime(12, 0) : null,
        'next_attempt_at' => $status === Delivery::RETRYING ? now()->addMinutes(2) : null,
        'sent_at' => $status === Delivery::SENT ? now()->subMinutes($minutesAgo) : null,
        'created_at' => now()->subMinutes($minutesAgo), 'updated_at' => now()->subMinutes($minutesAgo),
    ])->save();
}

echo json_encode(['ok' => true]);
