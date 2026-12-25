<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryMaintenanceTask;
use App\Models\User;

final class DeleteInventoryMaintenanceTaskRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('task', InventoryMaintenanceTask::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
