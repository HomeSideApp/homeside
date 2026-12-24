<?php

namespace App\Models;

use App\Enums\SettlementCloseReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class SettlementCycle
 *
 * Represents an open or closed settlement cycle of a household. A cycle groups every liquidable
 * shared expense settled between two closes.
 *
 * @property string $id The unique identifier for the cycle (UUID).
 * @property string $household_id The household the cycle belongs to.
 * @property Carbon $opened_at The timestamp when the cycle opened.
 * @property Carbon|null $closed_at The timestamp when the cycle closed, if any.
 * @property string|null $closed_by The id of the user who closed the cycle, if any.
 * @property SettlementCloseReason|null $close_reason The reason the cycle closed, if any.
 * @property string|null $left_member_name Snapshot of the member who left when auto-closed, if any.
 * @property Carbon|null $created_at The timestamp when the record was created.
 * @property Carbon|null $updated_at The timestamp when the record was last updated.
 *
 * Relationships:
 * @property Household $household The household of the cycle.
 * @property User|null $closer The user who closed the cycle, if any.
 * @property Collection<int, SettlementPayment> $payments The settlement payments generated at close.
 * @property Collection<int, EconomicTransaction> $transactions The transactions stamped into the cycle.
 *
 * @mixin Model
 */
class SettlementCycle extends Model
{
    use HasUuids;

    protected $fillable = [
        'household_id', 'opened_at', 'closed_at', 'closed_by', 'close_reason', 'left_member_name',
    ];

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'close_reason' => SettlementCloseReason::class,
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return HasMany<SettlementPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SettlementPayment::class);
    }

    /** @return HasMany<EconomicTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(EconomicTransaction::class, 'settlement_cycle_id');
    }

    /**
     * Determine whether the cycle is still open.
     *
     * @return bool True when the cycle has not been closed yet.
     */
    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /**
     * Scope the query to the open cycles.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    /**
     * Scope the query to the closed cycles.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereNotNull('closed_at');
    }

    /**
     * Scope the query to the cycles of a household.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->where('household_id', $householdId);
    }
}
