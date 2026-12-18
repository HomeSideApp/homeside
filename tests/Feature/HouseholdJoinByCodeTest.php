<?php

namespace Tests\Feature;

use App\Enums\HouseholdAccessProfile;
use App\Enums\HouseholdRole;
use App\Enums\InvitationStatus;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\HouseholdMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HouseholdJoinByCodeTest extends TestCase
{
    use RefreshDatabase;

    private Household $household;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->household = Household::factory()->create([
            'created_by' => $this->owner->id,
            'invite_code' => 'JOIN1234',
        ]);
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $this->owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
    }

    private function makeUser(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['active_household_id' => null], $attributes));
        $user->assignRole('user');

        return $user;
    }

    public function test_valid_code_joins_with_the_same_membership_defaults_as_the_invite_flow(): void
    {
        $invited = $this->makeUser();
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->owner->id,
            'email' => $invited->email,
            'status' => InvitationStatus::Pending,
            'token' => Str::random(64),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($invited)
            ->post(route('households.invitations.accept', $invitation))
            ->assertRedirect();

        $invitationMember = HouseholdMember::query()->where('user_id', $invited->id)->sole();

        $joiner = $this->makeUser();

        $response = $this->actingAs($joiner)->post(route('households.join'), [
            'code' => '  '.strtolower('JOIN1234').'  ',
        ]);

        $response->assertRedirect(route('households.show', $this->household));
        $response->assertSessionHasNoErrors();

        $member = HouseholdMember::query()->where('user_id', $joiner->id)->sole();

        $this->assertSame(HouseholdRole::Member, $member->role);
        $this->assertSame(HouseholdAccessProfile::Member, $member->access_profile);
        $this->assertEquals(HouseholdAccessProfile::Member->permissions(), $member->module_access);
        $this->assertSame($invitationMember->role, $member->role);
        $this->assertSame($invitationMember->access_profile, $member->access_profile);
        $this->assertEquals($invitationMember->module_access, $member->module_access);
        $this->assertNotNull($member->joined_at);
        $this->assertSame($this->household->id, $joiner->fresh()->active_household_id);
        $this->assertDatabaseCount('household_members', 3);
    }

    public function test_unknown_code_is_rejected_without_creating_memberships(): void
    {
        $joiner = $this->makeUser();
        $membershipsBefore = HouseholdMember::count();

        $response = $this->actingAs($joiner)
            ->from(route('households.index'))
            ->post(route('households.join'), ['code' => 'MISSING1']);

        $response->assertRedirect(route('households.index'));
        $response->assertSessionHasErrors([
            'code' => __('app.errors.invitation_invalid'),
        ]);
        $this->assertDatabaseCount('household_members', $membershipsBefore);
        $this->assertNull($joiner->fresh()->active_household_id);
    }

    public function test_empty_code_is_rejected_without_creating_memberships(): void
    {
        $joiner = $this->makeUser();
        $membershipsBefore = HouseholdMember::count();

        $response = $this->actingAs($joiner)
            ->from(route('households.index'))
            ->post(route('households.join'), ['code' => '   ']);

        $response->assertRedirect(route('households.index'));
        $response->assertSessionHasErrors([
            'code' => __('validation.required', ['attribute' => 'code']),
        ]);
        $this->assertDatabaseCount('household_members', $membershipsBefore);
        $this->assertNull($joiner->fresh()->active_household_id);
    }

    public function test_existing_member_is_redirected_without_duplicating_the_membership(): void
    {
        $memberUser = $this->makeUser();
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $memberUser->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($memberUser)->post(route('households.join'), [
            'code' => strtolower('JOIN1234'),
        ]);

        $response->assertRedirect(route('households.show', $this->household));
        $response->assertSessionHasNoErrors();
        $this->assertSame(1, HouseholdMember::query()->where('user_id', $memberUser->id)->count());
        $this->assertSame(
            HouseholdRole::Admin,
            HouseholdMember::query()->where('user_id', $memberUser->id)->sole()->role,
        );
        $this->assertDatabaseCount('household_members', 2);
    }

    public function test_guest_cannot_join_a_household_by_code(): void
    {
        $response = $this->post(route('households.join'), ['code' => 'JOIN1234']);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('household_members', 1);
    }

    public function test_unverified_user_cannot_join_a_household_by_code(): void
    {
        $user = $this->makeUser(['email_verified_at' => null]);

        $response = $this->actingAs($user)->post(route('households.join'), [
            'code' => 'JOIN1234',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('household_members', 1);
    }

    public function test_deleted_household_code_is_rejected(): void
    {
        $this->household->delete();

        $joiner = $this->makeUser();

        $response = $this->actingAs($joiner)
            ->from(route('households.index'))
            ->post(route('households.join'), ['code' => 'JOIN1234']);

        $response->assertRedirect(route('households.index'));
        $response->assertSessionHasErrors([
            'code' => __('app.errors.invitation_invalid'),
        ]);
        $this->assertDatabaseCount('household_members', 0);
    }
}
