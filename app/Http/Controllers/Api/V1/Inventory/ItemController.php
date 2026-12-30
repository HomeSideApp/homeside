<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\AdjustInventoryStock;
use App\Actions\Inventory\ArchiveInventoryItem;
use App\Actions\Inventory\CreateInventoryItem;
use App\Actions\Inventory\IndividualizeInventoryUnits;
use App\Actions\Inventory\MoveInventoryItem;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Data\Inventory\AdjustInventoryStockData;
use App\Data\Inventory\IndividualizeInventoryUnitsData;
use App\Data\Inventory\InventoryArchiveData;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\InventoryItemDetailsData;
use App\Data\Inventory\MoveInventoryItemData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryStockRequest;
use App\Http\Requests\Inventory\ArchiveInventoryItemRequest;
use App\Http\Requests\Inventory\IndividualizeInventoryUnitsRequest;
use App\Http\Requests\Inventory\MoveInventoryItemRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Http\Resources\Inventory\InventoryItemResource;
use App\Http\Resources\Inventory\InventoryItemUnitResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Services\Inventory\InventoryItemStateFilter;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

final class ItemController extends Controller
{
    use InteractsWithInventoryApi;

    public function index(Request $request, Household $household): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'uuid'],
            'state' => ['nullable', Rule::in(InventoryItemStateFilter::STATES)],
            'lifecycle_status' => ['nullable', Rule::in(['active', 'archived', 'all'])],
            'condition' => ['nullable', Rule::in(['new', 'good', 'fair', 'needs_repair', 'out_of_service'])],
            'owner_type' => ['nullable', Rule::in(['household', 'member'])],
            'owner_member_id' => ['nullable', 'uuid'],
            'tag' => ['nullable', 'string', 'max:50'],
            'borrowed' => ['nullable', 'boolean'],
            'out_of_service' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['name', 'code', 'created_at', 'updated_at', 'quantity', 'archived_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = InventoryItem::query()
            ->where('household_id', $household->id)
            ->with([
                'category',
                'lots.location',
                'units',
                'photos',
                'loans',
                'taskIncidents',
                'tasks',
                'warranties',
                'ownerMember.user',
            ]);

        $state = $filters['state'] ?? $filters['lifecycle_status'] ?? 'active';
        app(InventoryItemStateFilter::class)->apply($query, $state);

        if (isset($filters['search']) && $filters['search'] !== '') {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($nested) use ($search): void {
                $nested->where('name', 'like', $search)
                    ->orWhere('code', 'like', $search)
                    ->orWhere('barcode', 'like', $search)
                    ->orWhere('serial_number', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['location_id'])) {
            $locationId = $filters['location_id'];
            $query->where(function ($nested) use ($locationId): void {
                $nested->whereHas('lots', fn ($lots) => $lots
                    ->where('location_id', $locationId)
                    ->where('quantity', '>', 0))
                    ->orWhereHas('units', fn ($units) => $units->where('location_id', $locationId));
            });
        }

        if (isset($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }
        if (isset($filters['owner_type'])) {
            $query->where('owner_type', $filters['owner_type']);
        }
        if (isset($filters['owner_member_id'])) {
            $query->where('owner_member_id', $filters['owner_member_id']);
        }
        if (isset($filters['tag']) && $filters['tag'] !== '') {
            $query->whereJsonContains('tags', $filters['tag']);
        }
        if (array_key_exists('borrowed', $filters) && $filters['borrowed'] !== null) {
            $borrowed = filter_var($filters['borrowed'], FILTER_VALIDATE_BOOL);
            $query->whereHas('loans', fn ($loans) => $loans
                ->whereNull('returned_at')
                ->whereColumn('returned_quantity', '<', 'quantity'), $borrowed ? '>=' : '<', 1);
        }
        if (array_key_exists('out_of_service', $filters) && $filters['out_of_service'] !== null) {
            $outOfService = filter_var($filters['out_of_service'], FILTER_VALIDATE_BOOL);
            if ($outOfService) {
                $query->whereHas('taskIncidents', fn ($incidents) => $incidents
                    ->where('status', 'open')
                    ->where('operational_status', 'out_of_service'));
            } else {
                $query->whereDoesntHave('taskIncidents', fn ($incidents) => $incidents
                    ->where('status', 'open')
                    ->where('operational_status', 'out_of_service'));
            }
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';
        $paginator = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return InventoryItemResource::collection($paginator);
    }

    public function store(
        StoreInventoryItemRequest $request,
        Household $household,
        CreateInventoryItem $action,
    ): JsonResponse {
        $validated = $request->validated();
        $item = $action->execute(
            $household,
            InventoryItemData::fromArray($validated),
            $this->authenticatedUser($request),
            InventoryItemDetailsData::fromArray($validated),
        );

        return (new InventoryItemDetailResource($this->loadItemDetail($item)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Household $household, InventoryItem $item): InventoryItemDetailResource
    {
        $this->assertHouseholdMatches($household, $item->household_id);

        return new InventoryItemDetailResource($this->loadItemDetail($item));
    }

    public function update(
        UpdateInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        UpdateInventoryItem $action,
    ): InventoryItemDetailResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        $updated = $action->execute(
            $item,
            InventoryItemData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryItemDetailResource($this->loadItemDetail($updated));
    }

    public function archive(
        ArchiveInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        ArchiveInventoryItem $action,
    ): InventoryItemDetailResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        $archived = $action->execute(
            $item,
            InventoryArchiveData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryItemDetailResource($this->loadItemDetail($archived));
    }

    public function move(
        MoveInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        MoveInventoryItem $action,
    ): InventoryItemDetailResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        $moved = $action->execute(
            $item,
            MoveInventoryItemData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryItemDetailResource($this->loadItemDetail($moved));
    }

    public function individualize(
        IndividualizeInventoryUnitsRequest $request,
        Household $household,
        InventoryItem $item,
        IndividualizeInventoryUnits $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $units = $action->execute(
            $item,
            IndividualizeInventoryUnitsData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        foreach ($units as $unit) {
            $unit->setRelation('item', $item);
        }
        $detail = $this->loadItemDetail($item);

        return response()->json([
            'data' => InventoryItemUnitResource::collection($units)->resolve($request),
            'meta' => [
                'item' => (new InventoryItemDetailResource($detail))->resolve($request),
            ],
        ], 201);
    }

    public function stock(
        AdjustInventoryStockRequest $request,
        Household $household,
        InventoryItem $item,
        AdjustInventoryStock $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $result = $action->execute(
            $item,
            AdjustInventoryStockData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return response()->json([
            'data' => (new InventoryItemDetailResource($this->loadItemDetail($result->item)))->resolve($request),
            'adjustment' => [
                'previous_total' => $result->previousTotal,
                'new_total' => $result->newTotal,
                'low_stock' => $result->lowStock,
                'added_to_list' => $result->addedToList,
                'list_item_id' => $result->listItemId,
                'list_name' => $result->listName,
            ],
        ]);
    }

    public function qr(
        Request $request,
        Household $household,
        InventoryItem $item,
        QrCodeGenerator $qr,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);

        return response()->json([
            'data' => $this->qrPayload(
                $request,
                'item',
                $item->code,
                $qr->itemPayload($item->code),
                route('api.v1.households.inventory.items.qr', [
                    'household' => $household,
                    'item' => $item,
                ]),
            ),
        ]);
    }
}
