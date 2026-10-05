<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Delivery;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Support\Permissions;
use Inventoros\Plugins\Teams\Teams\WorkflowUrl;
use Inventoros\Plugins\Teams\Tests\Concerns\TeamsWorld;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * Pages and write routes: the plg.teams.* / /p/teams namespace, permissions,
 * secrets kept on the server, input validation (Microsoft workflow hosts
 * only), and tenant isolation of every record.
 */
final class PagesAndSettingsTest extends TestCase
{
    use TeamsWorld;

    private const PAGES = ['/p/teams', '/p/teams/rules', '/p/teams/log'];

    public function test_routes_live_in_the_plugin_namespace(): void
    {
        $this->assertSame(url('p/teams'), route('plg.teams.settings'));
        $this->assertSame(url('p/teams/rules'), route('plg.teams.rules'));
        $this->assertSame(url('p/teams/log'), route('plg.teams.log'));

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = (string) $route->getName();
            $uri = $route->uri();

            if (str_starts_with($name, 'plg.teams.')) {
                $this->assertTrue(str_starts_with($uri, 'p/teams'), "{$name} must live under /p/teams, not /{$uri}");
            }
            $this->assertFalse(str_starts_with($uri, 'teams/'), "nothing may be registered under /teams: {$uri}");
            $this->assertFalse(str_starts_with($name, 'teams.'), "route names start plg.teams.: {$name}");
        }
    }

    public function test_pages_need_the_plugin_permissions(): void
    {
        foreach (self::PAGES as $uri) {
            $this->get($uri)->assertRedirect();
        }

        foreach (self::PAGES as $uri) {
            $this->actingAs($this->member)->get($uri)->assertForbidden();
            $this->actingAs($this->admin)->get($uri)->assertOk();
        }

        $this->grantToMembers(Permissions::VIEW_LOG);
        $this->actingAs($this->member)->get('/p/teams/log')->assertOk();
        $this->actingAs($this->member)->get('/p/teams')->assertForbidden();
        $this->actingAs($this->member)->get('/p/teams/rules')->assertForbidden();

        $this->grantToMembers(Permissions::MANAGE);
        $this->actingAs($this->member)->get('/p/teams')->assertOk();
        $this->actingAs($this->member)->get('/p/teams/rules')->assertOk();
    }

    public function test_writes_need_teams_manage(): void
    {
        $channel = $this->webhookChannel();
        $rule = $this->rule($channel, [E::STOCK_LOW]);
        $dead = Delivery::create(['organization_id' => $this->organization->id, 'channel_id' => $channel->id, 'kind' => 'test', 'status' => Delivery::DEAD]);

        $this->grantToMembers(Permissions::VIEW_LOG);

        $this->actingAs($this->member)->post('/p/teams/actions/channels', ['name' => 'X', 'webhook_url' => self::WEBHOOK])->assertForbidden();
        $this->actingAs($this->member)->put("/p/teams/actions/channels/{$channel->id}", ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->member)->post("/p/teams/actions/channels/{$channel->id}/test")->assertForbidden();
        $this->actingAs($this->member)->delete("/p/teams/actions/channels/{$channel->id}")->assertForbidden();
        $this->actingAs($this->member)->post('/p/teams/actions/rules', ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->member)->delete("/p/teams/actions/rules/{$rule->id}")->assertForbidden();
        $this->actingAs($this->member)->post("/p/teams/actions/deliveries/{$dead->id}/resend")->assertForbidden();
        $this->actingAs($this->member)->post('/p/teams/actions/deliveries/resend-dead')->assertForbidden();

        auth()->logout();
        $this->post('/p/teams/actions/channels', ['name' => 'X', 'webhook_url' => self::WEBHOOK])->assertRedirect();

        $this->assertSame(1, Channel::count());
        $this->assertSame('Warehouse alerts', $channel->fresh()->name);
        $this->assertSame(Delivery::DEAD, $dead->fresh()->status);
    }

    public function test_the_workflow_url_never_reaches_the_browser(): void
    {
        $this->webhookChannel();

        $html = $this->actingAs($this->admin)->get('/p/teams')->assertOk()->getContent();

        $this->assertStringNotContainsString(self::SIGNATURE, $html);
        $this->assertStringNotContainsString('0123456789abcdef0123456789abcdef', $html, 'the full workflow id');
        $this->assertStringContainsString(
            'https://default0a1b2c3d4e5f.ab.environment.api.powerplatform.com/.../workflows/012345.../...?sig=****WXYZ',
            str_replace('\/', '/', $html),
        );

        foreach (['/p/teams/rules', '/p/teams/log'] as $uri) {
            $this->assertStringNotContainsString(self::SIGNATURE, $this->actingAs($this->admin)->get($uri)->getContent());
        }

        $this->assertArrayNotHasKey('webhook_url', Channel::first()->toArray());
        $this->assertStringNotContainsString(self::SIGNATURE, Channel::first()->toJson());
    }

    public function test_the_workflow_url_is_encrypted_at_rest(): void
    {
        $this->webhookChannel();

        $stored = (string) DB::table('plg_teams_channels')->value('webhook_url');

        $this->assertStringNotContainsString(self::SIGNATURE, $stored);
        $this->assertStringNotContainsString('powerplatform.com', $stored);
        $this->assertSame(self::WEBHOOK, decrypt($stored, false));
    }

    public function test_only_microsoft_workflow_urls_are_accepted(): void
    {
        $path = '/powerautomate/automations/direct/workflows/0123456789abcdef/triggers/manual/paths/invoke?api-version=1&sig=abc';

        foreach ([
            'http://x.environment.api.powerplatform.com'.$path,
            'https://x.environment.api.powerplatform.com.evil.example'.$path,
            'https://evil-environment.api.powerplatform.com'.$path,
            'https://environment.api.powerplatform.com'.$path,
            'https://169.254.169.254'.$path,
            'https://localhost'.$path,
            'https://127.0.0.1'.$path,
            'https://x.environment.api.powerplatform.com:8443'.$path,
            'https://user:pass@x.environment.api.powerplatform.com'.$path,
            'https://x.environment.api.powerplatform.com/powerautomate/other?sig=abc',
            'https://x.environment.api.powerplatform.com/powerautomate/automations/direct/workflows/0123/triggers/manual/paths/invoke?api-version=1',
            'https://prod-1.westus.logic.azure.com.attacker.io/workflows/0123/triggers/manual/paths/invoke?sig=abc',
            'javascript:alert(1)',
            'not a url',
        ] as $url) {
            $this->actingAs($this->admin)
                ->post('/p/teams/actions/channels', ['name' => 'X', 'webhook_url' => $url])
                ->assertSessionHasErrors(['webhook_url' => __('teams::messages.validation.webhook_invalid')]);
        }

        $this->actingAs($this->admin)
            ->post('/p/teams/actions/channels', ['name' => 'Ops', 'webhook_url' => self::WEBHOOK])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post('/p/teams/actions/channels', ['name' => 'Logic', 'webhook_url' => self::LOGIC_WEBHOOK])
            ->assertSessionHasNoErrors();

        $this->assertSame([self::WEBHOOK, self::LOGIC_WEBHOOK], Channel::orderBy('id')->get()->pluck('webhook_url')->all());
        $this->assertSame([Channel::KIND_WORKFLOW], Channel::query()->distinct()->pluck('kind')->all());
    }

    public function test_retired_office_365_connector_urls_get_their_own_message(): void
    {
        foreach ([
            'https://acme.webhook.office.com/webhookb2/abc@def/IncomingWebhook/123/456',
            'https://outlook.office.com/webhook/abc@def/IncomingWebhook/123/456',
        ] as $url) {
            $this->actingAs($this->admin)
                ->post('/p/teams/actions/channels', ['name' => 'Old', 'webhook_url' => $url])
                ->assertSessionHasErrors(['webhook_url' => __('teams::messages.validation.webhook_retired')]);
        }

        $this->assertTrue(WorkflowUrl::isRetiredConnector('https://acme.webhook.office.com/webhookb2/x'));
        $this->assertFalse(WorkflowUrl::isRetiredConnector(self::WEBHOOK));
        $this->assertSame(0, Channel::count());
    }

    public function test_editing_a_channel_keeps_the_saved_url_when_left_blank(): void
    {
        $channel = $this->webhookChannel();

        $this->actingAs($this->admin)->put("/p/teams/actions/channels/{$channel->id}", ['name' => 'Renamed', 'webhook_url' => '', 'rate_per_minute' => 5, 'is_active' => false])
            ->assertSessionHasNoErrors();

        $channel->refresh();
        $this->assertSame('Renamed', $channel->name);
        $this->assertSame(self::WEBHOOK, $channel->webhook_url);
        $this->assertSame(5, $channel->rate_per_minute);
        $this->assertFalse($channel->is_active);

        $this->actingAs($this->admin)->put("/p/teams/actions/channels/{$channel->id}", ['name' => 'Renamed', 'webhook_url' => self::LOGIC_WEBHOOK])
            ->assertSessionHasNoErrors();
        $this->assertSame(self::LOGIC_WEBHOOK, $channel->fresh()->webhook_url);

        $this->actingAs($this->admin)->post('/p/teams/actions/channels', ['name' => 'New', 'webhook_url' => ''])
            ->assertSessionHasErrors(['webhook_url' => __('teams::messages.validation.webhook_required')]);
        $this->actingAs($this->admin)->put("/p/teams/actions/channels/{$channel->id}", ['name' => 'X', 'rate_per_minute' => 500])
            ->assertSessionHasErrors('rate_per_minute');
    }

    public function test_a_test_message_is_sent_and_logged(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();

        $this->actingAs($this->admin)->post("/p/teams/actions/channels/{$channel->id}/test")->assertSessionHas('success');

        $delivery = Delivery::sole();
        $this->assertSame(Delivery::KIND_TEST, $delivery->kind);
        $this->assertSame(Delivery::SENT, $delivery->status);
        $this->assertSame(202, $delivery->last_status_code);
        $this->assertSame('Inventoros is connected', $this->fallback($this->teamsPosts()[0]));
    }

    public function test_rules_are_validated_and_saved(): void
    {
        $channel = $this->webhookChannel();
        $warehouse = Warehouse::create(['organization_id' => $this->organization->id, 'name' => 'Main', 'code' => 'MAIN']);

        $this->actingAs($this->admin)->post('/p/teams/actions/rules', [
            'name' => 'Big adjustments', 'channel_id' => $channel->id, 'events' => [E::STOCK_ADJUSTED],
            'filters' => ['warehouse_ids' => [$warehouse->id], 'min_quantity' => 50, 'min_value' => '250.00'],
            'quiet_start' => '22:00', 'quiet_end' => '07:00', 'timezone' => 'Europe/London', 'digest' => 'off',
        ])->assertSessionHasNoErrors();

        $rule = Rule::sole();
        $this->assertSame([E::STOCK_ADJUSTED], $rule->events);
        $this->assertSame([$warehouse->id], $rule->filters['warehouse_ids']);
        $this->assertSame(50, $rule->filters['min_quantity']);
        $this->assertSame('Europe/London', $rule->timezone);

        $this->actingAs($this->admin)->post('/p/teams/actions/rules', ['name' => 'Bad', 'channel_id' => $channel->id, 'events' => ['stock.exploded'], 'digest' => 'off'])
            ->assertSessionHasErrors('events.0');
        $this->actingAs($this->admin)->post('/p/teams/actions/rules', ['name' => 'Bad', 'channel_id' => $channel->id, 'events' => [E::STOCK_LOW], 'digest' => 'off', 'quiet_start' => '22:00'])
            ->assertSessionHasErrors('quiet_end');
        $this->actingAs($this->admin)->post('/p/teams/actions/rules', ['name' => 'Bad', 'channel_id' => $channel->id, 'events' => [E::STOCK_LOW], 'digest' => 'weekly'])
            ->assertSessionHasErrors('digest');
    }

    public function test_another_organizations_records_are_invisible_and_untouchable(): void
    {
        $other = $this->makeOrganization('Globex');
        $theirChannel = $this->webhookChannel($other, ['name' => 'Globex secret channel']);
        $theirRule = $this->rule($theirChannel, [E::STOCK_LOW], ['name' => 'Globex rule']);
        $theirWarehouse = Warehouse::create(['organization_id' => $other->id, 'name' => 'Globex WH', 'code' => 'GWH']);
        $theirDelivery = Delivery::create([
            'organization_id' => $other->id, 'channel_id' => $theirChannel->id, 'kind' => 'test', 'status' => Delivery::DEAD, 'summary' => 'Globex delivery',
        ]);
        $mine = $this->webhookChannel();

        foreach (self::PAGES as $uri) {
            $page = $this->actingAs($this->admin)->get($uri)->getContent();
            foreach (['Globex secret channel', 'Globex rule', 'Globex delivery', 'Globex WH'] as $name) {
                $this->assertStringNotContainsString($name, $page);
            }
        }

        $this->actingAs($this->admin)->put("/p/teams/actions/channels/{$theirChannel->id}", ['name' => 'Mine'])->assertNotFound();
        $this->actingAs($this->admin)->delete("/p/teams/actions/channels/{$theirChannel->id}")->assertNotFound();
        $this->actingAs($this->admin)->delete("/p/teams/actions/rules/{$theirRule->id}")->assertNotFound();
        $this->actingAs($this->admin)->put("/p/teams/actions/rules/{$theirRule->id}", ['name' => 'Mine'])->assertNotFound();
        $this->actingAs($this->admin)->post("/p/teams/actions/channels/{$theirChannel->id}/test")->assertNotFound();
        $this->actingAs($this->admin)->post("/p/teams/actions/deliveries/{$theirDelivery->id}/resend")->assertNotFound();
        $this->actingAs($this->admin)->post('/p/teams/actions/deliveries/resend-dead', ['channel' => $theirChannel->id])->assertSessionHas('success');

        // A rule cannot point at their channel or filter on their warehouse.
        $this->actingAs($this->admin)->post('/p/teams/actions/rules', ['name' => 'X', 'channel_id' => $theirChannel->id, 'events' => [E::STOCK_LOW], 'digest' => 'off'])
            ->assertSessionHasErrors('channel_id');
        $this->actingAs($this->admin)->post('/p/teams/actions/rules', [
            'name' => 'X', 'channel_id' => $mine->id, 'events' => [E::STOCK_WAREHOUSE_LOW], 'digest' => 'off', 'filters' => ['warehouse_ids' => [$theirWarehouse->id]],
        ])->assertSessionHasErrors('filters.warehouse_ids');

        $this->assertSame('Globex secret channel', $theirChannel->fresh()->name);
        $this->assertNotNull($theirRule->fresh());
        $this->assertSame(Delivery::DEAD, $theirDelivery->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_resending_failed_deliveries_from_the_log(): void
    {
        $this->fakeTeamsOk();
        $channel = $this->webhookChannel();
        $dead = collect(range(1, 3))->map(fn () => Delivery::create([
            'organization_id' => $this->organization->id, 'channel_id' => $channel->id, 'kind' => 'test', 'status' => Delivery::DEAD, 'attempts' => 6,
        ]));

        $this->actingAs($this->admin)->post("/p/teams/actions/deliveries/{$dead[0]->id}/resend")->assertSessionHas('success');
        $this->assertSame(Delivery::SENT, $dead[0]->fresh()->status);

        $this->actingAs($this->admin)->post("/p/teams/actions/deliveries/{$dead[0]->id}/resend")->assertSessionHas('error');

        $this->actingAs($this->admin)->post('/p/teams/actions/deliveries/resend-dead')->assertSessionHas('success');
        $this->assertSame(0, Delivery::where('status', Delivery::DEAD)->count());
        $this->assertCount(3, $this->teamsPosts());
    }

    public function test_the_delivery_log_filters_by_status_and_channel(): void
    {
        $a = $this->webhookChannel(attributes: ['name' => 'Alpha']);
        $b = $this->webhookChannel(attributes: ['name' => 'Beta', 'webhook_url' => self::LOGIC_WEBHOOK]);
        Delivery::create(['organization_id' => $this->organization->id, 'channel_id' => $a->id, 'kind' => 'test', 'status' => Delivery::DEAD, 'summary' => 'alpha-dead']);
        Delivery::create(['organization_id' => $this->organization->id, 'channel_id' => $b->id, 'kind' => 'test', 'status' => Delivery::SENT, 'summary' => 'beta-sent']);

        $dead = $this->actingAs($this->admin)->get('/p/teams/log?status=dead')->assertOk()->getContent();
        $this->assertStringContainsString('alpha-dead', $dead);
        $this->assertStringNotContainsString('beta-sent', $dead);

        $beta = $this->actingAs($this->admin)->get('/p/teams/log?channel='.$b->id)->assertOk()->getContent();
        $this->assertStringContainsString('beta-sent', $beta);
        $this->assertStringNotContainsString('alpha-dead', $beta);
    }
}
