<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Unit;

use Inventoros\Plugins\Teams\Teams\WorkflowUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which URLs a channel may point at (SSRF), and how they are masked.
 */
final class WorkflowUrlTest extends TestCase
{
    private const PATH = '/powerautomate/automations/direct/workflows/0123456789abcdef0123456789abcdef/triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=AbCdEfGhIjKlMnOp1234';

    /**
     * @return array<string, array{0: string}>
     */
    public static function valid(): array
    {
        return [
            'power platform' => ['https://default0a1b.ab.environment.api.powerplatform.com'.self::PATH],
            'power platform, explicit :443' => ['https://default0a1b.ab.environment.api.powerplatform.com:443'.self::PATH],
            'logic apps' => ['https://prod-12.westus.logic.azure.com/workflows/fedcba98/triggers/manual/paths/invoke?api-version=2016-06-01&sig=xyz'],
            'logic apps, :443, other trigger name' => ['https://prod-12.westus.logic.azure.com:443/workflows/fedcba98/triggers/When_a_HTTP_request_is_received/paths/invoke?sig=xyz'],
        ];
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function invalid(): array
    {
        $host = 'https://x.environment.api.powerplatform.com';

        return [
            'null' => [null],
            'empty' => [''],
            'http' => ['http://x.environment.api.powerplatform.com'.self::PATH],
            'suffix only' => ['https://environment.api.powerplatform.com'.self::PATH],
            'look-alike label' => ['https://evil-logic.azure.com/workflows/a/triggers/manual/paths/invoke?sig=x'],
            'suffix inside another domain' => ['https://x.logic.azure.com.attacker.io/workflows/a/triggers/manual/paths/invoke?sig=x'],
            'other port' => ['https://x.environment.api.powerplatform.com:8443'.self::PATH],
            'credentials' => ['https://u:p@x.environment.api.powerplatform.com'.self::PATH],
            'fragment' => [$host.self::PATH.'#frag'],
            'no signature' => [$host.'/powerautomate/automations/direct/workflows/abc/triggers/manual/paths/invoke?api-version=1'],
            'empty signature' => [$host.'/powerautomate/automations/direct/workflows/abc/triggers/manual/paths/invoke?sig='],
            'other path' => [$host.'/powerautomate/flows?sig=abc'],
            'path traversal' => [$host.'/powerautomate/automations/direct/workflows/../../admin/triggers/manual/paths/invoke?sig=abc'],
            'metadata address' => ['https://169.254.169.254'.self::PATH],
            'loopback' => ['https://127.0.0.1'.self::PATH],
            'office 365 connector' => ['https://acme.webhook.office.com/webhookb2/abc/IncomingWebhook/1/2'],
            'too long' => [$host.self::PATH.str_repeat('a', 2000)],
        ];
    }

    #[DataProvider('valid')]
    public function test_microsoft_workflow_urls_are_accepted(string $url): void
    {
        $this->assertTrue(WorkflowUrl::isValid($url));
    }

    #[DataProvider('invalid')]
    public function test_anything_else_is_refused(?string $url): void
    {
        $this->assertFalse(WorkflowUrl::isValid($url));
    }

    public function test_the_mask_shows_the_host_and_hides_the_signature(): void
    {
        $mask = WorkflowUrl::mask('https://default0a1b.ab.environment.api.powerplatform.com'.self::PATH);

        $this->assertSame('https://default0a1b.ab.environment.api.powerplatform.com/.../workflows/012345.../...?sig=****1234', $mask);
        $this->assertStringNotContainsString('AbCdEfGh', $mask);
        $this->assertNull(WorkflowUrl::mask(null));
        $this->assertSame('****', WorkflowUrl::mask('not a url'));
    }

    public function test_a_short_signature_is_not_partly_revealed(): void
    {
        $this->assertStringEndsWith('sig=****', (string) WorkflowUrl::mask('https://x.logic.azure.com/workflows/a/triggers/manual/paths/invoke?sig=short'));
    }
}
