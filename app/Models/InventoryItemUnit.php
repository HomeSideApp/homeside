<?php

namespace App\Models;

use App\Enums\Inventory\InventoryItemCondition;
use Database\Factories\InventoryItemUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Individualized unit of an inventory item with its own QR code.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string|null $location_id
 * @property string $qr_code
 * @property string|null $serial_number
 * @property InventoryItemCondition|null $condition
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read InventoryLocation|null $location
 *
 * @mixin Model
 */
class InventoryItemUnit extends Model
{
    /** @use HasFactory<InventoryItemUnitFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['inventory_item_id', 'location_id', 'qr_code', 'serial_number', 'condition', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition' => InventoryItemCondition::class,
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
        return $query->whereHas('item', fn (Builder $item): Builder => $item->where('household_id', $householdId));
    }
}
