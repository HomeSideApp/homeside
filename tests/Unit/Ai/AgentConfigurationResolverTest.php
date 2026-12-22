<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use App\Models\Household;
use App\Models\User;
use HomeSide\AiAgents\Configuration\AgentConfigurationResolver;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Models\AiAgent;
use HomeSide\AiAgents\Models\ModuleAiConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentConfigurationResolverTest extends TestCase
{
    use RefreshDatabase;

    private AgentConfigurationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(AgentConfigurationResolver::class);
    }

    public function test_resolve_throws_when_no_agent_row_exists(): void
    {
        $context = new AiExecutionContextData(userId: 'user-1');

        $this->expectException(\InvalidArgumentException::class);
        $this->resolver->resolve('nonexistent.agent', $context);
    }

    public function test_resolve_returns_agent_defaults(): void
    {
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            [
                'module' => 'recipes',
                'label' => 'Recipe generator',
                'platform_prompt' => 'Test prompt.',
                'enabled' => true,
                'parameters' => null,
            ],
        );

        $context = new AiExecutionContextData(userId: 'user-1');
        $config = $this->resolver->resolve('recipes.recipe_generator', $context);

        $this->assertSame('recipes.recipe_generator', $config->agent);
        $this->assertTrue($config->enabled);
        $this->assertArrayHasKey('temperature', $config->parameters);
        $this->assertArrayHasKey('max_tokens', $config->parameters);
    }

    public function test_resolve_merges_agent_class_defaults(): void
    {
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            [
                'module' => 'recipes',
                'label' => 'Recipe generator',
                'platform_prompt' => 'Test prompt.',
                'enabled' => true,
                'parameters' => ['temperature' => 0.9],
            ],
        );

        $context = new AiExecutionContextData(userId: 'user-1');
        $config = $this->resolver->resolve('recipes.recipe_generator', $context);

        // The ai_agent row overrides the class default of 0.7.
        $this->assertSame(0.9, $config->parameters['temperature']);
        // But max_tokens comes from the class default.
        $this->assertSame(8192, $config->parameters['max_tokens']);
    }

    public function test_resolve_respects_enabled_flag(): void
    {
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            [
                'module' => 'recipes',
                'label' => 'Recipe generator',
                'platform_prompt' => 'Test prompt.',
                'enabled' => false,
            ],
        );

        $context = new AiExecutionContextData(userId: 'user-1');
        $config = $this->resolver->resolve('recipes.recipe_generator', $context);

        $this->assertFalse($config->enabled);
    }

    public function test_get_platform_prompt_returns_prompt(): void
    {
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            [
                'module' => 'recipes',
                'label' => 'Recipe generator',
                'platform_prompt' => 'Eres un chef experto.',
                'enabled' => true,
            ],
        );

        $prompt = $this->resolver->getPlatformPrompt('recipes.recipe_generator');

        $this->assertSame('Eres un chef experto.', $prompt);
    }

    public function test_get_platform_prompt_throws_for_missing_agent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->resolver->getPlatformPrompt('nonexistent.agent');
    }

    public function test_get_user_instructions_returns_null_without_scope_config(): void
    {
        $result = $this->resolver->getUserInstructions(
            'recipes.recipe_generator',
            null,
        );

        $this->assertNull($result);
    }

    public function test_get_user_instructions_uses_tenant_scope_when_enabled_and_skips_when_disabled(): void
    {
        $household = Household::factory()->create();

        ModuleAiConfiguration::factory()->forTenant($household->id)->create([
            'module' => 'recipes',
            'agent_name' => 'recipe_generator',
            'additional_instructions' => 'TENANT_INSTRUCTIONS',
        ]);

        $this->assertSame(
            'TENANT_INSTRUCTIONS',
            $this->resolver->getUserInstructions('recipes.recipe_generator', null, $household->id),
        );
        $this->assertNull(
            $this->resolver->getUserInstructions('recipes.recipe_generator', null, $household->id, false),
        );
    }

    public function test_tenant_configuration_flag_skips_tenant_scoped_user_rows_but_keeps_installation_rows(): void
    {
        $user = User::factory()->create();
        $household = Household::factory()->create();

        ModuleAiConfiguration::factory()->forUser($user->id)->forTenant($household->id)->create([
            'module' => 'recipes',
            'agent_name' => 'recipe_generator',
            'additional_instructions' => 'TENANT_SCOPED_USER_INSTRUCTIONS',
        ]);
        ModuleAiConfiguration::factory()->forUser($user->id)->create([
            'module' => 'recipes',
            'agent_name' => 'other_agent',
            'additional_instructions' => 'INSTALLATION_USER_INSTRUCTIONS',
        ]);

        $this->assertSame(
            'TENANT_SCOPED_USER_INSTRUCTIONS',
            $this->resolver->getUserInstructions('recipes.recipe_generator', $user->id, $household->id),
        );
        $this->assertNull(
            $this->resolver->getUserInstructions('recipes.recipe_generator', $user->id, $household->id, false),
        );
        $this->assertSame(
            'INSTALLATION_USER_INSTRUCTIONS',
            $this->resolver->getUserInstructions('recipes.other_agent', $user->id, $household->id, false),
        );
    }

    public function test_resolve_skips_tenant_config_when_context_flag_is_false(): void
    {
        AiAgent::query()->updateOrCreate(
            ['key' => 'recipes.recipe_generator'],
            [
                'module' => 'recipes',
                'label' => 'Recipe generator',
                'platform_prompt' => 'Test prompt.',
                'enabled' => true,
            ],
        );

        $household = Household::factory()->create();
        ModuleAiConfiguration::factory()->forTenant($household->id)->create([
            'module' => 'recipes',
            'agent_name' => 'recipe_generator',
            'parameters' => ['temperature' => 0.2],
            'enabled' => true,
        ]);

        $enabled = $this->resolver->resolve(
            'recipes.recipe_generator',
            new AiExecutionContextData(userId: 'user-1', tenantId: $household->id),
        );
        $this->assertSame(0.2, $enabled->parameters['temperature']);

        $disabled = $this->resolver->resolve(
            'recipes.recipe_generator',
            new AiExecutionContextData(
                userId: 'user-1',
                tenantId: $household->id,
                useTenantConfiguration: false,
            ),
        );
        $this->assertNotSame(0.2, $disabled->parameters['temperature']);
    }
}
