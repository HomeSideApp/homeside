<?php

namespace Tests\Feature;

use App\Jobs\DetachRecipesFromDeletedCollections;
use App\Jobs\ReconcileRecipeReferences;
use App\Models\Recipe;
use App\Models\RecipeCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeCollectionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();
    }

    private function createCollectionThroughHttp(User $user, string $name, ?string $parentId = null, array $extra = []): RecipeCollection
    {
        $this->actingAs($user)
            ->post(route('recipes.collections.store'), [
                'name' => $name,
                'parent_id' => $parentId,
                ...$extra,
            ])
            ->assertRedirect();

        return RecipeCollection::query()
            ->where('owner_id', $user->id)
            ->where('path', $this->expectedPath($parentId, $name))
            ->firstOrFail();
    }

    private function expectedPath(?string $parentId, string $name): string
    {
        if ($parentId === null) {
            return $name;
        }

        return RecipeCollection::query()->findOrFail($parentId)->path.'/'.$name;
    }

    public function test_collection_store_accepts_icon_and_cover_and_index_exposes_payload(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $collection = $this->createCollectionThroughHttp($user, 'Postres', null, [
            'icon' => 'cake-slice',
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 400, 300),
        ]);

        $this->assertSame('cake-slice', $collection->icon);
        $this->assertNotNull($collection->cover_image);
        $this->assertStringContainsString('collection-covers/'.$collection->id, $collection->cover_image);
        Storage::disk('local')->assertExists($collection->cover_image);

        $coverUrl = route('recipes.collections.cover', $collection);
        $this->assertSame($coverUrl, $collection->cover_image_url);

        $this->actingAs($user)
            ->get(route('recipes.collections.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/collections/Index')
                ->where('collections.0.id', $collection->id)
                ->where('collections.0.name', 'Postres')
                ->where('collections.0.path', 'Postres')
                ->where('collections.0.parent_id', null)
                ->where('collections.0.icon', 'cake-slice')
                ->where('collections.0.cover_image_url', $coverUrl)
                ->where('collections.0.recipes_count', 0)
                ->where('collections.0.children_count', 0));

        $this->actingAs($user)
            ->get($coverUrl)
            ->assertOk();

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $collection), [
                'name' => 'Postres',
                'icon' => 'flame',
                'remove_cover' => true,
            ])
            ->assertRedirect();

        $collection->refresh();
        $this->assertSame('flame', $collection->icon);
        $this->assertNull($collection->cover_image);
        $this->assertNull($collection->cover_image_url);
    }

    public function test_collection_remove_cover_deletes_file_and_payload_becomes_null(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $coverImage = UploadedFile::fake()->image('cover.jpg', 200, 200);
        $collection = $this->createCollectionThroughHttp($user, 'Cenas', null, [
            'cover_image' => $coverImage,
        ]);

        $storedCover = $collection->cover_image;
        $this->assertIsString($storedCover);
        Storage::disk('local')->assertExists($storedCover);

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $collection), [
                'name' => 'Cenas',
                'remove_cover' => true,
            ])
            ->assertRedirect();

        $collection->refresh();
        $this->assertNull($collection->cover_image);
        $this->assertNull($collection->cover_image_url);
        Storage::disk('local')->assertMissing($storedCover);
    }

    public function test_collection_rejects_icon_outside_allowlist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.collections.store'), [
                'name' => 'Postres',
                'icon' => 'not-allowed',
            ])
            ->assertSessionHasErrors('icon');

        $this->assertSame(0, RecipeCollection::query()->count());

        $collection = $this->createCollectionThroughHttp($user, 'Postres', null, ['icon' => 'folder']);

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $collection), [
                'name' => 'Postres',
                'icon' => 'not-allowed',
            ])
            ->assertSessionHasErrors('icon');

        $this->assertSame('folder', $collection->refresh()->icon);
    }

    public function test_collection_cover_route_authorizes_owner_and_returns_404_when_file_missing(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $collection = RecipeCollection::factory()->create([
            'owner_id' => $owner->id,
            'cover_image' => 'collection-covers/'.$owner->id.'/missing.webp',
        ]);

        $this->actingAs($owner)
            ->get(route('recipes.collections.cover', $collection))
            ->assertNotFound();

        $this->actingAs($other)
            ->get(route('recipes.collections.cover', $collection))
            ->assertForbidden();
    }

    public function test_collection_move_rewrites_descendant_paths_and_rejects_cycles_and_path_conflicts(): void
    {
        $user = User::factory()->create();
        $rootA = $this->createCollectionThroughHttp($user, 'A');
        $rootB = $this->createCollectionThroughHttp($user, 'B');
        $child = $this->createCollectionThroughHttp($user, 'C', $rootA->id);
        $grandchild = $this->createCollectionThroughHttp($user, 'D', $child->id);

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $child), [
                'name' => 'C',
                'parent_id' => $rootB->id,
            ])
            ->assertRedirect();

        $this->assertSame($rootB->id, $child->refresh()->parent_id);
        $this->assertSame('B/C', $child->path);
        $this->assertSame('B/C/D', $grandchild->refresh()->path);

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $child), [
                'name' => 'C',
                'parent_id' => $child->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $rootB), [
                'name' => 'B',
                'parent_id' => $grandchild->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertSame('B', $rootB->refresh()->path);
        $this->assertSame('B/C/D', $grandchild->refresh()->path);

        $otherRoot = $this->createCollectionThroughHttp($user, 'E');
        $this->actingAs($user)
            ->put(route('recipes.collections.update', $otherRoot), [
                'name' => 'C',
                'parent_id' => $rootB->id,
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame('E', $otherRoot->refresh()->path);
        $this->assertNull($otherRoot->parent_id);
    }

    public function test_collection_rename_keeps_parent_and_rewrites_descendant_paths(): void
    {
        $user = User::factory()->create();
        $root = $this->createCollectionThroughHttp($user, 'Cocina');
        $child = $this->createCollectionThroughHttp($user, 'Postres', $root->id);
        $grandchild = $this->createCollectionThroughHttp($user, 'Tartas', $child->id);

        $this->actingAs($user)
            ->put(route('recipes.collections.update', $child), [
                'name' => 'Dulces',
            ])
            ->assertRedirect();

        $this->assertSame('Cocina/Dulces', $child->refresh()->path);
        $this->assertSame($root->id, $child->parent_id);
        $this->assertSame('Cocina/Dulces/Tartas', $grandchild->refresh()->path);
    }

    public function test_collection_show_payload_has_collection_breadcrumbs_subcollections_and_recipes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $root = $this->createCollectionThroughHttp($user, 'Cocina', null, ['icon' => 'soup']);
        $collection = $this->createCollectionThroughHttp($user, 'Postres', $root->id, [
            'icon' => 'cake-slice',
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 300, 200),
        ]);
        $subcollection = $this->createCollectionThroughHttp($user, 'Tartas', $collection->id, ['icon' => 'flame']);

        $recipe = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Tarta de queso',
            'description' => 'Cremosa',
            'collection_id' => $collection->id,
            'difficulty' => 'easy',
            'total_time_seconds' => 3600,
            'cover_image_path' => 'recipes/'.$collection->id.'/cover.jpg',
        ]);
        $recipe->ingredients()->create(['name' => 'Queso', 'quantity' => 500, 'unit' => 'g']);
        $recipe->ingredients()->create(['name' => 'Huevos', 'quantity' => 3, 'unit' => 'unidad']);

        Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'name' => 'Fuera de la colección',
            'collection_id' => $root->id,
        ]);

        $this->actingAs($user)
            ->get(route('recipes.collections.show', $collection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/collections/Show', false)
                ->where('collection.id', $collection->id)
                ->where('collection.name', 'Postres')
                ->where('collection.path', 'Cocina/Postres')
                ->where('collection.parent_id', $root->id)
                ->where('collection.icon', 'cake-slice')
                ->where('collection.cover_image_url', route('recipes.collections.cover', $collection))
                ->where('breadcrumbs', [
                    ['id' => $root->id, 'name' => 'Cocina'],
                ])
                ->has('subcollections', 1)
                ->where('subcollections.0.id', $subcollection->id)
                ->where('subcollections.0.name', 'Tartas')
                ->where('subcollections.0.path', 'Cocina/Postres/Tartas')
                ->where('subcollections.0.parent_id', $collection->id)
                ->where('subcollections.0.icon', 'flame')
                ->where('subcollections.0.cover_image_url', null)
                ->where('subcollections.0.recipes_count', 0)
                ->where('subcollections.0.children_count', 0)
                ->has('recipes', 1)
                ->where('recipes.0.id', $recipe->id)
                ->where('recipes.0.name', 'Tarta de queso')
                ->where('recipes.0.description', 'Cremosa')
                ->where('recipes.0.cover_image_url', route('images.show', ['type' => 'recipe', 'uuid' => $recipe->id]))
                ->where('recipes.0.difficulty', 'easy')
                ->where('recipes.0.total_time_seconds', 3600)
                ->where('recipes.0.ingredients_count', 2));

        $this->actingAs($other)
            ->get(route('recipes.collections.show', $collection))
            ->assertForbidden();
    }

    public function test_recipe_editor_collections_include_path_and_recipe_resolves_existing_collection_by_path(): void
    {
        $user = User::factory()->create();
        $root = $this->createCollectionThroughHttp($user, 'Salsas', null, ['icon' => 'soup']);
        $child = $this->createCollectionThroughHttp($user, 'Verdes', $root->id);

        $this->actingAs($user)
            ->get(route('recipes.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Create')
                ->has('collections', 2)
                ->where('collections.0.id', $root->id)
                ->where('collections.0.path', 'Salsas')
                ->where('collections.1.id', $child->id)
                ->where('collections.1.path', 'Salsas/Verdes'));

        $this->actingAs($user)
            ->post(route('recipes.store'), [
                'name' => 'Salsa verde',
                'collection_path' => 'Salsas/Verdes',
            ])
            ->assertRedirect();

        $recipe = Recipe::query()->where('name', 'Salsa verde')->firstOrFail();
        $this->assertSame($child->id, $recipe->collection_id);
        $this->assertSame(2, RecipeCollection::query()->where('owner_id', $user->id)->count());

        $this->actingAs($user)
            ->post(route('recipes.store'), [
                'name' => 'Salsa roja',
                'collection_path' => 'Salsas',
            ])
            ->assertRedirect();
        $secondRecipe = Recipe::query()->where('name', 'Salsa roja')->firstOrFail();
        $this->assertSame($root->id, $secondRecipe->collection_id);

        $this->actingAs($user)
            ->put(route('recipes.update', $secondRecipe), [
                'name' => 'Salsa roja',
                'collection_path' => 'Salsas/Verdes',
            ])
            ->assertRedirect();
        $this->assertSame($child->id, $secondRecipe->refresh()->collection_id);
        $this->assertSame(2, RecipeCollection::query()->where('owner_id', $user->id)->count());

        $this->actingAs($user)
            ->get(route('recipes.edit', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Edit')
                ->has('collections', 2)
                ->where('collections.1.path', 'Salsas/Verdes'));
    }

    public function test_collection_delete_dispatches_detach_job_and_removes_the_subtree(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $root = $this->createCollectionThroughHttp($user, 'Cocina');
        $child = $this->createCollectionThroughHttp($user, 'Postres', $root->id);
        $grandchild = $this->createCollectionThroughHttp($user, 'Tartas', $child->id);
        $recipe = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'collection_id' => $grandchild->id,
        ]);

        $expectedIds = [$root->id, $child->id, $grandchild->id];

        $this->actingAs($user)
            ->delete(route('recipes.collections.destroy', $root))
            ->assertRedirect(route('recipes.collections.index'));

        $this->assertModelMissing($root);
        $this->assertModelMissing($child);
        $this->assertModelMissing($grandchild);
        $this->assertNull($recipe->refresh()->collection_id);

        Queue::assertPushed(DetachRecipesFromDeletedCollections::class, function (DetachRecipesFromDeletedCollections $job) use ($expectedIds): bool {
            sort($job->collectionIds);
            sort($expectedIds);

            return $job->collectionIds === $expectedIds;
        });
        Queue::assertPushed(ReconcileRecipeReferences::class);
    }

    public function test_detach_job_nulls_recipes_and_reconciles_references_idempotently(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $collection = RecipeCollection::factory()->create(['owner_id' => $user->id]);
        $recipe = Recipe::factory()->for($user, 'creator')->create([
            'owner_id' => $user->id,
            'collection_id' => $collection->id,
        ]);

        $job = new DetachRecipesFromDeletedCollections([$collection->id, 'already-deleted-id']);
        $job->handle();
        $job->handle();

        $this->assertNull($recipe->refresh()->collection_id);
        Queue::assertPushed(ReconcileRecipeReferences::class);
    }
}
