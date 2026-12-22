<?php

namespace App\Services\Ai;

use HomeSide\AiAgents\Contracts\InspectsPrompt;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Models\AiGlobalSetting;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Single write path for every editable AI prompt layer.
 *
 * Normalises text, rejects over-long prompts and rejects any prompt the
 * package firewall flags, regardless of whether the caller is the installation
 * page, the household page, the legacy prompt endpoints, the module-config
 * endpoint or an API route.
 */
final class AiPromptService
{
    public const int MAX_CHARS = 8000;

    /** @var list<string> */
    public const array CATEGORIES = ['economy', 'recipes', 'general'];

    /**
     * Normalise and validate one prompt value for the given error key.
     *
     * @param  string|null  $value  Raw prompt text.
     * @param  string  $field  Validation error key (e.g. module_prompts.economy).
     * @param  string  $layer  Firewall layer identifier.
     * @param  int|string|null  $userId  User id used in the inspection context.
     * @param  int|string|null  $tenantId  Household id used in the inspection context.
     * @return string|null Normalised prompt, or null when blank.
     *
     * @throws ValidationException When the prompt is too long or blocked by the firewall.
     */
    public function normaliseAndValidate(
        ?string $value,
        string $field,
        string $layer = 'user',
        int|string|null $userId = null,
        int|string|null $tenantId = null,
    ): ?string {
        if ($value === null) {
            return null;
        }

        $normalised = $this->normaliseText($value);

        if ($normalised === '') {
            return null;
        }

        if (mb_strlen($normalised) > self::MAX_CHARS) {
            throw ValidationException::withMessages([
                $field => __('app.validation.prompt_too_long', ['max' => self::MAX_CHARS]),
            ]);
        }

        $context = new AiExecutionContextData(
            userId: $userId ?? 'system',
            tenantId: $tenantId,
            useTenantConfiguration: $tenantId !== null,
        );

        $finding = $this->inspector()->inspect($layer, $normalised, $context);

        if (! $finding->allows()) {
            throw ValidationException::withMessages([
                $field => __('app.validation.prompt_blocked'),
            ]);
        }

        return $normalised;
    }

    /**
     * Normalise prompt text: LF line endings, no control characters, no blank
     * runs and no surrounding whitespace.
     */
    public function normaliseText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $stripped = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
        $text = is_string($stripped) ? $stripped : $text;

        // Drop trailing spaces on each line and collapse blank line runs.
        $trimmedLines = preg_replace('/[ \t]+$/m', '', $text);
        $text = is_string($trimmedLines) ? $trimmedLines : $text;

        $collapsed = preg_replace('/\n[ \t]*\n(?:[ \t]*\n)+/', "\n\n", $text);
        $text = is_string($collapsed) ? $collapsed : $text;

