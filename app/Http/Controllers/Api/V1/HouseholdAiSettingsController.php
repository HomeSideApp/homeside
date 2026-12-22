<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageHouseholdAiSettingsRequest;
use App\Http\Requests\UpdateHouseholdAiSettingsRequest;
use App\Models\Household;
use App\Services\Ai\AiPromptService;
use App\Services\Ai\HouseholdAiSettings;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Http\JsonResponse;

/**
 * API surface for a household's AI configuration policy and prompts.
 */
final class HouseholdAiSettingsController extends Controller
{
    public function show(
        ManageHouseholdAiSettingsRequest $request,
        Household $household,
        AiPromptService $prompts,
        HouseholdAiSettings $settings,
        ProviderResolver $providerResolver,
    ): JsonResponse {
        return response()->json(['data' => $this->payload($household, $prompts, $settings, $providerResolver)]);
    }

    public function update(
        UpdateHouseholdAiSettingsRequest $request,
        Household $household,
        AiPromptService $prompts,
        HouseholdAiSettings $settings,
        ProviderResolver $providerResolver,
    ): JsonResponse {
        $settings->updateSettings(
            $household,
            $request->validated(),
            $prompts,
            $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => $this->payload($household, $prompts, $settings, $providerResolver)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(
        Household $household,
        AiPromptService $prompts,
        HouseholdAiSettings $settings,
        ProviderResolver $providerResolver,
    ): array {
        $setting = $settings->settingFor($household->id);
        $householdPrompts = $prompts->householdPrompts($household->id);
        $installationProvider = $providerResolver->resolve('general', null, null, false);

        return [
            'use_own_ai' => $setting !== null ? (bool) $setting->use_own_ai : false,
            'allow_cloud_tickets' => $setting !== null ? (bool) $setting->allow_cloud_tickets : true,
            'extra_prompt' => $householdPrompts['extra_prompt'],
            'module_prompts' => $householdPrompts['module_prompts'],
            'installation' => $installationProvider !== null ? [
                'provider_name' => $installationProvider->name,
                'model' => $installationProvider->model,
            ] : null,
        ];
    }
}
