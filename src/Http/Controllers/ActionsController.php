<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Http\Controllers;

use App\Models\Inventory\ProductCategory;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule as ValidationRule;
use Illuminate\Validation\ValidationException;
use Inventoros\Plugins\Teams\Jobs\SendDelivery;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\EventCatalog;
use Inventoros\Plugins\Teams\Notify\QuietHours;
use Inventoros\Plugins\Teams\Notify\RuleIndex;
use Inventoros\Plugins\Teams\Notify\RuleSpec;
use Inventoros\Plugins\Teams\Notify\Sender;
use Inventoros\Plugins\Teams\Support\Background;
use Inventoros\Plugins\Teams\Support\Permissions;
use Inventoros\Plugins\Teams\Teams\WorkflowUrl;

/**
 * Every write the plugin's pages make, under /p/teams/actions (web group:
 * session, CSRF, two-factor). Each action checks the permission on the
 * server and resolves records inside the user's organization only; a record
 * of another organization is a 404.
 *
 * Nothing here talks to Teams inline: test messages and resends are
 * queued.
 */
final class ActionsController extends Controller
{
    // ==================== CHANNELS ====================

    public function storeChannel(Request $request): RedirectResponse
    {
        $user = $this->manager($request);
        $data = $this->validateChannel($request, null);

        Channel::create(['organization_id' => $user->organization_id] + $data);
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.channel_saved'));
    }

    public function updateChannel(Request $request, int $channel): RedirectResponse
    {
        $user = $this->manager($request);
        $model = Channel::query()->forOrganization((int) $user->organization_id)->findOrFail($channel);
        $data = $this->validateChannel($request, $model);

        $model->fill($data)->save();
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.channel_saved'));
    }

    public function destroyChannel(Request $request, int $channel): RedirectResponse
    {
        $user = $this->manager($request);
        Channel::query()->forOrganization((int) $user->organization_id)->findOrFail($channel)->delete();
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.channel_deleted'));
    }

    public function testChannel(Request $request, int $channel): RedirectResponse
    {
        $user = $this->manager($request);
        $model = Channel::query()->forOrganization((int) $user->organization_id)->findOrFail($channel);

        $delivery = Delivery::create([
            'organization_id' => $user->organization_id,
            'channel_id' => $model->id,
            'kind' => Delivery::KIND_TEST,
            'status' => Delivery::PENDING,
            'summary' => __('teams::messages.test.title'),
        ]);

        Background::dispatch(new SendDelivery($delivery->id));

        return back()->with('success', __('teams::messages.flash.test_queued'));
    }

    // ==================== RULES ====================

    public function storeRule(Request $request): RedirectResponse
    {
        $user = $this->manager($request);

        Rule::create(['organization_id' => $user->organization_id] + $this->validateRule($request, $user));
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.rule_saved'));
    }

    public function updateRule(Request $request, int $rule): RedirectResponse
    {
        $user = $this->manager($request);
        $model = Rule::query()->forOrganization((int) $user->organization_id)->findOrFail($rule);

        $model->fill($this->validateRule($request, $user))->save();
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.rule_saved'));
    }

    public function destroyRule(Request $request, int $rule): RedirectResponse
    {
        $user = $this->manager($request);
        Rule::query()->forOrganization((int) $user->organization_id)->findOrFail($rule)->delete();
        RuleIndex::forget((int) $user->organization_id);

        return back()->with('success', __('teams::messages.flash.rule_deleted'));
    }

    // ==================== DELIVERIES ====================

    public function resend(Request $request, int $delivery): RedirectResponse
    {
        $user = $this->manager($request);
        $model = Delivery::query()->forOrganization((int) $user->organization_id)->findOrFail($delivery);

        if (! Sender::resend($model)) {
            return back()->with('error', __('teams::messages.flash.not_dead'));
        }

        Background::dispatch(new SendDelivery($model->id));

        return back()->with('success', __('teams::messages.flash.resend_queued'));
    }

    public function resendDead(Request $request): RedirectResponse
    {
        $user = $this->manager($request);
        $channelId = (int) $request->input('channel', 0);

        $dead = Delivery::query()
            ->forOrganization((int) $user->organization_id)
            ->where('status', Delivery::DEAD)
            ->when($channelId > 0, fn ($q) => $q->where('channel_id', $channelId))
            ->orderBy('id')
            ->limit(500)
            ->get();

        $count = 0;
        foreach ($dead as $delivery) {
            if (Sender::resend($delivery)) {
                Background::dispatch(new SendDelivery($delivery->id));
                $count++;
            }
        }

        return back()->with('success', trans_choice('teams::messages.flash.resent_many', $count, ['count' => $count]));
    }

