<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryItemRelation;
use App\Models\User;

final class DeleteInventoryRelationRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('relation', InventoryItemRelation::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
