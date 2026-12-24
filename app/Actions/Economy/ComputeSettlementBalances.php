<?php

namespace App\Actions\Economy;

use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\SettlementCycle;
use Illuminate\Support\Collection;

/**
 * Computes the per-currency settlement balances of a household.
 *
 * Only liquidable shared expenses enter the balance: shared, expense, paid, belonging to the
 * household, not funded by a household common account and not stamped into a cycle yet.
 */
final class ComputeSettlementBalances
{
    /**
     * Compute the paid/share/net balance of every member and external participant per currency.
     *
     * @param  Household|string  $household  The household model or identifier.
     * @param  SettlementCycle|null  $cycle  The cycle whose identifier should be reported, when known.
     * @return array{
     *     household_id: string,
     *     cycle_id: string|null,
     *     currencies: list<array<string, mixed>>
     * }
     */
    public function execute(Household|string $household, ?SettlementCycle $cycle = null): array
    {
        $householdId = $household instanceof Household ? $household->id : $household;

        $members = HouseholdMember::query()
            ->where('household_id', $householdId)
            ->with('user')
            ->orderBy('id')
            ->get();

        $memberById = $members->keyBy('id');
        $memberByUser = $members->keyBy('user_id');

        $transactions = EconomicTransaction::query()
            ->liquidableForSettlement($householdId)
            ->with([
                'participants.householdMember.user',
                'participants.contact',
                'paidByMember.user',
                'creator',
            ])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        /** @var array<string, array{currency: string, expenses_count: int, total_minor: int, transaction_ids: list<string>, balances: array<string, array<string, mixed>>}> $currencies */
        $currencies = [];

        foreach ($transactions as $transaction) {
            $currency = $transaction->currency;

            if (! isset($currencies[$currency])) {
                $currencies[$currency] = [
                    'currency' => $currency,
                    'expenses_count' => 0,
                    'total_minor' => 0,
                    'transaction_ids' => [],
                    'balances' => $this->seedMemberRows($members),
                ];
            }

            $bucket = &$currencies[$currency];
            $bucket['expenses_count']++;
            $bucket['total_minor'] += (int) $transaction->amount_minor;
            $bucket['transaction_ids'][] = $transaction->id;

            $payerRow = $this->resolvePayerRow($transaction, $memberById, $memberByUser);
            if ($payerRow !== null) {
                $payerKey = $payerRow['key'];
                $this->ensureRow($bucket['balances'], $payerRow);
                $bucket['balances'][$payerKey]['paid_minor'] += (int) $transaction->amount_minor;
            }

            if ($transaction->participants->isEmpty()) {
                if ($payerRow !== null) {
                    $bucket['balances'][$payerRow['key']]['share_minor'] += (int) $transaction->amount_minor;
                }

                continue;
            }

            foreach ($transaction->participants as $participant) {
                if ($participant->household_member_id !== null) {
                    $member = $memberById->get($participant->household_member_id)
                        ?? $participant->householdMember;
                    $row = $this->memberRow($participant->household_member_id, $member?->user->name ?? 'Member', $member?->contact_id, $member?->user_id);
                    $this->ensureRow($bucket['balances'], $row);
                    $bucket['balances'][$row['key']]['share_minor'] += (int) $participant->amount_minor;

                    continue;
                }

                $displayName = trim((string) ($participant->display_name ?? ''));
                if ($displayName === '') {
                    $displayName = trim((string) ($participant->contact->display_name ?? ''));
                }
                if ($displayName === '') {
                    $displayName = __('app.economy.settlement.external_participant');
                }

                $row = $this->externalRow($displayName, $participant->contact_id);
                $this->ensureRow($bucket['balances'], $row);
                if ($bucket['balances'][$row['key']]['contact_id'] === null && $participant->contact_id !== null) {
                    $bucket['balances'][$row['key']]['contact_id'] = $participant->contact_id;
                }
                $bucket['balances'][$row['key']]['share_minor'] += (int) $participant->amount_minor;
            }

            unset($bucket);
        }

        $result = [];
        ksort($currencies);

        foreach ($currencies as $currency => $bucket) {
            $balances = [];
            foreach ($bucket['balances'] as $row) {
                $row['net_minor'] = $row['paid_minor'] - $row['share_minor'];
                $balances[] = $row;
            }

            usort($balances, function (array $left, array $right): int {
                return [$left['type'] === 'external' ? 1 : 0, mb_strtolower($left['name']), $left['key']]
                    <=> [$right['type'] === 'external' ? 1 : 0, mb_strtolower($right['name']), $right['key']];
            });

            $bucket['balances'] = $balances;
            $result[] = $bucket;
        }

        return [
            'household_id' => $householdId,
            'cycle_id' => $cycle?->id,
            'currencies' => $result,
        ];
    }

    /**
     * Determine whether a household has liquidable unsettled expenses.
     *
     * @param  Household|string  $household  The household model or identifier.
     * @return bool True when at least one liquidable expense is waiting to settle.
     */
    public function hasLiquidableExpenses(Household|string $household): bool
    {
        $householdId = $household instanceof Household ? $household->id : $household;

        return EconomicTransaction::query()
            ->liquidableForSettlement($householdId)
            ->exists();
    }

