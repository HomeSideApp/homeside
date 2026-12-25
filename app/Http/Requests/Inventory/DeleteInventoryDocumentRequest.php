<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryDocument;
use App\Models\User;

final class DeleteInventoryDocumentRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('document', InventoryDocument::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
