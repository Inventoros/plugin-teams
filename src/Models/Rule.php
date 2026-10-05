<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Inventoros\Plugins\Teams\Notify\RuleSpec;

/**
 * A routing rule: event types to one channel, with filters, quiet hours and
 * digest mode. The matching logic is RuleSpec (shared Notify layer).
 *
 * @property int $id
 * @property int $organization_id
 * @property int $channel_id
 * @property string $name
 * @property array<int, string> $events
 * @property array<string, mixed>|null $filters
 * @property string|null $quiet_start
 * @property string|null $quiet_end
 * @property string $timezone
 * @property string $digest
 * @property int $digest_hour
 * @property bool $is_active
 * @property-read Channel $channel
 */
final class Rule extends Model
{
    protected $table = 'plg_teams_rules';

    protected $fillable = [
        'organization_id', 'channel_id', 'name', 'events', 'filters', 'quiet_start', 'quiet_end', 'timezone', 'digest', 'digest_hour', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'channel_id' => 'integer',
            'events' => 'array',
            'filters' => 'array',
            'digest_hour' => 'integer',
            'is_active' => 'boolean',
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

    public function spec(): RuleSpec
    {
        return RuleSpec::fromArray([
            'events' => $this->events ?? [],
            'filters' => $this->filters ?? [],
            'quiet_start' => $this->quiet_start,
            'quiet_end' => $this->quiet_end,
            'timezone' => $this->timezone,
            'digest' => $this->digest,
            'digest_hour' => $this->digest_hour,
        ]);
    }
}
