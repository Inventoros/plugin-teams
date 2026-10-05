<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Teams;

use Inventoros\Plugins\Teams\Notify\Event;
use Inventoros\Plugins\Teams\Notify\EventCatalog;
use Inventoros\Plugins\Teams\Notify\Formatter;
use Inventoros\Plugins\Teams\Notify\MessageContext;

/**
 * Adaptive Card messages (schema 1.4) in the envelope the Teams Workflows
 * "Post card in a chat or channel" step expects:
 *
 *     {"type": "message", "attachments": [{
 *         "contentType": "application/vnd.microsoft.card.adaptive",
 *         "contentUrl": null,
 *         "content": { ...AdaptiveCard... }
 *     }]}
 *
 * An event card has a coloured header with the event type and title, the
 * summary, up to ten facts, a footer with the organization and the time
 * (rendered in the reader's own time zone by Teams' DATE/TIME functions),
 * and an Action.OpenUrl back to the record in Inventoros. Approval requests
 * link to the request ("Review in Inventoros"): approving from Teams itself
 * needs a Bot Framework bot, which this version does not register.
 *
 * Every user-entered string goes through CardText::escape(), so Markdown in
 * a product name is shown as typed.
 */
final class AdaptiveCardFormatter implements Formatter
{
    public const SCHEMA = 'http://adaptivecards.io/schemas/adaptive-card.json';

    public const VERSION = '1.4';

    public const CONTENT_TYPE = 'application/vnd.microsoft.card.adaptive';

    private const DIGEST_LINES = 40;

    /** Bytes the digest lines may use, leaving room for the rest of the card. */
    private const DIGEST_BYTES = 20000;

    private const MAX_FACTS = 10;

    /**
     * Header colour per event type: attention (red), warning (amber), good
     * (green) or accent (blue, the default).
     */
    private const STYLE = [
        EventCatalog::STOCK_LOW => 'warning',
        EventCatalog::STOCK_WAREHOUSE_LOW => 'warning',
        EventCatalog::STOCK_VARIANT_LOW => 'warning',
        EventCatalog::STOCK_OUT => 'attention',
        EventCatalog::ORDER_CANCELLED => 'attention',
        EventCatalog::ORDER_APPROVED => 'good',
        EventCatalog::PO_RECEIVED => 'good',
        EventCatalog::SHIPMENT_DELIVERED => 'good',
    ];

    public function event(Event $event, MessageContext $context): array
    {
        $body = [$this->header(__('teams::messages.events.'.$event->type), $event->title, self::STYLE[$event->type] ?? 'accent')];

        if ($event->summary !== '') {
            $body[] = $this->text(CardText::escape(CardText::truncate($event->summary, 1500)));
        }

        $facts = [];
        foreach (array_slice($event->fields, 0, self::MAX_FACTS, true) as $label => $value) {
            if ($value === '') {
                continue;
            }
            $facts[] = [
                'title' => CardText::escape(__('teams::messages.fields.'.$label)),
                'value' => CardText::escape(CardText::truncate($value, 500)),
            ];
        }
        if ($facts !== []) {
            $body[] = ['type' => 'FactSet', 'facts' => $facts, 'spacing' => 'Medium'];
        }

        if ($event->type === EventCatalog::APPROVAL_REQUESTED) {
            $body[] = $this->text(CardText::escape(__('teams::messages.approval_note')), ['isSubtle' => true, 'spacing' => 'Medium']);
        }

        $body[] = $this->footer($context->organizationName, __('teams::messages.events.'.$event->type), $event->occurredAt->utc()->format('Y-m-d\TH:i:s\Z'));

        $actions = [];
        $url = CardText::url($event->url);
        if ($url !== null) {
            $actions[] = $this->open(
                $event->type === EventCatalog::APPROVAL_REQUESTED ? __('teams::messages.buttons.review') : __('teams::messages.buttons.open'),
                $url,
            );
        }

        return $this->message($body, $actions, $this->fallback($event->title, $event->summary));
    }

