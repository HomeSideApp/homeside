<?php

namespace App\Http\Requests;

use App\Models\Household;
use App\Models\Recipe;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Http\FormRequest;

class PreviewRecipeShoppingListRequest extends FormRequest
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
            'list_id' => ['nullable', 'uuid'],
            'target_servings' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
