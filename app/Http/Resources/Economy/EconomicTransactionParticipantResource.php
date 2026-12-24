<?php

namespace App\Http\Resources\Economy;

use App\Enums\SettlementPaymentStatus;
use App\Http\Resources\Economy\Concerns\FormatsMinorAmounts;
use App\Models\EconomicTransactionParticipant;
use App\Models\SettlementPayment;
use App\Services\Contacts\ContactResolutionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EconomicTransactionParticipant */
final class EconomicTransactionParticipantResource extends JsonResource
{
    use FormatsMinorAmounts;

    /**
     * Transform a shared transaction participant into its public representation.
     *
     * `amount` is the field the web detail badges render, while `amount_minor` keeps the integer
     * value consumed by the mobile contract.
     *
     * A participant carries one of three identities: a household member (`household_member` plus a
     * null `display_name`), a named external person (`display_name` and an optional `contact_id`
     * with a null `household_member`), or an anonymous portion (no name, no contact, and
     * `share_count` heads). `share_count` is always present so clients can explain equal splits.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed> The serialized participant.
     */
    public function toArray(Request $request): array
    {
        $transaction = $this->resource->transaction ?? null;

        return [
            'id' => $this->id,
            'split_type' => $this->split_type->value,
            'amount' => $this->formatMinor($this->amount_minor),
            'percentage' => $this->percentage,
            'amount_minor' => $this->amount_minor,
            'display_name' => $this->display_name,
            'contact_id' => $this->contact_id,
            'share_count' => $this->share_count,
            'is_variable' => (bool) $this->is_variable,
            'settled' => $transaction?->settlement_cycle_id !== null,
            'settlement_status' => $this->resolveSettlementStatus(),
            'household_member' => $this->householdMember === null ? null : [
                'id' => $this->householdMember?->id,
                'user' => [
                    'id' => $this->householdMember?->user?->id,
                    'name' => $this->householdMember?->user?->name,
                ],
                'contact' => $this->resolvedContact($request),
            ],
        ];
    }

    /**
     * Resolve the settlement payment state of this participant inside its closed cycle.
     *
     * @return string|null `paid`, `pending`, or null when the transaction is unsettled or unmatched.
     */
    private function resolveSettlementStatus(): ?string
    {
        $transaction = $this->resource->transaction ?? null;

        if ($transaction === null || $transaction->settlement_cycle_id === null) {
            return null;
        }

        $query = SettlementPayment::query()
            ->where('settlement_cycle_id', $transaction->settlement_cycle_id);

        if ($this->household_member_id !== null) {
            $query->where(function ($nested): void {
                $nested->where('from_member_id', $this->household_member_id)
                    ->orWhere('to_member_id', $this->household_member_id);
            });
        } else {
            $name = mb_strtolower(trim((string) $this->display_name));

            if ($name === '') {
                return null;
            }

            $query->where(function ($nested) use ($name): void {
                $nested->where(function ($from) use ($name): void {
                    $from->where('from_external', true)->whereRaw('LOWER(from_name) = ?', [$name]);
                })->orWhere(function ($to) use ($name): void {
                    $to->where('to_external', true)->whereRaw('LOWER(to_name) = ?', [$name]);
                });
            });
        }

        $payments = $query->get(['status']);

        if ($payments->isEmpty()) {
            return null;
        }

        $allPaid = $payments->every(fn (SettlementPayment $payment): bool => $payment->status === SettlementPaymentStatus::Paid);

        return $allPaid ? 'paid' : 'pending';
    }

    /**
     * Resolve the viewer's contact matching the participant's member email.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed>|null The contact summary, or null when unmatched.
     */
    private function resolvedContact(Request $request): ?array
    {
        $viewer = $request->user();
        $member = $this->resource->householdMember;

        if ($viewer === null || $member === null) {
            return null;
        }

        $member->loadMissing('user');
        $service = app(ContactResolutionService::class);

        return $service->summary($service->forHouseholdMember($member, $viewer));
    }
}
