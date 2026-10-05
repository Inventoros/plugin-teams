<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A destination: a Teams channel (or chat) reached through a Workflows
 * webhook, the "When a Teams webhook request is received" trigger in Power
 * Automate. The URL carries the trigger's signature, so it is the secret:
 * encrypted at rest, hidden from serialization, masked on pages.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $kind
 * @property string|null $webhook_url
 * @property int $rate_per_minute
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $last_success_at
 * @property \Illuminate\Support\Carbon|null $last_failure_at
 * @property string|null $last_error
 * @property int $consecutive_failures
 */
final class Channel extends Model
{
    public const KIND_WORKFLOW = 'workflow';

    protected $table = 'plg_teams_channels';

    protected $fillable = [
        'organization_id', 'name', 'kind', 'webhook_url', 'rate_per_minute', 'is_active',
        'last_success_at', 'last_failure_at', 'last_error', 'consecutive_failures',
    ];

    protected $hidden = ['webhook_url'];

    protected $attributes = ['kind' => self::KIND_WORKFLOW];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'webhook_url' => 'encrypted',
            'rate_per_minute' => 'integer',
            'is_active' => 'boolean',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
            'consecutive_failures' => 'integer',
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

    public function rules(): HasMany
    {
        return $this->hasMany(Rule::class, 'channel_id');
    }

    /**
     * Interactive approve and reject actions need a Bot Framework bot, which
     * this version does not register (see docs/SETUP.md, "Not yet
     * supported"). Cards carry links back to Inventoros instead.
     */
    public function acceptsInteractions(): bool
    {
        return false;
    }

    public function recordSuccess(): void
    {
        $this->forceFill(['last_success_at' => now(), 'consecutive_failures' => 0, 'last_error' => null])->save();
    }

    public function recordFailure(string $error): void
    {
        $this->forceFill([
            'last_failure_at' => now(),
            'last_error' => mb_substr($error, 0, 500),
            'consecutive_failures' => $this->consecutive_failures + 1,
        ])->save();
    }
}
