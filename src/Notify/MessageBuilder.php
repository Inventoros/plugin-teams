<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use App\Models\Auth\Organization;
use Inventoros\Plugins\Teams\Models\Delivery;

/**
 * Builds the message for a delivery at send time: one event, a digest of the
 * events it carries, or a test message.
 */
final class MessageBuilder
{
    public function __construct(private readonly Formatter $formatter) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Delivery $delivery): array
    {
        $channel = $delivery->channel;

        $context = new MessageContext(
            organizationName: (string) (Organization::query()->whereKey($delivery->organization_id)->value('name') ?? ''),
            appUrl: rtrim((string) config('app.url'), '/'),
            interactive: $channel->acceptsInteractions(),
            digestPeriod: $delivery->rule?->digest,
            logUrl: self::route('plg.teams.log'),
        );

        return match ($delivery->kind) {
            Delivery::KIND_TEST => $this->formatter->test($context),
            Delivery::KIND_DIGEST => $this->formatter->digest(
                $delivery->batched()->with('event')->orderBy('id')->get()
                    ->map(fn (Delivery $held) => $held->event?->toEvent())
                    ->filter()
                    ->values()
                    ->all(),
                $context,
            ),
            default => $this->formatter->event($delivery->event->toEvent(), $context),
        };
    }

    private static function route(string $name): ?string
    {
        try {
            return route($name);
        } catch (\Throwable) {
            return null;
        }
    }
}
