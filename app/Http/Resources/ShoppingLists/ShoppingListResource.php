<?php

namespace App\Http\Resources\ShoppingLists;

use App\Models\ShoppingList;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ShoppingList */
final class ShoppingListResource extends JsonResource
{
    /**
     * @param  mixed  $request  The incoming HTTP request.
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'cover_image_url' => $this->coverImageUrl(),
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'household_id' => $this->household_id,
            'scope' => $this->household_id === null ? 'personal' : 'household',
            'household' => $this->whenLoaded('household', fn (): ?array => $this->household === null
                ? null
                : [
                    'id' => $this->household->id,
                    'name' => $this->household->name,
                ]),
            'items_count' => $this->when($this->resource->getAttribute('items_count') !== null, fn (): int => (int) $this->resource->getAttribute('items_count')),
            'pending_items_count' => $this->when($this->resource->getAttribute('pending_items_count') !== null, fn (): int => (int) $this->resource->getAttribute('pending_items_count')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'items' => ListItemResource::collection($this->whenLoaded('items')),
        ];
    }

    private function coverImageUrl(): ?string
    {
        if (! is_string($this->cover_image) || $this->cover_image === '') {
            return null;
        }

        if (request()->is('api/*')) {
            return $this->household_id !== null
                ? route('api.v1.households.lists.cover', ['household' => $this->household_id, 'list' => $this->id])
                : route('api.v1.lists.cover', ['list' => $this->id]);
        }

        return $this->household_id !== null
            ? route('households.lists.cover', ['household' => $this->household_id, 'list' => $this->id])
            : route('lists.cover', ['list' => $this->id]);
    }
}
