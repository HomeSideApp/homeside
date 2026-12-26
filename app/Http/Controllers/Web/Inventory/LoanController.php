<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryLoan;
use App\Actions\Inventory\ReturnInventoryLoan;
use App\Data\Inventory\CreateInventoryLoanData;
use App\Data\Inventory\ReturnInventoryLoanData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\CreateInventoryLoanRequest;
use App\Http\Requests\Inventory\ReturnInventoryLoanRequest;
use App\Http\Resources\Inventory\InventoryLoanResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Services\Inventory\InventoryLoanStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the loans and returns page and registers loan/return mutations.
 */
final class LoanController extends Controller
{
    use InteractsWithInventoryWeb;

    public function index(Request $request, Household $household): Response
    {
        $user = $this->authenticatedUser($request);
        $props = $this->props();

        $activeLoans = InventoryLoan::query()
            ->forHousehold($household->id)
            ->active()
            ->with($this->loanRelations())
            ->orderByDesc('loaned_at')
            ->orderByDesc('id')
            ->get();

        $recentReturns = InventoryLoan::query()
            ->forHousehold($household->id)
            ->whereNotNull('returned_at')
            ->with($this->loanRelations())
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $loanableItems = array_values(array_filter(
            $props->pickerItems($household, $request),
            fn (array $item): bool => (float) ($item['available_quantity'] ?? 0) > 0,
        ));

        return Inertia::render('inventory/Loans', [
            'household' => $props->household($household),
            'active_loans' => InventoryLoanResource::collection($activeLoans)->resolve($request),
            'recent_returns' => InventoryLoanResource::collection($recentReturns)->resolve($request),
            'loanable_items' => $loanableItems,
            'contacts' => $props->personalContacts($user),
            'stats' => app(InventoryLoanStats::class)->forHousehold($household->id),
            'can' => $props->can($user, $household),
        ]);
    }

    public function store(
        CreateInventoryLoanRequest $request,
        Household $household,
        CreateInventoryLoan $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $item = InventoryItem::query()
            ->where('household_id', $household->id)
            ->find($validated['inventory_item_id']);
        abort_unless($item instanceof InventoryItem, 404);

        $action->execute(
            $item,
            CreateInventoryLoanData::fromArray($validated),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.loan_created'));

        return to_route('households.inventory.loans.index', $household);
    }

    public function return(
        ReturnInventoryLoanRequest $request,
        Household $household,
        InventoryLoan $loan,
        ReturnInventoryLoan $action,
    ): RedirectResponse {
        $item = $loan->item;
        $this->assertItemBelongsToHousehold($household, $item);

        $action->execute(
            $loan,
            ReturnInventoryLoanData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.loan_returned'));

        return to_route('households.inventory.loans.index', $household);
    }
}
