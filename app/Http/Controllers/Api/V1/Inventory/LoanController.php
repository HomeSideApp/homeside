<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CreateInventoryLoan;
use App\Actions\Inventory\ReturnInventoryLoan;
use App\Data\Inventory\CreateInventoryLoanData;
use App\Data\Inventory\ReturnInventoryLoanData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CreateInventoryLoanRequest;
use App\Http\Requests\Inventory\ReturnInventoryLoanRequest;
use App\Http\Resources\Inventory\InventoryLoanResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Services\Inventory\InventoryLoanStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LoanController extends Controller
{
    use InteractsWithInventoryApi;

    public function index(Request $request, Household $household): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'returned', 'overdue', 'all'])],
            'item_id' => ['nullable', 'uuid'],
            'contact_id' => ['nullable', 'uuid'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = InventoryLoan::query()
            ->forHousehold($household->id)
            ->with([
                'contact',
                'creator',
                'item.category',
                'item.lots.location',
                'item.units',
                'item.photos',
                'item.loans',
                'item.incidents',
                'item.warranties',
                'item.maintenanceTasks',
                'item.ownerMember.user',
            ]);

        $status = $filters['status'] ?? 'all';
        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'returned') {
            $query->whereNotNull('returned_at');
        } elseif ($status === 'overdue') {
            $query->overdue();
        }

        if (isset($filters['item_id'])) {
            $query->where('inventory_item_id', $filters['item_id']);
        }
        if (isset($filters['contact_id'])) {
            $query->where('contact_id', $filters['contact_id']);
        }
        if (isset($filters['search']) && $filters['search'] !== '') {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($nested) use ($search): void {
                $nested->where('borrower_name', 'like', $search)
                    ->orWhereHas('contact', fn ($contact) => $contact->where('display_name', 'like', $search));
            });
        }

        $paginator = $query
            ->orderByDesc('loaned_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $payload = InventoryLoanResource::collection($paginator)->response()->getData(true);
        $payload['stats'] = app(InventoryLoanStats::class)->forHousehold($household->id);

        return response()->json($payload);
    }

    public function store(
        CreateInventoryLoanRequest $request,
        Household $household,
        CreateInventoryLoan $action,
    ): JsonResponse {
        $validated = $request->validated();
        $item = InventoryItem::query()
            ->where('household_id', $household->id)
            ->find($validated['inventory_item_id']);
        abort_unless($item instanceof InventoryItem, 404);
        $loan = $action->execute(
            $item,
            CreateInventoryLoanData::fromArray($validated),
            $this->authenticatedUser($request),
        );

        return InventoryLoanResource::make($this->loadLoan($loan))
            ->response()
            ->setStatusCode(201);
    }

    public function return(
        ReturnInventoryLoanRequest $request,
        Household $household,
        InventoryLoan $loan,
        ReturnInventoryLoan $action,
    ): InventoryLoanResource {
        abort_unless($loan->item->household_id === $household->id, 404);
        $returned = $action->execute(
            $loan,
            ReturnInventoryLoanData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryLoanResource($this->loadLoan($returned));
    }
}
