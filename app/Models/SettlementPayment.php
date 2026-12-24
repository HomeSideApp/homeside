<?php

namespace App\Models;

use App\Enums\SettlementPaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class SettlementPayment
 *
 * Represents a debtor-to-creditor transfer generated when a settlement cycle closes.
 *
 * @property string $id The unique identifier for the payment (UUID).
 * @property string $settlement_cycle_id The cycle that generated the payment.
 * @property string $household_id The household the payment belongs to.
 * @property string $currency The payment currency code.
 * @property string|null $from_member_id The debtor membership id, when the debtor is a member.
 * @property string $from_name Snapshot of the debtor name.
 * @property string|null $from_contact_id The linked contact id for an external debtor, if any.
 * @property bool $from_external Whether the debtor is external to the household.
 * @property string|null $to_member_id The creditor membership id, when the creditor is a member.
 * @property string $to_name Snapshot of the creditor name.
 * @property string|null $to_contact_id The linked contact id for an external creditor, if any.
 * @property bool $to_external Whether the creditor is external to the household.
 * @property int $amount_minor The transfer amount in minor units.
 * @property SettlementPaymentStatus $status The payment state.
 * @property string|null $marked_by The user who marked the payment as paid, if any.
 * @property Carbon|null $marked_at The timestamp when the payment was marked as paid, if any.
 * @property string|null $description Optional payment description.
 * @property Carbon|null $created_at The timestamp when the record was created.
 * @property Carbon|null $updated_at The timestamp when the record was last updated.
 *
 * Relationships:
 * @property SettlementCycle $cycle The cycle that generated the payment.
 * @property Household $household The household of the payment.
 * @property HouseholdMember|null $fromMember The debtor membership, if any.
 * @property HouseholdMember|null $toMember The creditor membership, if any.
 * @property Contact|null $fromContact The external debtor contact, if any.
 * @property Contact|null $toContact The external creditor contact, if any.
 * @property User|null $marker The user who marked the payment as paid, if any.
 *
 * @mixin Model
 */
class SettlementPayment extends Model
{
    use HasUuids;

    protected $fillable = [
        'settlement_cycle_id', 'household_id', 'currency',
        'from_member_id', 'from_name', 'from_contact_id', 'from_external',
        'to_member_id', 'to_name', 'to_contact_id', 'to_external',
        'amount_minor', 'status', 'marked_by', 'marked_at', 'description',
    ];

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_external' => 'boolean',
            'to_external' => 'boolean',
            'amount_minor' => 'integer',
            'status' => SettlementPaymentStatus::class,
            'marked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SettlementCycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class, 'settlement_cycle_id');
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function fromMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'from_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function toMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'to_member_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function fromContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'from_contact_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function toContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'to_contact_id');
    }

    /** @return BelongsTo<User, $this> */
    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /**
     * Determine whether the payment is already paid.
     *
     * @return bool True when the payment status is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === SettlementPaymentStatus::Paid;
    }

    /**
     * Scope the query to pending payments.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SettlementPaymentStatus::Pending);
    }

    /**
     * Scope the query to paid payments.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', SettlementPaymentStatus::Paid);
    }

    /**
     * Scope the query to the payments of a household.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->where('household_id', $householdId);
    }
}
