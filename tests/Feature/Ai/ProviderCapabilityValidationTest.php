<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\AiAgents\Models\AiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProviderCapabilityValidationTest extends TestCase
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
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        $this->householdAdmin->update(['active_household_id' => $this->household->id]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Provider',
            'type' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o',
            'api_key' => 'sk-test-key-123456',
            'module' => 'general',
            'enabled' => true,
        ], $overrides);
    }

    public function test_admin_web_and_api_provider_validation_requires_module_capabilities(): void
    {
        $this->actingAs($this->admin)->post(route('admin.ai-providers.store'), $this->payload([
            'module' => 'economy',
            'attachment' => false,
            'structured_output' => false,
        ]))->assertSessionHasErrors(['module', 'configuration.model_capabilities']);

        $this->assertDatabaseCount('ai_providers', 0);

        $this->actingAs($this->admin)->post(route('admin.ai-providers.store'), $this->payload([
            'module' => 'economy',
            'attachment' => true,
            'structured_output' => true,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ai_providers', [
            'name' => 'Provider',
            'module' => 'economy',
            'attachment' => true,
            'structured_output' => true,
        ]);

        Sanctum::actingAs($this->admin);

        $this->postJson(route('api.v1.admin.ai-providers.store'), $this->payload([
            'name' => 'API Recipes',
            'module' => 'recipes',
            'structured_output' => false,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['modules', 'structured_output']);

        $this->postJson(route('api.v1.admin.ai-providers.store'), $this->payload([
            'name' => 'API Recipes valid',
            'module' => 'recipes',
            'structured_output' => true,
        ]))->assertCreated();
    }

    public function test_household_web_and_api_provider_validation_requires_module_capabilities(): void
    {
        $this->actingAs($this->householdAdmin)->post(route('households.ai-providers.store', $this->household), $this->payload([
            'module' => 'recipes',
            'structured_output' => false,
        ]))->assertSessionHasErrors('modules');

        $this->assertDatabaseCount('ai_providers', 0);

        $this->actingAs($this->householdAdmin)->post(route('households.ai-providers.store', $this->household), $this->payload([
            'module' => 'recipes',
            'structured_output' => true,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ai_providers', [
            'household_id' => $this->household->id,
            'module' => 'recipes',
            'structured_output' => true,
        ]);

        Sanctum::actingAs($this->householdAdmin);

        $this->postJson(route('api.v1.households.ai-providers.store', $this->household), $this->payload([
            'name' => 'Household API Economy',
            'module' => 'economy',
            'attachment' => false,
            'structured_output' => true,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['attachment', 'configuration.model_capabilities']);
    }

    public function test_user_web_and_api_provider_validation_requires_module_capabilities(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('settings.ai-providers.store'), $this->payload([
            'module' => 'assistant',
            'tool_call' => false,
        ]))->assertSessionHasErrors(['module', 'tool_call']);

        $this->assertDatabaseCount('ai_providers', 0);

        $this->actingAs($user)->post(route('settings.ai-providers.store'), $this->payload([
            'module' => 'assistant',
            'tool_call' => true,
        ]))->assertSessionHasNoErrors();

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.me.ai-providers.store'), $this->payload([
            'name' => 'API Translations',
            'module' => 'translations',
            'structured_output' => false,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['structured_output']);

        $this->postJson(route('api.v1.me.ai-providers.store'), $this->payload([
            'name' => 'API Translations valid',
            'module' => 'translations',
            'structured_output' => true,
        ]))->assertCreated();
    }

    public function test_image_generation_requires_image_output_modality(): void
    {
        $this->actingAs($this->admin)->post(route('admin.ai-providers.store'), $this->payload([
            'module' => 'image_generation',
        ]))->assertSessionHasErrors('modalities_output');

        $this->actingAs($this->admin)->post(route('admin.ai-providers.store'), $this->payload([
            'name' => 'Image provider',
            'module' => 'image_generation',
            'modalities_output' => ['image'],
        ]))->assertSessionHasNoErrors();
    }

    public function test_module_config_validates_provider_capabilities_and_structured_max_tokens_floor(): void
    {
        $capable = AiProvider::factory()->create([
            'household_id' => $this->household->id,
            'module' => 'economy',
            'attachment' => true,
            'structured_output' => true,
        ]);
        $incapable = AiProvider::factory()->create([
            'household_id' => $this->household->id,
            'module' => 'economy',
            'attachment' => false,
            'structured_output' => false,
        ]);

        $base = [
            'module' => 'economy',
            'agent_name' => 'ticket_analyzer',
            'label' => 'Ticket analyzer',
            'enabled' => true,
        ];

        $this->actingAs($this->householdAdmin)->put(
            route('households.ai-providers.module-config', $this->household),
            [
                ...$base,
                'ai_provider_id' => $incapable->id,
                'parameters' => ['max_tokens' => 256],
            ],
        )->assertSessionHasErrors(['ai_provider_id', 'model', 'parameters.max_tokens']);

        $this->assertDatabaseCount('module_ai_configurations', 0);

        $this->actingAs($this->householdAdmin)->put(
            route('households.ai-providers.module-config', $this->household),
            [
                ...$base,
                'ai_provider_id' => $capable->id,
                'parameters' => ['max_tokens' => 256],
            ],
        )->assertSessionHasErrors('parameters.max_tokens');

        $this->actingAs($this->householdAdmin)->put(
            route('households.ai-providers.module-config', $this->household),
            [
                ...$base,
                'ai_provider_id' => $capable->id,
                'parameters' => ['max_tokens' => 128001],
            ],
        )->assertSessionHasErrors('parameters.max_tokens');

        $this->actingAs($this->householdAdmin)->put(
            route('households.ai-providers.module-config', $this->household),
            [
                ...$base,
                'ai_provider_id' => $capable->id,
                'parameters' => ['max_tokens' => 512],
            ],
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('module_ai_configurations', [
            'household_id' => $this->household->id,
            'module' => 'economy',
            'agent_name' => 'ticket_analyzer',
        ]);

        Sanctum::actingAs($this->householdAdmin);

        $this->putJson(route('api.v1.households.ai-providers.module-config', $this->household), [
            ...$base,
            'ai_provider_id' => $capable->id,
            'parameters' => ['max_tokens' => 100],
        ])->assertUnprocessable()->assertJsonValidationErrors('parameters.max_tokens');
    }

    public function test_module_config_for_non_structured_agent_keeps_low_max_tokens_allowed(): void
    {
        $this->actingAs($this->householdAdmin)->put(
            route('households.ai-providers.module-config', $this->household),
            [
                'module' => 'assistant',
                'agent_name' => 'homeside',
                'label' => 'Assistant',
                'parameters' => ['max_tokens' => 256],
                'enabled' => true,
            ],
        )->assertSessionHasNoErrors();
    }
}
