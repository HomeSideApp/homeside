<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ReviewCooklangRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if (! $this->isMethod('POST')) {
            return [];
        }

        return [
            'recipe' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value)) {
                        return;
                    }

                    if (! is_string($value)) {
                        $fail('The recipe field must be a valid recipe payload.');

                        return;
                    }

                    json_decode($value, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fail('The recipe field must be valid JSON.');
                    }
                },
            ],
        ];
    }
}
