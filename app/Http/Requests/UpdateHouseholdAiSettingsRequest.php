<?php

namespace App\Http\Requests;

use App\Models\Household;
use App\Services\Ai\AiPromptService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Unified household AI settings payload (policy + prompts).
 */
class UpdateHouseholdAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            && ($this->user()?->can('update', $household) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $categories = implode(',', AiPromptService::CATEGORIES);

        return [
            'use_own_ai' => ['sometimes', 'boolean'],
            'allow_cloud_tickets' => ['sometimes', 'boolean'],
            'extra_prompt' => ['sometimes', 'nullable', 'string'],
            'module_prompts' => ['sometimes', 'nullable', 'array:'.$categories],
            'module_prompts.economy' => ['sometimes', 'nullable', 'string'],
            'module_prompts.recipes' => ['sometimes', 'nullable', 'string'],
            'module_prompts.general' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
