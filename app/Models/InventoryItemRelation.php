<?php

namespace App\Models;

use App\Enums\Inventory\InventoryRelationType;
use Database\Factories\InventoryItemRelationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Relationship between two inventory items (accessory, spare, consumable...).
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string $related_item_id
 * @property InventoryRelationType $type
 * @property float|null $quantity
 * @property int|null $replacement_interval_days
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read InventoryItem $relatedItem
 *
 * @mixin Model
 */
class InventoryItemRelation extends Model
{
    /** @use HasFactory<InventoryItemRelationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['inventory_item_id', 'related_item_id', 'type', 'quantity', 'replacement_interval_days', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InventoryRelationType::class,
            'quantity' => 'float',
            'replacement_interval_days' => 'integer',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function relatedItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'related_item_id');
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
