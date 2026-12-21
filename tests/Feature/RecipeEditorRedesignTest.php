<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRecipe;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\RecipeCollectionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeEditorRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_persists_sections_ingredients_cookware_steps_timers_general_data_collection_and_tags(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $collection = app(RecipeCollectionManager::class)->findOrCreate($user, 'Salsas');
        $sauce = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'collection_id' => $collection->id,
            'name' => 'Salsa verde',
            'servings' => 4,
        ]);

        $product = Product::factory()->create([
            'name' => 'Aceite de oliva',
            'slug' => 'aceite-de-oliva',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->post(route('recipes.store'), [
            'name' => 'Pasta al pesto',
            'description' => 'Receta completa',
            'servings' => 4,
            'yield_text' => '4 raciones',
            'prep_time_seconds' => 600,
            'cook_time_seconds' => 1200,
            'total_time_seconds' => 1800,
            'difficulty' => 'medium',
            'cuisine' => 'Italiana',
            'cooking_method' => 'Hervido',
            'recipe_category' => 'Pasta',
            'notes' => 'Notas del chef',
            'collection_path' => 'Salsas',
            'suitable_for_diet' => ['vegetarian'],
            'tags' => ['pasta', 'pesto'],
            'sections' => [
                ['client_id' => 'sec-1', 'name' => 'Salsa', 'order' => 1],
            ],
            'ingredients' => [
                [
                    'client_id' => 'ing-1',
                    'name' => 'Albahaca',
                    'product_id' => $product->id,
                    'quantity' => 50,
                    'unit' => 'g',
                    'preparation' => 'picada',
                    'notes' => 'fresca',
                    'optional' => true,
                    'section_id' => 'sec-1',
                    'order' => 1,
                ],
            ],
            'cookware' => [
                [
                    'client_id' => 'cw-1',
                    'name' => 'Mortero',
                    'type' => 'tool',
                    'quantity' => 1,
                    'unit' => 'ud',
                    'section_id' => 'sec-1',
                    'order' => 1,
                ],
            ],
            'steps' => [
                [
                    'client_id' => 'step-1',
                    'description' => 'Añadir @./Salsas/Salsa verde{2%servings} y ~cocer{9 minutes}.',
                    'section_id' => 'sec-1',
                    'image_path' => 'recipes/step.jpg',
                    'order' => 1,
                    'timers' => [
                        ['client_id' => 'timer-1', 'name' => 'cocer', 'duration_seconds' => 540, 'order' => 1],
                    ],
                ],
            ],
        ])->assertRedirect();

        $recipe = Recipe::query()->where('name', 'Pasta al pesto')->firstOrFail();
        $this->assertSame('Receta completa', $recipe->description);
        $this->assertSame(4, $recipe->servings);
        $this->assertSame('4 raciones', $recipe->yield_text);
        $this->assertSame(600, $recipe->prep_time_seconds);
        $this->assertSame(1200, $recipe->cook_time_seconds);
        $this->assertSame(1800, $recipe->total_time_seconds);
        $this->assertSame('medium', $recipe->difficulty);
        $this->assertSame('Italiana', $recipe->cuisine);
        $this->assertSame('Hervido', $recipe->cooking_method);
        $this->assertSame('Pasta', $recipe->recipe_category);
        $this->assertSame('Notas del chef', $recipe->notes);
        $this->assertSame($collection->id, $recipe->collection_id);
        $this->assertSame(['pasta', 'pesto'], $recipe->tags()->orderBy('name')->pluck('name')->all());

        $section = $recipe->sections()->firstOrFail();
        $this->assertSame('Salsa', $section->name);

        $ingredient = $recipe->ingredients()->firstOrFail();
        $this->assertSame('Albahaca', $ingredient->name);
        $this->assertSame($product->id, $ingredient->product_id);
        $this->assertSame('picada', $ingredient->preparation);
        $this->assertSame('fresca', $ingredient->notes);
        $this->assertTrue($ingredient->optional);
        $this->assertSame($section->id, $ingredient->section_id);

        $cookware = $recipe->cookware()->firstOrFail();
        $this->assertSame('Mortero', $cookware->name);
        $this->assertSame($section->id, $cookware->section_id);

        $step = $recipe->steps()->firstOrFail();
        $this->assertSame($section->id, $step->section_id);
        $this->assertSame('recipes/step.jpg', $step->image_path);
        $timer = $step->timers()->firstOrFail();
        $this->assertSame('cocer', $timer->name);
        $this->assertSame(540, $timer->duration_seconds);

        $reference = $step->recipeReferences()->firstOrFail();
        $this->assertSame($sauce->id, $reference->referenced_recipe_id);
        $this->assertSame(2.0, $reference->quantity);
        $this->assertSame('servings', $reference->unit);
    }

    public function test_update_replaces_nested_structure_and_persists_step_references(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $pesto = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Pesto',
        ]);

        $recipe = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Receta inicial',
            'servings' => 2,
        ]);
        $oldSection = $recipe->sections()->create(['name' => 'Vieja', 'order' => 1]);
        $recipe->ingredients()->create(['name' => 'Viejo', 'quantity' => 1, 'unit' => 'ud', 'section_id' => $oldSection->id, 'order' => 1]);
        $oldStep = $recipe->steps()->create(['description' => 'Paso viejo', 'section_id' => $oldSection->id, 'order' => 1]);
        $oldStep->timers()->create(['name' => 'viejo', 'duration_seconds' => 10, 'order' => 1]);
        $recipe->cookware()->create(['name' => 'Sartén vieja', 'type' => 'tool', 'order' => 1]);
        $recipe->tags()->create(['name' => 'viejo']);

        $this->actingAs($user)->put(route('recipes.update', $recipe), [
            'name' => 'Receta actualizada',
            'description' => 'Nueva descripción',
            'servings' => 6,
            'prep_time_seconds' => 300,
            'cook_time_seconds' => 600,
            'total_time_seconds' => 900,
            'difficulty' => 'hard',
            'cuisine' => 'Mediterránea',
            'cooking_method' => 'Horno',
            'recipe_category' => 'Principal',
            'notes' => 'Nuevas notas',
            'tags' => ['nuevo'],
            'sections' => [
                ['client_id' => 'sec-new', 'name' => 'Nueva', 'order' => 1],
            ],
            'ingredients' => [
                [
                    'client_id' => 'ing-new',
                    'name' => 'Nuevo ingrediente',
                    'quantity' => 2,
                    'unit' => 'kg',
                    'preparation' => 'cortado',
                    'notes' => 'nota',
                    'optional' => false,
                    'section_id' => 'sec-new',
                    'order' => 1,
                ],
            ],
            'cookware' => [
                ['client_id' => 'cw-new', 'name' => 'Horno', 'type' => 'oven', 'section_id' => 'sec-new', 'order' => 1],
            ],
            'steps' => [
                [
                    'client_id' => 'step-new',
                    'description' => 'Usar @./Ruta inexistente{} con referencia explícita.',
                    'section_id' => 'sec-new',
                    'image_path' => 'recipes/new-step.jpg',
                    'order' => 1,
                    'reference_recipe_ids' => [$pesto->id],
                    'timers' => [
                        ['client_id' => 'timer-new', 'name' => 'hornear', 'duration_seconds' => 1800, 'order' => 1],
                    ],
                ],
            ],
        ])->assertRedirect();

        $recipe->refresh();
        $this->assertSame('Receta actualizada', $recipe->name);
        $this->assertSame(6, $recipe->servings);
        $this->assertSame('hard', $recipe->difficulty);
        $this->assertSame('Mediterránea', $recipe->cuisine);
        $this->assertSame('Horno', $recipe->cooking_method);
        $this->assertSame('Principal', $recipe->recipe_category);
        $this->assertSame('Nuevas notas', $recipe->notes);
        $this->assertSame(['nuevo'], $recipe->tags()->pluck('name')->all());

        $section = $recipe->sections()->firstOrFail();
        $this->assertSame('Nueva', $section->name);
        $this->assertSame(1, $recipe->sections()->count());

        $ingredient = $recipe->ingredients()->firstOrFail();
        $this->assertSame('Nuevo ingrediente', $ingredient->name);
        $this->assertSame('cortado', $ingredient->preparation);
        $this->assertSame($section->id, $ingredient->section_id);
        $this->assertSame(1, $recipe->ingredients()->count());

        $step = $recipe->steps()->firstOrFail();
        $this->assertSame($section->id, $step->section_id);
        $this->assertSame('recipes/new-step.jpg', $step->image_path);
        $this->assertSame('hornear', $step->timers()->firstOrFail()->name);
        $this->assertSame($pesto->id, $step->recipeReferences()->firstOrFail()->referenced_recipe_id);
        $this->assertSame('Horno', $recipe->cookware()->firstOrFail()->name);
    }

    public function test_web_step_photo_can_be_uploaded_served_and_deleted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Receta con foto',
        ]);
        $step = $recipe->steps()->create(['description' => 'Paso', 'order' => 1]);

        $this->actingAs($user)
            ->post(route('recipes.steps.image.store', [$recipe, $step]), [
                'image' => UploadedFile::fake()->image('step.jpg', 100, 100),
            ])
            ->assertRedirect();

        $step->refresh();
        $storedPath = $step->image_path;
        $this->assertNotNull($storedPath);
        Storage::disk('local')->assertExists($storedPath);

        $this->actingAs($user)
            ->get(route('images.show', [
                'type' => 'recipe_step',
                'uuid' => $recipe->id,
                'step' => $step->id,
            ]))
            ->assertOk();

        $this->actingAs($user)
            ->delete(route('recipes.steps.image.destroy', [$recipe, $step]))
            ->assertRedirect();

        $step->refresh();
        $this->assertNull($step->image_path);
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_editor_receives_subrecipe_catalog_with_path_servings_yields_and_shared_household_recipes(): void
    {
        $user = User::factory()->create();
        $household = Household::factory()->create([
            'name' => 'Casa',
            'created_by' => $user->id,
        ]);
        HouseholdMember::create([
            'user_id' => $user->id,
            'household_id' => $household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $user->update(['active_household_id' => $household->id]);

        $collection = app(RecipeCollectionManager::class)->findOrCreate($user, 'Salsas');
        $owned = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Holandesa',
            'collection_id' => $collection->id,
            'servings' => 4,
            'yield_text' => '500 ml, 350 g',
        ]);

        $otherUser = User::factory()->create();
        $shared = Recipe::factory()->for($otherUser, 'creator')->create([
            'owner_id' => $otherUser->id,
            'name' => 'Caldo',
            'servings' => 6,
            'yield_text' => '1.5 l',
        ]);
        HouseholdRecipe::create([
            'household_id' => $household->id,
            'recipe_id' => $shared->id,
            'shared_by' => $otherUser->id,
        ]);

        $this->actingAs($user)
            ->get(route('recipes.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Create')
                ->where('subrecipeCatalog', function ($catalog) use ($owned, $shared): bool {
                    $byId = collect($catalog)->keyBy('id');
                    $ownedYields = array_map(
                        fn (array $yield): array => ['amount' => (float) $yield['amount'], 'unit' => $yield['unit']],
                        $byId[$owned->id]['yields'] ?? [],
                    );
                    $sharedYields = array_map(
                        fn (array $yield): array => ['amount' => (float) $yield['amount'], 'unit' => $yield['unit']],
                        $byId[$shared->id]['yields'] ?? [],
                    );

                    return count($catalog) === 2
                        && $byId[$owned->id]['name'] === 'Holandesa'
                        && $byId[$owned->id]['path'] === './Salsas/Holandesa'
                        && $byId[$owned->id]['servings'] === 4
                        && $ownedYields === [
                            ['amount' => 500.0, 'unit' => 'ml'],
                            ['amount' => 350.0, 'unit' => 'g'],
                        ]
                        && $byId[$owned->id]['is_shared'] === false
                        && $byId[$shared->id]['name'] === 'Caldo'
                        && $byId[$shared->id]['path'] === './Caldo'
                        && $byId[$shared->id]['servings'] === 6
                        && $sharedYields === [['amount' => 1.5, 'unit' => 'l']]
                        && $byId[$shared->id]['is_shared'] === true;
                }));

        $this->actingAs($user)
            ->get(route('recipes.edit', $owned))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Edit')
                ->where('subrecipeCatalog', fn ($catalog): bool => collect($catalog)->contains('id', $shared->id)));

        $this->actingAs($user)->post(route('recipes.store'), [
            'name' => 'Receta que referencia compartida',
            'steps' => [
                [
                    'client_id' => 'step-1',
                    'description' => 'Añadir @./Caldo{}.',
                    'order' => 1,
                ],
            ],
        ])->assertRedirect();

        $created = Recipe::query()->where('name', 'Receta que referencia compartida')->firstOrFail();
        $this->assertSame(
            $shared->id,
            $created->steps()->firstOrFail()->recipeReferences()->firstOrFail()->referenced_recipe_id,
        );
    }
}
