<?php

namespace App\Services\Ai;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\DB;

/**
 * Installation-wide AI policy stored in platform_settings.
 */
final class InstallationAiSettings
{
    public const string ALLOW_CLOUD_TICKETS_KEY = 'ai.allow_cloud_tickets';

    public function allowCloudTickets(): bool
    {
        return PlatformSetting::getBool(self::ALLOW_CLOUD_TICKETS_KEY, true);
    }

    public function setAllowCloudTickets(bool $allowed): void
    {
        PlatformSetting::setBool(self::ALLOW_CLOUD_TICKETS_KEY, $allowed);
    }

    /**
     * Apply the unified installation AI settings payload.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, AiPromptService $prompts, int|string|null $userId = null): void
    {
        $hasGlobal = array_key_exists('global_prompt', $data);
        $globalPrompt = $hasGlobal
            ? $prompts->normaliseAndValidate(
                is_string($data['global_prompt']) ? $data['global_prompt'] : null,
                'global_prompt',
                'global_policy',
                $userId,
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
                    'global_policy',
                    $userId,
                );
            }
        }

        DB::transaction(function () use ($data, $prompts, $hasGlobal, $globalPrompt, $preparedModules): void {
            if (array_key_exists('allow_cloud_tickets', $data)) {
                $this->setAllowCloudTickets((bool) $data['allow_cloud_tickets']);
            }

            if ($hasGlobal) {
                $prompts->save(null, null, $globalPrompt);
            }

            foreach ($preparedModules as $category => $prompt) {
                $prompts->save(null, $category, $prompt);
            }
        });
    }
}
