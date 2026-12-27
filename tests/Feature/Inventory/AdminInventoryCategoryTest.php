<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\SeedGlobalInventoryCategories;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class AdminInventoryCategoryTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SeedGlobalInventoryCategories::class)->execute();
    }

    private function makePlatformAdmin(?string $locale = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create($locale !== null ? ['locale' => $locale] : []);
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_create_update_and_delete_a_global_category(): void
    {
        $admin = $this->makePlatformAdmin();

        $this->actingAs($admin)->post(route('admin.inventory-categories.store'), [
            'name' => 'Jardinería',
            'icon' => 'Sprout',
            'color' => '#22C55E',
            'kind' => 'object',
            'sort_order' => 12,
            'suggested_blocks' => ['acquisition', 'documents'],
        ])->assertRedirect(route('admin.inventory-categories.index'))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_created')]);

        $category = InventoryCategory::query()->where('name', 'Jardinería')->firstOrFail();
        $this->assertNull($category->translation_key);
        $this->assertSame('jardineria', $category->slug);
        $this->assertSame(['acquisition', 'documents'], $category->suggested_blocks);

        $this->actingAs($admin)->put(route('admin.inventory-categories.update', $category), [
            'name' => 'Jardín',
            'icon' => 'TreeDeciduous',
            'color' => '#16A34A',
            'kind' => 'object',
            'sort_order' => 3,
            'suggested_blocks' => ['technical'],
        ])->assertRedirect(route('admin.inventory-categories.index'))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_updated')]);

        $category->refresh();
        $this->assertSame('Jardín', $category->name);
        $this->assertSame('jardin', $category->slug);
        $this->assertSame(['technical'], $category->suggested_blocks);

        $this->actingAs($admin)->delete(route('admin.inventory-categories.destroy', $category))
            ->assertRedirect(route('admin.inventory-categories.index'))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_deleted')]);
        $this->assertDatabaseMissing('inventory_categories', ['id' => $category->id]);
    }

    public function test_editing_a_default_category_clears_translation_key_and_delete_is_blocked_when_used(): void
    {
        $admin = $this->makePlatformAdmin('es-ES');
        [$household, $user] = $this->makeInventoryHousehold();
        $tools = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.inventory-categories.update', $tools), [
            'name' => 'Herramientas de taller',
            'kind' => 'object',
        ])->assertRedirect(route('admin.inventory-categories.index'));

        $tools->refresh();
        $this->assertNull($tools->translation_key);
        $this->assertSame('Herramientas de taller', $tools->name);
        $this->assertSame('Herramientas de taller', $tools->localizedName('es-ES'));

        $this->makeItem($household, $user, ['name' => 'Martillo', 'category_id' => $tools->id]);

        $this->actingAs($admin)->delete(route('admin.inventory-categories.destroy', $tools))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('inventory_categories', ['id' => $tools->id]);
        $this->assertSame(1, InventoryItem::query()->where('category_id', $tools->id)->count());
    }

    public function test_admin_page_localizes_default_category_names_per_locale(): void
    {
        $adminEs = $this->makePlatformAdmin('es-ES');
        InventoryCategory::query()->delete();
        app(SeedGlobalInventoryCategories::class)->execute();

        $this->actingAs($adminEs)->get(route('admin.inventory-categories.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/InventoryCategories/Index')
                ->where('categories.data.0.slug', 'tools')
                ->where('categories.data.0.translation_key', 'tools')
                ->where('categories.data.0.name', 'Herramientas')
                ->where('categories.data.0.kind', 'object')
                ->where('categories.data.0.kind_label', 'Objeto')
                ->has('categories.data.0.suggested_blocks', 6)
            );
    }

    public function test_admin_category_validation_rejects_invalid_suggested_blocks_and_duplicate_slugs(): void
    {
        $admin = $this->makePlatformAdmin();

        $this->actingAs($admin)->post(route('admin.inventory-categories.store'), [
            'name' => 'Categoría inválida',
            'suggested_blocks' => ['not-a-block'],
        ])->assertSessionHasErrors('suggested_blocks.0');

        $this->actingAs($admin)->post(route('admin.inventory-categories.store'), [
            'name' => 'Tools',
        ])->assertSessionHasErrors('name');
    }
}
