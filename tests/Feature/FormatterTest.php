<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Feature;

use Carbon\CarbonImmutable;
use Inventoros\Plugins\Teams\Notify\Event;
use Inventoros\Plugins\Teams\Notify\EventCatalog as E;
use Inventoros\Plugins\Teams\Notify\MessageContext;
use Inventoros\Plugins\Teams\Teams\AdaptiveCardFormatter;
use Inventoros\Plugins\Teams\Teams\CardText;
use Inventoros\Plugins\Teams\Teams\TeamsApi;
use Inventoros\Plugins\Teams\Tests\TestCase;

/**
 * The Adaptive Card output, compared against snapshots in tests/Fixtures,
 * the envelope the Workflows "Post card" step expects, and the escaping that
 * keeps user-entered text from becoming Teams Markdown.
 */
final class FormatterTest extends TestCase
{
    private function formatter(): AdaptiveCardFormatter
    {
        return app(AdaptiveCardFormatter::class);
    }

    private function context(bool $interactive = false): MessageContext
    {
        return new MessageContext('Acme Hardware', 'https://inventory.example.com', $interactive, 'hourly', 'https://inventory.example.com/p/teams/log');
    }

    private function lowStock(): Event
    {
        return new Event(
            type: E::STOCK_LOW,
            organizationId: 1,
            dedupeKey: 'stock.low:product:12:4:1',
            title: 'Low stock: Hex bolt M8',
            summary: '4 on hand (minimum 10).',
            url: 'https://inventory.example.com/products/12',
            fields: ['sku' => 'HB-M8', 'on_hand' => '4', 'minimum' => '10', 'category' => 'Fasteners'],
            facts: ['category_id' => 3, 'quantity' => 4],
            occurredAt: CarbonImmutable::parse('2026-10-05 12:34:56', 'UTC'),
        );
    }

    private function approval(): Event
    {
        return new Event(
            type: E::APPROVAL_REQUESTED,
            organizationId: 1,
            dedupeKey: 'approval.requested:purchase_order:7:2026-10-05T12:00:00+00:00',
            title: 'Approval needed: purchase order PO-1007',
            summary: 'Bolt Supply, USD 5,000.00',
            url: 'https://inventory.example.com/purchase-orders/7',
            fields: ['requested_by' => 'Rae Requester', 'amount' => '5,000.00', 'reference' => 'PO-1007'],
            facts: ['value' => 5000.0],
            occurredAt: CarbonImmutable::parse('2026-10-05 12:00:00', 'UTC'),
            approval: ['type' => 'purchase_order', 'id' => 7],
        );
    }

    private function assertSnapshot(string $name, array $message): void
    {
        $file = dirname(__DIR__).'/Fixtures/snapshots/'.$name.'.json';
        $json = json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

        if (! is_file($file) || getenv('TEAMS_UPDATE_SNAPSHOTS') === '1') {
            @mkdir(dirname($file), 0777, true);
            file_put_contents($file, $json);
            $this->markTestIncomplete("Snapshot {$name} written; run again.");
        }

        $this->assertSame(file_get_contents($file), $json, "Adaptive Card output changed for {$name}. Review, then run with TEAMS_UPDATE_SNAPSHOTS=1.");
    }

