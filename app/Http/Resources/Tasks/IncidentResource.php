<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\Incident;
use App\Models\InventoryLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Incident */
final class IncidentResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $incident = $this->resource;
        $item = $incident->relationLoaded('inventoryItem') ? $incident->inventoryItem : null;
        $location = $incident->relationLoaded('location') ? $incident->location : null;
        $transaction = $incident->relationLoaded('economicTransaction') ? $incident->economicTransaction : null;
        $creator = $incident->relationLoaded('createdByMember') ? $incident->createdByMember : null;
        $resolver = $incident->relationLoaded('resolvedByMember') ? $incident->resolvedByMember : null;

        return [
            'id' => $incident->id,
            'household_id' => $incident->household_id,
            'number' => $incident->number,
            'display_number' => '#'.$incident->number,
            'title' => $incident->title,
            'description' => $incident->description,
            'detected_on' => $incident->detected_on->toDateString(),
            'severity' => $incident->severity->value,
            'operational_status' => $incident->operational_status->value,
            'status' => $incident->status->value,
            'is_open' => $incident->status->value === 'open',
            'resolved_at' => $incident->resolved_at?->toISOString(),
            'resolved_by_member_id' => $incident->resolved_by_member_id,
            'resolved_by_name' => $resolver?->user?->name,
            'resolution_notes' => $incident->resolution_notes,
            'created_by_member_id' => $incident->created_by_member_id,
            'created_by_name' => $creator?->user?->name,
            'cost_minor' => $incident->cost_minor,
            'currency' => $incident->currency,
            'economic_transaction_id' => $incident->economic_transaction_id,
            'economic_transaction' => $transaction === null ? null : [
                'id' => $transaction->id,
                'title' => $transaction->title,
                'amount_minor' => $transaction->amount_minor,
                'currency' => $transaction->currency,
            ],
            'inventory_item_id' => $incident->inventory_item_id,
            'inventory_item' => $item === null ? null : [
                'id' => $item->id,
                'name' => $item->name,
                'code' => $item->code,
                'serial_number' => $item->serial_number,
                'unit' => $item->unit->value,
                'stock' => $item->totalStock(),
            ],
            'location_id' => $incident->location_id,
            'location' => $location === null ? null : [
                'id' => $location->id,
                'name' => $location->name,
                'type' => $location->type->value,
                'breadcrumb_names' => $this->locationBreadcrumbNames($location->path, $location->name),
            ],
            'photos' => $incident->relationLoaded('photos')
                ? $incident->photos->map(fn ($photo): array => [
                    'id' => $photo->id,
                    'path' => $photo->path,
                    'mime' => $photo->mime,
                    'size' => $photo->size,
                    'original_filename' => $photo->original_filename,
                    'sort_order' => $photo->sort_order,
                    'url' => $this->taskUrl($request, 'households.tasks.incidents.photos.file', [
                        'household' => $incident->household_id,
                        'incident' => $incident->id,
                        'photo' => $photo->id,
                    ], 'households/'.$incident->household_id.'/tasks/incidents/'.$incident->id.'/photos/'.$photo->id),
                ])->values()->all()
                : [],
            'status_history' => $incident->relationLoaded('statusHistory')
                ? $incident->statusHistory->map(static fn ($entry): array => [
                    'id' => $entry->id,
                    'status' => $entry->status?->value,
                    'operational_status' => $entry->operational_status?->value,
                    'note' => $entry->note,
                    'changed_by_member_id' => $entry->changed_by_member_id,
                    'changed_by_name' => $entry->changedByMember?->user?->name,
                    'created_at' => $entry->created_at?->toISOString(),
                ])->values()->all()
                : [],
            'tasks' => $incident->relationLoaded('tasks')
                ? $incident->tasks->map(static fn ($task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'kind' => $task->kind->value,
                    'state' => $task->state->value,
                    'priority' => $task->priority->value,
                    'maintenance_type' => $task->maintenance_type?->value,
                    'due_date' => $task->due_date?->toDateString(),
                ])->values()->all()
                : null,
            'comments' => $incident->relationLoaded('comments')
                ? TaskCommentResource::collection($incident->comments)->resolve($request)
                : null,
            'links' => [
                'self' => $this->taskUrl($request, 'households.tasks.incidents.show', [
                    'household' => $incident->household_id,
                    'incident' => $incident->id,
                ], 'households/'.$incident->household_id.'/tasks/incidents/'.$incident->id),
                'edit' => $this->taskUrl($request, 'households.tasks.incidents.edit', [
                    'household' => $incident->household_id,
                    'incident' => $incident->id,
                ], 'households/'.$incident->household_id.'/tasks/incidents/'.$incident->id.'/edit'),
                'resolve' => $this->taskUrl($request, 'households.tasks.incidents.resolve', [
                    'household' => $incident->household_id,
                    'incident' => $incident->id,
                ], 'households/'.$incident->household_id.'/tasks/incidents/'.$incident->id.'/resolve'),
            ],
            'created_at' => $incident->created_at?->toISOString(),
            'updated_at' => $incident->updated_at?->toISOString(),
        ];
    }

    /** @return list<string> */
    private function locationBreadcrumbNames(?string $path, string $fallback): array
    {
        if (! is_string($path) || $path === '') {
            return [$fallback];
        }
        $ids = array_values(array_filter(explode('/', $path)));
        if ($ids === []) {
            return [$fallback];
        }
        $names = InventoryLocation::query()->whereIn('id', $ids)->pluck('name', 'id');
        $rows = [];
        foreach ($ids as $locationId) {
            if (isset($names[$locationId])) {
                $rows[] = (string) $names[$locationId];
            }
        }

        return $rows === [] ? [$fallback] : $rows;
    }
}
