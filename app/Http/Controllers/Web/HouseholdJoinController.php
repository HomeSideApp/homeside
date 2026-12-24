<?php

namespace App\Http\Controllers\Web;

use App\Actions\Households\JoinHouseholdByCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinHouseholdByCodeRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Joins an authenticated user to a household through its invite code.
 */
final class HouseholdJoinController extends Controller
{
    public function __construct(private JoinHouseholdByCode $joinHousehold) {}

    /**
     * Join the household matching the submitted invite code.
     *
     * @param  JoinHouseholdByCodeRequest  $request  The validated join request.
     * @return RedirectResponse The redirect to the joined household.
     */
    public function store(JoinHouseholdByCodeRequest $request): RedirectResponse
    {
        $household = $this->joinHousehold->execute(
            (string) $request->validated('code'),
            $this->authenticatedUser($request),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Te has unido al hogar correctamente.']);

        return to_route('households.show', $household);
    }
}
