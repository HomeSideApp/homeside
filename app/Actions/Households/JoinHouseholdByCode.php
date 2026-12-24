<?php

namespace App\Actions\Households;

use App\Enums\HouseholdAccessProfile;
use App\Models\Household;
use App\Models\User;
use App\Services\Contacts\ContactResolutionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Joins an authenticated user to the household matching an invite code.
 *
 * Shared by the web join endpoint and the API so both flows apply the same
 * membership defaults and never drift apart.
 */
final class JoinHouseholdByCode
{
    public function __construct(private ContactResolutionService $contacts) {}

    /**
     * @throws ValidationException When the code does not match any household.
     */
    public function execute(string $code, User $user): Household
    {
        return DB::transaction(function () use ($code, $user): Household {
            $household = Household::query()
                ->where('invite_code', $code)
                ->lockForUpdate()
                ->first();

            if ($household === null) {
                throw ValidationException::withMessages([
                    'code' => __('app.errors.invitation_invalid'),
                ]);
            }

            if ($household->isMember($user)) {
                return $household;
            }

            $household->members()->create([
                'user_id' => $user->id,
                'role' => HouseholdAccessProfile::Member->role(),
                ...HouseholdAccessProfile::attributes(['access_profile' => HouseholdAccessProfile::Member->value]),
                'joined_at' => now(),
                'contact_id' => $this->contacts->findInMemberBooks($household, $user->email)?->id,
            ]);

            if (! $user->active_household_id) {
                $user->update(['active_household_id' => $household->id]);
            }

            return $household;
        });
    }
}
