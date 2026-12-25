<?php

namespace App\Models;

use Database\Factories\InventoryAlertDispatchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Dedupe marker for dispatched inventory alerts.
 *
 * @property string $id
 * @property string $household_id
 * @property string $alert_key
 * @property Carbon $dispatched_at
 * @property-read Household $household
 *
 * @mixin Model
 */
class InventoryAlertDispatch extends Model
{
    /** @use HasFactory<InventoryAlertDispatchFactory> */
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = ['household_id', 'alert_key', 'dispatched_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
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
