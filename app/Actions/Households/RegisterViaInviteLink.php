<?php

namespace App\Actions\Households;

use App\Actions\Auth\RegisterAccount;
use App\Data\Auth\InvitationContextData;
use App\Data\Auth\RegisterAccountData;
use App\Data\Auth\RegistrationOutcomeData;
use App\Data\Households\RegisterViaInviteLinkData;
use App\Enums\AppLocale;
use App\Enums\HouseholdAccessProfile;
use App\Enums\RegistrationChannel;
use App\Models\Household;
use App\Models\HouseholdInviteLink;
use App\Models\User;
use App\Services\Contacts\ContactResolutionService;
use Illuminate\Support\Facades\DB;

/**
 * Registers a new user through a household invite link, joining the household
 * and consuming one link use.
 *
 * The account is created by the shared RegisterAccount use case, so the block
 * check, the channel policy and the "never overwrite an existing account" rule
 * are enforced in exactly one place. This action owns only what is specific to
 * a household link: the membership row, the active-household convenience and
 * the address-book sync.
 *
 * Two branches share that ownership:
 *  - `execute()` registers a NEW account (the mailed-confirmation password path,
 *    and the API transport);
 *  - `join()` attaches an account whose identity was already resolved elsewhere
 *    (the Google branch), idempotently.
 *
 * Atomicity:
 *  - the link row is locked FOR UPDATE before it is validated and consumed, so
 *    two simultaneous acceptances of the last available use can never both
 *    succeed;
 *  - the user, the external identity, the membership and the use counter all
 *    live inside ONE transaction, so an exception cannot leave a half-joined
 *    member behind;
 *  - notifications are dispatched by this action only after that transaction
 *    has committed.
 */
final class RegisterViaInviteLink
{
    public function __construct(
        private ContactResolutionService $contacts,
        private RegisterAccount $accounts,
    ) {}

    /**
     * Execute the invite-link registration.
     *
     * @param  RegisterViaInviteLinkData  $data  The registration data.
     * @param  HouseholdInviteLink  $link  The invite link used to register.
     * @param  string  $origin  The transport origin, e.g. `web` or `api`.
     * @param  bool  $emailProven  Whether a mailed, signed confirmation already proved the
     *                             address this call is registering. Only the confirmation
     *                             page of the permanent link may pass `true`: a generic
     *                             reusable link on its own proves nothing about the typed
     *                             address and must stay unverified.
     * @return RegistrationOutcomeData The typed outcome.
     */
    public function execute(RegisterViaInviteLinkData $data, HouseholdInviteLink $link, string $origin = 'web', bool $emailProven = false): RegistrationOutcomeData
    {
        $outcome = DB::transaction(function () use ($data, $link, $origin, $emailProven): RegistrationOutcomeData {
            /** @var HouseholdInviteLink $locked */
            $locked = HouseholdInviteLink::query()->whereKey($link->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->isUsable(), 422, __('app.errors.invite_link_unusable'));

            /** @var Household $household */
            $household = $locked->household()->firstOrFail();

            $result = $this->accounts->execute(new RegisterAccountData(
                name: $data->name,
                email: $data->email,
                password: $data->password,
                locale: AppLocale::default()->value,
                channel: RegistrationChannel::HouseholdInvitation,
                invitation: new InvitationContextData(
                    reference: $locked->id,
                    emailVerified: $emailProven,
                    targeted: $emailProven,
                ),
                origin: $origin,
                denyHouseholdCreation: true,
            ), notify: false);

            // An existing identity, a blocked identity or a denied policy never
            // joins the household and never consumes a use.
            if (! $result->registered() || $result->user === null) {
                return $result;
            }

            $user = $result->user;

            $this->attachMembership($locked, $household, $user);

            $locked->increment('uses_count');

            return $result;
        });

        $this->accounts->dispatchNotifications($outcome, RegistrationChannel::HouseholdInvitation);

        return $outcome;
    }

    /**
     * Attach an ALREADY RESOLVED account to the link's household.
     *
     * This is the Google branch of the same invitation: the identity itself is
     * resolved by the shared Google use case (so the block check, the channel
     * policy and the approval decision still run in exactly one place), and
     * what is left is the household side — the membership row with the link's
     * profile, the active-household convenience, the address-book sync and the
     * use counter.
     *
     * It is idempotent: an account that already belongs to the household is not
     * duplicated and does not consume a second use, so pressing the same link
     * twice is safe. The link row is locked FOR UPDATE exactly like the
     * password branch, so two simultaneous acceptances of the last use cannot
     * both succeed.
     *
     * @param  HouseholdInviteLink  $link  The invite link the visitor came from.
     * @param  User  $user  The account the identity resolved to.
     * @return bool True when the account is a member of the household afterwards.
     */
    public function join(HouseholdInviteLink $link, User $user): bool
    {
        return DB::transaction(function () use ($link, $user): bool {
            /** @var HouseholdInviteLink $locked */
            $locked = HouseholdInviteLink::query()->whereKey($link->id)->lockForUpdate()->firstOrFail();

            /** @var Household $household */
            $household = $locked->household()->firstOrFail();

            if ($household->members()->where('user_id', $user->id)->exists()) {
                return true;
            }

            if (! $locked->isUsable()) {
                return false;
            }

            $this->attachMembership($locked, $household, $user);

            $locked->increment('uses_count');

            return true;
        });
    }

    /**
     * Create the household membership row for a resolved account.
     *
     * @param  HouseholdInviteLink  $locked  The locked invite link, owner of the profile.
     * @param  Household  $household  The household the link belongs to.
     * @param  User  $user  The account that joins the household.
     */
    private function attachMembership(HouseholdInviteLink $locked, Household $household, User $user): void
    {
        $household->members()->create([
            'user_id' => $user->id,
            'role' => ($locked->access_profile ?? HouseholdAccessProfile::Member)->role(),
            ...HouseholdAccessProfile::attributes(['access_profile' => $locked->access_profile?->value, 'module_access' => $locked->module_access]),
            'joined_at' => now(),
            'contact_id' => $this->contacts->findInMemberBooks($household, $user->email)?->id,
        ]);

        if (! $user->active_household_id) {
            $user->update(['active_household_id' => $locked->household_id]);
        }

        // Keep the link creator's address book in sync with the new member
        $this->contacts->findOrCreateByEmail($locked->creator, $user->email);
    }
}
