<?php

namespace App\Http\Requests;

use App\Models\Household;
use App\Models\Recipe;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmRecipeShoppingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $recipe = $this->route('recipe');

        if ($user === null || ! $recipe instanceof Recipe || ! $user->can('view', $recipe)) {
            return false;
        }

        $household = $this->route('household');
        if ($household instanceof Household) {
            return app(HouseholdAccess::class)->allows($user, $household, 'recipes');
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'list_id' => ['required', 'uuid'],
            'target_servings' => ['nullable', 'integer', 'min:1'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'rows.*.custom_name' => ['nullable', 'string', 'max:255'],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
            'rows.*.final_quantity' => ['nullable', 'numeric', 'min:0'],
            'rows.*.unit' => ['nullable', 'string', 'max:50'],
            'rows.*.include' => ['sometimes', 'boolean'],
            'rows.*.notes' => ['nullable', 'string', 'max:255'],
            'rows.*.recipe_quantity' => ['nullable', 'numeric'],
            'rows.*.recipe_unit' => ['nullable', 'string', 'max:50'],
            'rows.*.original_quantity' => ['nullable', 'numeric'],
            'rows.*.original_unit' => ['nullable', 'string', 'max:50'],
            'rows.*.source_recipe_id' => ['nullable', 'uuid'],
        ];
    }
}
