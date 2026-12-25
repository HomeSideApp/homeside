<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryDocumentKind;
use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UploadInventoryDocumentRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'kind' => ['required', Rule::enum(InventoryDocumentKind::class)],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
