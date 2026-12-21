<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRecipe;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeViewerRedesignTest extends TestCase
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

    public function test_viewer_payload_has_meta_sections_products_panel_and_linked_chips(): void
    {
        $subrecipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Tomate confitado',
            'servings' => 4,
        ]);
        $subrecipe->ingredients()->create(['name' => 'Tomates cherry', 'quantity' => 250, 'unit' => 'g', 'order' => 1]);
        $subrecipe->ingredients()->create(['name' => 'Orégano seco', 'quantity' => 5, 'unit' => 'g', 'order' => 2]);

        $product = Product::factory()->create([
            'name' => 'Espaguetis',
            'slug' => 'espaguetis',
            'created_by' => $this->user->id,
        ]);

        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Pasta al pesto de albahaca',
            'description' => 'Receta ligera de diario con salsa majada en mortero y pasta al dente.',
            'servings' => 2,
            'difficulty' => 'easy',
            'total_time_seconds' => 1500,
            'cover_image_path' => 'recipes/cover.jpg',
        ]);
        HouseholdRecipe::create([
            'household_id' => $this->household->id,
            'recipe_id' => $recipe->id,
            'shared_by' => $this->user->id,
        ]);

        $section = $recipe->sections()->create(['name' => 'Cocción', 'order' => 1]);
        $recipe->ingredients()->create([
            'name' => 'Espaguetis',
            'product_id' => $product->id,
            'quantity' => 400,
            'unit' => 'g',
            'order' => 1,
        ]);
        $recipe->cookware()->create(['name' => 'Olla grande', 'type' => 'tool', 'order' => 1]);

        $step = $recipe->steps()->create([
            'section_id' => $section->id,
            'description' => 'Cocer @espaguetis{400%g} y añadir @./Tomate confitado{2%servings} durante ~cocer{9 minutes}.',
            'image_path' => 'recipes/step.jpg',
            'order' => 1,
        ]);
        $step->timers()->create(['name' => 'cocer', 'duration_seconds' => 540, 'order' => 1]);
        $step->recipeReferences()->create([
            'recipe_id' => $recipe->id,
            'referenced_recipe_id' => $subrecipe->id,
            'path' => './Tomate confitado',
            'quantity' => 2,
            'unit' => 'servings',
            'order' => 0,
        ]);

        $stepImage = $step->images()->firstOrFail();
        $stepImageUrl = route('images.show', [
            'type' => 'recipe_step_image',
            'uuid' => $stepImage->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Show')
                ->where('meta.household_name', 'Casa')
                ->where('meta.scope_label', 'Casa')
                ->where('meta.difficulty', 'easy')
                ->where('meta.total_time_seconds', 1500)
                ->where('meta.servings', 2)
                ->where('recipe.description', 'Receta ligera de diario con salsa majada en mortero y pasta al dente.')
                ->where('recipe.cover_image_url', route('images.show', ['type' => 'recipe', 'uuid' => $recipe->id]))
                ->where('recipe.sections.0.name', 'Cocción')
                ->where('recipe.sections.0.steps.0.description', $step->description)
                ->where('recipe.sections.0.steps.0.image_url', $stepImageUrl)
                ->where('recipe.sections.0.steps.0.images.0.id', $stepImage->id)
                ->where('recipe.sections.0.steps.0.images.0.image_url', $stepImageUrl)
                ->where('recipe.sections.0.steps.0.timers.0.duration_seconds', 540)
                ->where('recipe.steps.0.image_url', $stepImageUrl)
                ->where('recipe.steps.0.images.0.id', $stepImage->id)
                ->where('recipe.cookware.0.name', 'Olla grande')
                ->where('products_count', 3)
                ->where('products_panel.count', 3)
                ->where('products_panel.includes_subrecipe', true)
                ->where('products_panel.items.0.name', 'Espaguetis')
                ->where('products_panel.items.0.quantity', 400)
                ->where('products_panel.groups.0.name', 'Tomate confitado')
                ->where('products_panel.groups.0.quantity', 2)
                ->where('products_panel.groups.0.unit', 'servings')
                ->where('products_panel.groups.0.label', 'De: Tomate confitado 2 servings')
                ->where('products_panel.groups.0.items.0.name', 'Tomates cherry')
                ->where('products_panel.groups.0.items.0.quantity', 125)
                ->where('products_panel.groups.0.items.1.name', 'Orégano seco')
                ->where('products_panel.groups.0.items.1.quantity', 2.5)
                ->where('recipe.steps.0.recipe_references.0.referenced_recipe_id', $subrecipe->id)
                ->where('recipe.steps.0.recipe_references.0.name', 'Tomate confitado')
                ->where('recipe.steps.0.recipe_references.0.referenced_recipe.id', $subrecipe->id)
                ->where('recipe.steps.0.recipe_references.0.referenced_recipe.name', 'Tomate confitado')
                ->where('recipe.steps.0.recipe_references.0.scaled_quantity', 2)
                ->where('recipe.steps.0.recipe_references.0.scaled_unit', 'servings')
                ->where('recipe.steps.0.recipe_references.0.scale_factor', 0.5)
                ->where('can.update', true)
                ->where('can.delete', true)
                ->has('shoppingLists'));
    }

    public function test_viewer_marks_a_personal_recipe_as_personal_scope(): void
    {
        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Receta personal',
            'difficulty' => 'medium',
            'servings' => 4,
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.scope_label', 'Personal')
                ->where('meta.household_name', null)
                ->where('products_panel.includes_subrecipe', false)
                ->where('products_panel.count', 0));
    }

    public function test_cook_payload_includes_linked_recipe_steps_and_main_recipe_identity(): void
    {
        $subrecipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Salsa pesto',
            'servings' => 4,
        ]);
        $subSection = $subrecipe->sections()->create(['name' => 'Mortero', 'order' => 1]);
        $subStep = $subrecipe->steps()->create([
            'section_id' => $subSection->id,
            'description' => 'Majear albahaca en el mortero.',
            'image_path' => 'recipes/sub-step.jpg',
            'order' => 1,
        ]);
        $subStep->timers()->create(['name' => 'majado', 'duration_seconds' => 300, 'order' => 1]);

        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Pasta al pesto',
            'servings' => 2,
        ]);
        $step = $recipe->steps()->create([
            'description' => 'Mezclar con @./Salsa pesto{4%servings}.',
            'order' => 1,
        ]);
        $step->recipeReferences()->create([
            'recipe_id' => $recipe->id,
            'referenced_recipe_id' => $subrecipe->id,
            'path' => './Salsa pesto',
            'quantity' => 4,
            'unit' => 'servings',
            'order' => 0,
        ]);

        $this->actingAs($this->user)
            ->get(route('recipes.cook', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Cook')
                ->where('main_recipe.id', $recipe->id)
                ->where('main_recipe.name', 'Pasta al pesto')
                ->where('recipe.id', $recipe->id)
                ->where('recipe.steps.0.description', 'Mezclar con @./Salsa pesto{4%servings}.')
                ->has('linked_recipes', 1)
                ->where('linked_recipes.0.id', $subrecipe->id)
                ->where('linked_recipes.0.name', 'Salsa pesto')
                ->where('linked_recipes.0.sections.0.name', 'Mortero')
                ->where('linked_recipes.0.steps.0.description', 'Majear albahaca en el mortero.')
                ->where('linked_recipes.0.steps.0.image_url', route('images.show', [
                    'type' => 'recipe_step_image',
                    'uuid' => $subStep->images()->firstOrFail()->id,
                ]))
                ->where('linked_recipes.0.steps.0.timers.0.name', 'majado')
                ->where('linked_recipes.0.steps.0.timers.0.duration_seconds', 300));
    }
}