    public function digest(array $events, MessageContext $context): array
    {
        $count = count($events);
        $period = $context->digestPeriod === 'daily' ? 'daily' : 'hourly';
        $title = trans_choice('teams::messages.digest.title', $count, ['count' => $count]);

        $body = [
            $this->header(__('teams::messages.digest.'.$period), $title, 'accent'),
            $this->text(CardText::escape(CardText::truncate($context->organizationName.' · '.$this->counts($events), 1000)), ['isSubtle' => true, 'size' => 'Small']),
        ];

        // Teams refuses messages over about 28 KB: lines stop at DIGEST_LINES
        // or when the budget is spent, and the rest is a pointer to the log.
        $shown = 0;
        $used = 0;
        foreach (array_slice($events, 0, self::DIGEST_LINES) as $event) {
            $items = [$this->text(CardText::escape(CardText::truncate($event->title, 200)), ['weight' => 'Bolder'])];

            if ($event->summary !== '') {
                $items[] = $this->text(CardText::escape(CardText::truncate($event->summary, 300)), ['isSubtle' => true, 'spacing' => 'None']);
            }

            $line = ['type' => 'Container', 'separator' => true, 'spacing' => 'Small', 'items' => $items];

            $url = CardText::url($event->url);
            if ($url !== null) {
                $line['selectAction'] = ['type' => 'Action.OpenUrl', 'url' => $url, 'title' => __('teams::messages.buttons.open')];
            }

            $size = strlen((string) json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if ($used + $size > self::DIGEST_BYTES) {
                break;
            }

            $body[] = $line;
            $used += $size;
            $shown++;
        }

        $actions = [];
        if ($count > $shown) {
            $body[] = $this->text(CardText::escape(__('teams::messages.digest.more', ['count' => $count - $shown])), ['isSubtle' => true, 'spacing' => 'Medium']);
        }
        $logUrl = CardText::url($context->logUrl);
        if ($logUrl !== null) {
            $actions[] = $this->open(__('teams::messages.buttons.log'), $logUrl);
        }

        return $this->message($body, $actions, $title);
    }

    public function test(MessageContext $context): array
    {
        $title = __('teams::messages.test.title');

        $body = [
            $this->header('Inventoros', $title, 'good'),
            $this->text(CardText::escape(__('teams::messages.test.body', ['organization' => $context->organizationName]))),
        ];

        $actions = [];
        $url = CardText::url($context->appUrl);
        if ($url !== null) {
            $actions[] = $this->open(__('teams::messages.buttons.open'), $url);
        }

        return $this->message($body, $actions, $title);
    }

    /**
     * @param  array<int, array<string, mixed>>  $body
     * @param  array<int, array<string, mixed>>  $actions
     * @return array<string, mixed>
     */
    private function message(array $body, array $actions, string $fallback): array
    {
        $card = [
            '$schema' => self::SCHEMA,
            'type' => 'AdaptiveCard',
            'version' => self::VERSION,
            'fallbackText' => CardText::truncate(CardText::clean($fallback), 300),
            'msteams' => ['width' => 'Full'],
            'body' => $body,
        ];

        if ($actions !== []) {
            $card['actions'] = $actions;
        }

        return [
            'type' => 'message',
            'attachments' => [[
                'contentType' => self::CONTENT_TYPE,
                'contentUrl' => null,
                'content' => $card,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function header(string $kicker, string $title, string $style): array
    {
        return [
            'type' => 'Container',
            'style' => $style,
            'bleed' => true,
            'items' => [
                $this->text(CardText::escape(CardText::truncate($kicker, 120)), ['size' => 'Small', 'weight' => 'Bolder', 'isSubtle' => true]),
                $this->text(CardText::escape(CardText::truncate($title, 200)), ['size' => 'Medium', 'weight' => 'Bolder', 'spacing' => 'None']),
            ],
        ];
    }

    /**
     * "Acme Ltd · Low stock · 4 Oct 2026 14:05" with the time in the reader's
     * zone. The organization name is user text and is escaped; the DATE and
     * TIME functions are added after escaping, so they are never user input.
     *
     * @return array<string, mixed>
     */
    private function footer(string $organization, string $eventLabel, string $isoUtc): array
    {
        $text = CardText::escape(CardText::truncate($organization, 120).' · '.$eventLabel)
            .' · {{DATE('.$isoUtc.', SHORT)}} {{TIME('.$isoUtc.')}}';

        return $this->text($text, ['size' => 'Small', 'isSubtle' => true, 'spacing' => 'Medium']);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function text(string $text, array $options = []): array
    {
        return ['type' => 'TextBlock', 'text' => $text, 'wrap' => true] + $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function open(string $title, string $url): array
    {
        return ['type' => 'Action.OpenUrl', 'title' => $title, 'url' => $url];
    }

    private function fallback(string $title, string $summary): string
    {
        return $title.($summary !== '' ? ': '.$summary : '');
    }

    /**
     * "3 Low stock, 1 Order created"
     *
     * @param  array<int, Event>  $events
     */
    private function counts(array $events): string
    {
        $counts = [];
        foreach ($events as $event) {
            $counts[$event->type] = ($counts[$event->type] ?? 0) + 1;
        }

        return implode(', ', array_map(
            fn (string $type, int $n): string => $n.' '.__('teams::messages.events.'.$type),
            array_keys($counts),
            $counts,
        ));
    }
}
