<?php

namespace App\Http\Controllers\Web;

use App\Actions\Economy\CloseSettlementCycle;
use App\Actions\Economy\ComputeSettlementBalances;
use App\Actions\Economy\ListExternalReimbursements;
use App\Actions\Economy\MarkExternalReimbursementPaid;
use App\Actions\Economy\MarkSettlementPaymentPaid;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\SettlementCycle;
use App\Models\SettlementPayment;
use App\Support\HouseholdAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the household settlement page and its close and mark-paid actions.
 */
final class SettlementController extends Controller
{
    /**
     * Show the settlement page of a household.
     */
    public function index(
        Request $request,
        Household $household,
        ComputeSettlementBalances $balances,
        ListExternalReimbursements $reimbursements,
    ): Response {
        $user = $this->authenticatedUser($request);
        $isAdmin = app(HouseholdAccess::class)->manages($user, $household);
        $membershipId = HouseholdMember::query()
            ->where('household_id', $household->id)
            ->where('user_id', $user->id)
            ->value('id');

        $open = SettlementCycle::query()
            ->forHousehold($household->id)
            ->open()
            ->orderByDesc('opened_at')
            ->first();

        if ($open !== null) {
            $openCycle = [
                'id' => $open->id,
                'opened_at' => $open->opened_at->toISOString(),
            ];
        } else {
            $lastClosedAt = SettlementCycle::query()
                ->forHousehold($household->id)
                ->closed()
                ->orderByDesc('closed_at')
                ->value('closed_at');
            $openedAt = $lastClosedAt !== null
                ? Carbon::parse($lastClosedAt)
                : ($household->created_at ?? now());

            $openCycle = [
                'id' => null,
                'opened_at' => $openedAt->toISOString(),
            ];
        }

        /** @var Collection<int, SettlementCycle> $closedCycles */
        $closedCycles = SettlementCycle::query()
            ->forHousehold($household->id)
            ->closed()
            ->with([
                'payments',
                'transactions:id,settlement_cycle_id,currency,amount_minor',
            ])
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->get();

        $latestClosed = $closedCycles->first();
        $lastClosedCycle = $latestClosed !== null
            ? $this->formatClosedCycle($latestClosed, includeCurrenciesKey: true)
            : null;

        $history = $closedCycles
            ->map(fn (SettlementCycle $cycle): array => $this->formatClosedCycle($cycle, includeCurrenciesKey: false))
            ->values()
            ->all();

        $computed = $balances->execute($household, $open);
        $computedByCurrency = collect($computed['currencies'])->keyBy('currency');

        $pendingByCurrency = EconomicTransaction::query()
            ->where('household_id', $household->id)
            ->where('scope', TransactionScope::Shared)
            ->where('type', TransactionType::Expense)
            ->where('payment_status', TransactionPaymentStatus::Pending)
            ->selectRaw('currency, COUNT(*) as expenses_count, SUM(amount_minor) as total_minor')
            ->groupBy('currency')
            ->get()
            ->keyBy('currency');

        $commonAccountByCurrency = EconomicTransaction::query()
            ->where('household_id', $household->id)
            ->where('scope', TransactionScope::Shared)
            ->where('type', TransactionType::Expense)
            ->whereHas('account', fn ($query) => $query->whereNotNull('household_id'))
            ->with('account')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('currency');

        $paymentCurrencies = $latestClosed?->payments->pluck('currency')->all() ?? [];
        $closedTransactionCurrencies = $latestClosed?->transactions->pluck('currency')->all() ?? [];

        $currencyCodes = collect([
            ...array_keys($computedByCurrency->all()),
            ...array_keys($pendingByCurrency->all()),
            ...array_keys($commonAccountByCurrency->all()),
            ...$paymentCurrencies,
            ...$closedTransactionCurrencies,
        ])->filter(fn (mixed $currency): bool => is_string($currency) && $currency !== '')
            ->unique()
            ->sort()
            ->values();

        $currencies = [];
        $flatExpectedPayments = [];

        foreach ($currencyCodes as $currency) {
            /** @var array<string, mixed>|null $bucket */
            $bucket = $computedByCurrency->get($currency);
            $balanceRows = [];

            if (is_array($bucket)) {
                foreach ($bucket['balances'] as $row) {
                    $balanceRows[] = [
                        'key' => (string) $row['key'],
                        'name' => (string) $row['name'],
                        'is_external' => ($row['type'] ?? 'member') === 'external',
                        'paid_minor' => (int) ($row['paid_minor'] ?? 0),
                        'share_minor' => (int) ($row['share_minor'] ?? 0),
                        'net_minor' => (int) ($row['net_minor'] ?? 0),
                    ];
                }
            }

            $expectedPayments = [];
            if (is_array($bucket)) {
                foreach ($balances->greedyPayments($bucket, $currency) as $payment) {
                    $expectedPayments[] = [
                        'id' => null,
                        'from_name' => (string) $payment['from_name'],
                        'to_name' => (string) $payment['to_name'],
                        'from_is_external' => (bool) $payment['from_external'],
                        'to_is_external' => (bool) $payment['to_external'],
                        'amount_minor' => (int) $payment['amount_minor'],
                        'currency' => $currency,
                        'status' => 'pending',
                        'can_mark_paid' => false,
                        'description' => null,
                    ];
                }
            }

            $payments = $latestClosed !== null
                ? $latestClosed->payments
                    ->where('currency', $currency)
                    ->map(fn (SettlementPayment $payment): array => [
                        'id' => $payment->id,
                        'from_name' => $payment->from_name,
                        'to_name' => $payment->to_name,
                        'from_is_external' => (bool) $payment->from_external,
                        'to_is_external' => (bool) $payment->to_external,
                        'amount_minor' => (int) $payment->amount_minor,
                        'currency' => $payment->currency,
                        'status' => $payment->status->value,
                        'can_mark_paid' => $this->canMarkPaid($payment, $isAdmin, $membershipId),
                        'description' => $payment->description,
                    ])
                    ->values()
                    ->all()
                : [];

            $pendingRow = $pendingByCurrency->get($currency);
            $commonRows = collect($commonAccountByCurrency->get($currency, []))
                ->map(fn (EconomicTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'title' => $transaction->title,
                    'account_name' => $transaction->account instanceof EconomicAccount
                        ? $transaction->account->name
                        : '',
                    'occurred_at' => $transaction->occurred_at?->toISOString(),
                    'amount_minor' => (int) $transaction->amount_minor,
                ])
                ->values()
                ->all();

            $currencies[] = [
                'currency' => $currency,
                'liquidable_count' => (int) ($bucket['expenses_count'] ?? 0),
                'total_minor' => (int) ($bucket['total_minor'] ?? 0),
                'balances' => $balanceRows,
                'pending_count' => (int) ($pendingRow->expenses_count ?? 0),
                'pending_amount_minor' => (int) ($pendingRow->total_minor ?? 0),
                'common_account_expenses' => $commonRows,
                'payments' => $payments,
                'expected_payments' => $expectedPayments,
            ];

            $flatExpectedPayments = [...$flatExpectedPayments, ...$expectedPayments];
        }

        $flatPayments = collect($currencies)
            ->flatMap(fn (array $bucket): array => $bucket['payments'])
            ->values()
            ->all();

        return Inertia::render('economy/Settle', [
            'household' => [
                'id' => $household->id,
                'name' => $household->name,
            ],
            'open_cycle' => $openCycle,
            'last_closed_cycle' => $lastClosedCycle,
            'currencies' => $currencies,
            'payments' => $flatPayments,
            'expected_payments' => $flatExpectedPayments,
            'external_reimbursements' => $reimbursements->execute($user, $household),
            'history' => $history,
            'can_close_cycle' => $isAdmin,
            'has_liquidable' => $balances->hasLiquidableExpenses($household),
        ]);
    }

