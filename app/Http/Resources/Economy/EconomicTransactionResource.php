<?php

namespace App\Http\Resources\Economy;

use App\Models\EconomicTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EconomicTransaction */
final class EconomicTransactionResource extends JsonResource
{
    /**
     * Transform an economic transaction into its public API representation.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed> The serialized transaction and any loaded relations.
     */
    public function toArray(Request $request): array
    {
        // Child resources format their amounts with the precision of the funding account, so the
        // parent is attached to them before they are serialized.
        foreach (['items', 'taxes', 'participants'] as $relation) {
            if (! $this->resource->relationLoaded($relation)) {
                continue;
            }

            foreach ($this->resource->getRelation($relation) as $child) {
                $child->setRelation('transaction', $this->resource);
            }
        }

        $decimalPlaces = $this->decimalPlaces();

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'scope' => $this->scope->value,
            'title' => $this->title,
            'amount' => $this->displayAmount(),
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency,
            'place' => $this->place,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'notes' => $this->notes,
            'recurrence_parent_id' => $this->recurrence_parent_id,
            'recurrence_frequency' => $this->recurrence_frequency?->value,
            'recurrence_interval' => $this->recurrence_interval,
            'recurrence_weekdays' => $this->recurrence_weekdays ?? [],
            'recurrence_ends_at' => $this->recurrence_ends_at?->toDateString(),
            'recurrence_next_at' => $this->recurrence_next_at?->toISOString(),
            'household_id' => $this->household_id,
            'category_id' => $this->category_id,
            'category' => $this->resolveCategory(),
            'payment_method_id' => $this->payment_method_id,
            'payment_method' => $this->resolvePaymentMethod($request),
            'account' => $this->resolveVisibleAccount($request),
            'contact' => $this->resolveVisibleContact($request),
            'contact_relation' => $this->contact_relation?->value,
            'reimbursable_amount_minor' => $this->reimbursable_amount_minor,
            'reimbursable_amount' => $this->reimbursable_amount_minor === null
                ? null
                : number_format($this->reimbursable_amount_minor / (10 ** $decimalPlaces), $decimalPlaces, '.', ''),
            'reimbursement_status' => $this->reimbursement_status?->value,
            'payment_status' => $this->payment_status->value ?? 'paid',
            'paid_by_member_id' => $this->paid_by_member_id,
            'paid_by' => $this->resolvePaidBy(),
            'payer' => $this->resolvePaidBy(),
            'settlement_cycle_id' => $this->settlement_cycle_id,
            'settled' => $this->settlement_cycle_id !== null,
            'settled_at' => $this->resolveSettledAt(),
            'is_read_only' => $this->isReadOnly(),
            'read_only' => $this->isReadOnly(),
            'origin' => $this->household_id === null
                ? null
                : $this->whenLoaded('household', fn (): ?string => $this->household?->name),
            'created_by' => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ],
            'items' => $this->whenLoaded(
                'items',
                fn (): array => EconomicTransactionItemResource::collection($this->items)->resolve($request),
            ),
            'taxes' => $this->whenLoaded(
                'taxes',
                fn (): array => EconomicTransactionTaxResource::collection($this->taxes)->resolve($request),
            ),
            'participants' => $this->whenLoaded(
                'participants',
                fn (): array => EconomicTransactionParticipantResource::collection($this->participants)->resolve($request),
            ),
            'attachments' => $this->whenLoaded(
                'attachments',
                fn (): array => EconomicTransactionAttachmentResource::collection($this->attachments)->resolve($request),
            ),
            'source_document' => $this->whenLoaded(
                'sourceDocument',
                fn (): ?array => $this->sourceDocument === null
                    ? null
                    : (new EconomicDocumentResource($this->sourceDocument))->resolve($request),
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Resolve the payment method summary of the transaction.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed>|null The payment method resource, or null when unset or not loaded.
     */
    private function resolvePaymentMethod(Request $request): ?array
    {
        if (! $this->resource->relationLoaded('paymentMethod') || $this->paymentMethod === null) {
            return null;
        }

        return (new PaymentMethodResource($this->paymentMethod))->resolve($request);
    }

    /**
     * Resolve the category summary of the transaction.
     *
     * @return array<string, mixed>|null The category summary, or null when unset or not loaded.
     */
    private function resolveCategory(): ?array
    {
        if (! $this->resource->relationLoaded('category') || $this->category === null) {
            return null;
        }

        return [
            'id' => $this->category->id,
            'name' => $this->category->localized('name'),
            'slug' => $this->category->slug,
            'icon' => $this->category->icon,
            'color' => $this->category->color,
        ];
    }

    /**
     * Resolve the payer membership summary of the transaction.
     *
     * @return array<string, mixed>|null The payer summary, or null when unset or not loaded.
     */
    private function resolvePaidBy(): ?array
    {
        if (! $this->resource->relationLoaded('paidByMember') || $this->paidByMember === null) {
            return null;
        }

        $member = $this->paidByMember;

        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'name' => $member->user?->name,
            'contact_id' => $member->contact_id,
            'user' => [
                'id' => $member->user?->id,
                'name' => $member->user?->name,
            ],
        ];
    }

