<?php

namespace App\Http\Requests\Admin;

use App\Services\Ai\AiPromptService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModulePromptRequest extends FormRequest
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
            'module' => ['required', 'string', Rule::in(AiPromptService::CATEGORIES)],
            'extra_prompt' => ['required', 'string'],
        ];
    }
}
