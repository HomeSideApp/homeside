<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRecipe;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecipeListRedesignTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->household = Household::factory()->create([
            'name' => 'Casa',
            'created_by' => $this->user->id,
        ]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $this->household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);
    }

    public function test_personal_list_payload_has_card_fields_and_products_count_including_subrecipe_lines(): void
    {
        $sauce = $this->ownedRecipe(['name' => 'Salsa verde', 'servings' => 4]);
        $sauce->ingredients()->create(['name' => 'Perejil', 'quantity' => 20, 'unit' => 'g', 'order' => 1]);
        $sauce->ingredients()->create(['name' => 'Ajo', 'quantity' => 1, 'unit' => 'ud', 'order' => 2]);

        $recipe = $this->ownedRecipe([
            'name' => 'Pasta al pesto',
            'description' => 'Receta ligera de diario',
            'difficulty' => 'easy',
            'total_time_seconds' => 1500,
            'cover_image_path' => 'recipes/cover.jpg',
            'servings' => 2,
        ]);
        $recipe->ingredients()->create(['name' => 'Espaguetis', 'quantity' => 400, 'unit' => 'g', 'order' => 1]);
        $step = $recipe->steps()->create(['description' => 'Servir con @./Salsa verde{4%servings}.', 'order' => 1]);
        $step->recipeReferences()->create([
            'recipe_id' => $recipe->id,
            'referenced_recipe_id' => $sauce->id,
            'path' => './Salsa verde',
            'quantity' => 4,
            'unit' => 'servings',
            'order' => 0,
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Index')
                ->where('caption', '2 recetas · Cooklang')
                ->where('recipes.data.0.id', $recipe->id)
                ->where('recipes.data.0.name', 'Pasta al pesto')
                ->where('recipes.data.0.description', 'Receta ligera de diario')
                ->where('recipes.data.0.cover_image_url', route('images.show', ['type' => 'recipe', 'uuid' => $recipe->id]))
                ->where('recipes.data.0.difficulty', 'easy')
                ->where('recipes.data.0.total_time_seconds', 1500)
                ->where('recipes.data.0.products_count', 3));
    }

    public function test_personal_list_filters_by_difficulty_and_searches_ingredient_product_and_cookware_names(): void
    {
        $product = Product::factory()->create([
            'name' => 'Tomate cherry',
            'slug' => 'tomate-cherry',
            'created_by' => $this->user->id,
        ]);

        $easy = $this->ownedRecipe(['name' => 'Ensalada', 'difficulty' => 'easy', 'description' => 'Fresca']);
        $easy->ingredients()->create(['name' => 'Hojas verdes', 'product_id' => $product->id, 'quantity' => 100, 'unit' => 'g', 'order' => 1]);

        $medium = $this->ownedRecipe(['name' => 'Guiso', 'difficulty' => 'medium']);
        $medium->ingredients()->create(['name' => 'Azafrán', 'quantity' => 1, 'unit' => 'ud', 'order' => 1]);
        $medium->cookware()->create(['name' => 'Mortero', 'type' => 'tool', 'order' => 1]);

        $hard = $this->ownedRecipe(['name' => 'Hojaldre', 'difficulty' => 'hard']);

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['difficulty' => 'hard']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipes.total', 1)
                ->where('recipes.data.0.id', $hard->id));

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['search' => 'Azafrán']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipes.total', 1)
                ->where('recipes.data.0.id', $medium->id));

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['search' => 'Tomate cherry']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipes.total', 1)
                ->where('recipes.data.0.id', $easy->id));

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['search' => 'Mortero']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipes.total', 1)
                ->where('recipes.data.0.id', $medium->id));

        $this->actingAs($this->user)
            ->get(route('recipes.index', ['search' => 'cookware-missing']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('recipes.total', 0));
    }

    public function test_household_list_payload_has_card_fields_caption_and_supports_difficulty_and_broad_search(): void
    {
        $product = Product::factory()->create([
            'name' => 'Queso parmesano',
            'slug' => 'queso-parmesano',
            'created_by' => $this->user->id,
        ]);

        $easy = $this->sharedRecipe([
            'name' => 'Ensalada César',
            'description' => 'Con aderezo',
            'difficulty' => 'easy',
            'total_time_seconds' => 600,
            'cover_image_path' => 'recipes/cesar.jpg',
        ]);
        $easy->ingredients()->create(['name' => 'Lechuga', 'product_id' => $product->id, 'quantity' => 1, 'unit' => 'ud', 'order' => 1]);

        $hard = $this->sharedRecipe(['name' => 'Lasaña', 'difficulty' => 'hard']);
        $hard->ingredients()->create(['name' => 'Bechamel', 'quantity' => 500, 'unit' => 'ml', 'order' => 1]);
        $hard->cookware()->create(['name' => 'Olla grande', 'type' => 'tool', 'order' => 1]);

        $this->actingAs($this->user)
            ->get(route('households.recipes.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/HouseholdIndex')
                ->where('caption', '2 recetas en Casa · Cooklang')
                ->where('householdRecipes.total', 2)
                ->where('householdRecipes.data.0.recipe.products_count', 1));

        $this->actingAs($this->user)
            ->get(route('households.recipes.index', ['household' => $this->household->id, 'difficulty' => 'easy']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('householdRecipes.total', 1)
                ->where('householdRecipes.data.0.recipe.id', $easy->id)
                ->where('householdRecipes.data.0.recipe.difficulty', 'easy')
                ->where('householdRecipes.data.0.recipe.total_time_seconds', 600)
                ->where('householdRecipes.data.0.recipe.cover_image_url', route('images.show', ['type' => 'recipe', 'uuid' => $easy->id])));

        $this->actingAs($this->user)
            ->get(route('households.recipes.index', ['household' => $this->household->id, 'search' => 'Bechamel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('householdRecipes.total', 1)
                ->where('householdRecipes.data.0.recipe.id', $hard->id));

        $this->actingAs($this->user)
            ->get(route('households.recipes.index', ['household' => $this->household->id, 'search' => 'parmesano']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('householdRecipes.total', 1)
                ->where('householdRecipes.data.0.recipe.id', $easy->id));

        $this->actingAs($this->user)
            ->get(route('households.recipes.index', ['household' => $this->household->id, 'search' => 'Olla grande']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('householdRecipes.total', 1)
                ->where('householdRecipes.data.0.recipe.id', $hard->id));
    }

    public function test_api_list_accepts_difficulty_and_exposes_products_count(): void
    {
        $group = PermissionGroup::create(['key' => 'recipes']);
        $permission = Permission::create(['route_name' => 'recipes.index', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.recipes.index', 'permission_group_id' => $group->id]);
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $role->givePermissionTo([$permission]);
        $this->user->assignRole($role);
        Sanctum::actingAs($this->user);

        $recipe = $this->ownedRecipe(['name' => 'Sopa', 'difficulty' => 'medium']);
        $recipe->ingredients()->create(['name' => 'Caldo', 'quantity' => 500, 'unit' => 'ml', 'order' => 1]);

        $this->getJson(route('api.v1.recipes.index', ['difficulty' => 'medium']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recipe->id)
            ->assertJsonPath('data.0.products_count', 1);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ownedRecipe(array $attributes): Recipe
    {
        return Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sharedRecipe(array $attributes): Recipe
    {
        $recipe = $this->ownedRecipe($attributes);
        HouseholdRecipe::create([
            'household_id' => $this->household->id,
            'recipe_id' => $recipe->id,
            'shared_by' => $this->user->id,
        ]);

        return $recipe;
    }
}
