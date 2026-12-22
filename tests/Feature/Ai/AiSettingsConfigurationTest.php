<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Models\Household;
use App\Models\HouseholdAiSetting;
use App\Models\HouseholdMember;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Ai\AiPromptService;
use App\Services\Ai\InstallationAiSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\AiAgents\Contracts\InspectsPrompt;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Models\AiGlobalSetting;
use HomeSide\AiAgents\Models\AiProvider;
use HomeSide\AiAgents\Security\FirewallFinding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AiSettingsConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Household $household;

    private User $householdAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->householdAdmin = User::factory()->create();
        $this->household = Household::factory()->create(['created_by' => $this->householdAdmin->id]);
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $this->householdAdmin->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->householdAdmin->update(['active_household_id' => $this->household->id]);
    }

    private function flaggingInspector(): void
    {
        $this->app->instance(InspectsPrompt::class, new class implements InspectsPrompt
        {
            public function inspect(string $layer, string $content, AiExecutionContextData $context): FirewallFinding
            {
                if (str_contains(strtolower($content), 'flagged')) {
                    return new FirewallFinding(FirewallFinding::ACTION_FLAG, ['test-flag'], 'flag');
                }

                return FirewallFinding::clean();
            }
        });
    }

    public function test_admin_index_exposes_installation_settings_and_ignores_tenant_rows(): void
    {
        PlatformSetting::setBool('ai.allow_cloud_tickets', false);
        AiGlobalSetting::factory()->global()->create(['extra_prompt' => 'INSTALL GLOBAL']);
        AiGlobalSetting::factory()->forModule('economy')->create(['extra_prompt' => 'INSTALL ECONOMY']);
        AiGlobalSetting::factory()->forTenant($this->household->id)->create(['module' => 'economy', 'extra_prompt' => 'TENANT ECONOMY']);

        $this->actingAs($this->admin)
            ->get(route('admin.ai-providers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/AiProviders/Index')
                ->where('allow_cloud_tickets', false)
                ->where('global_prompt', 'INSTALL GLOBAL')
                ->where('module_prompts.economy', 'INSTALL ECONOMY')
                ->where('prompt_categories.economy', 'INSTALL ECONOMY')
                ->has('global_settings', 2));
    }

    public function test_admin_unified_update_saves_platform_flag_and_normalised_installation_prompts(): void
    {
        AiGlobalSetting::factory()->forTenant($this->household->id)->create([
            'module' => 'economy',
            'extra_prompt' => 'TENANT ECONOMY',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.ai-settings.update'), [
            'allow_cloud_tickets' => false,
            'global_prompt' => "  Linea uno\r\n\r\n\r\n\r\nLinea dos\u{0007}  ",
            'module_prompts' => [
                'economy' => " Economia  \n\n\n\nfin ",
                'recipes' => 'Recetas',
                'general' => null,
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertFalse(PlatformSetting::getBool('ai.allow_cloud_tickets', true));
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => null,
            'module' => null,
            'extra_prompt' => "Linea uno\n\nLinea dos",
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => null,
            'module' => 'economy',
            'extra_prompt' => "Economia\n\nfin",
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => $this->household->id,
            'module' => 'economy',
            'extra_prompt' => 'TENANT ECONOMY',
        ]);
    }

    public function test_admin_unified_update_rejects_overlong_flagged_and_unknown_category_prompts(): void
    {
        $this->flaggingInspector();

        $this->actingAs($this->admin)->put(route('admin.ai-settings.update'), [
            'global_prompt' => str_repeat('a', AiPromptService::MAX_CHARS + 1),
        ])->assertSessionHasErrors('global_prompt');

        $this->actingAs($this->admin)->put(route('admin.ai-settings.update'), [
            'module_prompts' => ['economy' => 'this is flagged content'],
        ])->assertSessionHasErrors('module_prompts.economy');

        $this->actingAs($this->admin)->put(route('admin.ai-settings.update'), [
            'module_prompts' => ['marketing' => 'unknown category'],
        ])->assertSessionHasErrors('module_prompts');

        $this->assertDatabaseCount('ai_global_settings', 0);
        $this->assertFalse(PlatformSetting::query()->where('key', 'ai.allow_cloud_tickets')->whereNotNull('id')->exists());
    }

    public function test_legacy_admin_prompt_endpoints_harden_and_write_installation_rows_only(): void
    {
        $this->flaggingInspector();
        AiGlobalSetting::factory()->forTenant($this->household->id)->create([
            'module' => 'recipes',
            'extra_prompt' => 'TENANT RECIPES',
        ]);

        $this->actingAs($this->admin)->put(route('admin.ai-settings.global-prompt'), [
            'extra_prompt' => ' Global  ',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put(route('admin.ai-settings.module-prompt'), [
            'module' => 'recipes',
            'extra_prompt' => 'Recipes prompt',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put(route('admin.ai-settings.global-prompt'), [
            'extra_prompt' => 'flagged global',
        ])->assertSessionHasErrors('extra_prompt');

        $this->actingAs($this->admin)->put(route('admin.ai-settings.module-prompt'), [
            'module' => 'assistant',
            'extra_prompt' => 'nope',
        ])->assertSessionHasErrors('module');

        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => null,
            'module' => null,
            'extra_prompt' => 'Global',
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => null,
            'module' => 'recipes',
            'extra_prompt' => 'Recipes prompt',
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => $this->household->id,
            'module' => 'recipes',
            'extra_prompt' => 'TENANT RECIPES',
        ]);
    }

    public function test_household_ai_page_exposes_policy_prompts_and_installation_summary(): void
    {
        $this->householdAdmin->assignRole('admin');
        AiProvider::factory()->global()->create([
            'module' => 'general',
            'name' => 'Installation Provider',
            'model' => 'gpt-4o',
        ]);
        HouseholdAiSetting::create([
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);
        AiGlobalSetting::factory()->forTenant($this->household->id)->create(['module' => null, 'extra_prompt' => 'House global']);
        AiGlobalSetting::factory()->forTenant($this->household->id)->create(['module' => 'recipes', 'extra_prompt' => 'House recipes']);

        $this->actingAs($this->householdAdmin)
            ->get(route('households.ai-settings.edit', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/AiConfig')
                ->where('household.id', $this->household->id)
                ->where('household.name', $this->household->name)
                ->where('use_own_ai', true)
                ->where('allow_cloud_tickets', false)
                ->where('extra_prompt', 'House global')
                ->where('module_prompts.recipes', 'House recipes')
                ->where('module_prompts.economy', null)
                ->where('installation.provider_name', 'Installation Provider')
                ->where('installation.model', 'gpt-4o'));
    }

    public function test_household_unified_update_saves_settings_and_tenant_prompt_rows(): void
    {
        AiGlobalSetting::factory()->forModule('recipes')->create(['extra_prompt' => 'INSTALL RECIPES']);

        $this->actingAs($this->householdAdmin)->put(route('households.ai-settings.update', $this->household), [
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
            'extra_prompt' => "  Casa  \r\n\r\n\r\n\r\nfin ",
            'module_prompts' => [
                'economy' => 'Economia del hogar',
                'recipes' => 'Recetas del hogar',
                'general' => null,
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('household_ai_settings', [
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => $this->household->id,
            'module' => null,
            'extra_prompt' => "Casa\n\nfin",
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => $this->household->id,
            'module' => 'economy',
            'extra_prompt' => 'Economia del hogar',
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => null,
            'module' => 'recipes',
            'extra_prompt' => 'INSTALL RECIPES',
        ]);
    }

    public function test_household_unified_update_rejects_invalid_prompts_and_non_admins(): void
    {
        $this->flaggingInspector();

        $this->actingAs($this->householdAdmin)->put(route('households.ai-settings.update', $this->household), [
            'extra_prompt' => str_repeat('a', AiPromptService::MAX_CHARS + 1),
        ])->assertSessionHasErrors('extra_prompt');

        $this->actingAs($this->householdAdmin)->put(route('households.ai-settings.update', $this->household), [
            'module_prompts' => ['recipes' => 'flagged content'],
        ])->assertSessionHasErrors('module_prompts.recipes');

        $this->actingAs($this->householdAdmin)->put(route('households.ai-settings.update', $this->household), [
            'module_prompts' => ['marketing' => 'unknown'],
        ])->assertSessionHasErrors('module_prompts');

        $this->assertDatabaseCount('household_ai_settings', 0);
        $this->assertDatabaseCount('ai_global_settings', 0);

        $member = User::factory()->create();
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $member->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $this->actingAs($member)->put(route('households.ai-settings.update', $this->household), [
            'use_own_ai' => true,
        ])->assertForbidden();
    }

    public function test_edit_settings_exposes_ai_settings_use_own_ai(): void
    {
        HouseholdAiSetting::create([
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => true,
        ]);

        $this->actingAs($this->householdAdmin)
            ->get(route('households.settings.edit', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('ai_settings.use_own_ai', true));
    }

    public function test_legacy_module_config_prompt_is_hardened(): void
    {
        $this->flaggingInspector();

        $this->actingAs($this->householdAdmin)->put(route('households.ai-providers.module-config', $this->household), [
            'module' => 'economy',
            'agent_name' => 'ticket_analyzer',
            'label' => 'Ticket analyzer',
            'additional_instructions' => 'flagged instructions',
            'enabled' => true,
        ])->assertSessionHasErrors('additional_instructions');

        $this->assertDatabaseCount('module_ai_configurations', 0);
    }

    public function test_admin_api_prompts_and_unified_settings_update_parity(): void
    {
        AiGlobalSetting::factory()->global()->create(['extra_prompt' => 'API GLOBAL']);
        AiGlobalSetting::factory()->forModule('economy')->create(['extra_prompt' => 'API ECONOMY']);
        PlatformSetting::setBool('ai.allow_cloud_tickets', false);
        Sanctum::actingAs($this->admin);

        $this->getJson(route('api.v1.admin.ai-prompts.index'))
            ->assertOk()
            ->assertJsonPath('allow_cloud_tickets', false)
            ->assertJsonPath('global_prompt', 'API GLOBAL')
            ->assertJsonPath('module_prompts.economy', 'API ECONOMY')
            ->assertJsonPath('module_prompts.recipes', null)
            ->assertJsonPath('prompt_categories.general', null);

        $this->putJson(route('api.v1.admin.ai-settings.update'), [
            'allow_cloud_tickets' => true,
            'global_prompt' => 'New global',
            'module_prompts' => [
                'economy' => 'New economy',
                'recipes' => 'New recipes',
                'general' => 'New general',
            ],
        ])->assertOk()
            ->assertJsonPath('data.allow_cloud_tickets', true)
            ->assertJsonPath('data.global_prompt', 'New global')
            ->assertJsonPath('data.module_prompts.recipes', 'New recipes');

        $this->assertTrue(PlatformSetting::getBool('ai.allow_cloud_tickets', false));
        $this->assertDatabaseHas('ai_global_settings', ['household_id' => null, 'module' => 'recipes', 'extra_prompt' => 'New recipes']);
    }

    public function test_api_settings_reject_invalid_prompts(): void
    {
        $this->flaggingInspector();
        Sanctum::actingAs($this->admin);

        $this->putJson(route('api.v1.admin.ai-settings.update'), [
            'global_prompt' => str_repeat('a', AiPromptService::MAX_CHARS + 1),
        ])->assertUnprocessable()->assertJsonValidationErrors('global_prompt');

        $this->putJson(route('api.v1.admin.ai-settings.update'), [
            'module_prompts' => ['recipes' => 'flagged'],
        ])->assertUnprocessable()->assertJsonValidationErrors('module_prompts.recipes');

        $this->putJson(route('api.v1.admin.ai-settings.update'), [
            'module_prompts' => ['marketing' => 'x'],
        ])->assertUnprocessable()->assertJsonValidationErrors('module_prompts');

        $this->putJson(route('api.v1.admin.ai-prompts.update', 'assistant'), [
            'extra_prompt' => 'x',
        ])->assertNotFound();
    }

    public function test_api_household_ai_settings_show_and_update_are_admin_only(): void
    {
        Sanctum::actingAs($this->householdAdmin);

        $this->getJson(route('api.v1.households.ai-settings.show', $this->household))
            ->assertOk()
            ->assertJsonPath('data.use_own_ai', false)
            ->assertJsonPath('data.allow_cloud_tickets', true)
            ->assertJsonPath('data.extra_prompt', null)
            ->assertJsonPath('data.module_prompts.economy', null);

        $this->putJson(route('api.v1.households.ai-settings.update', $this->household), [
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
            'extra_prompt' => 'House API global',
            'module_prompts' => ['recipes' => 'House API recipes'],
        ])->assertOk()
            ->assertJsonPath('data.use_own_ai', true)
            ->assertJsonPath('data.allow_cloud_tickets', false)
            ->assertJsonPath('data.extra_prompt', 'House API global')
            ->assertJsonPath('data.module_prompts.recipes', 'House API recipes');

        $this->assertDatabaseHas('household_ai_settings', [
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);
        $this->assertDatabaseHas('ai_global_settings', [
            'household_id' => $this->household->id,
            'module' => 'recipes',
            'extra_prompt' => 'House API recipes',
        ]);

        $member = User::factory()->create();
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $member->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.households.ai-settings.show', $this->household))->assertForbidden();
    }

    public function test_installation_defaults_match_spec(): void
    {
        $settings = app(InstallationAiSettings::class);

        $this->assertTrue($settings->allowCloudTickets());
        $this->assertSame(
            ['economy' => null, 'recipes' => null, 'general' => null],
            app(AiPromptService::class)->installationPrompts()['module_prompts'],
        );
    }
}
