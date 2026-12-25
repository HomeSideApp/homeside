<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryCategoryData;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Updates a household inventory category, keeping its name and slug unique.
 */
final class UpdateInventoryCategory
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryCategory $category, InventoryCategoryData $data, User $actor): InventoryCategory
    {
        $household = $this->guard->assertWrite($actor, $category->household_id);

        return DB::transaction(function () use ($category, $data, $household, $actor): InventoryCategory {
            $nameChanged = mb_strtolower($category->name) !== mb_strtolower($data->name);
            $slug = $category->slug;
            if ($nameChanged) {
                $slug = Str::slug($data->name);
                if ($slug === '') {
                    throw ValidationException::withMessages([
                        'name' => __('inventory.validation.category_name_invalid'),
                    ]);
                }
            }

            $query = InventoryCategory::query()
                ->where('household_id', $household->id)
                ->whereKeyNot($category->id);

            if ((clone $query)->whereRaw('LOWER(name) = ?', [mb_strtolower($data->name)])->exists()) {
                throw ValidationException::withMessages([
                    'name' => __('inventory.validation.category_name_taken'),
                ]);
            }
            if ($nameChanged && (clone $query)->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'name' => __('inventory.validation.category_slug_taken'),
                ]);
            }

            $category->update([
                'name' => $data->name,
                'slug' => $slug,
                'icon' => $data->icon,
                'color' => $data->color,
                'kind' => $data->kind,
                'sort_order' => $data->sortOrder,
            ]);

            $this->activity->execute($household, $category, 'category.updated', $actor, __('inventory.activity.category_updated', ['name' => $category->name]));

            return $category->refresh();
        });
    }
}
