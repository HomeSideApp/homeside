<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\Inventory\Concerns\BuildsInventoryUrls;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Models\InventoryWarranty;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** @mixin InventoryItem */
class InventoryItemResource extends JsonResource
{
    use BuildsInventoryUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->resource;
        $category = $item->relationLoaded('category') ? $item->getRelation('category') : $item->category;
        $lots = $item->relationLoaded('lots') ? $item->getRelation('lots') : $item->lots()->with('location')->get();
        $units = $item->relationLoaded('units') ? $item->getRelation('units') : $item->units()->get();
        $photos = $item->relationLoaded('photos') ? $item->getRelation('photos') : $item->photos()->get();
        $primaryPhoto = $photos->firstWhere('is_primary', true) ?? $photos->first();
        $primaryLocation = $this->primaryLocation($lots, $units);
        $loans = $item->relationLoaded('loans') ? $item->getRelation('loans') : $item->loans()->get();
        $activeLoans = $loans->filter(fn (InventoryLoan $loan): bool => $loan->returned_at === null && $loan->outstandingQuantity() > 0)->values();
        $incidents = $item->relationLoaded('taskIncidents') ? $item->getRelation('taskIncidents') : $item->taskIncidents()->get();
        $openIncidents = $incidents->filter(fn ($incident): bool => $incident->status->value === 'open');
        $warranties = $item->relationLoaded('warranties') ? $item->getRelation('warranties') : $item->warranties()->get();
        $warrantySummary = $this->warrantySummary($warranties);
        $tasks = $item->relationLoaded('tasks') ? $item->getRelation('tasks') : $item->tasks()->get();
        $nextMaintenance = $tasks
            ->filter(fn ($task): bool => $task->kind->value === 'maintenance'
                && in_array($task->state->value, ['pending', 'in_progress', 'waiting'], true)
                && $task->due_date !== null)
            ->sortBy(fn ($task): string => $task->due_date->toDateString().' '.($task->due_time ?? '00:00:00'))
            ->first();
        $effectiveCondition = $item->effectiveCondition();
        $thumbnailPhoto = $primaryPhoto;
        $thumbnailUrl = $thumbnailPhoto instanceof InventoryItemPhoto
            ? $this->inventoryUrl($request, 'households.inventory.photos.file', [
                'household' => $item->household_id,
                'photo' => $thumbnailPhoto->id,
            ], 'households/'.$item->household_id.'/inventory/photos/'.$thumbnailPhoto->id.'/file')
            : null;

        $qrPayload = app(QrCodeGenerator::class)->itemPayload($item->code);
        $qrUrl = $this->inventoryUrl($request, 'households.inventory.items.qr', [
            'household' => $item->household_id,
            'item' => $item->id,
        ], 'households/'.$item->household_id.'/inventory/items/'.$item->id.'/qr');

