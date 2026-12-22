<?php

namespace App\Http\Controllers\Web;

use App\Actions\Households\CreateAiProvider;
use App\Actions\Households\MarkAiProviderDefault;
use App\Actions\Households\UpdateAiProvider;
use App\Actions\Households\UpdateModuleAiConfig;
use App\Data\Households\CreateAiProviderData;
use App\Data\Households\UpdateAiProviderData;
use App\Data\Households\UpdateModuleAiConfigData;
use App\Http\Controllers\Controller;
use App\Http\Requests\DefaultHouseholdAiProviderRequest;
use App\Http\Requests\ManageHouseholdAiProviderRequest;
use App\Http\Requests\StoreAiProviderRequest;
use App\Http\Requests\TestHouseholdAiProviderConfigurationRequest;
use App\Http\Requests\UpdateAiProviderRequest;
use App\Http\Requests\UpdateHouseholdAiSettingsRequest;
use App\Http\Requests\UpdateModuleAiConfigRequest;
use App\Http\Requests\ViewHouseholdRequest;
use App\Models\Household;
use App\Services\Ai\AiPromptService;
use App\Services\Ai\HouseholdAiSettings;
use HomeSide\AiAgents\AgentRegistry;
use HomeSide\AiAgents\Models\AiProvider;
use HomeSide\AiAgents\Models\ModuleAiConfiguration;
use HomeSide\AiAgents\Providers\AiProviderTester;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class AiProviderController extends Controller
{
    public function index(
        ViewHouseholdRequest $request,
        Household $household,
        AiPromptService $prompts,
        HouseholdAiSettings $householdSettings,
        ProviderResolver $providerResolver,
    ): Response {

        $providers = $household->aiProviders()->get()->map(fn (AiProvider $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'type' => $p->type,
            'driver' => $p->driver ?? $p->type,
            'base_url' => $p->base_url,
            'model' => $p->model,
            'module' => $p->module,
            'modules' => $p->assignedModules(),
            'default_modules' => $p->defaultModules(),
            'module_label' => $p->module,
            'enabled' => $p->enabled,
            'is_default' => $p->is_default,
            'configuration' => $p->configuration,
            'privacy_level' => $p->privacy_level ?? 'unknown',
            'fallback_policy' => $p->fallback_policy ?? 'same_privacy_level',
            // Catalog-aligned spec columns.
            'family' => $p->family,
            'description' => $p->description,
            'attachment' => $p->attachment ?? false,
            'reasoning' => $p->reasoning ?? false,
            'reasoning_options' => $p->reasoning_options,
            'tool_call' => $p->tool_call ?? false,
            'structured_output' => $p->structured_output ?? false,
            'temperature' => $p->temperature ?? false,
            'open_weights' => $p->open_weights ?? false,
            'modalities_input' => $p->modalities_input,
            'modalities_output' => $p->modalities_output,
            'context_window' => $p->context_window,
            'max_input_tokens' => $p->max_input_tokens,
            'max_output_tokens' => $p->max_output_tokens,
            'cost_input' => $p->cost_input,
            'cost_output' => $p->cost_output,
            'cost_cache_read' => $p->cost_cache_read,
            'cost_cache_write' => $p->cost_cache_write,
        ]);

        $this->syncModuleConfigs($household);
        $moduleConfigs = $household->moduleConfigurations()->get();

        $registry = app(AgentRegistry::class);
        $availableModules = collect($registry->getModules())->map(fn ($module, $key) => [
            'value' => $key,
            'label' => __("app.ai_provider_modules.{$key}"),
            'agents' => collect($module->agents())->map(fn ($agent, $agentName) => [
                'name' => $agentName,
                'label' => $agent['label'],
                'description' => $agent['description'] ?? null,
            ])->values()->all(),
        ])->values()->all();

        $setting = $householdSettings->settingFor($household->id);
        $householdPrompts = $prompts->householdPrompts($household->id);
        $installationProvider = $providerResolver->resolve('general', null, null, false);

        return Inertia::render('households/settings/AiConfig', [
            'household' => [
                'id' => $household->id,
                'name' => $household->name,
            ],
            'use_own_ai' => $setting !== null ? (bool) $setting->use_own_ai : false,
            'allow_cloud_tickets' => $setting !== null ? (bool) $setting->allow_cloud_tickets : true,
            'extra_prompt' => $householdPrompts['extra_prompt'],
            'module_prompts' => $householdPrompts['module_prompts'],
            'installation' => $installationProvider !== null ? [
                'provider_name' => $installationProvider->name,
                'model' => $installationProvider->model,
            ] : null,
            'providers' => $providers,
            'module_configs' => $moduleConfigs,
            'available_modules' => $availableModules,
        ]);
    }

    public function updateSettings(
        UpdateHouseholdAiSettingsRequest $request,
        Household $household,
        HouseholdAiSettings $settings,
        AiPromptService $prompts,
    ): RedirectResponse {
        $settings->updateSettings(
            $household,
            $request->validated(),
            $prompts,
            $request->user()?->getAuthIdentifier(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.household_ai_settings_updated')]);

        return back();
    }

    public function store(StoreAiProviderRequest $request, Household $household, CreateAiProvider $action): RedirectResponse
    {
        $data = CreateAiProviderData::fromArray($request->validated());
        $action->execute($data, $household, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proveedor IA creado correctamente.']);

        // Redirect to wizard if coming from there, otherwise back
        $backUrl = $request->input('back_url');
        if ($backUrl) {
            return redirect($backUrl);
        }

        return back();
    }

    public function update(UpdateAiProviderRequest $request, Household $household, AiProvider $provider, UpdateAiProvider $action): RedirectResponse
    {
        $data = UpdateAiProviderData::fromArray($request->validated());
        $action->execute($provider, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proveedor IA actualizado.']);

        return back();
    }

    public function destroy(ManageHouseholdAiProviderRequest $request, Household $household, AiProvider $provider): RedirectResponse
    {
        $provider->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proveedor IA eliminado.']);

        return back();
    }

    public function test(ManageHouseholdAiProviderRequest $request, Household $household, AiProvider $provider, AiProviderTester $tester): JsonResponse
    {

        return response()->json($tester->testProvider($provider));
    }

    public function markDefault(DefaultHouseholdAiProviderRequest $request, Household $household, AiProvider $provider, MarkAiProviderDefault $action): RedirectResponse
    {
        $module = $request->validated()['module'] ?? $provider->module;
        $provider->markAsDefaultForModule($module);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proveedor marcado como predeterminado.']);

        return back();
    }

    public function updateModuleConfig(Household $household, UpdateModuleAiConfigRequest $request, UpdateModuleAiConfig $action): RedirectResponse
    {

        $data = UpdateModuleAiConfigData::fromArray($request->validated());
        $action->execute($household, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.agent_config_updated')]);

        return back();
    }

    public function testConfig(Household $household, AiProviderTester $tester, TestHouseholdAiProviderConfigurationRequest $request): JsonResponse
    {

        return response()->json($tester->testConfig($request->configuration()));
    }

    private function syncModuleConfigs(Household $household): void
    {
        $registry = app(AgentRegistry::class);

        foreach ($registry->getModules() as $moduleName => $moduleProvider) {
            foreach ($moduleProvider->agents() as $agentName => $agentConfig) {
                ModuleAiConfiguration::firstOrCreate(
                    [
                        'household_id' => $household->id,
                        'module' => $moduleName,
                        'agent_name' => $agentName,
                    ],
                    [
                        'label' => $agentConfig['label'],
                        'system_prompt' => $agentConfig['system_prompt'],
                        'additional_instructions' => null,
                        'description' => $agentConfig['description'] ?? null,
                        'model' => null,
                        'parameters' => $agentConfig['parameters'] ?? null,
                        'enabled' => true,
                    ]
                );
            }
        }
    }
}
