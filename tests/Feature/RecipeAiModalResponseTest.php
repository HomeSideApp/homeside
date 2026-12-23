<?php

namespace Tests\Feature;

use App\Ai\Modules\RecipesAiModule;
use App\Models\Household;
use App\Models\HouseholdAiSetting;
use App\Models\HouseholdMember;
use App\Models\Product;
use App\Models\User;
use HomeSide\AiAgents\AgentRegistry;
use HomeSide\AiAgents\AiAgentManager;
use HomeSide\AiAgents\Execution\AiExecutionResultData;
use HomeSide\AiAgents\Execution\AiUsageData;
use HomeSide\AiAgents\Models\AiAgent;
use HomeSide\AiAgents\Models\AiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeAiModalResponseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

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

        $registry = app(AgentRegistry::class);
        $registry->registerModule(new RecipesAiModule);
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            ['module' => 'recipes', 'label' => 'Recipe generator', 'platform_prompt' => 'Test prompt.', 'enabled' => true],
        );
    }

    public function test_ai_generate_response_exposes_meta_matched_ingredients_and_active_provider(): void
    {
        $product = Product::factory()->create([
            'name' => 'Calabaza asada',
            'slug' => 'calabaza-asada',
            'is_active' => true,
            'is_personal' => false,
            'created_by' => $this->user->id,
        ]);

        HouseholdAiSetting::create([
            'household_id' => $this->household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => true,
        ]);

        AiProvider::create([
            'name' => 'OpenAI',
            'type' => 'openai',
            'driver' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-test',
            'module' => 'recipes',
            'enabled' => true,
            'is_default' => true,
            'household_id' => $this->household->id,
            'created_by' => $this->user->id,
        ]);

        $agentManager = $this->mock(AiAgentManager::class);
        $agentManager->shouldReceive('run')
            ->once()
            ->andReturn($this->aiResult(json_encode([
                'name' => 'Tarta de calabaza sin gluten',
                'description' => 'Tarta suave de calabaza asada.',
                'servings' => 4,
                'prep_time_seconds' => 1200,
                'cook_time_seconds' => 2100,
                'difficulty' => 'easy',
                'tags' => ['Sin lácteos'],
                'ingredients' => [
                    ['client_id' => 'ing-1', 'name' => 'Calabaza asada', 'quantity' => 500, 'unit' => 'g'],
                    ['client_id' => 'ing-2', 'name' => 'Bebida de coco sin azúcar', 'quantity' => 200, 'unit' => 'ml'],
                ],
                'steps' => [
                    [
                        'client_id' => 'step-1',
                        'description' => 'Mezclar y hornear.',
                        'ingredients' => ['ing-1', 'ing-2'],
                        'cookware' => [],
                        'timers' => [],
                    ],
                ],
            ], JSON_THROW_ON_ERROR)));

        $response = $this->actingAs($this->user)->postJson(route('recipes.ai-generate'), [
            'prompt' => 'Tarta de calabaza sin gluten para 4',
        ]);

        $response->assertOk()
            ->assertJsonPath('name', 'Tarta de calabaza sin gluten')
            ->assertJsonPath('servings', 4)
            ->assertJsonPath('prep_time_seconds', 1200)
            ->assertJsonPath('cook_time_seconds', 2100)
            ->assertJsonPath('tags', ['Sin lácteos'])
            ->assertJsonPath('provider.name', 'OpenAI')
            ->assertJsonPath('provider.model', 'gpt-4o-mini')
            ->assertJsonPath('provider.scope', 'household')
            ->assertJsonPath('ingredients.0.name', 'Calabaza asada')
            ->assertJsonPath('ingredients.0.quantity', 500)
            ->assertJsonPath('ingredients.0.unit', 'g')
            ->assertJsonPath('ingredients.0.matched.id', $product->id)
            ->assertJsonPath('ingredients.0.matched.name', 'Calabaza asada')
            ->assertJsonPath('ingredients.1.name', 'Bebida de coco sin azúcar')
            ->assertJsonPath('ingredients.1.quantity', 200)
            ->assertJsonPath('ingredients.1.unit', 'ml')
            ->assertJsonPath('ingredients.1.matched', null)
            ->assertJsonPath('steps.0.description', 'Mezclar y hornear.');
    }

    private function aiResult(string $reply): AiExecutionResultData
    {
        return new AiExecutionResultData(
            runId: fake()->uuid(),
            agent: 'recipes.recipe_generator',
            agentVersion: 1,
            provider: 'test-provider',
            model: 'test-model',
            status: 'ok',
            reply: $reply,
            usage: new AiUsageData(
                inputTokens: 0,
                outputTokens: 0,
                totalTokens: 0,
                latencyMs: 1,
            ),
            structured: true,
        );
    }
}
