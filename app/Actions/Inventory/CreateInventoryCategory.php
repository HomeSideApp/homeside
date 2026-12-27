<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryCategoryData;
use App\Models\InventoryCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a platform-level inventory category with a unique slug and case-insensitive name.
 */
final class CreateInventoryCategory
{
    public function execute(InventoryCategoryData $data): InventoryCategory
    {
        $name = $data->name !== null ? trim($data->name) : '';
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_invalid'),
            ]);
        }

        $slug = Str::slug($name);
        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_invalid'),
            ]);
        }

        return DB::transaction(function () use ($data, $name, $slug): InventoryCategory {
            $this->assertUnique($name, $slug);

            return InventoryCategory::query()->create([
                'translation_key' => null,
                'name' => $name,
                'slug' => $slug,
                'icon' => $data->icon,
                'color' => $data->color,
                'kind' => $data->kind,
                'suggested_blocks' => $data->suggestedBlocksProvided
                    ? $this->normalizeSuggestedBlocks($data->suggestedBlocks)
                    : null,
                'sort_order' => $data->sortOrder,
            ]);
        });
    }

    /**
     * @param  list<string>|null  $blocks
     * @return list<string>
     */
    public function normalizeSuggestedBlocks(?array $blocks): array
    {
        $result = [];
        foreach ($blocks ?? [] as $block) {
            if (in_array($block, InventoryCategory::SUGGESTED_BLOCK_KEYS, true)
                && ! in_array($block, $result, true)) {
                $result[] = $block;
            }
        }

        return $result;
    }

    private function assertUnique(string $name, string $slug, ?string $ignoreId = null): void
    {
        $query = InventoryCategory::query()
            ->when($ignoreId !== null, fn (Builder $builder) => $builder->whereKeyNot($ignoreId));

        $duplicateName = (clone $query)
            ->whereNotNull('name')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();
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
