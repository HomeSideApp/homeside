<?php

namespace App\Models;

use Database\Factories\InventoryRestockRuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Low-stock thresholds and shopping-list preferences for an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property float $min_quantity
 * @property float|null $target_quantity
 * @property float|null $warning_threshold
 * @property string|null $default_shopping_list_id
 * @property bool $alerts_enabled
 * @property bool $auto_add_to_shopping_list
 * @property Carbon|null $last_alerted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read ShoppingList|null $defaultShoppingList
 *
 * @mixin Model
 */
class InventoryRestockRule extends Model
{
    /** @use HasFactory<InventoryRestockRuleFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'min_quantity',
        'target_quantity',
        'warning_threshold',
        'default_shopping_list_id',
        'alerts_enabled',
        'auto_add_to_shopping_list',
        'last_alerted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_quantity' => 'float',
            'target_quantity' => 'float',
            'warning_threshold' => 'float',
            'alerts_enabled' => 'boolean',
            'auto_add_to_shopping_list' => 'boolean',
            'last_alerted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<ShoppingList, $this> */
    public function defaultShoppingList(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class, 'default_shopping_list_id');
    }

    public function triggersLowStock(float $stock): bool
    {
        if ($stock <= (float) $this->min_quantity) {
            return true;
        }

        return $this->warning_threshold !== null && $stock <= (float) $this->warning_threshold;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAlertsEnabled(Builder $query): Builder
    {
        return $query->where('alerts_enabled', true);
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
