<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use App\Models\Household;
use HomeSide\AiAgents\Models\AiGlobalSetting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiGlobalSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_installation_scopes_ignore_tenant_rows(): void
    {
        $household = Household::factory()->create();

        AiGlobalSetting::factory()->global()->create([
            'extra_prompt' => 'INSTALL_GLOBAL',
        ]);
        AiGlobalSetting::factory()->forModule('recipes')->create([
            'extra_prompt' => 'INSTALL_RECIPES',
        ]);
        AiGlobalSetting::factory()->forTenant($household->id)->create([
            'module' => null,
            'extra_prompt' => 'TENANT_GLOBAL',
        ]);
        AiGlobalSetting::factory()->forTenant($household->id)->create([
            'module' => 'recipes',
            'extra_prompt' => 'TENANT_RECIPES',
        ]);

        $this->assertSame('INSTALL_GLOBAL', AiGlobalSetting::global()->value('extra_prompt'));
        $this->assertSame('INSTALL_RECIPES', AiGlobalSetting::forModule('recipes')->value('extra_prompt'));
        $this->assertSame(
            'TENANT_GLOBAL',
            AiGlobalSetting::forTenantGlobal($household->id)->value('extra_prompt'),
        );
        $this->assertSame(
            'TENANT_RECIPES',
            AiGlobalSetting::forTenantModule($household->id, 'recipes')->value('extra_prompt'),
        );
    }

    public function test_installation_and_tenant_module_rows_can_coexist_but_tenant_rows_are_unique_per_module(): void
    {
        $household = Household::factory()->create();

        AiGlobalSetting::factory()->forModule('recipes')->create([
            'extra_prompt' => 'INSTALL_RECIPES',
        ]);
        AiGlobalSetting::factory()->forTenant($household->id)->create([
            'module' => 'recipes',
            'extra_prompt' => 'TENANT_RECIPES',
        ]);

        $this->assertSame(2, AiGlobalSetting::query()->where('module', 'recipes')->count());

        $this->expectException(QueryException::class);

        AiGlobalSetting::factory()->forTenant($household->id)->create([
            'module' => 'recipes',
            'extra_prompt' => 'DUPLICATE_TENANT_RECIPES',
        ]);
    }
}
