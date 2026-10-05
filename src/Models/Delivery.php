<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One message to one channel, and what happened to it.
 *
 * Statuses:
 *  - held      waiting for its digest window or for quiet hours to end
 *  - batched   carried by a digest delivery (digest_id)
 *  - pending   queued to send
 *  - sending   claimed by a worker
 *  - retrying  failed for a transient reason; next_attempt_at says when
 *  - sent      Teams accepted it
 *  - dead      failed permanently or ran out of attempts; can be resent
 *
 * @property int $id
 * @property int $organization_id
 * @property int $channel_id
 * @property int|null $rule_id
 * @property int|null $event_id
 * @property int|null $digest_id
 * @property string $kind
 * @property string $status
 * @property string|null $summary
 * @property \Illuminate\Support\Carbon|null $deliver_after
 * @property int $attempts
 * @property \Illuminate\Support\Carbon|null $next_attempt_at
 * @property int|null $last_status_code
 * @property string|null $last_error
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property-read Channel $channel
 * @property-read Rule|null $rule
 * @property-read RoutedEvent|null $event
 */
final class Delivery extends Model
{
    public const KIND_EVENT = 'event';

    public const KIND_DIGEST = 'digest';

    public const KIND_TEST = 'test';

    public const HELD = 'held';

    public const BATCHED = 'batched';

    public const PENDING = 'pending';

    public const SENDING = 'sending';

    public const RETRYING = 'retrying';

    public const SENT = 'sent';

    public const DEAD = 'dead';

    public const STATUSES = [self::HELD, self::BATCHED, self::PENDING, self::SENDING, self::RETRYING, self::SENT, self::DEAD];

    protected $table = 'plg_teams_deliveries';

    protected $fillable = [
        'organization_id', 'channel_id', 'rule_id', 'event_id', 'digest_id', 'kind', 'status', 'summary', 'deliver_after',
        'attempts', 'next_attempt_at', 'last_status_code', 'last_error', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'channel_id' => 'integer',
            'rule_id' => 'integer',
            'event_id' => 'integer',
            'digest_id' => 'integer',
            'deliver_after' => 'datetime',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'last_status_code' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'channel_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class, 'rule_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoutedEvent::class, 'event_id');
    }

    /**
     * The held deliveries a digest carries.
     */
    public function batched(): HasMany
    {
        return $this->hasMany(self::class, 'digest_id');
    }
}