    /**
     * Generate the deterministic greedy debtor-to-creditor transfers for one currency.
     *
     * @param  array{currency?: string, balances: list<array<string, mixed>>}  $currencyBucket  The computed currency bucket.
     * @param  string|null  $currency  The currency code to stamp on the transfers.
     * @return list<array<string, mixed>> The planned transfers sorted deterministically.
     */
    public function greedyPayments(array $currencyBucket, ?string $currency = null): array
    {
        $currency ??= (string) ($currencyBucket['currency'] ?? '');

        $debtors = [];
        $creditors = [];

        foreach ($currencyBucket['balances'] as $row) {
            $net = (int) ($row['net_minor'] ?? ((int) $row['paid_minor'] - (int) $row['share_minor']));

            if ($net < 0) {
                $debtors[] = ['row' => $row, 'remaining' => -$net];
            } elseif ($net > 0) {
                $creditors[] = ['row' => $row, 'remaining' => $net];
            }
        }

        usort($debtors, function (array $left, array $right): int {
            return ($right['remaining'] <=> $left['remaining'])
                ?: strcmp((string) $left['row']['key'], (string) $right['row']['key']);
        });
        usort($creditors, function (array $left, array $right): int {
            return ($right['remaining'] <=> $left['remaining'])
                ?: strcmp((string) $left['row']['key'], (string) $right['row']['key']);
        });

        $payments = [];
        $debtorIndex = 0;
        $creditorIndex = 0;

        while ($debtorIndex < count($debtors) && $creditorIndex < count($creditors)) {
            $debtor = &$debtors[$debtorIndex];
            $creditor = &$creditors[$creditorIndex];
            $amount = min($debtor['remaining'], $creditor['remaining']);

            $from = $debtor['row'];
            $to = $creditor['row'];

            $payments[] = [
                'currency' => $currency,
                'from_key' => $from['key'],
                'from_type' => $from['type'],
                'from_member_id' => $from['household_member_id'] ?? null,
                'from_name' => $from['name'],
                'from_contact_id' => $from['contact_id'] ?? null,
                'from_external' => $from['type'] === 'external',
                'to_key' => $to['key'],
                'to_type' => $to['type'],
                'to_member_id' => $to['household_member_id'] ?? null,
                'to_name' => $to['name'],
                'to_contact_id' => $to['contact_id'] ?? null,
                'to_external' => $to['type'] === 'external',
                'amount_minor' => $amount,
            ];

            $debtor['remaining'] -= $amount;
            $creditor['remaining'] -= $amount;

            if ($debtor['remaining'] === 0) {
                $debtorIndex++;
            }
            if ($creditor['remaining'] === 0) {
                $creditorIndex++;
            }

            unset($debtor, $creditor);
        }

        return $payments;
    }

    /**
     * Seed zeroed balance rows for every current household member.
     *
     * @param  Collection<int, HouseholdMember>  $members
     * @return array<string, array<string, mixed>>
     */
    private function seedMemberRows(Collection $members): array
    {
        $rows = [];

        foreach ($members as $member) {
            $row = $this->memberRow($member->id, $member->user->name ?? 'Member', $member->contact_id, $member->user_id);
            $rows[$row['key']] = $row;
        }

        return $rows;
    }

    /**
     * Build a member balance row.
     *
     * @param  string  $memberId  The membership identifier.
     * @param  string  $name  The display name snapshot.
     * @param  string|null  $contactId  The contact linked to the membership, if any.
     * @return array<string, mixed>
     */
    private function memberRow(string $memberId, string $name, ?string $contactId, ?string $userId = null): array
    {
        return [
            'key' => 'member:'.$memberId,
            'type' => 'member',
            'household_member_id' => $memberId,
            'user_id' => $userId,
            'name' => $name,
            'contact_id' => $contactId,
            'paid_minor' => 0,
            'share_minor' => 0,
            'net_minor' => 0,
        ];
    }

    /**
     * Build an external participant balance row.
     *
     * @param  string  $name  The external display name.
     * @param  string|null  $contactId  The linked contact identifier, if any.
     * @return array<string, mixed>
     */
    private function externalRow(string $name, ?string $contactId): array
    {
        $normalized = mb_strtolower(trim($name));
        $key = $normalized !== ''
            ? 'external:'.$normalized
            : 'external:contact:'.($contactId ?? 'anon');

        return [
            'key' => $key,
            'type' => 'external',
            'household_member_id' => null,
            'user_id' => null,
            'name' => $name,
            'contact_id' => $contactId,
            'paid_minor' => 0,
            'share_minor' => 0,
            'net_minor' => 0,
        ];
    }

    /**
     * Ensure a balance row exists in the currency bucket without overwriting accumulated values.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $row
     * @return void This method does not return a value.
     */
    private function ensureRow(array &$rows, array $row): void
    {
        if (! isset($rows[$row['key']])) {
            $rows[$row['key']] = $row;
        }
    }

    /**
     * Resolve the balance row of the member who paid the transaction.
     *
     * @param  EconomicTransaction  $transaction  The liquidable expense.
     * @param  Collection<string, HouseholdMember>  $memberById
     * @param  Collection<string, HouseholdMember>  $memberByUser
     * @return array<string, mixed>|null The payer balance row, or null when it cannot be resolved.
     */
    private function resolvePayerRow(
        EconomicTransaction $transaction,
        Collection $memberById,
        Collection $memberByUser,
    ): ?array {
        if ($transaction->paid_by_member_id !== null) {
            $member = $memberById->get($transaction->paid_by_member_id)
                ?? $transaction->paidByMember;
            $name = $member?->user->name
                ?? $transaction->paidByMember?->user->name
                ?? 'Member';

            return $this->memberRow($transaction->paid_by_member_id, $name, $member?->contact_id, $member?->user_id);
        }

        $creatorMember = $memberByUser->get($transaction->created_by);
        if ($creatorMember !== null) {
            $row = $this->memberRow($creatorMember->id, $creatorMember->user->name ?? 'Member', $creatorMember->contact_id, $creatorMember->user_id);

            return $row;
        }

        $creatorName = trim((string) ($transaction->creator->name ?? ''));
        if ($creatorName === '') {
            return null;
        }

        return $this->externalRow($creatorName, null);
    }
}
