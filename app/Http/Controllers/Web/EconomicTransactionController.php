<?php

namespace App\Http\Controllers\Web;

use App\Actions\Economy\CreateEconomicTransaction;
use App\Actions\Economy\DeleteEconomicTransaction;
use App\Actions\Economy\GetEconomicTransaction;
use App\Actions\Economy\GetEconomyStats;
use App\Actions\Economy\GetPersonalTotalsStats;
use App\Actions\Economy\ListAvailableAccounts;
use App\Actions\Economy\ListEconomicTransactions;
use App\Actions\Economy\UpdateEconomicTransaction;
use App\Data\Economy\CreateEconomicTransactionData;
use App\Data\Economy\UpdateEconomicTransactionData;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEconomicTransactionFormRequest;
use App\Http\Requests\DeleteEconomicTransactionRequest;
use App\Http\Requests\ManageEconomicTransactionRequest;
use App\Http\Requests\ReadEconomyRequest;
use App\Http\Requests\StoreEconomicTransactionRequest;
use App\Http\Requests\UpdateEconomicTransactionRequest;
use App\Http\Requests\ViewEconomicTransactionRequest;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Http\Resources\Households\HouseholdMemberResource;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

final class EconomicTransactionController extends Controller
{
    /**
     * Display the household economy overview and its filtered transaction list.
     *
     * @param  ListEconomicTransactions  $action  The action used to query visible transactions.
     * @return Response The Inertia economy overview response.
     */
    public function index(ReadEconomyRequest $request, ListEconomicTransactions $action): Response
    {
        $household = $this->resolveHousehold($request);

        $transactions = $action->execute($household, $request->user(), [
            'type' => $request->input('type'),
            'scope' => $request->input('scope'),
            'created_by' => $request->input('created_by'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'search' => $request->input('search'),
            'perPage' => $request->input('perPage', 15),
        ]);

        return Inertia::render('economy/Index', [
            'household' => $household,
            'transactions' => EconomicTransactionResource::collection($transactions),
            'filters' => $request->only(['type', 'scope', 'created_by', 'from', 'to', 'search', 'perPage']),
            'stats' => $household !== null
                ? (new GetEconomyStats)->execute($household, $request->user(), $request->input('period'))
                : null,
            'personalTotals' => (new GetPersonalTotalsStats)->execute($request->user()),
            'members' => HouseholdMemberResource::collection($household?->members->load('user') ?? [])->resolve(),
            'summary' => $household !== null
                ? $this->economySummary($household, $this->authenticatedUser($request))
                : $this->emptySummary(),
        ]);
    }

    /**
     * Build the current month balance summary and category distribution for a household.
     *
     * Transactions have no category column, so the distribution groups expenses by their place,
     * leaving movements without a place uncategorized.
     *
     * @return array{period: string, expenses_minor: int, income_minor: int, balance_minor: int, categories: list<array{name: string|null, total_minor: int, percentage: float}>}
     */
    private function economySummary(Household $household, User $user): array
    {
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $transactions = EconomicTransaction::query()
            ->where('household_id', $household->id)
            ->visibleToMember($user->id)
            ->effectiveOccurredBetween($start, $end)
            ->get(['type', 'place', 'amount_minor', 'currency']);

        $expenses = $transactions->where('type', TransactionType::Expense);
        $expensesMinor = (int) $expenses->sum('amount_minor');
        $incomeMinor = (int) $transactions->where('type', TransactionType::Income)->sum('amount_minor');
        $categoryTotals = [];

        foreach ($expenses as $transaction) {
            $place = trim((string) ($transaction->place ?? ''));
            $key = $place === '' ? '__uncategorized__' : 'place:'.$place;
            $categoryTotals[$key] = ($categoryTotals[$key] ?? 0) + (int) $transaction->amount_minor;
        }

        return [
            'period' => Carbon::now()->format('Y-m'),
            'expenses_minor' => $expensesMinor,
            'income_minor' => $incomeMinor,
            'balance_minor' => $incomeMinor - $expensesMinor,
            'categories' => $this->categoryDistribution($categoryTotals, $expensesMinor),
        ];
    }

    /**
     * Build an empty summary for routes without a household context.
     *
     * @return array{period: string, expenses_minor: int, income_minor: int, balance_minor: int, categories: list<array{name: string|null, total_minor: int, percentage: float}>}
     */
    private function emptySummary(): array
    {
        return [
            'period' => Carbon::now()->format('Y-m'),
            'expenses_minor' => 0,
            'income_minor' => 0,
            'balance_minor' => 0,
            'categories' => [],
        ];
    }

    /**
     * Turn category totals into a sorted percentage distribution.
     *
     * @param  array<string, int>  $totals  The accumulated expense totals keyed by category token.
     * @param  int  $expensesMinor  The total expenses used to compute each percentage.
     * @return list<array{name: string|null, total_minor: int, percentage: float}>
     */
    private function categoryDistribution(array $totals, int $expensesMinor): array
    {
        if ($expensesMinor <= 0) {
            return [];
        }

        $categories = [];

        foreach ($totals as $key => $totalMinor) {
            $categories[] = [
                'name' => str_starts_with((string) $key, 'place:') ? substr((string) $key, 6) : null,
                'total_minor' => $totalMinor,
                'percentage' => round($totalMinor / $expensesMinor * 100, 1),
            ];
        }

        usort($categories, fn (array $left, array $right): int => $right['total_minor'] <=> $left['total_minor']);

        return $categories;
    }

    /**
     * Display the transaction creation form for a household or private scope.
     *
     * @return Response The Inertia transaction creation response.
     */
    public function create(CreateEconomicTransactionFormRequest $request): Response
    {
        $household = $this->resolveHousehold($request);

        return Inertia::render('economy/Create', [
            'household' => $household,
            'members' => HouseholdMemberResource::collection($household?->members->load('user') ?? [])->resolve(),
            // The split default is stored per household.
            'splitTypesByHousehold' => $this->splitTypesByHousehold($request),
            'accounts' => $this->availableAccounts($request),
        ]);
    }

    /**
     * Resolve the configured default expense split type of every household the user belongs to.
     *
     * @return array<string, string> The SplitType value keyed by household id.
     */
    private function splitTypesByHousehold(Request $request): array
    {
        $user = $this->authenticatedUser($request);

        if (! $user->households_enabled) {
            return [];
        }

        return $user->households()
            ->with('modules')
            ->get()
            ->mapWithKeys(function (Household $household): array {
                $economyModule = $household->modules->first(
                    fn ($module): bool => $module->module === 'economy',
                );
                $configured = ($economyModule?->settings ?? [])['default_split_type'] ?? null;

                return [
                    $household->id => in_array($configured, ['equal', 'fixed', 'percentage'], true)
                        ? $configured
                        : 'equal',
                ];
            })
            ->all();
    }

    /**
     * Persist a new economic transaction and redirect to its detail page.
     *
     * @param  StoreEconomicTransactionRequest  $request  The authorized and validated transaction request.
     * @param  CreateEconomicTransaction  $action  The action used to persist the transaction and its relations.
     * @return RedirectResponse The redirect response to the created transaction.
     */
    public function store(StoreEconomicTransactionRequest $request, CreateEconomicTransaction $action): RedirectResponse
    {
        $household = $this->resolveHousehold($request);
        $data = CreateEconomicTransactionData::fromArray($request->validated());
        $transaction = $action->execute($data, $household, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.transaction_created')]);

        return $this->redirectToTransaction($household, $transaction);
    }

    /**
     * Display an economic transaction and its related details.
     *
     * @param  Household|null  $household  The routed household, when the route is household-scoped.
     * @param  EconomicTransaction  $transaction  The transaction to display.
     * @param  GetEconomicTransaction  $action  The action used to load the transaction details.
     * @return Response The Inertia transaction detail response.
     */
    public function show(ViewEconomicTransactionRequest $request, ?Household $household, EconomicTransaction $transaction, GetEconomicTransaction $action): Response
    {
        $household = $household?->exists ? $household : null;

        return Inertia::render('economy/Show', [
            'household' => $household,
            'transaction' => (new EconomicTransactionResource($action->execute($transaction)))->resolve($request),
        ]);
    }

    /**
     * Display the edit form for an existing economic transaction.
     *
     * @param  Household|null  $household  The routed household, when the route is household-scoped.
     * @param  EconomicTransaction  $transaction  The transaction to edit.
     * @return Response The Inertia transaction edit response.
     */
    public function edit(ManageEconomicTransactionRequest $request, ?Household $household, EconomicTransaction $transaction): Response
    {
        $household = $household?->exists ? $household : null;

        return Inertia::render('economy/Edit', [
            'household' => $household,
            'transaction' => (new EconomicTransactionResource(
                $transaction->load(['creator', 'items', 'taxes', 'participants.householdMember.user', 'sourceDocument', 'account.paymentMethods', 'attachments.uploader'])
            ))->resolve($request),
            'members' => HouseholdMemberResource::collection($household?->members->load('user') ?? [])->resolve(),
            'splitTypesByHousehold' => $this->splitTypesByHousehold($request),
            'accounts' => $this->availableAccounts($request),
        ]);
    }

    /**
     * Apply validated changes to an economic transaction and redirect to its detail page.
     *
     * @param  UpdateEconomicTransactionRequest  $request  The authorized and validated update request.
     * @param  Household|null  $household  The routed household, when the route is household-scoped.
     * @param  EconomicTransaction  $transaction  The transaction to update.
     * @param  UpdateEconomicTransaction  $action  The action used to persist the update and child collections.
     * @return RedirectResponse The redirect response to the updated transaction.
     */
    public function update(UpdateEconomicTransactionRequest $request, ?Household $household, EconomicTransaction $transaction, UpdateEconomicTransaction $action): RedirectResponse
    {
        $household = $household?->exists ? $household : null;
        $data = UpdateEconomicTransactionData::fromArray($request->validated());
        $action->execute($transaction, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.transaction_updated')]);

        return $this->redirectToTransaction($household, $transaction);
    }

    /**
     * Delete an economic transaction and redirect to its owning economy overview.
     *
     * @param  Household|null  $household  The routed household, when the route is household-scoped.
     * @param  EconomicTransaction  $transaction  The transaction to delete.
     * @param  DeleteEconomicTransaction  $action  The action used to delete the transaction.
     * @return RedirectResponse The redirect response to the applicable economy overview.
     */
    public function destroy(DeleteEconomicTransactionRequest $request, ?Household $household, EconomicTransaction $transaction, DeleteEconomicTransaction $action): RedirectResponse
    {
        $household = $household?->exists ? $household : null;
        $action->execute($transaction);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.transaction_deleted')]);

        return $household !== null
            ? to_route('households.economy.index', $household)
            : to_route('economy.me.index');
    }

    /**
     * Resolve the household from the route, if present.
     *
     * @return Household|null The routed household, or null for a private economy route.
     */
    /**
     * Resolve the accounts the authenticated user may assign to a transaction.
     *
     * Only the owner sees their accounts, which keeps the funding source private even when the
     * transaction itself is shared with the household.
     *
     * @return array<int, array<string, mixed>> The serialized active accounts available to the user.
     */
    private function availableAccounts(Request $request): array
    {
        return (new ListAvailableAccounts)->execute($this->authenticatedUser($request), $request);
    }

    /**
     * Resolve the household from the route, if present.
     *
     * @return Household|null The routed household, or null for a private economy route.
     */
    private function resolveHousehold(Request $request): ?Household
    {
        $raw = $request->route('household');

        if ($raw instanceof Household) {
            return $raw;
        }

        return $raw ? Household::findOrFail($raw) : null;
    }

    private function redirectToTransaction(?Household $household, EconomicTransaction $transaction): RedirectResponse
    {
        return $household !== null
            ? to_route('households.economy.show', [$household, $transaction])
            : to_route('economy.me.show', $transaction);
    }
}
