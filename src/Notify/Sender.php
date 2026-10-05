<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Notify;

use Illuminate\Support\Facades\DB;
use Inventoros\Plugins\Teams\Models\Delivery;
use Throwable;

/**
 * Sends one delivery, at most once at a time, and records the outcome.
 *
 *  1. Claim: pending or retrying becomes sending in one conditional UPDATE,
 *     so two workers (or a retry racing the scheduler's safety net) can
 *     never both send it. Anything else (sent, dead, held) is left alone.
 *  2. Rate limit: when the channel is over its per-minute budget the
 *     delivery goes back to retrying without spending an attempt.
 *  3. Send through the Transport and record: sent; retrying with backoff
 *     (Retry-After on 429); or dead after a permanent failure or
 *     Backoff::MAX_ATTEMPTS attempts. Dead deliveries can be resent.
 *
 * Returns the seconds after which the caller must queue the delivery
 * again, or null when nothing more is to be done.
 */
final class Sender
{
    public function __construct(
        private readonly MessageBuilder $messages,
        private readonly Transport $transport,
        private readonly ChannelLimiter $limiter,
    ) {}

    public function send(int $deliveryId): ?int
    {
        $claimed = Delivery::query()
            ->whereKey($deliveryId)
            ->whereIn('status', [Delivery::PENDING, Delivery::RETRYING])
            ->update([
                'status' => Delivery::SENDING,
                'attempts' => DB::raw('attempts + 1'),
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            return null;
        }

        /** @var Delivery $delivery */
        $delivery = Delivery::query()->with(['channel', 'event', 'rule'])->findOrFail($deliveryId);
        $channel = $delivery->channel;

        if (! $channel->is_active) {
            $this->kill($delivery, null, __('teams::messages.errors.channel_disabled'));

            return null;
        }

        $wait = $this->limiter->reserve($channel);
        if ($wait > 0) {
            $delivery->forceFill([
                'status' => Delivery::RETRYING,
                'attempts' => max(0, $delivery->attempts - 1),
                'next_attempt_at' => now()->addSeconds($wait),
            ])->save();

            return $wait;
        }

        try {
            $result = $this->transport->send($channel, $this->messages->build($delivery));
        } catch (Throwable $e) {
            report($e);
            $result = DeliveryResult::retry(null, 'Unexpected error: '.class_basename($e));
        }

        if ($result->ok) {
            $delivery->forceFill([
                'status' => Delivery::SENT,
                'sent_at' => now(),
                'next_attempt_at' => null,
                'last_status_code' => $result->statusCode,
                'last_error' => null,
            ])->save();
            $channel->recordSuccess();

            return null;
        }

        $channel->recordFailure((string) $result->error);

        if ($result->retryable && ! Backoff::exhausted($delivery->attempts)) {
            $delay = Backoff::delay($delivery->attempts, $result->retryAfter);

            $delivery->forceFill([
                'status' => Delivery::RETRYING,
                'next_attempt_at' => now()->addSeconds($delay),
                'last_status_code' => $result->statusCode,
                'last_error' => mb_substr((string) $result->error, 0, 500),
            ])->save();

            return $delay;
        }

        $this->kill($delivery, $result->statusCode, (string) $result->error);

        return null;
    }

    /**
     * Put a dead delivery back in the queue (the "Resend" button). Returns
     * whether it was dead.
     */
    public static function resend(Delivery $delivery): bool
    {
        return Delivery::query()
            ->whereKey($delivery->id)
            ->where('status', Delivery::DEAD)
            ->update([
                'status' => Delivery::PENDING,
                'attempts' => 0,
                'next_attempt_at' => null,
                'updated_at' => now(),
            ]) === 1;
    }

    private function kill(Delivery $delivery, ?int $statusCode, string $error): void
    {
        $delivery->forceFill([
            'status' => Delivery::DEAD,
            'next_attempt_at' => null,
            'last_status_code' => $statusCode,
            'last_error' => mb_substr($error, 0, 500),
        ])->save();
    }
}
