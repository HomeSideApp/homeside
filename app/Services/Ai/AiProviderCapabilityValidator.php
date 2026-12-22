<?php

namespace App\Services\Ai;

use App\Enums\AiProviderModule;
use HomeSide\AiAgents\AgentRegistry;
use HomeSide\AiAgents\Configuration\Capability;
use HomeSide\AiAgents\Models\AiProvider;

/**
 * Validates that provider/module assignments declare the capabilities the
 * module's real agents need, and that module-config overrides keep a safe
 * max_tokens floor for structured-output agents.
 */
final class AiProviderCapabilityValidator
{
    public const int STRUCTURED_MAX_TOKENS_FLOOR = 512;

    public const int MAX_TOKENS_CEILING = 128000;

    /**
     * Capability requirements per provider module.
     *
     * @var array<string, list<string>>
     */
    public const array MODULE_REQUIREMENTS = [
        AiProviderModule::Economy->value => ['vision', 'structured_output'],
        AiProviderModule::Recipes->value => ['structured_output'],
        AiProviderModule::Assistant->value => ['tools'],
        AiProviderModule::Translations->value => ['structured_output'],
        AiProviderModule::ImageGeneration->value => ['image'],
        AiProviderModule::General->value => [],
    ];

    /**
     * Return validation errors for a provider create/update payload.
     *
     * @param  array<string, mixed>  $data  Request payload.
     * @param  AiProvider|null  $existing  Existing provider on update.
     * @return array<string, list<string>> Field => messages.
     */
    public function providerErrors(array $data, ?AiProvider $existing = null): array
    {
        $usesModules = array_key_exists('modules', $data);
        $usesModule = array_key_exists('module', $data);

        if ($usesModules && is_array($data['modules'])) {
            $modules = array_values(array_filter($data['modules'], 'is_string'));
        } elseif ($usesModule && is_string($data['module'])) {
            $modules = [$data['module']];
        } else {
            $modules = $existing?->assignedModules() ?? [];
        }

        $has = static fn (string $field): bool => array_key_exists($field, $data);

        $capabilities = [
            'vision' => $has('attachment') ? (bool) $data['attachment'] : ($existing !== null && (bool) $existing->attachment),
            'structured_output' => $has('structured_output') ? (bool) $data['structured_output'] : ($existing !== null && (bool) $existing->structured_output),
            'tools' => $has('tool_call') ? (bool) $data['tool_call'] : ($existing !== null && (bool) $existing->tool_call),
            'image' => $has('modalities_output')
                ? (is_array($data['modalities_output']) && in_array('image', $data['modalities_output'], true))
                : ($existing !== null && in_array('image', (array) $existing->modalities_output, true)),
        ];
        $activeCapabilities = array_keys(array_filter($capabilities));

        $errors = [];

        foreach (array_unique($modules) as $module) {
            $required = self::MODULE_REQUIREMENTS[$module] ?? [];
            $missing = array_values(array_filter(
                $required,
                static fn (string $capability): bool => ! in_array($capability, $activeCapabilities, true),
            ));

            if ($missing === []) {
                continue;
            }

            $message = __('app.validation.provider_module_capability', [
                'module' => $module,
                'capabilities' => implode(', ', $missing),
            ]);

            $this->addError($errors, 'module', $message);
            $this->addError($errors, 'modules', $message);
            $this->addError($errors, "modules.{$module}", $message);
            $this->addError($errors, 'configuration.model_capabilities', $message);

            /** @var array<string, string> $capabilityFields */
            $capabilityFields = [
                'vision' => 'attachment',
                'structured_output' => 'structured_output',
                'tools' => 'tool_call',
                'image' => 'modalities_output',
            ];

            foreach ($missing as $capability) {
                $field = $capabilityFields[$capability] ?? 'configuration.model_capabilities';
                $this->addError($errors, $field, $message);
            }
        }

        return $errors;
    }

    /**
     * Return validation errors for the legacy household module-config payload.
     *
     * @param  array<string, mixed>  $data  Request payload.
     * @return array<string, list<string>> Field => messages.
     */
    public function moduleConfigErrors(array $data): array
    {
        $errors = [];
        $module = is_string($data['module'] ?? null) ? $data['module'] : '';
        $agentName = is_string($data['agent_name'] ?? null) ? $data['agent_name'] : '';
        $agentKey = $module !== '' && $agentName !== '' ? "{$module}.{$agentName}" : '';

        $required = [];
        $registry = app(AgentRegistry::class);

        if ($agentKey !== '' && $registry->has($agentKey)) {
            $agent = $registry->get($agentKey);

            $required = array_map(
                static fn (Capability $capability): string => $capability->value,
                $agent->requiredCapabilities(),
            );
        }

        $structured = in_array(Capability::StructuredOutput->value, $required, true);

        if ($structured && is_array($data['parameters'] ?? null)
            && array_key_exists('max_tokens', $data['parameters'])
            && is_numeric($data['parameters']['max_tokens'])
            && (int) $data['parameters']['max_tokens'] < self::STRUCTURED_MAX_TOKENS_FLOOR) {
            $this->addError(
                $errors,
                'parameters.max_tokens',
                __('app.validation.structured_max_tokens_floor', ['min' => self::STRUCTURED_MAX_TOKENS_FLOOR]),
            );
        }

        $providerId = $data['ai_provider_id'] ?? null;

        if (is_string($providerId) && $providerId !== '' && $required !== []) {
            $provider = AiProvider::query()->find($providerId);

            if ($provider !== null) {
                $map = [
                    Capability::Vision->value => (bool) $provider->attachment,
                    Capability::StructuredOutput->value => (bool) $provider->structured_output,
                    Capability::Tools->value => (bool) $provider->tool_call,
                ];

                $missing = [];

                foreach ($required as $capability) {
                    if ($capability === Capability::Text->value) {
                        continue;
                    }

                    if (array_key_exists($capability, $map) && ! $map[$capability]) {
                        $missing[] = $capability;
                    }
                }

                if ($missing !== []) {
                    $message = __('app.validation.module_config_provider_capability', [
                        'agent' => $agentKey,
                        'capabilities' => implode(', ', $missing),
                    ]);

                    $this->addError($errors, 'ai_provider_id', $message);
                    $this->addError($errors, 'model', $message);
                }
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    private function addError(array &$errors, string $field, string $message): void
    {
        $errors[$field] ??= [];

        if (! in_array($message, $errors[$field], true)) {
            $errors[$field][] = $message;
        }
    }
}
