<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_step_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('recipe_step_id')->constrained('recipe_steps')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index('recipe_step_id');
        });

        $now = now();

        $legacySteps = DB::table('recipe_steps')
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->orderBy('id')
            ->get(['id', 'image_path']);

        foreach ($legacySteps as $step) {
            DB::table('recipe_step_images')->insert([
                'id' => (string) Str::uuid(),
                'recipe_step_id' => $step->id,
                'path' => $step->image_path,
                'order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('recipe_steps', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('recipe_steps', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        $images = DB::table('recipe_step_images')
            ->orderBy('recipe_step_id')
            ->orderBy('order')
            ->orderBy('id')
            ->get(['recipe_step_id', 'path'])
            ->groupBy('recipe_step_id');

        foreach ($images as $stepId => $stepImages) {
            $first = $stepImages->first();

            if ($first === null) {
                continue;
            }

            DB::table('recipe_steps')->where('id', $stepId)->update([
                'image_path' => $first->path,
            ]);
        }

        Schema::dropIfExists('recipe_step_images');
    }
};
