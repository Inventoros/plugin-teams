<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Concerns;

use App\Models\Auth\Organization;
use App\Models\Inventory\Product;
use App\Models\Inventory\ProductCategory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inventoros\Plugins\Teams\Models\Channel;
use Inventoros\Plugins\Teams\Models\Rule;
use Inventoros\Plugins\Teams\Notify\RuleIndex;

/**
 * Builders for channels, rules and products, and a recorder for the (faked)
 * Teams Workflows HTTP calls. No test talks to Microsoft.
 */
trait TeamsWorld
{
    /** A Workflows URL in the shape Teams issues today. The signature is fake. */
    public const WEBHOOK = 'https://default0a1b2c3d4e5f.ab.environment.api.powerplatform.com:443/powerautomate/automations/direct/workflows/0123456789abcdef0123456789abcdef/triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=FakeSignatureForTests0123456789abcdWXYZ';

    /** A Workflows URL on the Azure Logic Apps host. */
    public const LOGIC_WEBHOOK = 'https://prod-12.westus.logic.azure.com/workflows/fedcba9876543210fedcba9876543210/triggers/manual/paths/invoke?api-version=2016-06-01&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=AnotherFakeSignatureForTests987654LMNO';

    /** The part of the URL that must never reach a page, a log row or the database in clear. */
    public const SIGNATURE = 'FakeSignatureForTests0123456789abcdWXYZ';

    protected function fakeTeamsOk(): void
    {
        Http::fake([
            '*.environment.api.powerplatform.com/*' => Http::response('', 202),
            '*.logic.azure.com/*' => Http::response('', 202),
        ]);
    }

    /**
     * @return array<int, Request>
     */
    protected function teamsPosts(?string $hostOrPath = null): array
    {
        return Http::recorded(fn (Request $request) => $hostOrPath === null
                ? (str_contains($request->url(), '.environment.api.powerplatform.com') || str_contains($request->url(), '.logic.azure.com'))
                : str_contains($request->url(), $hostOrPath))
            ->map(fn (array $pair) => $pair[0])
            ->values()
            ->all();
    }

    /**
     * The Adaptive Card a request carried.
     *
     * @return array<string, mixed>
     */
    protected function card(Request $request): array
    {
        $this->assertSame('message', $request['type']);
        $this->assertSame('application/vnd.microsoft.card.adaptive', $request['attachments'][0]['contentType']);

        return $request['attachments'][0]['content'];
    }

    /**
     * The card's plain-text fallback: the title, then the summary.
     */
    protected function fallback(Request $request): string
    {
        return (string) $this->card($request)['fallbackText'];
    }

    protected function webhookChannel(?Organization $organization = null, array $attributes = []): Channel
    {
        return Channel::create($attributes + [
            'organization_id' => ($organization ?? $this->organization)->id,
            'name' => 'Warehouse alerts',
            'kind' => Channel::KIND_WORKFLOW,
            'webhook_url' => self::WEBHOOK,
            'rate_per_minute' => 20,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<int, string>  $events
     */
    protected function rule(Channel $channel, array $events, array $attributes = []): Rule
    {
        $rule = Rule::create($attributes + [
            'organization_id' => $channel->organization_id,
            'channel_id' => $channel->id,
            'name' => 'Rule '.implode(', ', $events),
            'events' => $events,
            'filters' => [],
            'timezone' => 'UTC',
            'digest' => 'off',
            'digest_hour' => 8,
            'is_active' => true,
        ]);

        RuleIndex::forget($channel->organization_id);

        return $rule;
    }

    protected function product(?Organization $organization = null, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'organization_id' => ($organization ?? $this->organization)->id,
            'sku' => 'SKU-'.bin2hex(random_bytes(3)),
            'name' => 'Bolt',
            'price' => 4,
            'purchase_price' => 2,
            'currency' => 'USD',
            'stock' => 100,
            'min_stock' => 10,
            'is_active' => true,
        ]);
    }

    protected function category(?Organization $organization = null, string $name = 'Fasteners'): ProductCategory
    {
        return ProductCategory::create([
            'organization_id' => ($organization ?? $this->organization)->id,
            'name' => $name,
            'slug' => strtolower($name).'-'.bin2hex(random_bytes(2)),
            'is_active' => true,
        ]);
    }
}
