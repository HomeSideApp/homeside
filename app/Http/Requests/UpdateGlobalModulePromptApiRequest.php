<?php

namespace App\Http\Requests;

use App\Services\Ai\AiPromptService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGlobalModulePromptApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless(in_array($this->route('module'), AiPromptService::CATEGORIES, true), 404);

        $permissions = $this->user()?->getPermissionRouteNames() ?? collect();

        return collect([
            'admin.ai-settings.module-prompt',
            'admin.ai-settings.global-prompt',
            'admin.ai-settings.update',
            'admin.ai-providers',
        ])->contains(fn (string $permission): bool => $permissions->contains($permission));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['extra_prompt' => ['nullable', 'string']];
    }
}
