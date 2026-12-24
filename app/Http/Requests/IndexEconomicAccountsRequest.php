<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexEconomicAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $permissions = $user->getPermissionRouteNames();

        return $permissions->contains('economy.me.accounts.index')
            || $permissions->contains('households.economy.accounts.index');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
