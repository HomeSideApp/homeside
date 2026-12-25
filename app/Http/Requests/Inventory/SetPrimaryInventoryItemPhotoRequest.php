<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryItemPhoto;
use App\Models\User;

final class SetPrimaryInventoryItemPhotoRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('photo', InventoryItemPhoto::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
