<?php

namespace App\Http\Controllers\Web;

use App\Actions\Economy\GetPersonalEconomyOverview;
use App\Actions\Economy\GetPersonalTotalsStats;
use App\Actions\Economy\ListEconomicTransactions;
use App\Actions\Economy\ListExternalReimbursements;
use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Models\Category;
use App\Models\EconomicTransaction;
use App\Models\EconomicTransactionParticipant;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

final class PersonalEconomyOverviewController extends Controller
{
    /**
     * Display the authenticated user's private transactions and cross-household totals.
     *
     * @param  Request  $request  The incoming HTTP request containing optional transaction filters.
     * @param  ListEconomicTransactions  $list  The action used to query the user's visible transactions.
     * @param  GetPersonalTotalsStats  $totals  The action used to calculate the user's personal totals.
     * @return Response The Inertia personal economy overview response.
     */
    public function index(Request $request, ListEconomicTransactions $list, GetPersonalTotalsStats $totals): Response
    {
        $user = $this->authenticatedUser($request);
        $overview = (new GetPersonalEconomyOverview)->execute($user);

        return Inertia::render('economy/PersonalIndex', [
            'transactions' => EconomicTransactionResource::collection(
                $list->executePersonal($user, $request->all())
            ),
            'totals' => $totals->execute($user, $request->input('period')),
            'filters' => $request->only(['type', 'from', 'to', 'search', 'perPage']),
            'summary' => $this->economySummary($this->authenticatedUser($request)),
            'currency' => $overview['currency'],
            'external_reimbursements' => (new ListExternalReimbursements)->execute($user),
        ]);
    }

    /**
     * Build the current month balance summary and category distribution for the personal scope.
     *
     * Expenses include the user's own expenses and their participation in shared expenses created
     * by others. Transactions have no category column, so the distribution groups expenses by
     * their place, leaving movements without a place uncategorized.
     *
     * @return array{period: string, expenses_minor: int, income_minor: int, balance_minor: int, categories: list<array{name: string|null, total_minor: int, percentage: float}>}
     */
    private function economySummary(User $user): array
    {
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $access = app(HouseholdAccess::class);
        $memberships = $access->memberships($user)->whereIn('household_id', $access->householdIds($user, 'economy'));
        $membershipIds = $memberships->pluck('id');
        $householdIds = $memberships->pluck('household_id');

        $ownTransactions = EconomicTransaction::query()
            ->where('created_by', $user->id)
            ->where(function ($query) use ($householdIds): void {
                $query->whereNull('household_id')
                    ->orWhereIn('household_id', $householdIds);
            })
            ->effectiveOccurredBetween($start, $end)
            ->get(['type', 'place', 'amount_minor', 'currency', 'category_id']);

        $participations = EconomicTransactionParticipant::query()
            ->whereIn('household_member_id', $membershipIds)
            ->whereHas('transaction', function ($query) use ($user, $householdIds, $start, $end): void {
                $query->where('created_by', '!=', $user->id)
                    ->where('type', TransactionType::Expense)
                    ->where('scope', TransactionScope::Shared)
                    ->whereIn('household_id', $householdIds)
                    ->effectiveOccurredBetween($start, $end);
            })
            ->with('transaction:id,place,amount_minor,currency,category_id')
            ->get(['transaction_id', 'amount_minor']);

        $ownExpenses = $ownTransactions->where('type', TransactionType::Expense);
        $expensesMinor = (int) $ownExpenses->sum('amount_minor')
            + (int) $participations->sum('amount_minor');
        $incomeMinor = (int) $ownTransactions->where('type', TransactionType::Income)->sum('amount_minor');
        $categoryTotals = [];
        $byCategoryTotals = [];

        foreach ($ownExpenses as $transaction) {
            $place = trim((string) ($transaction->place ?? ''));
            $key = $place === '' ? '__uncategorized__' : 'place:'.$place;
            $categoryTotals[$key] = ($categoryTotals[$key] ?? 0) + (int) $transaction->amount_minor;
            $categoryKey = $transaction->category_id ?? '__uncategorized__';
            $byCategoryTotals[$categoryKey] = ($byCategoryTotals[$categoryKey] ?? 0) + (int) $transaction->amount_minor;
        }

        foreach ($participations as $participation) {
            $place = trim((string) ($participation->transaction->place ?? ''));
            $key = $place === '' ? '__uncategorized__' : 'place:'.$place;
            $categoryTotals[$key] = ($categoryTotals[$key] ?? 0) + (int) $participation->amount_minor;
            $categoryKey = $participation->transaction->category_id ?? '__uncategorized__';
            $byCategoryTotals[$categoryKey] = ($byCategoryTotals[$categoryKey] ?? 0) + (int) $participation->amount_minor;
        }

        return [
            'period' => Carbon::now()->format('Y-m'),
            'expenses_minor' => $expensesMinor,
            'income_minor' => $incomeMinor,
            'balance_minor' => $incomeMinor - $expensesMinor,
            'categories' => $this->categoryDistribution($categoryTotals, $expensesMinor),
            'by_category' => $this->byCategoryDistribution($byCategoryTotals, $expensesMinor),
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
     * Turn category totals into the monthly distribution payload.
     *
     * @param  array<string, int>  $totals  The accumulated expense totals keyed by category id or token.
     * @param  int  $expensesMinor  The total expenses used to compute each percentage.
     * @return list<array{category_id: string|null, name: string|null, color: string|null, amount_minor: int, percentage: float}>
     */
    private function byCategoryDistribution(array $totals, int $expensesMinor): array
    {
        if ($expensesMinor <= 0) {
            return [];
        }

        $categoryIds = array_values(array_filter(array_keys($totals), fn ($key): bool => $key !== '__uncategorized__'));
        $categories = Category::query()->whereIn('id', $categoryIds)->get()->keyBy('id');
        $rows = [];

        foreach ($totals as $categoryId => $totalMinor) {
            $category = $categoryId === '__uncategorized__' ? null : $categories->get($categoryId);
            $rows[] = [
                'category_id' => $categoryId === '__uncategorized__' ? null : (string) $categoryId,
                'name' => $category?->localized('name'),
                'color' => $category?->color,
                'amount_minor' => (int) $totalMinor,
                'percentage' => round((int) $totalMinor / $expensesMinor * 100, 1),
            ];
        }

        usort($rows, fn (array $left, array $right): int => $right['amount_minor'] <=> $left['amount_minor']);

        return $rows;
    }
}
