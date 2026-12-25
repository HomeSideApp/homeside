<?php

namespace App\Actions\Inventory;

use App\Models\InventoryCategory;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an inventory category only when no item still uses it.
 */
final class DeleteInventoryCategory
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryCategory $category, User $actor): void
    {
        $household = $this->guard->assertWrite($actor, $category->household_id);

        DB::transaction(function () use ($category, $household, $actor): void {
            if ($category->items()->exists()) {
                throw ValidationException::withMessages([
                    'category' => __('inventory.validation.category_in_use'),
                ]);
            }

            $name = $category->name;
            $category->delete();

            $this->activity->execute($household, $category, 'category.deleted', $actor, __('inventory.activity.category_deleted', ['name' => $name]));
        });
    }
}
