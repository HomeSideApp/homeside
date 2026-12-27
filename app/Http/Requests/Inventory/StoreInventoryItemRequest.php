<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Inventory\Concerns\ValidatesInventoryItem;
use Illuminate\Validation\Validator;

final class StoreInventoryItemRequest extends InventoryRequest
{
    use ValidatesInventoryItem;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge($this->itemRules(), $this->itemDetailsRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateNestedMaintenanceIntervals($validator);
        });
    }
}
