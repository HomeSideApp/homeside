<?php

namespace App\Actions\Inventory;

use App\Actions\Economy\CreateEconomicTransaction;
use App\Data\Economy\CreateEconomicTransactionData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Resolves an existing household economic transaction or creates a shared expense from a new_expense payload.
 */
final class ResolveInventoryEconomyLink
{
    public function __construct(private readonly CreateEconomicTransaction $createTransaction) {}

    public function execute(
        Household $household,
        User $actor,
        ?InventoryEconomyLinkData $link,
        ?int $fallbackCostMinor = null,
        ?string $fallbackCurrency = null,
        ?string $fallbackTitle = null,
        ?CarbonInterface $fallbackDate = null,
    ): ?string {
        if ($link === null) {
            return null;
        }

        if ($link->economicTransactionId !== null && $link->newExpense !== null) {
            throw ValidationException::withMessages([
                'economic_transaction_id' => __('inventory.validation.economy_link_exclusive'),
            ]);
        }

        $currency = $fallbackCurrency !== null ? strtoupper($fallbackCurrency) : null;

        if ($link->economicTransactionId !== null) {
            $transaction = EconomicTransaction::query()
                ->where('household_id', $household->id)
                ->whereKey($link->economicTransactionId)
                ->visibleToMember($actor->id)
                ->first();

            if ($transaction === null) {
                throw ValidationException::withMessages([
                    'economic_transaction_id' => __('inventory.validation.economic_transaction_invalid'),
                ]);
            }

            if ($currency !== null && strtoupper($transaction->currency) !== $currency) {
                throw ValidationException::withMessages([
                    'currency' => __('inventory.validation.currency_mismatch'),
                ]);
            }

            return $transaction->id;
        }

        $expense = $link->newExpense;
        if ($expense === null) {
            return null;
        }

        if ($expense->amountMinor <= 0) {
            throw ValidationException::withMessages([
                'new_expense.amount' => __('inventory.validation.economy_amount_required'),
            ]);
        }

        $expenseCurrency = $expense->currency ?? $currency ?? 'EUR';
        if ($currency !== null && strtoupper($expenseCurrency) !== $currency) {
            throw ValidationException::withMessages([
                'new_expense.currency' => __('inventory.validation.currency_mismatch'),
            ]);
        }

        if (! app(HouseholdAccess::class)->allows($actor, $household, 'economy', true)) {
            throw ValidationException::withMessages([
                'new_expense' => __('inventory.validation.economy_write_required'),
            ]);
        }

        $member = HouseholdMember::query()
            ->where('household_id', $household->id)
            ->where('user_id', $actor->id)
            ->first();

        if ($member === null) {
            throw ValidationException::withMessages([
                'new_expense' => __('inventory.validation.economy_member_required'),
            ]);
        }

        $title = $expense->title ?? $fallbackTitle ?? __('inventory.activity.economy_link_expense');
        $occurredAt = $expense->occurredAt ?? ($fallbackDate !== null ? Carbon::instance($fallbackDate) : Carbon::now());

        $transaction = $this->createTransaction->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => $title,
                'amount_minor' => $expense->amountMinor,
                'currency' => $expenseCurrency,
                'category_id' => $expense->categoryId,
                'occurred_at' => $occurredAt->toDateTimeString(),
                'notes' => $expense->notes,
                'participants' => [[
                    'household_member_id' => $member->id,
                    'split_type' => 'percentage',
                    'percentage' => 100,
                ]],
            ]),
            $household,
            $actor,
        );

        return $transaction->id;
    }
}
