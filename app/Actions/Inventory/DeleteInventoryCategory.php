<?php

namespace App\Actions\Inventory;

use App\Models\InventoryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a global inventory category only when no item still uses it.
 */
final class DeleteInventoryCategory
{
    public function execute(InventoryCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            if ($category->items()->exists()) {
                throw ValidationException::withMessages([
                    'category' => __('inventory.validation.category_in_use'),
                ]);
            }

            $category->delete();
        });
    }
}
