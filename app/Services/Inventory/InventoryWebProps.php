<?php

namespace App\Services\Inventory;

use App\Actions\Inventory\ListInventoryCategories;
use App\Enums\Inventory\InventoryLocationType;
use App\Http\Resources\Households\HouseholdMemberResource;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Http\Resources\Inventory\InventoryItemResource;
use App\Http\Resources\Inventory\InventoryLocationDetailResource;
use App\Http\Resources\Inventory\InventoryLocationResource;
use App\Models\Contact;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryRestockRule;
use App\Models\InventoryWarranty;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds the shared Inertia props for the household inventory web pages.
 */
final class InventoryWebProps
{
    /** @return array{id: string, name: string} */
    public function household(Household $household): array
    {
        return ['id' => $household->id, 'name' => $household->name];
    }

    /** @return array{manage_items: bool, manage_locations: bool, manage_categories: bool, manage_loans: bool, admin: bool} */
    public function can(User $user, Household $household): array
    {
        $access = app(HouseholdAccess::class);
        $write = $access->allows($user, $household, 'inventory', true);
        $admin = $access->manages($user, $household);

        return [
            'manage_items' => $write,
            'manage_locations' => $write,
            'manage_categories' => $write && $admin,
            'manage_loans' => $write,
            'admin' => $admin,
        ];
    }

    /**
     * Flatten the location tree into a list of location resources without nested children.
     *
     * @param  Collection<int, InventoryLocation>  $tree
     * @return list<array<string, mixed>>
     */
    public function flatLocations(Collection $tree, Request $request): array
    {
        $result = [];
        $this->collectFlatLocations($tree, $request, $result);

        return $result;
    }

    /**
     * @param  Collection<int, InventoryLocation>  $nodes
     * @param  list<array<string, mixed>>  $result
     */
    private function collectFlatLocations(Collection $nodes, Request $request, array &$result): void
    {
        foreach ($nodes as $node) {
            /** @var array<string, mixed> $data */
            $data = (new InventoryLocationResource($node))->resolve($request);
            unset($data['children']);
            $result[] = $data;

            $children = $node->relationLoaded('children') ? $node->getRelation('children') : null;
            if ($children instanceof Collection && $children->isNotEmpty()) {
                $this->collectFlatLocations($children, $request, $result);
            }
        }
    }

