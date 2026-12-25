<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryActivityLog;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Location detail payload with its items, sublocations and activity history.
 *
 * @mixin InventoryLocation
 */
final class InventoryLocationDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var InventoryLocation $location */
        $location = $this->resource;
        $base = (new InventoryLocationResource($location))->toArray($request);

        $items = InventoryItem::query()
            ->where('household_id', $location->household_id)
            ->with([
                'category',
                'lots.location',
                'units',
                'photos',
                'loans',
                'incidents',
                'warranties',
                'maintenanceTasks',
                'ownerMember.user',
            ])
            ->where(function ($query) use ($location): void {
                $query->whereHas('lots', fn ($lots) => $lots
                    ->where('location_id', $location->id)
                    ->where('quantity', '>', 0))
                    ->orWhereHas('units', fn ($units) => $units->where('location_id', $location->id));
            })
            ->orderBy('name')
            ->get();

        $activity = InventoryActivityLog::query()
            ->where('household_id', $location->household_id)
            ->where('subject_type', $location->getMorphClass())
            ->where('subject_id', $location->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return array_merge($base, [
            'items' => InventoryItemResource::collection($items)->resolve($request),
            'activity' => InventoryActivityResource::collection($activity)->resolve($request),
        ]);
    }
}
