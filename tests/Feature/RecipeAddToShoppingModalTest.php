<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeAddToShoppingModalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

    private Product $productA;

    private Product $productB;

    private Product $productC;

    private Product $productD;

    private Recipe $recipe;

    private Recipe $subrecipe;

    private ShoppingList $householdList;

    private ShoppingList $personalList;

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

        $this->productA = $this->product('Espaguetis', 'espaguetis');
        $this->productB = $this->product('Albahaca fresca', 'albahaca-fresca');
        $this->productC = $this->product('Aceite de oliva', 'aceite-de-oliva');
        $this->productD = $this->product('Tomates cherry', 'tomates-cherry');

        $this->subrecipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Tomate confitado',
            'servings' => 4,
        ]);
        $this->subrecipe->ingredients()->create([
            'name' => 'Tomates cherry',
            'product_id' => $this->productD->id,
            'quantity' => 250,
            'unit' => 'g',
            'order' => 1,
        ]);

        $this->recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Pasta al pesto',
            'servings' => 2,
        ]);
        $this->recipe->ingredients()->create([
            'name' => 'Espaguetis',
            'product_id' => $this->productA->id,
            'quantity' => 400,
            'unit' => 'g',
            'order' => 1,
        ]);
        $this->recipe->ingredients()->create([
            'name' => 'Albahaca fresca',
            'product_id' => $this->productB->id,
            'quantity' => 50,
            'unit' => 'g',
            'order' => 2,
        ]);
        $this->recipe->ingredients()->create([
            'name' => 'Aceite de oliva',
            'product_id' => $this->productC->id,
            'quantity' => 80,
            'unit' => 'ml',
            'order' => 3,
        ]);
        $this->recipe->ingredients()->create([
            'name' => 'Piñones',
            'product_id' => null,
            'quantity' => 30,
            'unit' => 'g',
            'order' => 4,
        ]);
        $step = $this->recipe->steps()->create([
            'description' => 'Servir con @./Tomate confitado{4%servings}.',
            'order' => 1,
        ]);
        $step->recipeReferences()->create([
            'recipe_id' => $this->recipe->id,
            'referenced_recipe_id' => $this->subrecipe->id,
            'path' => './Tomate confitado',
            'quantity' => 4,
            'unit' => 'servings',
            'order' => 0,
        ]);

        $this->householdList = ShoppingList::factory()->for($this->user, 'creator')->create([
            'name' => 'Compra semanal',
            'household_id' => $this->household->id,
        ]);
        ListItem::factory()->create([
            'list_id' => $this->householdList->id,
            'product_id' => $this->productA->id,
            'quantity' => 2,
            'unit' => 'paquetes',
            'is_checked' => false,
        ]);
        ListItem::factory()->create([
            'list_id' => $this->householdList->id,
            'product_id' => $this->productB->id,
            'quantity' => 50,
            'unit' => 'g',
            'is_checked' => false,
        ]);

        $this->personalList = ShoppingList::factory()->for($this->user, 'creator')->create([
            'name' => 'Lista personal',
            'household_id' => null,
        ]);
    }

    public function test_preview_returns_destination_lists_and_resolution_rows_scaled_by_target_servings(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('recipes.add-to-shopping.preview', $this->recipe), [
            'list_id' => $this->householdList->id,
            'target_servings' => 4,
        ]);

        $response->assertOk()
            ->assertJsonPath('target_servings', 4)
            ->assertJsonPath('selected_list_id', $this->householdList->id)
            ->assertJsonPath('lists.0.id', $this->householdList->id)
            ->assertJsonPath('lists.0.name', 'Compra semanal')
            ->assertJsonPath('lists.0.scope', 'household')
            ->assertJsonPath('lists.0.scope_label', 'Hogar: Casa')
            ->assertJsonPath('lists.0.items_count', 2)
            ->assertJsonPath('lists.1.id', $this->personalList->id)
            ->assertJsonPath('lists.1.scope', 'personal')
            ->assertJsonPath('lists.1.scope_label', 'Personal')
            ->assertJsonPath('lists.1.items_count', 0)
            ->assertJsonPath('items.0.name', 'Espaguetis')
            ->assertJsonPath('items.0.status', 'unit_mismatch')
            ->assertJsonPath('items.0.product_id', $this->productA->id)
            ->assertJsonPath('items.0.recipe_quantity', 800)
            ->assertJsonPath('items.0.recipe_unit', 'g')
            ->assertJsonPath('items.0.existing_quantity', 2)
            ->assertJsonPath('items.0.existing_unit', 'paquetes')
            ->assertJsonPath('items.0.default_final_quantity', 2)
            ->assertJsonPath('items.0.default_final_unit', 'paquetes')
            ->assertJsonPath('items.1.name', 'Albahaca fresca')
            ->assertJsonPath('items.1.status', 'in_list')
            ->assertJsonPath('items.1.recipe_quantity', 100)
            ->assertJsonPath('items.1.existing_quantity', 50)
            ->assertJsonPath('items.1.existing_unit', 'g')
            ->assertJsonPath('items.1.default_final_quantity', 150)
            ->assertJsonPath('items.1.default_final_unit', 'g')
            ->assertJsonPath('items.2.name', 'Aceite de oliva')
            ->assertJsonPath('items.2.status', 'not_in_list')
            ->assertJsonPath('items.2.recipe_quantity', 160)
            ->assertJsonPath('items.2.recipe_unit', 'ml')
            ->assertJsonPath('items.2.existing_quantity', null)
            ->assertJsonPath('items.2.default_final_quantity', 160)
            ->assertJsonPath('items.2.default_final_unit', 'ml')
            ->assertJsonPath('items.3.name', 'Piñones')
            ->assertJsonPath('items.3.status', 'new_product')
            ->assertJsonPath('items.3.product_id', null)
            ->assertJsonPath('items.3.custom_name', 'Piñones')
            ->assertJsonPath('items.3.recipe_quantity', 60)
            ->assertJsonPath('items.4.name', 'Tomates cherry')
            ->assertJsonPath('items.4.status', 'not_in_list')
            ->assertJsonPath('items.4.recipe_quantity', 500)
            ->assertJsonPath('items.4.source_recipe_id', $this->subrecipe->id)
            ->assertJsonPath('items.4.source_recipe_name', 'Tomate confitado')
            ->assertJsonPath('items.4.source_scale', '8 servings')
            ->assertJsonPath('summary.in_list', 1)
            ->assertJsonPath('summary.unit_mismatch', 1)
            ->assertJsonPath('summary.not_in_list', 2)
            ->assertJsonPath('summary.new_product', 1)
            ->assertJsonPath('summary.subrecipe', 1);
    }

    public function test_household_scope_preview_endpoint_uses_route_household_lists(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('households.recipes.add-to-shopping.preview', [$this->household, $this->recipe]), [
                'list_id' => $this->householdList->id,
            ])
            ->assertOk()
            ->assertJsonPath('lists.0.id', $this->householdList->id)
            ->assertJsonPath('lists.0.scope_label', 'Hogar: Casa')
            ->assertJsonPath('items.0.status', 'unit_mismatch');
    }

    public function test_confirm_creates_personal_product_updates_pending_item_creates_new_items_and_skips_unselected_rows(): void
    {
        $response = $this->actingAs($this->user)->post(route('recipes.add-to-shopping.confirm', $this->recipe), [
            'list_id' => $this->householdList->id,
            'target_servings' => 4,
            'rows' => [
                [
                    'product_id' => null,
                    'custom_name' => 'Piñones',
                    'name' => 'Piñones',
                    'final_quantity' => 60,
                    'unit' => 'g',
                    'include' => true,
                    'recipe_quantity' => 60,
                    'recipe_unit' => 'g',
                ],
                [
                    'product_id' => $this->productB->id,
                    'name' => 'Albahaca fresca',
                    'final_quantity' => 250,
                    'unit' => 'g',
                    'include' => true,
                    'recipe_quantity' => 100,
                    'recipe_unit' => 'g',
                ],
                [
                    'product_id' => $this->productC->id,
                    'name' => 'Aceite de oliva',
                    'final_quantity' => 160,
                    'unit' => 'ml',
                    'include' => true,
                    'recipe_quantity' => 160,
                    'recipe_unit' => 'ml',
                ],
                [
                    'product_id' => $this->productD->id,
                    'name' => 'Tomates cherry',
                    'final_quantity' => 500,
                    'unit' => 'g',
                    'include' => true,
                    'recipe_quantity' => 500,
                    'recipe_unit' => 'g',
                    'source_recipe_id' => $this->subrecipe->id,
                ],
                [
                    'product_id' => $this->productA->id,
                    'name' => 'Espaguetis',
                    'final_quantity' => 2,
                    'unit' => 'paquetes',
                    'include' => false,
                    'recipe_quantity' => 800,
                    'recipe_unit' => 'g',
                ],
            ],
        ]);

        $response->assertRedirect();

        $personalProduct = Product::query()
            ->where('name', 'Piñones')
            ->where('is_personal', true)
            ->where('created_by', $this->user->id)
            ->firstOrFail();

        $pineItem = ListItem::query()
            ->where('list_id', $this->householdList->id)
            ->where('product_id', $personalProduct->id)
            ->firstOrFail();
        $this->assertSame(60.0, $pineItem->quantity);
        $this->assertSame('g', $pineItem->unit);
        $this->assertSame('recipe', $pineItem->source_type);
        $this->assertSame($this->recipe->id, $pineItem->source_id);

        $basilItems = ListItem::query()
            ->where('list_id', $this->householdList->id)
            ->where('product_id', $this->productB->id)
            ->where('is_checked', false)
            ->get();
        $this->assertCount(1, $basilItems);
        $this->assertSame(250.0, $basilItems->firstOrFail()->quantity);
        $this->assertSame('g', $basilItems->firstOrFail()->unit);

        $oilItem = ListItem::query()
            ->where('list_id', $this->householdList->id)
            ->where('product_id', $this->productC->id)
            ->firstOrFail();
        $this->assertSame(160.0, $oilItem->quantity);
        $this->assertSame('ml', $oilItem->unit);

        $tomatoItem = ListItem::query()
            ->where('list_id', $this->householdList->id)
            ->where('product_id', $this->productD->id)
            ->firstOrFail();
        $this->assertSame(500.0, $tomatoItem->quantity);
        $this->assertSame($this->subrecipe->id, $tomatoItem->source_id);

        $spaghettiItems = ListItem::query()
            ->where('list_id', $this->householdList->id)
            ->where('product_id', $this->productA->id)
            ->get();
        $this->assertCount(1, $spaghettiItems);
        $this->assertSame(2.0, $spaghettiItems->firstOrFail()->quantity);
        $this->assertSame('paquetes', $spaghettiItems->firstOrFail()->unit);
    }

    public function test_confirm_on_personal_scope_writes_to_personal_list(): void
    {
        $this->actingAs($this->user)->post(route('recipes.add-to-shopping.confirm', $this->recipe), [
            'list_id' => $this->personalList->id,
            'rows' => [
                [
                    'product_id' => $this->productC->id,
                    'name' => 'Aceite de oliva',
                    'final_quantity' => 80,
                    'unit' => 'ml',
                    'include' => true,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('list_items', [
            'list_id' => $this->personalList->id,
            'product_id' => $this->productC->id,
            'quantity' => 80,
            'unit' => 'ml',
        ]);
    }

    private function product(string $name, string $slug): Product
    {
        return Product::factory()->create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'is_personal' => false,
            'created_by' => $this->user->id,
        ]);
    }
}