    /**
     * Resolve the timestamp when the transaction was settled.
     *
     * @return string|null The ISO timestamp from the closed cycle, or null when unsettled.
     */
    private function resolveSettledAt(): ?string
    {
        if ($this->settlement_cycle_id === null) {
            return null;
        }

        return $this->settlementCycle?->closed_at?->toISOString();
    }

    /**
     * Format the transaction amount for display.
     *
     * The precision follows the linked account, because a crypto account stores satoshis and
     * formatting it with two decimals would silently lose the real value.
     *
     * @return string The amount formatted for display.
     */
    private function displayAmount(): string
    {
        $decimalPlaces = $this->decimalPlaces();

        return number_format(
            $this->amount_minor / (10 ** $decimalPlaces),
            $decimalPlaces,
            '.',
            '',
        );
    }

    /**
     * Resolve the decimal precision of the funding account.
     *
     * @return int The number of minor units per currency unit.
     */
    private function decimalPlaces(): int
    {
        return $this->relationLoaded('account') && $this->account !== null
            ? $this->account->decimal_places
            : 2;
    }

    /**
     * Determine whether the account association may be exposed to the viewer.
     *
     * Personal accounts are only visible to the transaction creator. Common accounts are visible
     * to every household member who can already see the transaction.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return bool True when the viewer may see the funding account.
     */
    private function isVisibleToViewer(Request $request): bool
    {
        return $request->user()?->id === $this->created_by;
    }

    /**
     * Resolve the account association for the current viewer.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed>|null The serialized account when visible, or null otherwise.
     */
    private function resolveVisibleAccount(Request $request): ?array
    {
        if (! $this->relationLoaded('account') || $this->account === null) {
            return null;
        }

        $isCommonAccount = $this->account->household_id !== null;
        if (! $isCommonAccount && ! $this->isVisibleToViewer($request)) {
            return null;
        }

        return (new EconomicAccountResource($this->account))->resolve($request);
    }

    /**
     * Resolve the optional contact linked to the transaction for the current viewer.
     *
     * The linked contact is private bookkeeping of the transaction creator, so only they see it.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array<string, mixed>|null The serialized contact summary for its owner, or null otherwise.
     */
    private function resolveVisibleContact(Request $request): ?array
    {
        if (! $this->isVisibleToViewer($request) || ! $this->relationLoaded('contacts')) {
            return null;
        }

        $contact = $this->contacts->firstWhere('pivot.role', 'related');

        return $contact === null
            ? null
            : [
                'id' => $contact->id,
                'display_name' => $contact->display_name,
                'avatar_url' => $contact->preferred_photo_record_id
                    ? route('contacts.avatar', $contact->id)
                    : null,
            ];
    }
}