        return [
            'id' => $item->id,
            'household_id' => $item->household_id,
            'code' => $item->code,
            'qr_code' => $item->code,
            'qr_payload' => $qrPayload,
            'qr_url' => $qrUrl,
            'name' => $item->name,
            'category' => $category === null ? null : [
                'id' => $category->id,
                'name' => $category->localizedName(),
                'slug' => $category->slug,
                'kind' => $category->kind->value,
                'icon' => $category->icon,
                'color' => $category->color,
            ],
            'category_id' => $item->category_id,
            'primary_location' => $primaryLocation === null ? null : [
                'id' => $primaryLocation['location']->id,
                'name' => $primaryLocation['location']->name,
                'type' => $primaryLocation['location']->type->value,
                'breadcrumb' => $primaryLocation['breadcrumb'],
                'breadcrumb_names' => array_column($primaryLocation['breadcrumb'], 'name'),
            ],
            'location' => $primaryLocation === null ? null : [
                'id' => $primaryLocation['location']->id,
                'name' => $primaryLocation['location']->name,
                'type' => $primaryLocation['location']->type->value,
                'breadcrumb' => $primaryLocation['breadcrumb'],
                'breadcrumb_names' => array_column($primaryLocation['breadcrumb'], 'name'),
            ],
            'location_breadcrumb' => $primaryLocation === null ? [] : array_column($primaryLocation['breadcrumb'], 'name'),
            'quantity' => $item->quantity,
            'units_count' => $units->count(),
            'total_stock' => round((float) $item->quantity + $units->count(), 2),
            'unit' => $item->unit->value,
            'unit_label' => __('inventory.units.'.$item->unit->value),
            'condition' => $item->condition->value,
            'condition_label' => __('inventory.conditions.'.$item->condition->value),
            'effective_condition' => $effectiveCondition->value,
            'effective_condition_label' => __('inventory.conditions.'.$effectiveCondition->value),
            'lifecycle_status' => $item->lifecycle_status->value,
            'archived_at' => $item->archived_at?->toISOString(),
            'archive_reason' => $item->archive_reason?->value,
            'tags' => $item->tags ?? [],
            'owner_type' => $item->owner_type->value,
            'owner_member_id' => $item->owner_member_id,
            'owner_member' => $item->relationLoaded('ownerMember') && $item->ownerMember !== null ? [
                'id' => $item->ownerMember->id,
                'user_id' => $item->ownerMember->user_id,
                'name' => $item->ownerMember->user?->name,
            ] : null,
            'purchase_price_minor' => $item->purchase_price_minor,
            'currency' => $item->currency,
            'installation_cost_minor' => $item->installation_cost_minor,
            'has_open_incident' => $openIncidents->isNotEmpty(),
            'open_incidents_count' => $openIncidents->count(),
            'out_of_service' => $effectiveCondition->value === 'out_of_service',
            'borrowed' => $activeLoans->isNotEmpty(),
            'active_loans_count' => $activeLoans->count(),
            'active_loaned_quantity' => round((float) $activeLoans->sum(fn (InventoryLoan $loan): float => $loan->outstandingQuantity()), 2),
            'available_quantity' => round(max(0.0, round((float) $item->quantity + $units->count(), 2) - (float) $activeLoans->sum(fn (InventoryLoan $loan): float => $loan->outstandingQuantity())), 2),
            'warranty_status' => $warrantySummary['status'],
            'warranty_summary' => $warrantySummary,
            'next_maintenance_at' => $nextMaintenance?->due_date !== null
                ? $nextMaintenance->due_date->toDateString().' '.($nextMaintenance->due_time ?? '00:00:00')
                : null,
            'stock_low' => $item->isLowStock(round((float) $item->quantity + $units->count(), 2)),
            'thumbnail_url' => $thumbnailUrl,
            'primary_photo' => $primaryPhoto === null ? null : [
                'id' => $primaryPhoto->id,
                'url' => $thumbnailUrl,
                'is_primary' => (bool) $primaryPhoto->is_primary,
                'sort_order' => (int) $primaryPhoto->sort_order,
            ],
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
        ];
    }

    /**
     * @param  Collection<int, InventoryItemLocation>  $lots
     * @param  Collection<int, InventoryItemUnit>  $units
     * @return array{location: InventoryLocation, breadcrumb: list<array{id: string, name: string}>}|null
     */
    private function primaryLocation($lots, $units): ?array
    {
        $lot = collect($lots)->first(fn ($candidate): bool => (float) $candidate->quantity > 0);
        $location = $lot?->location;
        if ($location === null) {
            $location = collect($units)->map(fn ($unit) => $unit->location)->filter()->first();
        }
        if ($location === null) {
            return null;
        }

        return ['location' => $location, 'breadcrumb' => $this->locationBreadcrumb($location)];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function locationBreadcrumb(InventoryLocation $location): array
    {
        $ids = is_string($location->path) && $location->path !== ''
            ? array_values(array_filter(explode('/', $location->path)))
            : [$location->id];
        $names = InventoryLocation::query()->whereIn('id', $ids)->pluck('name', 'id');
        $breadcrumb = [];
        foreach ($ids as $id) {
            $breadcrumb[] = ['id' => $id, 'name' => (string) ($names[$id] ?? '')];
        }
        if ($breadcrumb === []) {
            $breadcrumb[] = ['id' => $location->id, 'name' => $location->name];
        }

        return $breadcrumb;
    }

    /**
     * @param  Collection<int, InventoryWarranty>  $warranties
     * @return array{status: string, expires_at: string|null, days_until_expiry: int|null, warranties_count: int}
     */
    private function warrantySummary($warranties): array
    {
        $active = $warranties->filter(fn (InventoryWarranty $warranty): bool => (bool) $warranty->is_active);
        if ($active->isEmpty()) {
            return ['status' => 'none', 'expires_at' => null, 'days_until_expiry' => null, 'warranties_count' => 0];
        }

        $today = Carbon::today();
        $soonest = $active->filter(fn (InventoryWarranty $warranty): bool => $warranty->expires_at !== null)
            ->sortBy(fn (InventoryWarranty $warranty) => $warranty->expires_at?->timestamp)
            ->first();

        if ($soonest === null) {
            return ['status' => 'active', 'expires_at' => null, 'days_until_expiry' => null, 'warranties_count' => $active->count()];
        }

        $expires = $soonest->expires_at;
        if ($expires === null) {
            return ['status' => 'active', 'expires_at' => null, 'days_until_expiry' => null, 'warranties_count' => $active->count()];
        }
        $days = (int) $today->diffInDays($expires, false);
        $status = 'active';
        if ($expires->lt($today)) {
            $status = 'expired';
        } elseif ($days <= (int) $soonest->reminder_days_before) {
            $status = 'expiring_soon';
        }

        return [
            'status' => $status,
            'expires_at' => $expires->toDateString(),
            'days_until_expiry' => $days,
            'warranties_count' => $active->count(),
        ];
    }
}
