<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class RecipeStepImage
 *
 * This class represents one image attached to a recipe step. A step can carry
 * several images, ordered by the `order` column.
 *
 * Properties:
 *
 * @property string $id The unique identifier for the image (UUID).
 * @property string $recipe_step_id The id of the step the image belongs to.
 * @property string $path The stored path or remote URL of the image.
 * @property int $order The sort order of the image within the step.
 * @property Carbon|null $created_at The timestamp when the image was created.
 * @property Carbon|null $updated_at The timestamp when the image was last updated.
 *
 * Relationships:
 * @property RecipeStep|null $step The step the image belongs to.
 *
 * @mixin Model
 */
class RecipeStepImage extends Model
{
    use HasUuids;

    public const string IMAGE_TYPE = 'recipe_step_image';

    protected $fillable = [
        'recipe_step_id',
        'path',
        'order',
    ];

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }

    /** @return BelongsTo<RecipeStep, $this> */
    public function step(): BelongsTo
    {
        return $this->belongsTo(RecipeStep::class, 'recipe_step_id');
    }

    /**
     * Public URL that serves this image through the unified web image route.
     */
    public function imageUrl(): string
    {
        if (filter_var($this->path, FILTER_VALIDATE_URL) !== false) {
            return $this->path;
        }

        return route('images.show', [
            'type' => self::IMAGE_TYPE,
            'uuid' => $this->id,
        ]);
    }

    /**
     * Public URL that serves this image through the versioned API.
     */
    public function apiUrl(string $recipeId, string $stepId): string
    {
        if (filter_var($this->path, FILTER_VALIDATE_URL) !== false) {
            return $this->path;
        }

        return route('api.v1.recipes.steps.images.show', [
            'recipe' => $recipeId,
            'step' => $stepId,
            'image' => $this->id,
        ]);
    }

    /**
     * Shape exposed in step payloads: id, image_url and order.
     *
     * @return array{id: string, image_url: string, order: int}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'image_url' => $this->imageUrl(),
            'order' => $this->order,
        ];
    }
}
