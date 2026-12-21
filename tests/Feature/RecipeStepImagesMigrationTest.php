<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecipeStepImagesMigrationTest extends TestCase
{
    public function test_migration_backfills_step_image_paths_and_is_reversible(): void
    {
        config([
            'database.connections.migration_scratch' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::setDefaultConnection('migration_scratch');

        Schema::create('recipe_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->text('description');
            $table->string('image_path')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });

        $withImageId = (string) Str::uuid();
        $withoutImageId = (string) Str::uuid();

        DB::table('recipe_steps')->insert([
            [
                'id' => $withImageId,
                'description' => 'Paso con foto',
                'image_path' => 'recipes/legacy-step.jpg',
                'order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $withoutImageId,
                'description' => 'Paso sin foto',
                'image_path' => null,
                'order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $migration = require database_path('migrations/2026_12_21_000001_create_recipe_step_images_table.php');

        $migration->up();

        $this->assertFalse(Schema::hasColumn('recipe_steps', 'image_path'));
        $this->assertTrue(Schema::hasTable('recipe_step_images'));

        $backfilled = DB::table('recipe_step_images')->get();
        $this->assertCount(1, $backfilled);
        $this->assertSame($withImageId, $backfilled->first()->recipe_step_id);
        $this->assertSame('recipes/legacy-step.jpg', $backfilled->first()->path);
        $this->assertSame(0, (int) $backfilled->first()->order);

        $migration->down();

        $this->assertTrue(Schema::hasColumn('recipe_steps', 'image_path'));
        $this->assertFalse(Schema::hasTable('recipe_step_images'));
        $this->assertSame(
            'recipes/legacy-step.jpg',
            DB::table('recipe_steps')->where('id', $withImageId)->value('image_path'),
        );
        $this->assertNull(DB::table('recipe_steps')->where('id', $withoutImageId)->value('image_path'));

        $migration->up();

        $this->assertFalse(Schema::hasColumn('recipe_steps', 'image_path'));
        $this->assertTrue(Schema::hasTable('recipe_step_images'));
        $this->assertSame(1, DB::table('recipe_step_images')->count());
    }
}
