<?php

namespace App\Data\Economy;

use App\Enums\ContactRelation;
use App\Enums\ReimbursementStatus;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use Illuminate\Support\Carbon;

/**
 * Data for confirming an annotated economic import.
 *
 * Carries the user-edited transaction details before the import is persisted,
 * converting monetary amounts from decimal to minor units.
 */
final readonly class ConfirmEconomicImportData
{
    /**
     * Create an immutable import confirmation data object.
     *
     * @param  TransactionType|null  $type  The reviewed transaction type, when supplied.
     * @param  TransactionScope|null  $scope  The reviewed transaction scope, when supplied.
     * @param  string|null  $title  The reviewed transaction title, when supplied.
     * @param  int|null  $amount_minor  The reviewed amount in minor currency units, when supplied.
     * @param  string|null  $currency  The reviewed ISO currency code, when supplied.
     * @param  string|null  $account_id  The reviewed private account identifier, or null when none applies.
     * @param  string|null  $place  The reviewed place, including null when explicitly cleared.
     * @param  string|null  $notes  The reviewed free-form notes, including null when explicitly cleared.
     * @param  string|null  $contact_id  The reviewed linked contact identifier, or null when none applies.
     * @param  Carbon|null  $occurred_at  The reviewed occurrence timestamp, including null when explicitly cleared.
     * @param  array<int, array<string, mixed>>|null  $items  The reviewed item collection, when supplied.
     * @param  array<int, array<string, mixed>>|null  $taxes  The reviewed tax collection, when supplied.
     * @param  array<int, array<string, mixed>>|null  $participants  The reviewed participant collection, when supplied.
     * @param  string[]  $provided_fields  The original request fields used to distinguish omitted and cleared values.
     * @param  string|null  $category_id  The reviewed category identifier, or null when none applies.
     * @param  string|null  $payment_method_id  The reviewed payment method identifier, or null when none applies.
     * @param  string|null  $paid_by_member_id  The reviewed payer membership identifier, or null when none applies.
     * @param  TransactionPaymentStatus|null  $payment_status  The reviewed payment state, when supplied.
     * @param  ContactRelation|null  $contact_relation  The reviewed contact relation, or null when none applies.
     * @param  int|null  $reimbursable_amount_minor  The reviewed reimbursement amount in minor units.
     * @param  ReimbursementStatus|null  $reimbursement_status  The reviewed reimbursement state.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        public ?TransactionType $type,
        public ?TransactionScope $scope,
        public ?string $title,
        public ?int $amount_minor,
        public ?string $currency,
        public ?string $account_id,
        public ?string $place,
        public ?string $notes,
        public ?string $contact_id,
        public ?Carbon $occurred_at,
        public ?array $items,
        public ?array $taxes,
        public ?array $participants,
        public array $provided_fields = [],
        public ?string $category_id = null,
        public ?string $payment_method_id = null,
        public ?string $paid_by_member_id = null,
        public ?TransactionPaymentStatus $payment_status = null,
        public ?ContactRelation $contact_relation = null,
        public ?int $reimbursable_amount_minor = null,
        public ?ReimbursementStatus $reimbursement_status = null,
    ) {}

    /**
     * Build import confirmation data from a validated review payload.
     *
     * @param  array<string, mixed>  $data  The validated review values keyed by request field.
     * @return self The normalized immutable import confirmation data.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: isset($data['type']) ? TransactionType::from($data['type']) : null,
            scope: isset($data['scope']) ? TransactionScope::from($data['scope']) : null,
            title: $data['title'] ?? null,
            amount_minor: isset($data['amount_minor'])
                ? (int) $data['amount_minor']
                : (isset($data['amount']) ? (int) round($data['amount'] * 100) : null),
            currency: $data['currency'] ?? null,
            account_id: $data['account_id'] ?? null,
            place: $data['place'] ?? null,
            notes: $data['notes'] ?? null,
            contact_id: $data['contact_id'] ?? null,
            occurred_at: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : null,
            items: $data['items'] ?? null,
            taxes: $data['taxes'] ?? null,
            participants: $data['participants'] ?? null,
            provided_fields: array_map(
                static fn (string $field): string => match ($field) {
                    'amount_minor' => 'amount',
                    'reimbursable_amount' => 'reimbursable_amount_minor',
                    default => $field,
                },
                array_keys($data),
            ),
            category_id: $data['category_id'] ?? null,
            payment_method_id: $data['payment_method_id'] ?? null,
            paid_by_member_id: $data['paid_by_member_id'] ?? null,
            payment_status: isset($data['payment_status'])
                ? TransactionPaymentStatus::from($data['payment_status'])
                : null,
            contact_relation: isset($data['contact_relation'])
                ? ContactRelation::from($data['contact_relation'])
                : null,
            reimbursable_amount_minor: isset($data['reimbursable_amount_minor'])
                ? (int) $data['reimbursable_amount_minor']
                : (isset($data['reimbursable_amount']) ? (int) round(((float) $data['reimbursable_amount']) * 100) : null),
            reimbursement_status: isset($data['reimbursement_status'])
                ? ReimbursementStatus::from($data['reimbursement_status'])
                : null,
        );
    }

    /**
     * Transform the reviewed values into their serializable persistence representation.
     *
     * @return array<string, mixed> The reviewed import fields using decimal monetary values.
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type?->value,
            'scope' => $this->scope?->value,
            'title' => $this->title,
            'amount' => $this->amount_minor !== null ? number_format($this->amount_minor / 100, 2, '.', '') : null,
            'currency' => $this->currency,
            'account_id' => $this->account_id,
            'place' => $this->place,
            'notes' => $this->notes,
            'contact_id' => $this->contact_id,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'items' => $this->items,
            'taxes' => $this->taxes,
            'participants' => $this->participants,
            'category_id' => $this->category_id,
            'payment_method_id' => $this->payment_method_id,
            'paid_by_member_id' => $this->paid_by_member_id,
            'payment_status' => $this->payment_status?->value,
            'contact_relation' => $this->contact_relation?->value,
            'reimbursable_amount_minor' => $this->reimbursable_amount_minor,
            'reimbursement_status' => $this->reimbursement_status?->value,
        ];
    }

    /**
     * Determine whether a field was explicitly supplied in the review payload.
     *
     * @param  string  $field  The review field name to inspect.
     * @return bool True when the field was supplied, including with a null value; otherwise false.
     */
    public function has(string $field): bool
    {
        return in_array($field, $this->provided_fields, true);
    }
}
