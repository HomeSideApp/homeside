<?php

namespace App\Models;

use Database\Factories\TaskMaterialFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Material or consumable planned for a task.
 *
 * @property string $id
 * @property string $task_id
 * @property string|null $inventory_item_id
 * @property string $name
 * @property float $quantity
 * @property string|null $unit
 * @property int|null $cost_minor
 * @property string|null $currency
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Task $task
 * @property-read InventoryItem|null $inventoryItem
 * @property-read Collection<int, TaskOccurrenceMaterial> $occurrenceMaterials
 *
 * @mixin Model
 */
class TaskMaterial extends Model
{
    /** @use HasFactory<TaskMaterialFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id',
        'inventory_item_id',
        'name',
        'quantity',
        'unit',
        'cost_minor',
        'currency',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'cost_minor' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return HasMany<TaskOccurrenceMaterial, $this> */
    public function occurrenceMaterials(): HasMany
    {
        return $this->hasMany(TaskOccurrenceMaterial::class, 'task_material_id');
    }
}
