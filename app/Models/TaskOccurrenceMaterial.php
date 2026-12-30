<?php

namespace App\Models;

use Database\Factories\TaskOccurrenceMaterialFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Consumable used during a task occurrence.
 *
 * @property string $id
 * @property string $occurrence_id
 * @property string|null $task_material_id
 * @property string|null $inventory_item_id
 * @property string $name
 * @property float $quantity
 * @property string|null $unit
 * @property int|null $cost_minor
 * @property string|null $currency
 * @property Carbon|null $stock_discounted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskOccurrence $occurrence
 * @property-read TaskMaterial|null $taskMaterial
 * @property-read InventoryItem|null $inventoryItem
 *
 * @mixin Model
 */
class TaskOccurrenceMaterial extends Model
{
    /** @use HasFactory<TaskOccurrenceMaterialFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'occurrence_id',
        'task_material_id',
        'inventory_item_id',
        'name',
        'quantity',
        'unit',
        'cost_minor',
        'currency',
        'stock_discounted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'cost_minor' => 'integer',
            'stock_discounted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TaskOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(TaskOccurrence::class, 'occurrence_id');
    }

    /** @return BelongsTo<TaskMaterial, $this> */
    public function taskMaterial(): BelongsTo
    {
        return $this->belongsTo(TaskMaterial::class, 'task_material_id');
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