    /**
     * Find a location node inside the loaded tree.
     *
     * @param  Collection<int, InventoryLocation>  $tree
     */
    public function findLocationNode(Collection $tree, ?string $locationId): ?InventoryLocation
    {
        foreach ($tree as $node) {
            if ($locationId === null || $node->id === $locationId) {
                return $node;
            }
            $children = $node->relationLoaded('children') ? $node->getRelation('children') : null;
            if ($children instanceof Collection && $children->isNotEmpty()) {
                $found = $this->findLocationNode($children, $locationId);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function locationDetail(InventoryLocation $location, Request $request): array
    {
        return (new InventoryLocationDetailResource($location))->resolve($request);
    }

    /** @return list<array<string, mixed>> */
    public function categories(Household $household, Request $request): array
    {
        $categories = app(ListInventoryCategories::class)->execute($household);

        return array_values(InventoryCategoryResource::collection($categories)->resolve($request));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function members(Household $household, Request $request): array
    {
        return array_values(HouseholdMemberResource::collection(
            $household->members()->with('user')->orderBy('created_at')->get()
        )->resolve($request));
    }

    /**
     * Household items available for relation, consumable and assignment pickers.
     *
     * @return list<array<string, mixed>>
     */
    public function pickerItems(Household $household, Request $request, ?string $excludeItemId = null, bool $onlyWithBulk = false): array
    {
        $query = InventoryItem::query()
            ->where('household_id', $household->id)
            ->active()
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
            ->when($excludeItemId !== null, fn (Builder $builder): Builder => $builder->whereKeyNot($excludeItemId))
            ->when($onlyWithBulk, fn (Builder $builder): Builder => $builder->where('quantity', '>', 0))
            ->orderBy('name');

        return array_values(InventoryItemResource::collection($query->get())->resolve($request));
    }

    /**
     * Recent household economic transactions for the linking picker.
     *
     * @return list<array{id: string, title: string, amount_minor: int, amount: string, currency: string, date: string|null}>
     */
    public function economicTransactions(Household $household, User $user): array
    {
        return array_values(EconomicTransaction::query()
            ->where('household_id', $household->id)
            ->visibleToMember($user->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (EconomicTransaction $transaction): array => [
                'id' => $transaction->id,
                'title' => $transaction->title,
                'amount_minor' => (int) $transaction->amount_minor,
                'amount' => number_format(((int) $transaction->amount_minor) / 100, 2, '.', ''),
                'currency' => $transaction->currency,
                'date' => $transaction->occurred_at?->toDateString() ?? $transaction->created_at?->toDateString(),
            ])
            ->all());
    }

    /**
     * Household shared shopping lists for the restock rule picker.
     *
     * @return list<array{id: string, name: string}>
     */
    public function shoppingLists(Household $household): array
    {
        return array_values(ShoppingList::query()
            ->where('household_id', $household->id)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (ShoppingList $list): array => ['id' => $list->id, 'name' => $list->name])
            ->all());
    }

    /**
     * The viewer's personal address book contacts for quick loan creation.
     *
     * @return list<array{id: string, name: string, email: string|null, phone: string|null}>
     */
    public function personalContacts(User $user): array
    {
        $contacts = Contact::query()
            ->where('user_id', $user->id)
            ->select('contacts.*')
            ->addSelect([
                'primary_email' => DB::table('contact_emails')
                    ->join('contact_records', 'contact_records.id', '=', 'contact_emails.contact_record_id')
                    ->whereColumn('contact_records.contact_id', 'contacts.id')
                    ->whereNull('contact_records.remote_deleted_at')
                    ->select('contact_emails.value')
                    ->orderByDesc('contact_emails.preferred')
                    ->orderBy('contact_emails.id')
                    ->limit(1),
                'primary_phone' => DB::table('contact_phones')
                    ->join('contact_records', 'contact_records.id', '=', 'contact_phones.contact_record_id')
                    ->whereColumn('contact_records.contact_id', 'contacts.id')
                    ->whereNull('contact_records.remote_deleted_at')
                    ->select('contact_phones.value')
                    ->orderByDesc('contact_phones.preferred')
                    ->orderBy('contact_phones.id')
                    ->limit(1),
            ])
            ->orderBy('display_name')
            ->get();

        return array_values($contacts->map(fn (Contact $contact): array => [
            'id' => $contact->id,
            'name' => $contact->display_name,
            'email' => is_string($contact->getAttribute('primary_email')) ? (string) $contact->getAttribute('primary_email') : null,
            'phone' => is_string($contact->getAttribute('primary_phone')) ? (string) $contact->getAttribute('primary_phone') : null,
        ])->all());
    }

    /**
     * Read the supported index filters from the request query string.
     *
     * @return array{search: string, category_id: string|null, state: string, condition: string|null, location_id: string|null, borrowed: bool|null, out_of_service: bool|null, sort: string, direction: 'asc'|'desc', per_page: int}
     */
    public function filters(Request $request): array
    {
        $state = $request->query('state', $request->query('lifecycle_status', 'active'));
        $state = is_string($state) && in_array($state, ['active', 'archived', 'all', 'out_of_service', 'borrowed', 'low_stock'], true)
            ? $state
            : 'active';
        $sort = $request->query('sort', 'created_at');
        $sort = is_string($sort) && in_array($sort, ['name', 'code', 'created_at', 'updated_at', 'quantity', 'archived_at'], true)
            ? $sort
            : 'created_at';
        $rawDirection = $request->query('direction', 'desc');
        $direction = is_string($rawDirection) && $rawDirection === 'asc' ? 'asc' : 'desc';

        return [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => $this->stringOrNull($request->query('category_id')),
            'state' => $state,
            'condition' => $this->stringOrNull($request->query('condition')),
            'location_id' => $this->stringOrNull($request->query('location_id')),
            'borrowed' => $request->query('borrowed') === null ? null : $request->boolean('borrowed'),
            'out_of_service' => $request->query('out_of_service') === null ? null : $request->boolean('out_of_service'),
            'sort' => $sort,
            'direction' => $direction,
            'per_page' => max(1, min(100, (int) $request->query('per_page', 15))),
        ];
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Paginate the filtered household items resource summaries.
     *
     * @param  array{search: string, category_id: string|null, state: string, condition: string|null, location_id: string|null, borrowed: bool|null, out_of_service: bool|null, sort: string, direction: 'asc'|'desc', per_page: int}  $filters
     * @return LengthAwarePaginator<int, InventoryItem>
     */
    public function paginateItems(Household $household, array $filters): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = InventoryItem::query()
            ->where('household_id', $household->id)
            ->with($this->itemRelations());

        $state = $filters['state'];
        if ($state === 'archived') {
            $query->archived();
        } elseif ($state === 'all') {
            // no lifecycle filter
        } elseif ($state === 'out_of_service') {
            $query->active()->whereHas('incidents', fn (Builder $incidents): Builder => $incidents
                ->where('status', 'open')
                ->where('impact', 'out_of_service'));
        } elseif ($state === 'borrowed') {
            $query->active()->whereHas('loans', fn (Builder $loans): Builder => $loans
                ->whereNull('returned_at')
                ->whereColumn('returned_quantity', '<', 'quantity'));
        } elseif ($state === 'low_stock') {
            $query->active()->whereHas('restockRule', fn (Builder $rules): Builder => $rules->where('alerts_enabled', true));
        } else {
            $query->active();
        }

        if ($filters['search'] !== '') {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $nested) use ($search): void {
                $nested->where('name', 'like', $search)
                    ->orWhere('code', 'like', $search)
                    ->orWhere('barcode', 'like', $search)
                    ->orWhere('serial_number', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }
        if ($filters['category_id'] !== null) {
            $query->where('category_id', $filters['category_id']);
        }
        if ($filters['condition'] !== null) {
            $query->where('condition', $filters['condition']);
        }
        if ($filters['location_id'] !== null) {
            $locationId = $filters['location_id'];
            $query->where(function (Builder $nested) use ($locationId): void {
                $nested->whereHas('lots', fn (Builder $lots): Builder => $lots
                    ->where('location_id', $locationId)
                    ->where('quantity', '>', 0))
                    ->orWhereHas('units', fn (Builder $units): Builder => $units->where('location_id', $locationId));
            });
        }
        if ($filters['borrowed'] !== null) {
            $borrowed = $filters['borrowed'];
            $query->whereHas('loans', fn (Builder $loans): Builder => $loans
                ->whereNull('returned_at')
                ->whereColumn('returned_quantity', '<', 'quantity'), $borrowed ? '>=' : '<', 1);
        }
        if ($filters['out_of_service'] !== null) {
            if ($filters['out_of_service']) {
                $query->whereHas('incidents', fn (Builder $incidents): Builder => $incidents
                    ->where('status', 'open')
                    ->where('impact', 'out_of_service'));
            } else {
                $query->whereDoesntHave('incidents', fn (Builder $incidents): Builder => $incidents
                    ->where('status', 'open')
                    ->where('impact', 'out_of_service'));
            }
        }

        return $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderBy('id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    /**
     * @return list<string>
     */
    private function itemRelations(): array
    {
        return [
            'category',
            'lots.location',
            'units',
            'photos',
            'loans',
            'incidents',
            'warranties',
            'maintenanceTasks',
            'ownerMember.user',
        ];
    }

    /**
     * Inventory dashboard KPIs for the main and storage pages.
     *
     * @return array<string, int>
     */
    public function stats(Household $household): array
    {
        $itemsQuery = InventoryItem::query()->where('household_id', $household->id);
        $itemsCount = (clone $itemsQuery)->active()->count();
        $archivedCount = (clone $itemsQuery)->archived()->count();

        $locationTypes = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->pluck('type');
        $locationsCount = $locationTypes->count();
        $boxesCount = $locationTypes->filter(fn (mixed $type): bool => $type === InventoryLocationType::Box || $type === InventoryLocationType::Box->value)->count();

        $today = Carbon::today();
        $warranties = InventoryWarranty::query()
            ->forHousehold($household->id)
            ->active()
            ->whereHas('item', fn (Builder $items): Builder => $items->active())
            ->get();
        $warrantiesExpiring = $warranties->filter(function (InventoryWarranty $warranty) use ($today): bool {
            if ($warranty->expires_at === null || $warranty->expires_at->lt($today)) {
                return false;
            }

            return $warranty->expires_at->lte($today->copy()->addDays((int) $warranty->reminder_days_before));
        })->count();
        $warrantiesExpired = $warranties->filter(fn (InventoryWarranty $warranty): bool => $warranty->expires_at !== null && $warranty->expires_at->lt($today))->count();

        $tasks = InventoryMaintenanceTask::query()
            ->forHousehold($household->id)
            ->active()
            ->whereHas('item', fn (Builder $items): Builder => $items->active())
            ->get();
        $maintenanceDue = $tasks->filter(function (InventoryMaintenanceTask $task): bool {
            if ($task->next_due_at === null) {
                return false;
            }

            return $task->next_due_at->lte(now()->addDays((int) $task->reminder_days_before));
        })->count();
        $maintenanceOverdue = $tasks->filter(fn (InventoryMaintenanceTask $task): bool => $task->next_due_at !== null && $task->next_due_at->lt(now()))->count();

        $openIncidents = InventoryIncident::query()
            ->forHousehold($household->id)
            ->open()
            ->whereHas('item', fn (Builder $items): Builder => $items->active())
            ->count();

        $lowStock = InventoryRestockRule::query()
            ->forHousehold($household->id)
            ->alertsEnabled()
            ->with('item.units')
            ->get()
            ->filter(fn (InventoryRestockRule $rule): bool => $rule->item->isActive()
                && $rule->triggersLowStock($rule->item->totalStock()))
            ->count();

        $activeLoans = InventoryLoan::query()
            ->forHousehold($household->id)
            ->active()
            ->get();
        $overdueLoans = $activeLoans->filter(fn (InventoryLoan $loan): bool => $loan->isOverdue())->count();

        return [
            'items_count' => $itemsCount,
            'archived_items_count' => $archivedCount,
            'locations_count' => $locationsCount,
            'boxes_count' => $boxesCount,
            'warranties_count' => $warranties->count(),
            'warranties_expiring_count' => $warrantiesExpiring,
            'warranties_expired_count' => $warrantiesExpired,
            'warranties_maintenance_count' => $warranties->count() + $tasks->count(),
            'maintenance_due_count' => $maintenanceDue,
            'maintenance_overdue_count' => $maintenanceOverdue,
            'open_incidents_count' => $openIncidents,
            'low_stock_count' => $lowStock,
            'incidents_low_stock_count' => $openIncidents + $lowStock,
            'active_loans_count' => $activeLoans->count(),
            'overdue_loans_count' => $overdueLoans,
        ];
    }

    /**
     * Storage workspace counters.
     *
     * @return array{locations_count: int, boxes_count: int, rooms_count: int, containers_count: int}
     */
    public function storageStats(Household $household): array
    {
        $types = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->pluck('type')
            ->map(fn (mixed $type): string => $type instanceof InventoryLocationType ? $type->value : (string) $type);

        $containerTypes = ['cupboard', 'shelf', 'tray', 'drawer', 'box', 'garage', 'storage'];

        return [
            'locations_count' => $types->count(),
            'boxes_count' => $types->filter(fn (string $type): bool => $type === 'box')->count(),
            'rooms_count' => $types->filter(fn (string $type): bool => $type === 'room')->count(),
            'containers_count' => $types->filter(fn (string $type): bool => in_array($type, $containerTypes, true))->count(),
        ];
    }
}
