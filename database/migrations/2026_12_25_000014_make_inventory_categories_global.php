<?php

use App\Actions\Inventory\SeedGlobalInventoryCategories;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop the item foreign key so the legacy table can be renamed and later dropped.
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
        });

        // 2. Move the per-household table out of the way and create the global schema.
        Schema::rename('inventory_categories', 'inventory_categories_legacy');

        Schema::create('inventory_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('translation_key')->nullable();
            $table->string('slug')->unique();
            $table->string('name')->nullable();
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->string('kind')->default('object');
            $table->json('suggested_blocks')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 3. Seed the platform default categories (translation keys + suggested blocks).
        app(SeedGlobalInventoryCategories::class)->execute();

        // 4. Map every legacy household category to a global row by slug, creating
        //    missing custom global rows and merging duplicates across households.
        $globalIdsBySlug = DB::table('inventory_categories')->pluck('id', 'slug')->all();
        $legacyCategoryIdsByGlobalId = [];

        $legacyRows = DB::table('inventory_categories_legacy')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        foreach ($legacyRows as $legacy) {
            $slug = trim((string) $legacy->slug);
            if ($slug === '') {
                $slug = Str::slug((string) $legacy->name);
            }
            if ($slug === '') {
                $slug = 'category';
            }

            if (isset($globalIdsBySlug[$slug])) {
                $globalId = $globalIdsBySlug[$slug];
            } else {
                $globalId = (string) Str::uuid();
                $now = now();
                DB::table('inventory_categories')->insert([
                    'id' => $globalId,
                    'translation_key' => null,
                    'slug' => $slug,
                    'name' => is_string($legacy->name) && trim($legacy->name) !== '' ? trim($legacy->name) : $slug,
                    'icon' => $legacy->icon,
                    'color' => $legacy->color,
                    'kind' => is_string($legacy->kind) && $legacy->kind !== '' ? $legacy->kind : 'object',
                    'suggested_blocks' => null,
                    'sort_order' => (int) $legacy->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $globalIdsBySlug[$slug] = $globalId;
            }

            $legacyCategoryIdsByGlobalId[(string) $legacy->id] = $globalId;
        }

        // 5. Remap items to their global category.
        foreach ($legacyCategoryIdsByGlobalId as $legacyId => $globalId) {
            DB::table('inventory_items')
                ->where('category_id', $legacyId)
                ->update(['category_id' => $globalId]);
        }

        // 6. Restore the item foreign key against the global table and drop the legacy table.
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->foreign('category_id')->references('id')->on('inventory_categories')->nullOnDelete();
        });

        Schema::dropIfExists('inventory_categories_legacy');
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
        });

        Schema::dropIfExists('inventory_categories');

        Schema::create('inventory_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->string('kind')->default('object');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['household_id', 'slug']);
            $table->unique(['household_id', 'name']);
            $table->index(['household_id', 'sort_order'], 'inventory_categories_household_sort_index');
        });

        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->foreign('category_id')->references('id')->on('inventory_categories')->nullOnDelete();
        });
    }
};