    /**
     * Close the open settlement cycle and redirect back to the settlement page.
     */
    public function close(
        Request $request,
        Household $household,
        CloseSettlementCycle $action,
    ): RedirectResponse {
        try {
            $cycle = $action->execute($household, $this->authenticatedUser($request));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        if ($cycle === null) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('app.toast.settlement_nothing_to_close'),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('app.toast.settlement_closed'),
        ]);

        return back();
    }

    /**
     * Mark a generated settlement payment as paid and redirect back.
     */
    public function markPaymentPaid(
        Request $request,
        Household $household,
        SettlementPayment $payment,
        MarkSettlementPaymentPaid $action,
    ): RedirectResponse {
        abort_unless($payment->household_id === $household->id, 404);

        try {
            $action->execute($payment, $this->authenticatedUser($request));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('app.toast.settlement_payment_marked_paid'),
        ]);

        return back();
    }

    /**
     * Mark a household private external reimbursement as paid and redirect back.
     */
    public function markReimbursementPaid(
        Request $request,
        Household $household,
        EconomicTransaction $transaction,
        MarkExternalReimbursementPaid $action,
    ): RedirectResponse {
        abort_unless($transaction->household_id === $household->id, 404);

        try {
            $action->execute($transaction, $this->authenticatedUser($request));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('app.toast.reimbursement_marked_paid'),
        ]);

        return back();
    }

    /**
     * Mark a personal external reimbursement as paid and redirect back.
     */
    public function markPersonalReimbursementPaid(
        Request $request,
        EconomicTransaction $transaction,
        MarkExternalReimbursementPaid $action,
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        abort_unless($transaction->created_by === $user->id, 403);

        try {
            $action->execute($transaction, $user);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('app.toast.reimbursement_marked_paid'),
        ]);

        return back();
    }

    /**
     * Format a closed settlement cycle and its per-currency totals.
     *
     * @return array<string, mixed>
     */
    private function formatClosedCycle(SettlementCycle $cycle, bool $includeCurrenciesKey): array
    {
        $rows = $cycle->transactions
            ->groupBy('currency')
            ->map(fn (Collection $group, string $currency): array => [
                'currency' => $currency,
                'total_minor' => (int) $group->sum('amount_minor'),
                'expenses_count' => $group->count(),
            ])
            ->sortKeys()
            ->values()
            ->all();

        $formatted = [
            'id' => $cycle->id,
            'opened_at' => $cycle->opened_at->toISOString(),
            'closed_at' => $cycle->closed_at?->toISOString(),
            'close_reason' => $cycle->close_reason?->value,
            'left_member_name' => $cycle->left_member_name,
            'expenses_count' => $cycle->transactions->count(),
        ];

        if ($includeCurrenciesKey) {
            $formatted['currencies'] = $rows;
        } else {
            $formatted['totals'] = $rows;
        }

        return $formatted;
    }

    /**
     * Determine whether the viewer may mark a generated payment as paid.
     */
    private function canMarkPaid(SettlementPayment $payment, bool $isAdmin, ?string $membershipId): bool
    {
        if ($payment->isPaid()) {
            return false;
        }

        if ($isAdmin) {
            return true;
        }

        return $membershipId !== null
            && ! $payment->from_external
            && $payment->from_member_id === $membershipId;
    }
}
