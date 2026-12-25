<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryActivityLog */
final class InventoryActivityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'household_id' => $this->household_id,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'actor_id' => $this->actor_id,
            'actor' => $this->whenLoaded('actor', fn (): ?array => $this->actor === null ? null : [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
            ]),
            'type' => $this->type,
            'description' => $this->description,
            'meta' => $this->meta,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
