<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Recipe;
use App\Models\RecipeStepImage;
use App\Models\Role;
use App\Models\User;
use App\Services\Recipes\Import\SafeUrlFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\FakeSafeUrlFetcher;
use Tests\TestCase;

class RecipeStepImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $group = PermissionGroup::create(['key' => 'recipes']);
        foreach ([
            'recipes.index',
            'recipes.create',
            'recipes.store',
            'recipes.show',
            'recipes.edit',
            'recipes.update',
            'recipes.destroy',
            'recipes.fork',
            'recipes.cook',
            'recipes.import',
            'recipes.import.json-ld',
            'recipes.import.cooklang',
            'recipes.import.review',
            'recipes.export.cooklang',
        ] as $routeName) {
            Permission::create(['route_name' => $routeName, 'permission_group_id' => $group->id]);
        }

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $role->givePermissionTo(Permission::all());

        $this->user = User::factory()->create();
        $this->user->assignRole($role);

        Sanctum::actingAs($this->user);
    }

    public function test_web_can_add_multiple_step_images_serve_them_and_delete_one(): void
    {
        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
        ]);
        $step = $recipe->steps()->create(['description' => 'Paso', 'order' => 1]);

        $this->actingAs($this->user)
            ->post(route('recipes.steps.image.store', [$recipe, $step]), [
                'image' => UploadedFile::fake()->image('first.jpg', 100, 100),
            ])
            ->assertRedirect();

        $this->actingAs($this->user)
            ->post(route('recipes.steps.image.store', [$recipe, $step]), [
                'image' => UploadedFile::fake()->image('second.jpg', 100, 100),
            ])
            ->assertRedirect();

        $step->refresh();
        $images = $step->images()->get();

        $this->assertCount(2, $images);
        $this->assertSame([0, 1], $images->pluck('order')->all());

        foreach ($images as $image) {
            Storage::disk('local')->assertExists($image->path);

            $this->actingAs($this->user)
                ->get(route('images.show', [
                    'type' => 'recipe_step_image',
                    'uuid' => $image->id,
                ]))
                ->assertOk();
        }

        $removed = $images->first();
        $kept = $images->last();

        $this->actingAs($this->user)
            ->delete(route('recipes.steps.images.destroy', [$recipe, $step, $removed]))
            ->assertRedirect();

        $this->assertDatabaseMissing('recipe_step_images', ['id' => $removed->id]);
        Storage::disk('local')->assertMissing($removed->path);
        $this->assertDatabaseHas('recipe_step_images', ['id' => $kept->id]);
        Storage::disk('local')->assertExists($kept->path);
    }

    public function test_api_can_add_multiple_step_images_and_delete_one(): void
    {
        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
        ]);
        $step = $recipe->steps()->create(['description' => 'Paso', 'order' => 1]);

        $firstResponse = $this->postJson(route('api.v1.recipes.steps.image.store', [$recipe, $step]), [
            'image' => UploadedFile::fake()->image('first.jpg', 100, 100),
        ])->assertCreated()
            ->assertJsonPath('data.order', 0)
            ->assertJsonCount(1, 'data.images');

        $secondResponse = $this->postJson(route('api.v1.recipes.steps.image.store', [$recipe, $step]), [
            'image' => UploadedFile::fake()->image('second.jpg', 100, 100),
        ])->assertCreated()
            ->assertJsonPath('data.order', 1)
            ->assertJsonCount(2, 'data.images');

        $firstImage = RecipeStepImage::query()->findOrFail($firstResponse->json('data.id'));
        $secondImage = RecipeStepImage::query()->findOrFail($secondResponse->json('data.id'));

        $this->get(route('api.v1.recipes.steps.images.show', [
            'recipe' => $recipe,
            'step' => $step,
            'image' => $firstImage,
        ]))->assertOk();

        $this->deleteJson(route('api.v1.recipes.steps.images.destroy', [
            'recipe' => $recipe,
            'step' => $step,
            'image' => $firstImage,
        ]))->assertNoContent();

        $this->assertDatabaseMissing('recipe_step_images', ['id' => $firstImage->id]);
        Storage::disk('local')->assertMissing($firstImage->path);
        $this->assertDatabaseHas('recipe_step_images', ['id' => $secondImage->id]);
        Storage::disk('local')->assertExists($secondImage->path);
    }

    public function test_step_payloads_expose_ordered_images_for_viewer_cook_editor_and_api(): void
    {
        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Receta con fotos',
        ]);
        $section = $recipe->sections()->create(['name' => 'Cocción', 'order' => 1]);
        $step = $recipe->steps()->create([
            'description' => 'Paso con dos fotos',
            'section_id' => $section->id,
            'order' => 1,
        ]);

        Storage::disk('local')->put('recipes/steps/first.webp', 'first-content');
        Storage::disk('local')->put('recipes/steps/second.webp', 'second-content');

        $second = $step->images()->create(['path' => 'recipes/steps/second.webp', 'order' => 1]);
        $first = $step->images()->create(['path' => 'recipes/steps/first.webp', 'order' => 0]);

        $firstWebUrl = route('images.show', [
            'type' => 'recipe_step_image',
            'uuid' => $first->id,
        ]);
        $firstApiUrl = route('api.v1.recipes.steps.images.show', [
            'recipe' => $recipe->id,
            'step' => $step->id,
            'image' => $first->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('images.show', ['type' => 'recipe_step_image', 'uuid' => $first->id]))
            ->assertOk();

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipe.steps.0.image_url', $firstWebUrl)
                ->where('recipe.steps.0.images.0.id', $first->id)
                ->where('recipe.steps.0.images.0.image_url', $firstWebUrl)
                ->where('recipe.steps.0.images.0.order', 0)
                ->where('recipe.steps.0.images.1.id', $second->id)
                ->where('recipe.steps.0.images.1.order', 1)
                ->where('recipe.sections.0.steps.0.image_url', $firstWebUrl)
                ->where('recipe.sections.0.steps.0.images.0.id', $first->id)
                ->where('recipe.sections.0.steps.0.images.1.id', $second->id));

        $this->actingAs($this->user)
            ->get(route('recipes.cook', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipe.steps.0.image_url', $firstWebUrl)
                ->where('recipe.steps.0.images.0.id', $first->id)
                ->where('recipe.steps.0.images.1.id', $second->id));

        $this->actingAs($this->user)
            ->get(route('recipes.edit', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipe.steps.0.image_url', $firstWebUrl)
                ->where('recipe.steps.0.images.0.id', $first->id)
                ->where('recipe.steps.0.images.0.image_url', $firstWebUrl)
                ->where('recipe.steps.0.images.1.id', $second->id));

        $this->getJson(route('api.v1.recipes.show', $recipe))
            ->assertOk()
            ->assertJsonPath('data.steps.0.image_url', $firstApiUrl)
            ->assertJsonPath('data.steps.0.images.0.id', $first->id)
            ->assertJsonPath('data.steps.0.images.0.image_url', $firstApiUrl)
            ->assertJsonPath('data.steps.0.images.0.order', 0)
            ->assertJsonPath('data.steps.0.images.1.id', $second->id)
            ->assertJsonPath('data.steps.0.images.1.order', 1);

        $this->get($firstApiUrl)->assertOk();
    }

    public function test_store_and_update_persist_step_images_and_delete_orphaned_files(): void
    {
        $this->actingAs($this->user)
            ->post(route('recipes.store'), [
                'name' => 'Receta con pasos ilustrados',
                'steps' => [
                    [
                        'description' => 'Paso con dos fotos',
                        'order' => 1,
                        'images' => ['recipes/steps/keep.webp', 'recipes/steps/drop.webp'],
                    ],
                ],
            ])
            ->assertRedirect();

        $recipe = Recipe::query()->where('name', 'Receta con pasos ilustrados')->firstOrFail();
        $step = $recipe->steps()->firstOrFail();

        $this->assertSame(['recipes/steps/keep.webp', 'recipes/steps/drop.webp'], $step->images()->pluck('path')->all());
        $this->assertSame([0, 1], $step->images()->pluck('order')->all());
        $this->assertSame('recipes/steps/keep.webp', $step->image_path);

        Storage::disk('local')->put('recipes/steps/keep.webp', 'keep');
        Storage::disk('local')->put('recipes/steps/drop.webp', 'drop');

        $keepImage = $step->images()->orderBy('order')->firstOrFail();
        $dropImage = $step->images()->orderBy('order')->skip(1)->firstOrFail();

        $this->actingAs($this->user)
            ->put(route('recipes.update', $recipe), [
                'name' => 'Receta con pasos ilustrados',
                'steps' => [
                    [
                        'description' => 'Paso con dos fotos',
                        'order' => 1,
                        'images' => [$keepImage->imageUrl(), 'recipes/steps/new.webp'],
                    ],
                ],
            ])
            ->assertRedirect();

        $recipe->refresh();
        $updatedStep = $recipe->steps()->firstOrFail();

        $this->assertSame(['recipes/steps/keep.webp', 'recipes/steps/new.webp'], $updatedStep->images()->pluck('path')->all());
        $this->assertSame([0, 1], $updatedStep->images()->pluck('order')->all());
        $this->assertDatabaseMissing('recipe_step_images', ['id' => $dropImage->id]);
        Storage::disk('local')->assertExists('recipes/steps/keep.webp');
        Storage::disk('local')->assertMissing('recipes/steps/drop.webp');

        Storage::disk('local')->put('recipes/steps/new.webp', 'new');

        $this->actingAs($this->user)
            ->delete(route('recipes.destroy', $recipe))
            ->assertRedirect();

        $this->assertDatabaseMissing('recipe_step_images', ['recipe_step_id' => $updatedStep->id]);
        Storage::disk('local')->assertMissing('recipes/steps/keep.webp');
        Storage::disk('local')->assertMissing('recipes/steps/new.webp');
    }

    public function test_import_preview_exposes_step_images_and_confirm_stores_them_as_paths(): void
    {
        $fetcher = new FakeSafeUrlFetcher;
        $fetcher->whenUrl('https://example.com/receta-con-pasos', $this->buildHtmlWithJsonLd([
            '@type' => 'Recipe',
            'name' => 'Receta importada con fotos',
            'recipeIngredient' => ['200 g harina'],
            'recipeInstructions' => [
                [
                    '@type' => 'HowToStep',
                    'text' => 'Mezclar ingredientes.',
                    'image' => [
                        'https://cdn.example.com/paso-1-a.jpg',
                        'https://cdn.example.com/paso-1-b.jpg',
                    ],
                ],
                [
                    '@type' => 'HowToStep',
                    'text' => 'Hornear.',
                    'imageObject' => [
                        '@type' => 'ImageObject',
                        'url' => 'https://cdn.example.com/paso-2.jpg',
                    ],
                ],
            ],
        ]));
        $this->app->instance(SafeUrlFetcher::class, $fetcher);

        $response = $this->actingAs($this->user)
            ->postJson(route('recipes.import.json-ld'), ['url' => 'https://example.com/receta-con-pasos'])
            ->assertOk()
            ->assertJsonPath('data.recipe.steps.0.images', [
                'https://cdn.example.com/paso-1-a.jpg',
                'https://cdn.example.com/paso-1-b.jpg',
            ])
            ->assertJsonPath('data.recipe.steps.1.images', [
                'https://cdn.example.com/paso-2.jpg',
            ])
            ->assertJsonPath('data.recipe.step_groups.0.steps.0.images', [
                'https://cdn.example.com/paso-1-a.jpg',
                'https://cdn.example.com/paso-1-b.jpg',
            ]);

        $previewRecipe = $response->json('data.recipe');

        $this->actingAs($this->user)
            ->post(route('recipes.import.review'), ['recipe' => $previewRecipe])
            ->assertRedirect();

        $recipe = Recipe::query()->where('name', 'Receta importada con fotos')->firstOrFail();
        $steps = $recipe->steps()->with('images')->orderBy('order')->get();

        $this->assertCount(2, $steps);
        $this->assertSame(
            ['https://cdn.example.com/paso-1-a.jpg', 'https://cdn.example.com/paso-1-b.jpg'],
            $steps[0]->images->pluck('path')->all(),
        );
        $this->assertSame([0, 1], $steps[0]->images->pluck('order')->all());
        $this->assertSame(
            ['https://cdn.example.com/paso-2.jpg'],
            $steps[1]->images->pluck('path')->all(),
        );
    }

    public function test_fork_copies_step_images(): void
    {
        $household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $household->id]);

        $recipe = Recipe::factory()->for($this->user, 'creator')->create([
            'owner_id' => $this->user->id,
            'name' => 'Receta original',
        ]);
        $step = $recipe->steps()->create(['description' => 'Paso con dos fotos', 'order' => 1]);
        $step->images()->create(['path' => 'recipes/steps/one.webp', 'order' => 0]);
        $step->images()->create(['path' => 'recipes/steps/two.webp', 'order' => 1]);

        $response = $this->postJson(route('api.v1.recipes.fork', $recipe))
            ->assertCreated();

        $forked = Recipe::query()->findOrFail($response->json('data.id'));
        $forkedStep = $forked->steps()->with('images')->firstOrFail();

        $this->assertSame(['recipes/steps/one.webp', 'recipes/steps/two.webp'], $forkedStep->images->pluck('path')->all());
        $this->assertSame([0, 1], $forkedStep->images->pluck('order')->all());
        $this->assertNotContains($step->images()->pluck('id')->all(), $forkedStep->images->pluck('id')->all());
    }

    /**
     * @param  array<string, mixed>  $recipe
     */
    private function buildHtmlWithJsonLd(array $recipe): string
    {
        $json = json_encode($recipe, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return <<<HTML
            <html><head>
            <script type="application/ld+json">
            {$json}
            </script>
            </head><body></body></html>
            HTML;
    }
}
