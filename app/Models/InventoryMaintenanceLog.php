<?php

namespace App\Models;

use Database\Factories\InventoryMaintenanceLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Completed maintenance event for an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string|null $maintenance_task_id
 * @property Carbon $completed_at
 * @property string|null $completed_by
 * @property int|null $cost_minor
 * @property string|null $currency
 * @property string|null $notes
 * @property string|null $economic_transaction_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read InventoryMaintenanceTask|null $task
 * @property-read User|null $completedByUser
 *
 * @mixin Model
 */
class InventoryMaintenanceLog extends Model
{
    /** @use HasFactory<InventoryMaintenanceLogFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'maintenance_task_id',
        'completed_at',
        'completed_by',
        'cost_minor',
        'currency',
        'notes',
        'economic_transaction_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'cost_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<InventoryMaintenanceTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(InventoryMaintenanceTask::class, 'maintenance_task_id');
    }

    /** @return BelongsTo<User, $this> */
    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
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
