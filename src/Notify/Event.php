<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Carbon\CarbonImmutable;

/**
 * One Inventoros event, ready to route and format: chat-agnostic.
 *
 * Built by EventBuilder from a core hook, stored as plg_{prefix}_events.payload,
 * matched by RuleSpec and turned into a message by a Formatter.
 *
 *  - $facts are what rules filter on: warehouse_id, category_id, quantity
 *    (units, absolute), value (money, absolute, as float).
 *  - $fields are label => value pairs shown in the message, in order. Labels
 *    are translation keys under "fields." in the plugin's messages.
 *  - $approval is set on approval.requested events: [type, id], for
 *    interactive approve and reject buttons.
 */
final class Event
{
    /**
     * @param  array<string, string>  $fields
     * @param  array{warehouse_id?: int|null, category_id?: int|null, quantity?: int|null, value?: float|null}  $facts
     * @param  array{type: string, id: int}|null  $approval
     */
    public function __construct(
        public readonly string $type,
        public readonly int $organizationId,
        public readonly string $dedupeKey,
        public readonly string $title,
        public readonly string $summary,
        public readonly ?string $url,
        public readonly array $fields,
        public readonly array $facts,
        public readonly CarbonImmutable $occurredAt,
        public readonly ?array $approval = null,
    ) {}

    public function fact(string $name): int|float|null
    {
        $value = $this->facts[$name] ?? null;

        return is_int($value) || is_float($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'organization_id' => $this->organizationId,
            'dedupe_key' => $this->dedupeKey,
            'title' => $this->title,
            'summary' => $this->summary,
            'url' => $this->url,
            'fields' => $this->fields,
            'facts' => $this->facts,
            'occurred_at' => $this->occurredAt->toIso8601String(),
            'approval' => $this->approval,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) $data['type'],
            organizationId: (int) $data['organization_id'],
            dedupeKey: (string) $data['dedupe_key'],
            title: (string) $data['title'],
            summary: (string) ($data['summary'] ?? ''),
            url: isset($data['url']) ? (string) $data['url'] : null,
            fields: array_map('strval', (array) ($data['fields'] ?? [])),
            facts: (array) ($data['facts'] ?? []),
            occurredAt: CarbonImmutable::parse((string) $data['occurred_at']),
            approval: isset($data['approval']['type'], $data['approval']['id'])
                ? ['type' => (string) $data['approval']['type'], 'id' => (int) $data['approval']['id']]
                : null,
        );
    }
}
