<?php

namespace App\Services\Recipes;

use App\Models\RecipeStep;
use App\Models\RecipeStepImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Creates, stores and removes the images attached to a recipe step, keeping
 * the stored files in sync with the rows of `recipe_step_images`.
 */
final class RecipeStepImageManager
{
    /**
     * Store an uploaded file through the shared image pipeline and attach it
     * to the step as the next ordered image.
     */
    public function addUploadedImage(RecipeStep $step, UploadedFile $file): RecipeStepImage
    {
        $path = Image::fromUpload($file)
            ->orient()
            ->scale(1024, 1024)
            ->toWebp()
            ->quality(80)
            ->store("recipes/{$step->recipe_id}/steps", 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the step image.');
        }

        return $this->addPath($step, $path);
    }

    /**
     * Attach an already stored path or remote URL to the step.
     */
    public function addPath(RecipeStep $step, string $path, ?int $order = null): RecipeStepImage
    {
        $image = $step->images()->create([
            'path' => $path,
            'order' => $order ?? $this->nextOrder($step),
        ]);

        $step->unsetRelation('images');

        return $image;
    }

    /**
     * Replace the images of the step with the given ordered list of paths.
     *
     * @param  list<string>  $paths
     */
    public function replacePaths(RecipeStep $step, array $paths): void
    {
        foreach ($paths as $index => $path) {
            $step->images()->create([
                'path' => $path,
                'order' => $index,
            ]);
        }

        $step->unsetRelation('images');
    }

    /**
     * Resolve the image values from a step payload into stored paths. Values
     * pointing at an existing image (by id or by its serving URL) keep the
     * stored path; anything else is treated as a path or remote URL as is.
     *
     * @param  array<int, mixed>  $values
     * @param  array<string, string>  $pathByImageId
     * @return list<string>
     */
    public function resolvePaths(array $values, array $pathByImageId): array
    {
        $resolved = [];

        foreach ($values as $value) {
            if (! is_string($value) || $value === '') {
                continue;
            }

            $path = $this->resolvePath($value, $pathByImageId);

            if (! in_array($path, $resolved, true)) {
                $resolved[] = $path;
            }
        }

        return $resolved;
    }

    /**
     * Remove one image row and its stored file.
     */
    public function deleteImage(RecipeStepImage $image): void
    {
        $this->deleteStoredFile($image->path);
        $image->delete();
    }

    /**
     * Remove every image of the step (rows and stored files).
     */
    public function deleteAllForStep(RecipeStep $step): void
    {
        foreach ($step->images()->get() as $image) {
            $this->deleteImage($image);
        }

        $step->unsetRelation('images');
    }

    /**
     * Delete the stored files for the given paths when they live on the local
     * disk. Remote URLs (imported images kept as their source URL) are left
     * untouched.
     *
     * @param  iterable<int, string>  $paths
     */
    public function deleteStoredFiles(iterable $paths): void
    {
        foreach ($paths as $path) {
            $this->deleteStoredFile($path);
        }
    }

    /**
     * Delete one stored file from the local disk when it exists.
     */
    public function deleteStoredFile(?string $path): void
    {
        if ($path === null || $path === '' || filter_var($path, FILTER_VALIDATE_URL) !== false) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * @param  array<string, string>  $pathByImageId
     */
    private function resolvePath(string $value, array $pathByImageId): string
    {
        if (isset($pathByImageId[$value])) {
            return $pathByImageId[$value];
        }

        $path = parse_url($value, PHP_URL_PATH);

        if (is_string($path)) {
            $last = basename($path);

            if (isset($pathByImageId[$last])) {
                return $pathByImageId[$last];
            }
        }

        return $value;
    }

    private function nextOrder(RecipeStep $step): int
    {
        $max = $step->images()->max('order');

        return $max === null ? 0 : ((int) $max) + 1;
    }
}
