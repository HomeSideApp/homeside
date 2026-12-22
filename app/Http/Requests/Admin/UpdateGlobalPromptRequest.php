<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGlobalPromptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permissions = $this->user()?->getPermissionRouteNames() ?? collect();

        return collect([
            'admin.ai-settings.global-prompt',
            'admin.ai-settings.module-prompt',
            'admin.ai-settings.update',
            'admin.ai-providers',
        ])->contains(fn (string $permission): bool => $permissions->contains($permission));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'extra_prompt' => ['required', 'string'],
        ];
    }
}
