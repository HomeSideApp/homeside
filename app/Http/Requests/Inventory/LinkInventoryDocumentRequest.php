<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryDocumentKind;
use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class LinkInventoryDocumentRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'linked_document_type' => ['required', 'string', 'in:economic_document,economic_transaction_attachment,App\\Models\\EconomicDocument,App\\Models\\EconomicTransactionAttachment'],
            'linked_document_id' => ['required', 'uuid'],
            'kind' => ['sometimes', Rule::enum(InventoryDocumentKind::class)],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
