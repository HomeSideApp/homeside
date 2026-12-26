<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\Inventory\Concerns\BuildsInventoryUrls;
use App\Models\InventoryLocation;
use App\Services\Inventory\InventoryLocationStats;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryLocation */
final class InventoryLocationResource extends JsonResource
{
    use BuildsInventoryUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $stats = $this->resource->getAttribute('inventory_stats');
        if (! is_array($stats)) {
            $stats = app(InventoryLocationStats::class)->forLocation($this->resource);
        }
        $breadcrumb = $this->breadcrumb();
        $childrenCount = $this->resource->getAttribute('children_count');
        if (! is_numeric($childrenCount)) {
            $childrenCount = $this->resource->relationLoaded('children')
                ? $this->children->count()
                : $this->children()->count();
        }
        $householdId = $this->household_id;
        $hasPhoto = is_string($this->photo_path) && $this->photo_path !== '';
        $qrPayload = app(QrCodeGenerator::class)->locationPayload($this->qr_code);

        return [
            'id' => $this->id,
            'household_id' => $householdId,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->value === 'custom' && $this->custom_type
                ? $this->custom_type
                : __('inventory.location_types.'.$this->type->value),
            'custom_type' => $this->custom_type,
            'path' => $this->path,
            'depth' => $this->depth,
            'description' => $this->description,
            'capacity_slots' => $this->capacity_slots,
            'photo_path' => $this->photo_path,
            'photo_url' => $hasPhoto ? $this->inventoryUrl($request, 'households.inventory.locations.photo.show', [
                'household' => $householdId,
                'location' => $this->id,
            ], 'households/'.$householdId.'/inventory/locations/'.$this->id.'/photo') : null,
            'has_photo' => $hasPhoto,
            'tags' => $this->tags ?? [],
            'qr_code' => $this->qr_code,
            'qr_payload' => $qrPayload,
            'qr_url' => $this->inventoryUrl($request, 'households.inventory.locations.qr', [
                'household' => $householdId,
                'location' => $this->id,
            ], 'households/'.$householdId.'/inventory/locations/'.$this->id.'/qr'),
            'url' => $this->inventoryUrl($request, 'households.inventory.locations.show', [
                'household' => $householdId,
                'location' => $this->id,
            ], 'households/'.$householdId.'/inventory/locations/'.$this->id),
            'sort_order' => $this->sort_order,
            'last_reviewed_at' => $this->last_reviewed_at?->toISOString(),
            'created_by' => $this->created_by,
            'parent' => $this->whenLoaded('parent', fn (): ?array => $this->parent === null ? null : [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'type' => $this->parent->type->value,
            ]),
            'breadcrumb' => $breadcrumb,
            'breadcrumb_names' => array_column($breadcrumb, 'name'),
            'children_count' => (int) $childrenCount,
            'items_count' => $stats['items_count'],
            'lots_count' => $stats['lots_count'],
            'units_count' => $stats['units_count'],
            'occupancy' => $stats['occupancy'],
            'occupancy_percentage' => $stats['occupancy_percentage'],
            'contents_summary' => [
                'items_count' => $stats['items_count'],
                'lots_count' => $stats['lots_count'],
                'units_count' => $stats['units_count'],
                'occupancy' => $stats['occupancy'],
                'capacity_slots' => $this->capacity_slots,
                'occupancy_percentage' => $stats['occupancy_percentage'],
            ],
            'contents' => $stats['contents'],
            'children' => $this->whenLoaded('children', fn (): array => InventoryLocationResource::collection($this->children)->resolve($request)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function breadcrumb(): array
    {
        $breadcrumb = $this->resource->getAttribute('breadcrumb');
        if (is_array($breadcrumb)) {
            $normalized = [];
            foreach ($breadcrumb as $entry) {
                if (is_array($entry) && isset($entry['id'], $entry['name'])) {
                    $normalized[] = ['id' => (string) $entry['id'], 'name' => (string) $entry['name']];
                }
            }

            return $normalized;
        }

        $ids = is_string($this->path) && $this->path !== ''
            ? array_values(array_filter(explode('/', $this->path)))
            : [$this->id];
        $names = InventoryLocation::query()->whereIn('id', $ids)->pluck('name', 'id');

        $result = [];
        foreach ($ids as $id) {
            $result[] = ['id' => $id, 'name' => (string) ($names[$id] ?? '')];
        }

        if ($result === []) {
            $result[] = ['id' => $this->id, 'name' => $this->name];
        }

        return $result;
    }
}
