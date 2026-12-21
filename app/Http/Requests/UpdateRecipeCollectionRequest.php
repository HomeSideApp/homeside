<?php

namespace App\Http\Requests;

use App\Models\RecipeCollection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecipeCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var RecipeCollection|null $collection */
        $collection = $this->route('recipeCollection');
        $allowed = $collection?->owner_id === $this->user()?->id && $this->user() !== null;
        if ($this->routeIs('api.v1.*')) {
            abort_unless($allowed, 404);
        }

        return $allowed;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\\\\\/:*?"<>|]/'],
            'parent_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists((new RecipeCollection)->getTable(), 'id')
                    ->where('owner_id', $userId),
            ],
            'icon' => ['sometimes', 'nullable', 'string', Rule::in(RecipeCollection::ICON_KEYS)],
            'cover_image' => ['sometimes', 'nullable', 'file', 'image', 'max:12288', 'dimensions:max_width=10000,max_height=10000'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }
}
