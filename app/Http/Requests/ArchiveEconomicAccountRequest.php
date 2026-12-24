<?php

namespace App\Http\Requests;

use App\Models\EconomicAccount;
use App\Models\Household;
use Illuminate\Foundation\Http\FormRequest;

class ArchiveEconomicAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('account');
        $user = $this->user();

        if (! $account instanceof EconomicAccount || $user === null) {
            return false;
        }

        $routeHousehold = $this->route('household');
        $routeHouseholdId = $routeHousehold instanceof Household
            ? $routeHousehold->id
            : (is_string($routeHousehold) ? $routeHousehold : null);

        if ($routeHouseholdId === null && $account->isHouseholdCommon()) {
            return false;
        }

        if ($routeHouseholdId !== null
            && $account->household_id !== null
            && $account->household_id !== $routeHouseholdId) {
            return false;
        }

        return $account->canBeManagedBy($user);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
