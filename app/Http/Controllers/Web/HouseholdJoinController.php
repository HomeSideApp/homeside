<?php

namespace App\Http\Controllers\Web;

use App\Enums\HouseholdAccessProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinHouseholdByCodeRequest;
use App\Models\Household;
use App\Services\Contacts\ContactResolutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Joins an authenticated user to a household through its invite code.
 */
final class HouseholdJoinController extends Controller
{
    public function __construct(private ContactResolutionService $contacts) {}

    /**
     * Join the household matching the submitted invite code.
     *
     * @param  JoinHouseholdByCodeRequest  $request  The validated join request.
     * @return RedirectResponse The redirect to the joined household.
     */
    public function store(JoinHouseholdByCodeRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $code = (string) $request->validated('code');

        $household = DB::transaction(function () use ($code, $user): Household {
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

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Te has unido al hogar correctamente.']);

        return to_route('households.show', $household);
    }
}
