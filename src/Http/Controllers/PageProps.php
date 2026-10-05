<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Http\Controllers;

use App\Models\Inventory\ProductCategory;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\EventCatalog;
use Inventoros\Plugins\Teams\Support\CoreSupport;
use Inventoros\Plugins\Teams\Support\Permissions;
use Inventoros\Plugins\Teams\Teams\WorkflowUrl;

/**
 * Props for the plugin's pages. Every query is limited to the viewer's
 * organization. Secrets never leave the server: workflow URLs (their signature is
 * the secret) are masked, and the models hide their encrypted columns from serialization.
 */
final class PageProps
{
    /**
     * @return array<string, mixed>
     */
    public static function settings(User $user): array
    {
        $org = (int) $user->organization_id;

        return [
            'channels' => Channel::query()->forOrganization($org)->withCount('rules')->orderBy('name')->get()->map(fn (Channel $c) => self::channel($c))->all(),
            'limited' => CoreSupport::limited(),
            'urls' => self::urls(),
            'can' => self::can($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(User $user): array
    {
        $org = (int) $user->organization_id;

        return [
            'rules' => Rule::query()->forOrganization($org)->with('channel:id,name')->orderBy('name')->get()->map(fn (Rule $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'channel_id' => $r->channel_id,
                'channel' => $r->channel?->name,
                'events' => array_values((array) $r->events),
                'filters' => [
                    'warehouse_ids' => array_values(array_map('intval', (array) ($r->filters['warehouse_ids'] ?? []))),
                    'category_ids' => array_values(array_map('intval', (array) ($r->filters['category_ids'] ?? []))),
                    'min_quantity' => $r->filters['min_quantity'] ?? null,
                    'min_value' => $r->filters['min_value'] ?? null,
                ],
                'quiet_start' => $r->quiet_start,
                'quiet_end' => $r->quiet_end,
                'timezone' => $r->timezone,
                'digest' => $r->digest,
                'digest_hour' => $r->digest_hour,
                'is_active' => $r->is_active,
            ])->all(),
            'channels' => Channel::query()->forOrganization($org)->orderBy('name')->get(['id', 'name', 'is_active'])->toArray(),
            'catalog' => EventCatalog::describe(),
            'warehouses' => Warehouse::query()->withoutGlobalScopes()->where('organization_id', $org)->orderBy('name')->get(['id', 'name'])->toArray(),
            'categories' => ProductCategory::query()->withoutGlobalScopes()->where('organization_id', $org)->orderBy('name')->get(['id', 'name'])->toArray(),
            'timezones' => timezone_identifiers_list(),
            'defaultTimezone' => (string) ($user->organization?->timezone ?: 'UTC'),
            'limited' => CoreSupport::limited(),
            'urls' => self::urls(),
            'can' => self::can($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function log(Request $request, User $user): array
    {
        $org = (int) $user->organization_id;
        $status = (string) $request->query('status', '');
        $channelId = (int) $request->query('channel', 0);

        $page = Delivery::query()
            ->forOrganization($org)
            ->where('status', '!=', Delivery::BATCHED)
            ->when(in_array($status, Delivery::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($channelId > 0, fn ($q) => $q->where('channel_id', $channelId))
            ->with(['channel:id,name', 'rule:id,name'])
            ->withCount('batched')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $counts = Delivery::query()->forOrganization($org)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n) => (int) $n)
            ->all();

        return [
            'deliveries' => collect($page->items())->map(fn (Delivery $d) => [
                'id' => $d->id,
                'kind' => $d->kind,
                'status' => $d->status,
                'summary' => $d->summary,
                'channel' => $d->channel?->name,
                'rule' => $d->rule?->name,
                'events' => $d->kind === Delivery::KIND_DIGEST ? $d->batched_count : null,
                'attempts' => $d->attempts,
                'last_status_code' => $d->last_status_code,
                'last_error' => $d->last_error,
                'deliver_after' => $d->deliver_after?->toIso8601String(),
                'next_attempt_at' => $d->next_attempt_at?->toIso8601String(),
                'sent_at' => $d->sent_at?->toIso8601String(),
                'created_at' => $d->created_at?->toIso8601String(),
            ])->all(),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'counts' => $counts,
            'statuses' => array_values(array_diff(Delivery::STATUSES, [Delivery::BATCHED])),
            'channels' => Channel::query()->forOrganization($org)->orderBy('name')->get(['id', 'name'])->toArray(),
            'filter' => ['status' => $status, 'channel' => $channelId ?: null],
            'canManage' => Permissions::canManage($user),
            'urls' => self::urls(),
            'can' => self::can($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function channel(Channel $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'kind' => $c->kind,
            'webhook_mask' => WorkflowUrl::mask($c->webhook_url),
            'rate_per_minute' => $c->rate_per_minute,
            'is_active' => $c->is_active,
            'rules_count' => (int) ($c->rules_count ?? 0),
            'last_success_at' => $c->last_success_at?->toIso8601String(),
            'last_failure_at' => $c->last_failure_at?->toIso8601String(),
            'last_error' => $c->last_error,
            'consecutive_failures' => $c->consecutive_failures,
        ];
    }

    /**
     * @return array{manage: bool, viewLog: bool}
     */
    private static function can(User $user): array
    {
        return ['manage' => Permissions::canManage($user), 'viewLog' => Permissions::canViewLog($user)];
    }

    /**
     * @return array<string, string>
     */
    private static function urls(): array
    {
        return [
            'settings' => route('plg.teams.settings'),
            'rules' => route('plg.teams.rules'),
            'log' => route('plg.teams.log'),
            'actions' => url('p/teams/actions'),
        ];
    }
}
