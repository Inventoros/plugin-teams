<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Inventoros\Plugins\Teams\Notify\Event;

/**
 * One Inventoros event the plugin received, stored once per dedupe key.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $type
 * @property string $dedupe_key
 * @property array<string, mixed> $payload
 * @property \Illuminate\Support\Carbon $occurred_at
 */
final class RoutedEvent extends Model
{
    protected $table = 'plg_teams_events';

    protected $fillable = ['organization_id', 'type', 'dedupe_key', 'payload', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'payload' => 'array',
            'occurred_at' => 'datetime',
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

    public function toEvent(): Event
    {
        return Event::fromArray($this->payload);
    }
}
