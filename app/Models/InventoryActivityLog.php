<?php

namespace App\Models;

use Database\Factories\InventoryActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Immutable audit trail entry for inventory activity.
 *
 * @property string $id
 * @property string $household_id
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $actor_id
 * @property string $type
 * @property string|null $description
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $created_at
 * @property-read Household $household
 * @property-read User|null $actor
 *
 * @mixin Model
 */
class InventoryActivityLog extends Model
{
    /** @use HasFactory<InventoryActivityLogFactory> */
    use HasFactory, HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'inventory_activity_log';

    protected $fillable = ['household_id', 'subject_type', 'subject_id', 'actor_id', 'type', 'description', 'meta'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo('subject', 'subject_type', 'subject_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->where('household_id', $householdId);
    }
}
