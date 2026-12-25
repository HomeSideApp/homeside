<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryCategoryData;
use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a per-household inventory category with a unique case-insensitive name and slug.
 */
final class CreateInventoryCategory
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(Household|string $household, InventoryCategoryData $data, User $actor): InventoryCategory
    {
        $householdModel = $this->guard->assertWrite($actor, $household);

        return DB::transaction(function () use ($householdModel, $data, $actor): InventoryCategory {
            $slug = $this->slugFor($data->name);
            $this->assertUnique($householdModel->id, $data->name, $slug);

            $category = InventoryCategory::query()->create([
                'household_id' => $householdModel->id,
                'name' => $data->name,
                'slug' => $slug,
                'icon' => $data->icon,
                'color' => $data->color,
                'kind' => $data->kind,
                'sort_order' => $data->sortOrder,
            ]);

            $this->activity->execute($householdModel, $category, 'category.created', $actor, __('inventory.activity.category_created', ['name' => $category->name]));

            return $category;
        });
    }

    private function slugFor(string $name): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_invalid'),
            ]);
        }

        return $slug;
    }

    private function assertUnique(string $householdId, string $name, string $slug, ?string $ignoreId = null): void
    {
        $query = InventoryCategory::query()
            ->where('household_id', $householdId)
            ->when($ignoreId !== null, fn ($builder) => $builder->whereKeyNot($ignoreId));

        $duplicateName = (clone $query)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists();
        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_taken'),
            ]);
        }

        $duplicateSlug = (clone $query)->where('slug', $slug)->exists();
        if ($duplicateSlug) {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_slug_taken'),
            ]);
        }
    }
}
