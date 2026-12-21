<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Product;
use App\Models\ProductUsage;
use App\Models\Role;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShoppingListDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['key' => 'lists']);
        foreach ([
            'households.lists.index',
            'households.lists.show',
            'households.lists.create',
            'households.lists.store',
            'households.lists.edit',
            'households.lists.update',
            'households.lists.destroy',
            'households.lists.items.store',
        ] as $route) {
            Permission::create(['route_name' => $route, 'permission_group_id' => $group->id]);
        }

        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        $role->syncPermissions(['households.lists.index', 'households.lists.show', 'households.lists.create', 'households.lists.store', 'households.lists.edit', 'households.lists.update', 'households.lists.destroy', 'households.lists.items.store']);

        $this->user = User::factory()->create();
        $this->user->assignRole($role);

        $this->household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $this->household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);
    }

    public function test_api_index_exposes_details_counts_and_creator(): void
    {
        Sanctum::actingAs($this->user);

        $list = ShoppingList::factory()->create([
            'name' => 'Compra semanal',
            'description' => 'Fin de semana',
            'icon' => 'shopping-basket',
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
        ]);
        ListItem::factory()->create(['list_id' => $list->id, 'is_checked' => false]);
        ListItem::factory()->create(['list_id' => $list->id, 'is_checked' => true]);

        $response = $this->getJson(route('api.v1.households.lists.index', $this->household));

        $response->assertOk()
            ->assertJsonPath('data.0.description', 'Fin de semana')
            ->assertJsonPath('data.0.icon', 'shopping-basket')
            ->assertJsonPath('data.0.pending_items_count', 1)
            ->assertJsonPath('data.0.items_count', 2)
            ->assertJsonPath('data.0.creator_name', $this->user->name)
            ->assertJsonPath('data.0.cover_image_url', null);
    }

    public function test_api_list_details_and_cover_upload_lifecycle(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->user);

        $list = ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
        ]);

        $this->putJson(route('api.v1.households.lists.update', [$this->household, $list]), [
            'name' => 'Barbacoa',
            'description' => 'Fin de semana',
            'icon' => 'tent-tree',
        ], ['Idempotency-Key' => 'details-update'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Fin de semana')
            ->assertJsonPath('data.icon', 'tent-tree');

        $image = UploadedFile::fake()->image('cover.jpg', 400, 300);

        $this->post(route('api.v1.households.lists.update', [$this->household, $list]), [
            '_method' => 'PUT',
            'name' => 'Barbacoa',
            'cover_image' => $image,
        ], ['Idempotency-Key' => 'cover-upload']);

        $list->refresh();
        self::assertNotNull($list->cover_image);
        self::assertStringContainsString('list-covers/'.$list->id, $list->cover_image);
        Storage::disk('local')->assertExists($list->cover_image);

        $show = $this->getJson(route('api.v1.households.lists.show', [$this->household, $list]));
        $show->assertOk();
        $coverUrl = $show->json('data.cover_image_url');
        self::assertIsString($coverUrl);
        self::assertStringContainsString('/cover', $coverUrl);

        $this->getJson($coverUrl)->assertOk();

        $this->putJson(route('api.v1.households.lists.update', [$this->household, $list]), [
            'name' => 'Barbacoa',
            'remove_cover' => true,
        ], ['Idempotency-Key' => 'cover-remove'])
            ->assertOk()
            ->assertJsonPath('data.cover_image_url', null);

        self::assertNull($list->fresh()->cover_image);
        Storage::disk('local')->assertMissing($list->cover_image);
    }

    public function test_recent_products_can_exclude_pending_products_of_a_list(): void
    {
        Sanctum::actingAs($this->user);

        $list = ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
        ]);
        $pending = Product::factory()->create();
        $checked = Product::factory()->create();

        ListItem::factory()->create(['list_id' => $list->id, 'product_id' => $pending->id, 'is_checked' => false]);
        ListItem::factory()->create(['list_id' => $list->id, 'product_id' => $checked->id, 'is_checked' => true]);

        foreach ([$pending, $checked] as $product) {
            ProductUsage::create([
                'user_id' => $this->user->id,
                'product_id' => $product->id,
                'list_id' => $list->id,
                'usage_count' => 1,
                'last_used_at' => now(),
            ]);
        }

        $response = $this->getJson(route('api.v1.products.recent', ['exclude_list_id' => $list->id]));

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();
        self::assertContains($checked->id, $ids);
        self::assertNotContains($pending->id, $ids);
    }

    public function test_web_create_and_update_store_icon_description_and_cover(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->user)->post(route('households.lists.store', $this->household), [
            'name' => 'Barbacoa y desayunos',
            'description' => 'Fin de semana',
            'icon' => 'tent-tree',
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 400, 300),
        ]);

        $list = ShoppingList::query()->where('name', 'Barbacoa y desayunos')->firstOrFail();
        $response->assertRedirect(route('households.lists.show', [$this->household, $list]));
        self::assertSame('Fin de semana', $list->description);
        self::assertSame('tent-tree', $list->icon);
        self::assertNotNull($list->cover_image);
        Storage::disk('local')->assertExists($list->cover_image);

        $this->actingAs($this->user)
            ->get(route('households.lists.cover', [$this->household, $list]))
            ->assertOk();

        $this->actingAs($this->user)->put(route('households.lists.update', [$this->household, $list]), [
            'name' => 'Barbacoa',
            'description' => null,
            'icon' => 'utensils',
            'remove_cover' => true,
        ])->assertRedirect(route('households.lists.show', [$this->household, $list]));

        $list->refresh();
        self::assertSame('Barbacoa', $list->name);
        self::assertNull($list->description);
        self::assertSame('utensils', $list->icon);
        self::assertNull($list->cover_image);
    }

    public function test_web_index_and_edit_pages_expose_list_details(): void
    {
        Storage::fake('local');

        $list = ShoppingList::factory()->create([
            'name' => 'Compra semanal',
            'description' => 'Casa',
            'icon' => 'shopping-basket',
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
        ]);
        $list->forceFill(['cover_image' => 'list-covers/'.$list->id.'/cover.webp'])->save();

        $this->actingAs($this->user)
            ->get(route('households.lists.index', $this->household))
            ->assertInertia(fn (Assert $page) => $page
                ->component('lists/Index')
                ->where('lists.0.description', 'Casa')
                ->where('lists.0.icon', 'shopping-basket')
                ->where('lists.0.cover_image_url', route('households.lists.cover', [$this->household, $list]))
            );

        $this->actingAs($this->user)
            ->get(route('households.lists.edit', [$this->household, $list]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('lists/Edit')
                ->where('list.description', 'Casa')
                ->where('list.icon', 'shopping-basket')
                ->where('list.cover_image_url', route('households.lists.cover', [$this->household, $list]))
            );
    }

    public function test_recent_exclude_list_id_ignores_other_users_lists(): void
    {
        Sanctum::actingAs($this->user);

        $other = User::factory()->create();
        $foreignList = ShoppingList::factory()->create(['created_by' => $other->id, 'household_id' => null]);
        $product = Product::factory()->create();
        ListItem::factory()->create(['list_id' => $foreignList->id, 'product_id' => $product->id, 'is_checked' => false]);

        $ownList = ShoppingList::factory()->create(['created_by' => $this->user->id, 'household_id' => null]);
        ProductUsage::create([
            'user_id' => $this->user->id,
            'product_id' => $product->id,
            'list_id' => $ownList->id,
            'usage_count' => 1,
            'last_used_at' => now(),
        ]);

        $response = $this->getJson(route('api.v1.products.recent', ['exclude_list_id' => $foreignList->id]));

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();
        self::assertContains($product->id, $ids, 'a foreign list must not hide products');
    }

    public function test_recent_products_are_the_lists_bought_products_with_icon_overrides(): void
    {
        $list = $this->createList();
        $category = Category::factory()->create(['name' => 'Bakery']);
        $product = Product::factory()->create([
            'name' => 'Bread',
            'slug' => 'bread',
            'icon' => 'bread',
            'category_id' => $category->id,
        ]);

        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $product->id,
            'is_checked' => true,
            'checked_at' => now()->subDay(),
            'icon' => null,
        ]);
        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $product->id,
            'is_checked' => true,
            'checked_at' => now(),
            'icon' => 'custom-bread',
        ]);

        $recent = $this->recentProductsFor($list);

        self::assertCount(1, $recent, 'a product bought twice appears once in recents');
        self::assertSame($product->id, $recent[0]['id']);
        self::assertSame('Bread', $recent[0]['name']);
        self::assertSame('bread', $recent[0]['slug']);
        self::assertSame('custom-bread', $recent[0]['icon']);
        self::assertSame($category->id, $recent[0]['category']['id']);
        self::assertArrayHasKey('created_at', $recent[0]);
        self::assertArrayHasKey('updated_at', $recent[0]);
    }

    public function test_recent_products_are_capped_at_ten(): void
    {
        $list = $this->createList();
        $products = collect(range(1, 12))->map(fn (int $position): Product => Product::factory()->create(['name' => 'Product '.$position]));

        foreach ($products as $index => $product) {
            ListItem::factory()->create([
                'list_id' => $list->id,
                'product_id' => $product->id,
                'is_checked' => true,
                'checked_at' => now()->subMinutes($index),
            ]);
        }

        $recent = $this->recentProductsFor($list);

        self::assertCount(10, $recent);
        self::assertSame($products->take(10)->pluck('id')->all(), collect($recent)->pluck('id')->all());
    }

    public function test_recent_products_are_ordered_by_checked_at_with_updated_at_fallback(): void
    {
        $list = $this->createList();
        $oldest = Product::factory()->create(['name' => 'Oldest']);
        $fallback = Product::factory()->create(['name' => 'Fallback']);
        $newest = Product::factory()->create(['name' => 'Newest']);

        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $oldest->id,
            'is_checked' => true,
            'checked_at' => now()->subDays(3),
        ]);
        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $fallback->id,
            'is_checked' => true,
            'checked_at' => null,
            'updated_at' => now()->subDay(),
        ]);
        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $newest->id,
            'is_checked' => true,
            'checked_at' => now(),
        ]);

        $recent = $this->recentProductsFor($list);

        self::assertSame([$newest->id, $fallback->id, $oldest->id], collect($recent)->pluck('id')->all());
    }

    public function test_recent_products_drop_when_the_product_is_added_as_pending_again(): void
    {
        $list = $this->createList();
        $product = Product::factory()->create(['name' => 'Bread']);
        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $product->id,
            'is_checked' => true,
            'checked_at' => now(),
        ]);

        self::assertSame([$product->id], collect($this->recentProductsFor($list))->pluck('id')->all());

        $this->actingAs($this->user)
            ->post(route('households.lists.items.store', [$this->household, $list]), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        self::assertSame([], collect($this->recentProductsFor($list))->pluck('id')->all());
    }

    public function test_recent_products_ignore_custom_name_rows_and_other_lists(): void
    {
        $list = $this->createList();
        $otherList = $this->createList();

        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => null,
            'custom_name' => 'Pan',
            'is_checked' => true,
            'checked_at' => now(),
        ]);
        ListItem::factory()->create([
            'list_id' => $otherList->id,
            'product_id' => Product::factory()->create(['name' => 'Milk'])->id,
            'is_checked' => true,
            'checked_at' => now(),
        ]);

        self::assertSame([], $this->recentProductsFor($list));
    }

    private function createList(): ShoppingList
    {
        return ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function recentProductsFor(ShoppingList $list): array
    {
        $response = $this->actingAs($this->user)->get(route('households.lists.show', [$this->household, $list]));
        $response->assertOk();

        return $response->viewData('page')['props']['recentProducts'];
    }

    public function test_update_with_only_name_preserves_description_icon_and_cover(): void
    {
        Sanctum::actingAs($this->user);

        $list = ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
            'description' => 'Casa',
            'icon' => 'home',
            'cover_image' => 'list-covers/x.webp',
        ]);

        $this->putJson(route('api.v1.households.lists.update', [$this->household, $list]), [
            'name' => 'Nuevo nombre',
        ], ['Idempotency-Key' => 'preserve-details'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nuevo nombre')
            ->assertJsonPath('data.description', 'Casa')
            ->assertJsonPath('data.icon', 'home');

        self::assertSame('list-covers/x.webp', $list->fresh()->cover_image);
    }

    public function test_web_update_with_multipart_post_spoof_keeps_details_and_replaces_cover(): void
    {
        Storage::fake('local');

        $list = ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => $this->household->id,
            'description' => 'Casa',
            'icon' => 'home',
        ]);

        $response = $this->actingAs($this->user)->post(route('households.lists.update', [$this->household, $list]), [
            '_method' => 'PUT',
            'name' => 'Compra nueva',
            'icon' => 'lock',
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 300, 200),
        ]);

        $response->assertRedirect(route('households.lists.show', [$this->household, $list]));
        $list->refresh();
        self::assertSame('Compra nueva', $list->name);
        self::assertSame('Casa', $list->description);
        self::assertSame('lock', $list->icon);
        self::assertNotNull($list->cover_image);
        Storage::disk('local')->assertExists($list->cover_image);
    }
}
