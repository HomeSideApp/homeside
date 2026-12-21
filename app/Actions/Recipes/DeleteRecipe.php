<?php

namespace App\Actions\Recipes;

use App\Models\Recipe;
use App\Services\Recipes\RecipeStepImageManager;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a recipe, cleaning up its cover and step images first.
 */
final class DeleteRecipe
{
    public function __construct(private readonly RecipeStepImageManager $stepImages) {}

    /**
     * @param  Recipe  $recipe  The recipe to delete
     */
    public function execute(Recipe $recipe): void
    {
        // Clean up cover image if exists
        $this->stepImages->deleteStoredFile($recipe->cover_image_path);

        if ($recipe->cover_image_path && Storage::disk('public')->exists($recipe->cover_image_path)) {
            Storage::disk('public')->delete($recipe->cover_image_path);
        }

        // Clean up step image rows and their stored files
        $recipe->loadMissing('steps.images');

        foreach ($recipe->steps as $step) {
            $this->stepImages->deleteAllForStep($step);
        }

        // Cascading deletes handle the rest (sections, ingredients, steps, timers, cookware, tags, household_recipes)
        $recipe->delete();
    }
}
