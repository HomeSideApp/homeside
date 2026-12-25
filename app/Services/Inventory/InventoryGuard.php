<?php

namespace App\Services\Inventory;

use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Central authorization and household resolution guard for inventory actions.
 */
final class InventoryGuard
{
    public function assertWrite(User $actor, Household|string $household): Household
    {
        $model = $this->resolveHousehold($household);

        if (! app(HouseholdAccess::class)->allows($actor, $model, 'inventory', true)) {
            throw new AuthorizationException(__('inventory.validation.forbidden'));
        }

        return $model;
    }

    public function assertRead(User $actor, Household|string $household): Household
    {
        $model = $this->resolveHousehold($household);

        if (! app(HouseholdAccess::class)->allows($actor, $model, 'inventory')) {
            throw new AuthorizationException(__('inventory.validation.forbidden'));
        }

        return $model;
    }

    public function resolveHousehold(Household|string $household): Household
    {
        if ($household instanceof Household) {
            return $household;
        }

        return Household::query()->findOrFail($household);
    }
}
