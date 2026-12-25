<?php

namespace App\Models;

use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use Carbon\CarbonInterface;
use Database\Factories\InventoryMaintenanceTaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Recurring or one-off maintenance task for an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string $name
 * @property InventoryMaintenanceFrequency $frequency
 * @property int|null $interval_value
 * @property InventoryIntervalUnit|null $interval_unit
 * @property Carbon|null $next_due_at
 * @property string|null $responsible_member_id
 * @property int $reminder_days_before
 * @property string|null $notes
 * @property bool $is_active
 * @property Carbon|null $last_completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read HouseholdMember|null $responsibleMember
 *
 * @mixin Model
 */
class InventoryMaintenanceTask extends Model
{
    /** @use HasFactory<InventoryMaintenanceTaskFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'name',
        'frequency',
        'interval_value',
        'interval_unit',
        'next_due_at',
        'responsible_member_id',
        'reminder_days_before',
        'notes',
        'is_active',
        'last_completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => InventoryMaintenanceFrequency::class,
            'interval_unit' => InventoryIntervalUnit::class,
            'interval_value' => 'integer',
            'next_due_at' => 'datetime',
            'reminder_days_before' => 'integer',
            'is_active' => 'boolean',
            'last_completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function responsibleMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'responsible_member_id');
    }

    /** @return HasMany<InventoryMaintenanceLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(InventoryMaintenanceLog::class, 'maintenance_task_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeDueWithin(Builder $query, int $days, ?CarbonInterface $now = null): Builder
    {
        return $query->where('is_active', true)
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<=', ($now ?? now())->copy()->addDays($days));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverdue(Builder $query, ?CarbonInterface $now = null): Builder
    {
        return $query->where('is_active', true)
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<', $now ?? now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->whereHas('item', fn (Builder $item): Builder => $item->where('household_id', $householdId));
    }
}
