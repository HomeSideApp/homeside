<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EconomyCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_economy_category_catalogue_is_exposed_with_form_fields(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');

        $later = Category::factory()->create(['name' => 'Ocio', 'slug' => 'ocio', 'color' => '#112233', 'sort_order' => 2]);
        $first = Category::factory()->create(['name' => 'Comida', 'slug' => 'comida', 'color' => '#445566', 'sort_order' => 1]);

        Sanctum::actingAs($user);

        $response = $this->getJson(route('api.v1.economy.categories.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.name', 'Comida')
            ->assertJsonPath('data.0.slug', 'comida')
            ->assertJsonPath('data.0.color', '#445566')
            ->assertJsonPath('data.1.id', $later->id)
            ->assertJsonPath('data.1.name', 'Ocio');

        $this->assertSame(
            ['id', 'name', 'slug', 'color'],
            array_keys($response->json('data.0')),
        );
    }

    public function test_economy_categories_require_authentication(): void
    {
        $this->getJson(route('api.v1.economy.categories.index'))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }
}
