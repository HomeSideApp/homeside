<?php

namespace App\Models;

use Database\Factories\InventoryItemLocationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Quantity lot of an inventory item stored at a location.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string $location_id
 * @property float $quantity
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read InventoryLocation $location
 *
 * @mixin Model
 */
class InventoryItemLocation extends Model
{
    /** @use HasFactory<InventoryItemLocationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['inventory_item_id', 'location_id', 'quantity', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<InventoryLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->whereHas('location', fn (Builder $location): Builder => $location->where('household_id', $householdId));
    }
}
