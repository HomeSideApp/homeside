<?php

namespace App\Services\Tasks;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\Task;
use App\Models\TaskMaterial;

/**
 * Resolves stock badges for task materials and inventory material pickers.
 */
final class TaskMaterialAvailability
{
    /**
     * @return array{available: bool, stock: float, status: string}
     */
    public function badge(?InventoryItem $item, float $required = 1.0): array
    {
        if ($item === null) {
            return ['available' => true, 'stock' => 0.0, 'status' => 'not_tracked'];
        }

        $stock = $item->totalStock();
        $available = $stock + 0.0001 >= $required;

        return [
            'available' => $available,
            'stock' => $stock,
            'status' => $available ? 'available' : 'missing',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forTask(Task $task): array
    {
        $materials = TaskMaterial::query()
            ->where('task_id', $task->id)
            ->with('inventoryItem.units')
            ->orderBy('position')
            ->get();

        $rows = [];
        foreach ($materials as $material) {
            $badge = $this->badge($material->inventoryItem, (float) $material->quantity);
            $rows[] = [
                'id' => $material->id,
                'inventory_item_id' => $material->inventory_item_id,
                'name' => $material->name,
                'quantity' => (float) $material->quantity,
                'unit' => $material->unit,
                'cost_minor' => $material->cost_minor,
                'currency' => $material->currency,
                'available' => $badge['available'],
                'stock' => $badge['stock'],
                'stock_status' => $badge['status'],
            ];
        }

        return $rows;
    }

    public function taskHasMissingConsumable(Task $task): bool
    {
        $materials = TaskMaterial::query()
            ->where('task_id', $task->id)
            ->whereNotNull('inventory_item_id')
            ->with('inventoryItem.units')
            ->get();

        foreach ($materials as $material) {
            if (! $this->badge($material->inventoryItem, (float) $material->quantity)['available']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function inventoryOptions(Household $household, ?string $search = null): array
    {
        $query = InventoryItem::query()
            ->where('household_id', $household->id)
            ->where('lifecycle_status', 'active')
            ->with(['units', 'locations'])
            ->orderBy('name');
        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where('name', 'like', $term);
        }

        $rows = [];
        foreach ($query->get() as $item) {
            $badge = $this->badge($item, 1.0);
            $rows[] = [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit->value,
                'stock' => $badge['stock'],
                'available' => $badge['available'],
                'stock_status' => $badge['status'],
                'location_names' => $item->locations->pluck('name')->all(),
            ];
        }

        return $rows;
    }
}
