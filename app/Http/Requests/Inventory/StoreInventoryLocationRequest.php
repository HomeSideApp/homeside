<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Http\Requests\Inventory\Concerns\NormalizesLocationTags;
use Illuminate\Validation\Rule;

final class StoreInventoryLocationRequest extends InventoryRequest
{
    use NormalizesLocationTags;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $householdId = $this->householdId();

        return [
            'parent_id' => ['required', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(InventoryLocationType::class), 'not_in:home'],
            'custom_type' => ['nullable', 'string', 'max:80', 'required_if:type,custom'],
            'description' => ['nullable', 'string', 'max:2000'],
            'capacity_slots' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'photo_path' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array', 'max:30'],
            'tags.*' => ['string', 'max:40'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'last_reviewed_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
