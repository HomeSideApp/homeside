<?php

namespace App\Http\Resources\Recipes;

use App\Models\RecipeStep;
use App\Models\RecipeStepImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecipeStep */
final class RecipeStepResource extends JsonResource
{
    /**
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $images = $this->images->values()->map(fn (RecipeStepImage $image): array => [
            'id' => $image->id,
            'image_url' => $image->apiUrl($this->recipe_id, $this->id),
            'order' => $image->order,
        ])->all();

        return [
            'id' => $this->id,
            'recipe_id' => $this->recipe_id,
            'section_id' => $this->section_id,
            'description' => $this->description,
            'image_url' => $images[0]['image_url'] ?? null,
            'images' => $images,
            'order' => $this->order,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'timers' => RecipeStepTimerResource::collection($this->whenLoaded('timers')),
        ];
    }
}
