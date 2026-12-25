<?php

namespace App\Models;

use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use Database\Factories\InventoryIncidentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Incident recorded on an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string $title
 * @property Carbon $occurred_at
 * @property InventoryIncidentImpact $impact
 * @property string|null $description
 * @property InventoryIncidentStatus $status
 * @property Carbon|null $resolved_at
 * @property string|null $resolution_notes
 * @property int|null $cost_minor
 * @property string|null $currency
 * @property string|null $economic_transaction_id
 * @property string|null $reported_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read User|null $reporter
 *
 * @mixin Model
 */
class InventoryIncident extends Model
{
    /** @use HasFactory<InventoryIncidentFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'open',
    ];

    protected $fillable = [
        'inventory_item_id',
        'title',
        'occurred_at',
        'impact',
        'description',
        'status',
        'resolved_at',
        'resolution_notes',
        'cost_minor',
        'currency',
        'economic_transaction_id',
        'reported_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'resolved_at' => 'datetime',
            'impact' => InventoryIncidentImpact::class,
            'status' => InventoryIncidentStatus::class,
            'cost_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', InventoryIncidentStatus::Open);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', InventoryIncidentStatus::Resolved);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOutOfService(Builder $query): Builder
    {
        return $query->where('impact', InventoryIncidentImpact::OutOfService);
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
