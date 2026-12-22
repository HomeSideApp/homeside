<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use App\Models\Household;
use App\Models\User;
use HomeSide\AiAgents\Models\AiProvider;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderResolverTenantConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private ProviderResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(ProviderResolver::class);
    }

    public function test_disabling_tenant_configuration_skips_tenant_provider_scope(): void
    {
        $household = Household::factory()->create();

        $tenantProvider = AiProvider::factory()->create([
            'household_id' => $household->id,
            'module' => 'recipes',
            'enabled' => true,
        ]);
        $globalProvider = AiProvider::factory()->create([
            'household_id' => null,
            'module' => 'recipes',
            'enabled' => true,
        ]);

        $this->assertSame(
            $tenantProvider->id,
            $this->resolver->resolve('recipes', null, $household->id)?->id,
        );
        $this->assertSame(
            $globalProvider->id,
            $this->resolver->resolve('recipes', null, $household->id, false)?->id,
        );

        $enabledIds = $this->resolver->listAvailable(null, $household->id)->pluck('id')->all();
        $this->assertContains($tenantProvider->id, $enabledIds);
        $this->assertContains($globalProvider->id, $enabledIds);

        $disabledIds = $this->resolver->listAvailable(null, $household->id, false)->pluck('id')->all();
        $this->assertNotContains($tenantProvider->id, $disabledIds);
        $this->assertContains($globalProvider->id, $disabledIds);
    }

    public function test_disabling_tenant_configuration_still_resolves_user_provider_then_installation(): void
    {
        $user = User::factory()->create();
        $household = Household::factory()->create();

        $userProvider = AiProvider::factory()->create([
            'user_id' => $user->id,
            'household_id' => null,
            'module' => 'recipes',
            'enabled' => true,
        ]);
        AiProvider::factory()->create([
            'household_id' => $household->id,
            'module' => 'recipes',
            'enabled' => true,
        ]);
        $globalProvider = AiProvider::factory()->create([
            'household_id' => null,
            'module' => 'recipes',
            'enabled' => true,
        ]);

        $this->assertSame(
            $userProvider->id,
            $this->resolver->resolve('recipes', $user->id, $household->id, false)?->id,
        );

        $userProvider->delete();

        $this->assertSame(
            $globalProvider->id,
            $this->resolver->resolve('recipes', $user->id, $household->id, false)?->id,
        );
    }
}
