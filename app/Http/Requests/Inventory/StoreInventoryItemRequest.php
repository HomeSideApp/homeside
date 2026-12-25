<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Inventory\Concerns\ValidatesInventoryItem;

final class StoreInventoryItemRequest extends InventoryRequest
{
    use ValidatesInventoryItem;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->itemRules();
    }
}
