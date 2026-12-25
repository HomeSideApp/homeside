<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryMaintenanceLog;
use App\Models\User;

final class DeleteInventoryMaintenanceLogRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('log', InventoryMaintenanceLog::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