    // ==================== HELPERS ====================

    private function manager(Request $request): User
    {
        $user = $request->user();

        if (! Permissions::canManage($user)) {
            abort(403);
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateChannel(Request $request, ?Channel $existing): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'webhook_url' => ['nullable', 'string', 'max:'.WorkflowUrl::MAX_LENGTH],
            'rate_per_minute' => ['nullable', 'integer', 'min:1', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $out = [
            'name' => $data['name'],
            'kind' => Channel::KIND_WORKFLOW,
            'rate_per_minute' => (int) ($data['rate_per_minute'] ?? 20),
            'is_active' => $request->has('is_active') ? (bool) $data['is_active'] : ($existing?->is_active ?? true),
        ];

        // On edit, an empty URL keeps the saved one (the page never sees it).
        $url = trim((string) ($data['webhook_url'] ?? ''));

        if ($url === '' && ($existing === null || ! $existing->webhook_url)) {
            throw ValidationException::withMessages(['webhook_url' => __('teams::messages.validation.webhook_required')]);
        }
        if ($url !== '' && WorkflowUrl::isRetiredConnector($url)) {
            throw ValidationException::withMessages(['webhook_url' => __('teams::messages.validation.webhook_retired')]);
        }
        if ($url !== '' && ! WorkflowUrl::isValid($url)) {
            throw ValidationException::withMessages(['webhook_url' => __('teams::messages.validation.webhook_invalid')]);
        }
        if ($url !== '') {
            $out['webhook_url'] = $url;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRule(Request $request, User $user): array
    {
        $org = (int) $user->organization_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel_id' => ['required', 'integer', ValidationRule::exists('plg_teams_channels', 'id')->where('organization_id', $org)],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', ValidationRule::in(EventCatalog::types())],
            'filters' => ['nullable', 'array'],
            'filters.warehouse_ids' => ['nullable', 'array'],
            'filters.warehouse_ids.*' => ['integer'],
            'filters.category_ids' => ['nullable', 'array'],
            'filters.category_ids.*' => ['integer'],
            'filters.min_quantity' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'filters.min_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'quiet_start' => ['nullable', 'date_format:H:i', 'required_with:quiet_end'],
            'quiet_end' => ['nullable', 'date_format:H:i', 'required_with:quiet_start'],
            'timezone' => ['nullable', 'string', ValidationRule::in(timezone_identifiers_list())],
            'digest' => ['required', ValidationRule::in(RuleSpec::DIGESTS)],
            'digest_hour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Filters may only name this organization's warehouses and categories.
        $warehouses = array_values(array_unique(array_map('intval', $data['filters']['warehouse_ids'] ?? [])));
        $categories = array_values(array_unique(array_map('intval', $data['filters']['category_ids'] ?? [])));

        if ($warehouses !== [] && Warehouse::query()->withoutGlobalScopes()->where('organization_id', $org)->whereIn('id', $warehouses)->count() !== count($warehouses)) {
            throw ValidationException::withMessages(['filters.warehouse_ids' => __('teams::messages.validation.unknown_warehouse')]);
        }
        if ($categories !== [] && ProductCategory::query()->withoutGlobalScopes()->where('organization_id', $org)->whereIn('id', $categories)->count() !== count($categories)) {
            throw ValidationException::withMessages(['filters.category_ids' => __('teams::messages.validation.unknown_category')]);
        }

        return [
            'name' => $data['name'],
            'channel_id' => (int) $data['channel_id'],
            'events' => array_values(array_unique($data['events'])),
            'filters' => [
                'warehouse_ids' => $warehouses,
                'category_ids' => $categories,
                'min_quantity' => isset($data['filters']['min_quantity']) ? (int) $data['filters']['min_quantity'] : null,
                'min_value' => isset($data['filters']['min_value']) ? (string) $data['filters']['min_value'] : null,
            ],
            'quiet_start' => $data['quiet_start'] ?? null,
            'quiet_end' => $data['quiet_end'] ?? null,
            'timezone' => QuietHours::validTimezone((string) ($data['timezone'] ?? $user->organization?->timezone ?? 'UTC')),
            'digest' => $data['digest'],
            'digest_hour' => (int) ($data['digest_hour'] ?? 8),
            'is_active' => $request->has('is_active') ? (bool) $data['is_active'] : true,
        ];
    }
}
