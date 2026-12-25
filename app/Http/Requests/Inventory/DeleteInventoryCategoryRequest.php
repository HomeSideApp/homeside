<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Support\HouseholdAccess;

final class DeleteInventoryCategoryRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        $category = $this->routeModel('category', InventoryCategory::class);

        return $category !== null
            && $category->household_id === $household->id
            && app(HouseholdAccess::class)->manages($user, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
