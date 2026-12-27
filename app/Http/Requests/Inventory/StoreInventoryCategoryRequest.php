<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\InventoryCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreInventoryCategoryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'kind' => ['sometimes', Rule::enum(InventoryCategoryKind::class)],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'suggested_blocks' => ['nullable', 'array', 'max:10'],
            'suggested_blocks.*' => ['string', 'distinct', Rule::in(InventoryCategory::SUGGESTED_BLOCK_KEYS)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $name = $this->input('name');
            if (! is_string($name) || trim($name) === '') {
                return;
            }
            $name = trim($name);
            $slug = Str::slug($name);

            if ($slug !== '' && InventoryCategory::query()->where('slug', $slug)->exists()) {
                $validator->errors()->add('name', __('inventory.validation.category_slug_taken'));

                return;
            }

            $exists = InventoryCategory::query()
                ->whereNotNull('name')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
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
