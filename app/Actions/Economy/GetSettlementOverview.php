<?php

namespace App\Actions\Economy;

use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\SettlementCycle;
use App\Models\SettlementPayment;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the household settlement overview payload shared by the web page and the API.
 */
final class GetSettlementOverview
{
    /**
     * @param  ComputeSettlementBalances  $balances  The balance calculator.
     * @param  ListExternalReimbursements  $reimbursements  The private reimbursement lister.
     */
    public function __construct(
        private readonly ComputeSettlementBalances $balances,
        private readonly ListExternalReimbursements $reimbursements,
    ) {}

    /**
     * Build the settlement payload of a household for the given viewer.
     *
     * @param  Household  $household  The household whose settlement overview is built.
     * @param  User  $user  The viewer requesting the overview.
     * @return array<string, mixed> The settlement overview payload.
     */
    public function execute(Household $household, User $user): array
    {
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

        $computed = $this->balances->execute($household, $open);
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
                foreach ($this->balances->greedyPayments($bucket, $currency) as $payment) {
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
                    ->map(fn (SettlementPayment $payment): array => $this->formatPayment($payment, $isAdmin, $membershipId))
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

        return [
            'household' => [
                'id' => $household->id,
                'name' => $household->name,
            ],
            'open_cycle' => $openCycle,
            'last_closed_cycle' => $lastClosedCycle,
            'currencies' => $currencies,
            'payments' => $flatPayments,
            'expected_payments' => $flatExpectedPayments,
            'external_reimbursements' => $this->reimbursements->execute($user, $household),
            'history' => $history,
            'can_close_cycle' => $isAdmin,
            'has_liquidable' => $this->balances->hasLiquidableExpenses($household),
        ];
    }

    /**
     * Format a settlement payment row for the payload.
     *
     * @param  SettlementPayment  $payment  The payment to format.
     * @param  bool  $isAdmin  Whether the viewer is a household administrator.
     * @param  string|null  $membershipId  The viewer membership identifier.
     * @return array<string, mixed> The formatted payment row.
     */
    public function formatPayment(SettlementPayment $payment, bool $isAdmin = false, ?string $membershipId = null): array
    {
        return [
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
        ];
    }

    /**
     * Format a closed settlement cycle and its per-currency totals.
     *
     * @param  SettlementCycle  $cycle  The closed cycle to format.
     * @param  bool  $includeCurrenciesKey  Whether to expose totals under `currencies` instead of `totals`.
     * @return array<string, mixed> The formatted closed cycle payload.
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
     *
     * @param  SettlementPayment  $payment  The payment being inspected.
     * @param  bool  $isAdmin  Whether the viewer is a household administrator.
     * @param  string|null  $membershipId  The viewer membership identifier.
     * @return bool True when the viewer may mark the payment as paid.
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
