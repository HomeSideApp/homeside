<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Modules\RecipesAiModule;
use App\Models\Household;
use App\Models\HouseholdAiSetting;
use App\Models\HouseholdMember;
use App\Models\User;
use HomeSide\AiAgents\AgentRegistry;
use HomeSide\AiAgents\AiAgentManager;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Execution\AiExecutionResultData;
use HomeSide\AiAgents\Execution\AiUsageData;
use HomeSide\AiAgents\Models\AiAgent;
use HomeSide\AiAgents\Models\AiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UseOwnAiConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

    private AiProvider $globalProvider;

    private AiProvider $householdProvider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $this->household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);

        app(AgentRegistry::class)->registerModule(new RecipesAiModule);

        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            ['module' => 'recipes', 'label' => 'Recipe generator', 'platform_prompt' => 'Test prompt.', 'enabled' => true],
        );

        $this->globalProvider = AiProvider::factory()->global()->create([
            'name' => 'Global recipes',
            'module' => 'recipes',
            'enabled' => true,
        ]);
        $this->householdProvider = AiProvider::factory()->create([
            'household_id' => $this->household->id,
            'name' => 'Household recipes',
            'module' => 'recipes',
            'enabled' => true,
        ]);
    }

    private function mockRecipeRun(?AiExecutionContextData &$capturedContext): void
    {
        $recipe = [
            'name' => 'Torta',
            'ingredients' => [['client_id' => 'ing-1', 'name' => 'Harina']],
            'steps' => [[
                'client_id' => 'step-1',
                'description' => 'Mezclar @harina.',
                'ingredients' => ['ing-1'],
                'cookware' => [],
                'timers' => [],
            ]],
        ];

        $manager = $this->mock(AiAgentManager::class);
        $manager->shouldReceive('run')
            ->once()
            ->andReturnUsing(function (string $agentKey, AiExecutionContextData $context) use (&$capturedContext, $recipe): AiExecutionResultData {
                $capturedContext = $context;

                return new AiExecutionResultData(
                    runId: fake()->uuid(),
                    agent: $agentKey,
                    agentVersion: 1,
                    provider: 'test-provider',
                    model: 'test-model',
                    status: 'ok',
                    reply: json_encode($recipe, JSON_THROW_ON_ERROR),
                    usage: new AiUsageData(0, 0, 0, 1),
                    structured: true,
                );
            });
    }

    public function test_use_own_ai_false_skips_household_provider_and_configuration(): void
    {
        $context = null;
        $this->mockRecipeRun($context);

        $response = $this->actingAs($this->user)->postJson(route('recipes.ai-generate'), [
            'prompt' => 'Torta',
        ]);

        $response->assertOk()
            ->assertJsonPath('provider.id', $this->globalProvider->id);

        $this->assertInstanceOf(AiExecutionContextData::class, $context);
        $this->assertFalse($context->useTenantConfiguration);
        $this->assertSame($this->household->id, $context->tenantId);
    }

    public function test_use_own_ai_true_uses_household_provider(): void
    {
        HouseholdAiSetting::create([
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => true,
        ]);

        $context = null;
        $this->mockRecipeRun($context);

        $response = $this->actingAs($this->user)->postJson(route('recipes.ai-generate'), [
            'prompt' => 'Torta',
        ]);

        $response->assertOk()
            ->assertJsonPath('provider.id', $this->householdProvider->id);

        $this->assertInstanceOf(AiExecutionContextData::class, $context);
        $this->assertTrue($context->useTenantConfiguration);
    }
}
