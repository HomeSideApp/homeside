<?php

namespace App\Actions\Inventory;

use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the inventory categories of a household with their usage counts.
 */
final class ListInventoryCategories
{
    public function __construct(private readonly InventoryGuard $guard) {}

    /** @return Collection<int, InventoryCategory> */
    public function execute(Household|string $household, ?User $actor = null): Collection
    {
        $householdModel = $this->guard->resolveHousehold($household);
        if ($actor !== null) {
            $this->guard->assertRead($actor, $householdModel);
        }

        return InventoryCategory::query()
            ->forHousehold($householdModel->id)
            ->ordered()
            ->withCount('items')
            ->get();
    }
}