    /**
     * Every string Teams renders as Markdown: TextBlock text and FactSet
     * titles and values.
     *
     * @return array<int, string>
     */
    private function renderedText(array $card): array
    {
        $texts = [];
        $walk = function (array $node) use (&$walk, &$texts): void {
            if (($node['type'] ?? null) === 'TextBlock') {
                $texts[] = (string) $node['text'];
            }
            if (($node['type'] ?? null) === 'FactSet') {
                foreach ($node['facts'] as $fact) {
                    $texts[] = (string) $fact['title'];
                    $texts[] = (string) $fact['value'];
                }
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($card);

        return $texts;
    }

    public function test_low_stock_card_snapshot(): void
    {
        $this->assertSnapshot('low-stock', $this->formatter()->event($this->lowStock(), $this->context()));
    }

    public function test_approval_request_card_snapshot(): void
    {
        $this->assertSnapshot('approval-requested', $this->formatter()->event($this->approval(), $this->context()));
    }

    public function test_digest_card_snapshot(): void
    {
        $this->assertSnapshot('digest', $this->formatter()->digest([$this->lowStock(), $this->approval()], $this->context()));
    }

    public function test_test_card_snapshot(): void
    {
        $this->assertSnapshot('test', $this->formatter()->test($this->context()));
    }

    public function test_the_message_is_one_adaptive_card_in_the_workflows_envelope(): void
    {
        $message = $this->formatter()->event($this->lowStock(), $this->context());

        $this->assertSame('message', $message['type']);
        $this->assertCount(1, $message['attachments']);
        $this->assertSame('application/vnd.microsoft.card.adaptive', $message['attachments'][0]['contentType']);
        $this->assertArrayHasKey('contentUrl', $message['attachments'][0]);
        $this->assertNull($message['attachments'][0]['contentUrl']);

        $card = $message['attachments'][0]['content'];
        $this->assertSame('AdaptiveCard', $card['type']);
        $this->assertSame('1.4', $card['version']);
        $this->assertSame('http://adaptivecards.io/schemas/adaptive-card.json', $card['$schema']);
        $this->assertSame(['width' => 'Full'], $card['msteams']);
        $this->assertSame([['type' => 'Action.OpenUrl', 'title' => 'Open in Inventoros', 'url' => 'https://inventory.example.com/products/12']], $card['actions']);
    }

    public function test_even_an_interactive_context_never_adds_approve_or_reject_actions(): void
    {
        $json = json_encode($this->formatter()->event($this->approval(), $this->context(true)));

        foreach (['Action.Submit', 'Action.Execute', 'Action.Http', '"Approve"', '"Reject"'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $json);
        }
        $this->assertStringContainsString('Review in Inventoros', $json);
        $this->assertStringContainsString('Approve or reject this request in Inventoros.', $json);
    }

    public function test_user_text_cannot_become_markdown_links_or_mentions(): void
    {
        $event = new Event(
            E::STOCK_LOW, 1, 'k',
            'Low stock: **[Pay here](https://evil.example)** <at>Everyone</at>',
            "Note: _urgent_ `code`\n- item\n1. first\n# heading\n> quote {{DATE(2026-01-01T00:00:00Z)}}",
            'https://inventory.example.com/products/1',
            ['category' => '[x](javascript:alert(1))'], [], CarbonImmutable::now(),
        );

        $card = $this->formatter()->event($event, $this->context())['attachments'][0]['content'];
        $rendered = implode("\n", $this->renderedText($card));

        foreach (['**[Pay here]', '<at>', '_urgent_', '`code`', "\n- item", "\n1. first", "\n# heading", "\n> quote", '{{DATE(2026-01-01'] as $danger) {
            $this->assertStringNotContainsString($danger, $rendered, "unescaped: {$danger}");
        }
        $this->assertDoesNotMatchRegularExpression('/(?<!\\\\)\](?=\()/', $rendered, 'no unescaped ](: no link');
        $this->assertStringContainsString('\*\*\[Pay here\](https://evil.example)\*\* \<at\>Everyone\</at\>', $rendered);
        $this->assertStringContainsString("\\- item\n1\\. first\n\\# heading\n\\> quote \\{\\{DATE(2026", $rendered);

        // Only Inventoros' own deep link is clickable.
        $this->assertSame(['https://inventory.example.com/products/1'], array_column($card['actions'], 'url'));
    }

    public function test_the_footer_time_is_rendered_by_teams_in_the_reader_s_zone(): void
    {
        $card = $this->formatter()->event($this->lowStock(), $this->context())['attachments'][0]['content'];
        $footer = end($card['body']);

        $this->assertSame('Acme Hardware · Low stock · {{DATE(2026-10-05T12:34:56Z, SHORT)}} {{TIME(2026-10-05T12:34:56Z)}}', $footer['text']);
    }

    public function test_only_http_links_become_actions(): void
    {
        $event = new Event(E::STOCK_LOW, 1, 'k', 'Low stock: Bolt', '', 'javascript:alert(1)', [], [], CarbonImmutable::now());

        $card = $this->formatter()->event($event, $this->context())['attachments'][0]['content'];

        $this->assertArrayNotHasKey('actions', $card);
        $this->assertNull(CardText::url('ftp://example.com/x'));
        $this->assertSame('https://example.com/a%20b', CardText::url('https://example.com/a b'));
    }

    public function test_control_characters_are_removed(): void
    {
        $this->assertSame("ab\ncd", CardText::escape("a\x00b\r\nc\x1Bd"));
    }

    public function test_long_digests_are_cut_with_a_pointer_to_the_log_and_fit_teams_size_limit(): void
    {
        $long = new Event(
            E::STOCK_LOW, 1, 'k', 'Low stock: '.str_repeat('Very long product name ', 20), str_repeat('Summary text ', 60),
            'https://inventory.example.com/products/12', [], [], CarbonImmutable::now(),
        );

        $message = $this->formatter()->digest(array_fill(0, 45, $long), $this->context());
        $card = $message['attachments'][0]['content'];
        $json = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $lines = count(array_filter($card['body'], fn (array $block) => isset($block['selectAction'])));
        $this->assertGreaterThan(10, $lines);
        $this->assertLessThanOrEqual(40, $lines);
        $this->assertCount(2 + $lines + 1, $card['body'], 'header, counts, the lines and the pointer');
        $this->assertStringContainsString('And '.(45 - $lines).' more in the delivery log', $json);
        $this->assertSame('https://inventory.example.com/p/teams/log', $card['actions'][0]['url']);
        $this->assertLessThan(TeamsApi::MAX_BYTES, strlen($json));
    }

    public function test_a_digest_of_short_events_shows_forty_lines(): void
    {
        $card = $this->formatter()->digest(array_fill(0, 45, $this->lowStock()), $this->context())['attachments'][0]['content'];

        $this->assertCount(40, array_filter($card['body'], fn (array $block) => isset($block['selectAction'])));
        $this->assertStringContainsString('And 5 more in the delivery log', json_encode($card));
    }

    public function test_digest_lines_open_their_record(): void
    {
        $card = $this->formatter()->digest([$this->lowStock()], $this->context())['attachments'][0]['content'];

        $this->assertSame(['type' => 'Action.OpenUrl', 'url' => 'https://inventory.example.com/products/12', 'title' => 'Open in Inventoros'], $card['body'][2]['selectAction']);
    }
}
