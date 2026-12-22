<?php

namespace App\Services\Ai;

use App\Models\Household;
use App\Models\HouseholdAiSetting;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes the per-household AI configuration policy.
 */
final class HouseholdAiSettings
{
    public function settingFor(int|string|null $householdId): ?HouseholdAiSetting
    {
        if ($householdId === null) {
            return null;
        }

        return HouseholdAiSetting::query()->where('household_id', $householdId)->first();
    }

    /**
     * Whether the household manages its own providers/prompts/configuration.
     *
     * Missing rows inherit the installation (false).
     */
    public function useOwnAi(int|string|null $householdId): bool
    {
        if ($householdId === null) {
            return true;
        }

        $setting = $this->settingFor($householdId);

        return $setting !== null && (bool) $setting->use_own_ai;
    }

    /**
     * Whether receipts of this household may be analysed by a cloud provider.
     *
     * Missing rows inherit the installation (true).
     */
    public function allowCloudTickets(int|string|null $householdId): bool
    {
        if ($householdId === null) {
            return true;
        }

        $setting = $this->settingFor($householdId);

        return $setting === null || (bool) $setting->allow_cloud_tickets;
    }

    /**
     * Apply the unified household AI settings payload.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(Household $household, array $data, AiPromptService $prompts, int|string|null $userId = null): HouseholdAiSetting
    {
        $hasExtra = array_key_exists('extra_prompt', $data);
        $extraPrompt = $hasExtra
            ? $prompts->normaliseAndValidate(
                is_string($data['extra_prompt']) ? $data['extra_prompt'] : null,
                'extra_prompt',
                'user',
                $userId,
                $household->id,
            )
            : null;

        $hasModules = array_key_exists('module_prompts', $data);
        $modulePrompts = is_array($data['module_prompts'] ?? null) ? $data['module_prompts'] : [];

        if ($hasModules) {
            $prompts->assertKnownCategories($modulePrompts, 'module_prompts');
        }

        $preparedModules = [];

        if ($hasModules) {
            foreach (array_keys($modulePrompts) as $category) {
                $preparedModules[$category] = $prompts->normaliseAndValidate(
                    is_string($modulePrompts[$category]) ? $modulePrompts[$category] : null,
                    "module_prompts.{$category}",
                    'user',
                    $userId,
                    $household->id,
                );
            }
        }

        return DB::transaction(function () use ($household, $data, $prompts, $hasExtra, $extraPrompt, $preparedModules): HouseholdAiSetting {
            /** @var HouseholdAiSetting $setting */
            $setting = HouseholdAiSetting::query()->firstOrNew(['household_id' => $household->id]);

            if (! $setting->exists) {
                $setting->use_own_ai = false;
                $setting->allow_cloud_tickets = true;
            }

            if (array_key_exists('use_own_ai', $data)) {
                $setting->use_own_ai = (bool) $data['use_own_ai'];
            }

            if (array_key_exists('allow_cloud_tickets', $data)) {
                $setting->allow_cloud_tickets = (bool) $data['allow_cloud_tickets'];
            }

            $setting->save();

            if ($hasExtra) {
                $prompts->save($household->id, null, $extraPrompt);
            }

            foreach ($preparedModules as $category => $prompt) {
                $prompts->save($household->id, $category, $prompt);
            }

            return $setting;
        });
    }
}
