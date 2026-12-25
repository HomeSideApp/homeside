<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateInventoryCategoryRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        $category = $this->routeModel('category', InventoryCategory::class);

        return $category !== null
            && $category->household_id === $household->id
            && app(HouseholdAccess::class)->manages($user, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'kind' => ['sometimes', Rule::enum(InventoryCategoryKind::class)],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator): void {
            $category = $this->routeModel('category', InventoryCategory::class);
            $name = $this->input('name');
            if ($category === null || ! is_string($name) || trim($name) === '') {
                return;
            }
            $exists = InventoryCategory::query()
                ->where('household_id', $category->household_id)
                ->whereKeyNot($category->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
                ->exists();
            if ($exists) {
                $validator->errors()->add('name', __('inventory.validation.category_name_taken'));
            }
        });
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
