<?php

namespace App\Http\Requests\Admin;

use App\Services\Ai\AiPromptService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Unified installation AI settings payload (cloud ticket flag + prompts).
 */
class UpdateAdminAiSettingsRequest extends FormRequest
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

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $categories = implode(',', AiPromptService::CATEGORIES);

        return [
            'allow_cloud_tickets' => ['sometimes', 'boolean'],
            'global_prompt' => ['sometimes', 'nullable', 'string'],
            'module_prompts' => ['sometimes', 'nullable', 'array:'.$categories],
            'module_prompts.economy' => ['sometimes', 'nullable', 'string'],
            'module_prompts.recipes' => ['sometimes', 'nullable', 'string'],
            'module_prompts.general' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
