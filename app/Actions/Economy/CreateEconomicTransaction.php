<?php

namespace App\Actions\Economy;

use App\Actions\Economy\Concerns\ValidatesEconomicTransactionInput;
use App\Data\Economy\CreateEconomicTransactionData;
use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Models\Contact;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an economic transaction with its items, taxes and participants,
 * enforcing scope and participant membership rules.
 */
final class CreateEconomicTransaction
{
    use ValidatesEconomicTransactionInput;

    /**
     * Create a new transaction creation action instance.
     *
     * @param  CalculateTransactionShares  $calculateTransactionShares  The service that validates and normalizes participant shares.
     * @param  CalculateNextRecurrence  $calculateNextRecurrence  The service that calculates the next scheduled occurrence.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        private readonly CalculateTransactionShares $calculateTransactionShares,
        private readonly CalculateNextRecurrence $calculateNextRecurrence,
    ) {}

    /**
     * Create an economic transaction and all of its item, tax, and participant records.
     *
     * @param  CreateEconomicTransactionData  $data  The validated transaction data to persist.
     * @param  Household|null  $household  The household scope, or null for a private transaction.
     * @param  User  $user  The user creating and owning the transaction.
     * @return EconomicTransaction The created transaction with its item, tax, and participant relations loaded.
     */
    public function execute(CreateEconomicTransactionData $data, ?Household $household, User $user): EconomicTransaction
    {
        if ($data->recurrence_frequency !== null && $data->occurred_at === null) {
            throw ValidationException::withMessages([
                'occurred_at' => __('app.validation.recurrence_requires_date'),
            ]);
        }

        if ($data->recurrence_frequency === RecurrenceFrequency::Weekly
            && $data->recurrence_weekdays === []) {
            throw ValidationException::withMessages([
                'recurrence_weekdays' => __('app.validation.recurrence_weekdays_required'),
            ]);
        }

        if ($household === null && $data->scope === TransactionScope::Shared) {
            throw ValidationException::withMessages([
                'scope' => __('app.validation.private_cannot_share'),
            ]);
        }

        if ($household !== null && $data->scope === TransactionScope::Shared) {
            if ($data->participants === []) {
                throw ValidationException::withMessages([
                    'participants' => __('app.validation.shared_requires_participant'),
                ]);
            }

            $memberIds = $household->members()->pluck('id')->all();

            foreach ($data->participants as $participantData) {
                if ($participantData->household_member_id !== null && $participantData->household_member_id !== '') {
                    if (! in_array($participantData->household_member_id, $memberIds, true)) {
                        throw ValidationException::withMessages([
                            'participants' => __('app.errors.participant_outside_household'),
                        ]);
                    }

                    continue;
                }

                if ($participantData->contact_id === null) {
                    continue;
                }

                $contactIsVisible = Contact::query()
                    ->visibleTo($user)
                    ->whereKey($participantData->contact_id)
                    ->exists();

                if (! $contactIsVisible) {
                    throw ValidationException::withMessages([
                        'participants' => __('app.errors.contact_not_available'),
                    ]);
                }
            }
        }

        $this->assertCategoryExists($data->category_id);

        $account = $this->resolveFundingAccount(
            $data->account_id,
            $data->payment_method_id,
            $data->scope,
            $household?->id,
            $user,
        );

        if ($data->source_document_id !== null) {
            $documentIsAccessible = EconomicDocument::query()
                ->whereKey($data->source_document_id)
                ->where('household_id', $household?->id)
                ->where('uploaded_by', $user->id)
                ->exists();

            if (! $documentIsAccessible) {
                throw ValidationException::withMessages([
                    'source_document_id' => __('app.errors.economic_document_wrong_scope'),
                ]);
            }
        }

        if ($data->contact_id !== null) {
            $contactIsVisible = Contact::query()
                ->visibleTo($user)
                ->whereKey($data->contact_id)
                ->exists();

            if (! $contactIsVisible) {
                throw ValidationException::withMessages([
                    'contact_id' => __('app.errors.contact_not_available'),
                ]);
            }
        }

        [$contactRelation, $reimbursableAmountMinor, $reimbursementStatus] = $this->normalizeContactFields(
            $data->scope,
            $data->contact_id,
            $data->contact_relation,
            $data->reimbursable_amount_minor,
            $data->reimbursement_status,
        );

        $paidByMemberId = $this->resolvePaidByMember(
            $household?->id,
            $data->scope,
            $account,
            $user->id,
            $data->paid_by_member_id,
            $data->paid_by_member_id !== null,
        );

        $paymentStatus = $data->payment_status ?? TransactionPaymentStatus::Paid;

        $participants = $data->scope === TransactionScope::Shared
            ? $this->calculateTransactionShares->execute($data->amount_minor, $data->participants)
            : [];
        $recurrenceNextAt = $data->recurrence_frequency === null
            ? null
            : $this->calculateNextRecurrence->execute(
                $data->occurred_at,
                $data->occurred_at,
                $data->recurrence_frequency,
                $data->recurrence_interval,
                $data->recurrence_weekdays,
            );

        if ($recurrenceNextAt !== null
            && $data->recurrence_ends_at !== null
            && $recurrenceNextAt->isAfter($data->recurrence_ends_at->copy()->endOfDay())) {
            $recurrenceNextAt = null;
        }

        $clientId = $data->id;

        return DB::transaction(function () use ($data, $household, $participants, $recurrenceNextAt, $user, $clientId, $paidByMemberId, $paymentStatus, $contactRelation, $reimbursableAmountMinor, $reimbursementStatus) {
            $transaction = new EconomicTransaction([
                'household_id' => $household?->id,
                'created_by' => $user->id,
                'type' => $data->type,
                'scope' => $data->scope,
                'title' => $data->title,
                'amount_minor' => $data->amount_minor,
                'currency' => $data->currency,
                'account_id' => $data->account_id,
                'category_id' => $data->category_id,
                'payment_method_id' => $data->payment_method_id,
                'paid_by_member_id' => $paidByMemberId,
                'payment_status' => $paymentStatus,
                'contact_relation' => $contactRelation,
                'reimbursable_amount_minor' => $reimbursableAmountMinor,
                'reimbursement_status' => $reimbursementStatus,
                'place' => $data->place,
                'occurred_at' => $data->occurred_at,
                'source_document_id' => $data->source_document_id,
                'notes' => $data->notes,
                'recurrence_frequency' => $data->recurrence_frequency,
                'recurrence_interval' => $data->recurrence_frequency === null
                    ? null
                    : $data->recurrence_interval,
                'recurrence_weekdays' => $data->recurrence_frequency === RecurrenceFrequency::Weekly
                    ? $data->recurrence_weekdays
                    : null,
                'recurrence_ends_at' => $data->recurrence_frequency === null
                    ? null
                    : $data->recurrence_ends_at,
                'recurrence_next_at' => $recurrenceNextAt,
            ]);

            $this->assignClientId($transaction, $clientId);

            try {
                $transaction->save();
            } catch (UniqueConstraintViolationException) {
                // The pre-check cannot see a row another device committed in
                // between, so the unique index is the referee for that race.
                throw $this->idTaken();
            }

            foreach ($data->items as $index => $itemData) {
                $transaction->items()->create([
                    'name' => $itemData->name,
                    'quantity' => $itemData->quantity,
                    'unit_amount_minor' => $itemData->unit_amount_minor,
                    'subtotal_minor' => $itemData->subtotal_minor,
                    'tax_amount_minor' => $itemData->tax_amount_minor,
                    'total_minor' => $itemData->total_minor,
                    'position' => $index + 1,
                ]);
            }

            foreach ($data->taxes as $taxData) {
                $transaction->taxes()->create([
                    'name' => $taxData->name,
                    'rate' => $taxData->rate,
                    'taxable_base_minor' => $taxData->taxable_base_minor,
                    'tax_amount_minor' => $taxData->tax_amount_minor,
                ]);
            }

            if ($data->scope === TransactionScope::Shared) {
                foreach ($participants as $participant) {
                    $transaction->participants()->create($participant);
                }
            }

            if ($data->contact_id !== null) {
                $transaction->contacts()->attach($data->contact_id, ['role' => 'related']);
            }

            return $transaction->load([
                'items', 'taxes', 'participants', 'contacts',
                'category', 'paymentMethod', 'paidByMember.user', 'account', 'settlementCycle',
            ]);
        });
    }

    /**
     * Keep the client id, refusing one that a row already owns.
     */
    private function assignClientId(EconomicTransaction $model, ?string $clientId): void
    {
        if ($clientId === null) {
            return;
        }

        // A tombstoned row still occupies its id, so the pre-check has to see it.
        if ($model::withTrashed()->whereKey($clientId)->exists()) {
            throw $this->idTaken();
        }

        $model->id = $clientId;
    }

    private function idTaken(): HttpResponseException
    {
        return new HttpResponseException(response()->json([
            'message' => 'This id is already used by another record.',
            'code' => 'id_taken',
            'errors' => ['id' => ['This id is already used by another record.']],
        ], 422));
    }
}