        return trim($text);
    }

    /**
     * Persist one prompt row, explicitly scoped to installation (null) or a household.
     */
    public function save(int|string|null $tenantId, ?string $module, ?string $value): AiGlobalSetting
    {
        $setting = $this->findRow($tenantId, $module) ?? new AiGlobalSetting;

        $setting->household_id = $tenantId;
        $setting->module = $module;
        $setting->extra_prompt = $value;
        $setting->save();

        return $setting;
    }

    /**
     * Save an associative module prompt payload for a tenant scope.
     *
     * @param  array<string, mixed>  $modulePrompts
     * @param  string  $layer  Firewall layer identifier.
     *
     * @throws ValidationException When a category is unknown or a prompt fails validation.
     */
    public function saveModulePrompts(
        int|string|null $tenantId,
        array $modulePrompts,
        string $fieldPrefix = 'module_prompts',
        string $layer = 'user',
        int|string|null $userId = null,
    ): void {
        $this->assertKnownCategories($modulePrompts, $fieldPrefix);

        $prepared = [];

        foreach (array_keys($modulePrompts) as $category) {
            $prepared[$category] = $this->normaliseAndValidate(
                is_string($modulePrompts[$category]) ? $modulePrompts[$category] : null,
                "{$fieldPrefix}.{$category}",
                $layer,
                $userId,
                $tenantId,
            );
        }

        foreach ($prepared as $category => $prompt) {
            $this->save($tenantId, $category, $prompt);
        }
    }

    /**
     * Reject module prompt payloads carrying categories outside the canonical set.
     *
     * @param  array<string, mixed>  $modulePrompts
     *
     * @throws ValidationException
     */
    public function assertKnownCategories(array $modulePrompts, string $fieldPrefix = 'module_prompts'): void
    {
        $unknown = array_values(array_diff(array_keys($modulePrompts), self::CATEGORIES));

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                $fieldPrefix => __('app.validation.prompt_unknown_category', ['category' => $unknown[0]]),
            ]);
        }
    }

    /**
     * Reject a single module identifier outside the canonical prompt categories.
     *
     * @throws ValidationException
     */
    public function assertKnownCategory(string $category, string $field = 'module'): void
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw ValidationException::withMessages([
                $field => __('app.validation.prompt_unknown_category', ['category' => $category]),
            ]);
        }
    }

    public function findPrompt(int|string|null $tenantId, ?string $module): ?string
    {
        $value = $this->findRow($tenantId, $module)?->extra_prompt;

        return is_string($value) ? $value : null;
    }

    /**
     * Installation prompts in the shape consumed by the web and API payloads.
     *
     * @return array{global_prompt: string|null, module_prompts: array{economy: string|null, recipes: string|null, general: string|null}}
     */
    public function installationPrompts(): array
    {
        return [
            'global_prompt' => $this->findPrompt(null, null),
            'module_prompts' => $this->modulePrompts(null),
        ];
    }

    /**
     * Household prompts in the shape consumed by the web and API payloads.
     *
     * @return array{extra_prompt: string|null, module_prompts: array{economy: string|null, recipes: string|null, general: string|null}}
     */
    public function householdPrompts(int|string $householdId): array
    {
        return [
            'extra_prompt' => $this->findPrompt($householdId, null),
            'module_prompts' => $this->modulePrompts($householdId),
        ];
    }

    /**
     * @return array{economy: string|null, recipes: string|null, general: string|null}
     */
    public function modulePrompts(int|string|null $tenantId): array
    {
        $rows = AiGlobalSetting::query()
            ->when(
                $tenantId === null,
                fn ($query) => $query->whereNull('household_id'),
                fn ($query) => $query->where('household_id', $tenantId),
            )
            ->whereIn('module', self::CATEGORIES)
            ->get(['module', 'extra_prompt']);

        $result = ['economy' => null, 'recipes' => null, 'general' => null];

        foreach ($rows as $row) {
            if (is_string($row->module) && array_key_exists($row->module, $result)) {
                $result[$row->module] = is_string($row->extra_prompt) ? $row->extra_prompt : null;
            }
        }

        return $result;
    }

    /**
     * Installation-level prompt rows (tenant subscription excluded).
     *
     * @return Collection<int, AiGlobalSetting>
     */
    public function installationRows(): Collection
    {
        return AiGlobalSetting::query()
            ->whereNull('household_id')
            ->orderBy('module')
            ->get();
    }

    private function findRow(int|string|null $tenantId, ?string $module): ?AiGlobalSetting
    {
        return AiGlobalSetting::query()
            ->when(
                $tenantId === null,
                fn ($query) => $query->whereNull('household_id'),
                fn ($query) => $query->where('household_id', $tenantId),
            )
            ->when(
                $module === null,
                fn ($query) => $query->whereNull('module'),
                fn ($query) => $query->where('module', $module),
            )
            ->first();
    }

    private function inspector(): InspectsPrompt
    {
        $configured = config('ai-agents.firewall.inspector');

        if (is_string($configured) && $configured !== '' && class_exists($configured)) {
            $inspector = app($configured);

            if ($inspector instanceof InspectsPrompt) {
                return $inspector;
            }
        }

        return app(InspectsPrompt::class);
    }
}
