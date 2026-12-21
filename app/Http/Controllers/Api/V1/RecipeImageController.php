<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageRecipeRequest;
use App\Http\Requests\UploadRecipeImageRequest;
use App\Http\Requests\UploadRecipeStepImageRequest;
use App\Http\Requests\ViewRecipeRequest;
use App\Models\Recipe;
use App\Models\RecipeStep;
use App\Services\Recipes\RecipeStepImageManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves authorized recipe cover and step images through the API.
 */
final class RecipeImageController extends Controller
{
    public function __construct(private readonly RecipeStepImageManager $stepImages) {}

    public function store(Recipe $recipe, UploadRecipeImageRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $this->replaceImage($recipe, 'cover_image_path', $validated['image']->store("recipes/{$recipe->id}", 'local'));

        return response()->json(['data' => [
            'image_url' => route('api.v1.recipes.image', $recipe),
            'updated_at' => $recipe->updated_at?->toISOString(),
        ]], 201);
    }

    public function destroy(Recipe $recipe, ManageRecipeRequest $request): Response
    {
        $this->deleteImage($recipe->cover_image_path);
        $recipe->update(['cover_image_path' => null]);

        return response()->noContent();
    }

    public function storeStep(Recipe $recipe, UploadRecipeStepImageRequest $request): JsonResponse
    {
        $step = $this->resolveStep($recipe, $request);
        $validated = $request->validated();

        $image = $this->stepImages->addUploadedImage($step, $validated['image']);
        $step->touch();

        return response()->json(['data' => [
            'id' => $image->id,
            'image_url' => $image->apiUrl($recipe->id, $step->id),
            'order' => $image->order,
            'images' => $this->stepImagesPayload($step, $recipe),
            'updated_at' => $step->updated_at?->toISOString(),
        ]], 201);
    }

    /**
     * Delete every image of the step (legacy single-photo route).
     */
    public function destroyStep(Recipe $recipe, ManageRecipeRequest $request): Response
    {
        $step = $this->resolveStep($recipe, $request);
        $this->stepImages->deleteAllForStep($step);

        return response()->noContent();
    }

    /**
     * Delete one image of the step and its stored file.
     */
    public function destroyStepImage(Recipe $recipe, ManageRecipeRequest $request): Response
    {
        $step = $this->resolveStep($recipe, $request);
        $image = $step->images()->whereKey($request->route('image'))->firstOrFail();

        $this->stepImages->deleteImage($image);

        return response()->noContent();
    }

    /**
     * Serve a recipe cover image or the first image of one of its steps.
     */
    public function show(Recipe $recipe, ViewRecipeRequest $request): Response
    {
        $stepId = $request->route('step');

        if (is_string($stepId)) {
            $step = $recipe->steps()->whereKey($stepId)->with('images')->first();
            $imagePath = $step?->images->first()?->path;
        } else {
            $imagePath = $recipe->cover_image_path;
        }

        return $this->fileResponse($imagePath);
    }

    /**
     * Serve one specific image of one of the recipe's steps.
     */
    public function showStepImage(Recipe $recipe, ViewRecipeRequest $request): Response
    {
        $step = $this->resolveStep($recipe, $request);
        $image = $step->images()->whereKey($request->route('image'))->firstOrFail();

        return $this->fileResponse($image->path);
    }

    private function fileResponse(?string $imagePath): Response
    {
        abort_unless(
            is_string($imagePath) && $imagePath !== '' && Storage::disk('local')->exists($imagePath),
            404,
        );

        return response()->file(Storage::disk('local')->path($imagePath));
    }

    private function resolveStep(Recipe $recipe, Request $request): RecipeStep
    {
        return $recipe->steps()->whereKey($request->route('step'))->firstOrFail();
    }

    /**
     * @return list<array{id: string, image_url: string, order: int}>
     */
    private function stepImagesPayload(RecipeStep $step, Recipe $recipe): array
    {
        $payload = [];

        foreach ($step->images()->get() as $image) {
            $payload[] = [
                'id' => $image->id,
                'image_url' => $image->apiUrl($recipe->id, $step->id),
                'order' => $image->order,
            ];
        }

        return $payload;
    }

    private function replaceImage(Recipe|RecipeStep $model, string $attribute, string $path): void
    {
        $this->deleteImage($model->getAttribute($attribute));
        $model->update([$attribute => $path]);
    }

    private function deleteImage(?string $path): void
    {
        $this->stepImages->deleteStoredFile($path);
    }
}
