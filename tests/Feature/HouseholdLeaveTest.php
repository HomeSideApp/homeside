<?php

namespace Tests\Feature;

use App\Actions\Households\LeaveHousehold;
use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HouseholdLeaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_member_can_leave_household_web_and_active_household_moves_to_another_membership(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);
        $other = Household::factory()->create(['created_by' => $member->id]);
        HouseholdMember::create([
            'household_id' => $other->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        $member->update(['active_household_id' => $household->id]);

        $response = $this->actingAs($member)->post(route('households.leave', $household));

        $response->assertRedirect(route('households.index'));
        $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Has abandonado el hogar correctamente.']);

        $this->assertDatabaseMissing('household_members', [
            'household_id' => $household->id,
            'user_id' => $member->id,
        ]);
        $this->assertSame($other->id, $member->fresh()->active_household_id);
    }

    public function test_plain_member_leaving_their_only_household_sets_active_household_to_null(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);
        $member->update(['active_household_id' => $household->id]);

        $this->actingAs($member)
            ->post(route('households.leave', $household))
            ->assertRedirect(route('households.index'));

        $this->assertDatabaseMissing('household_members', [
            'household_id' => $household->id,
            'user_id' => $member->id,
        ]);
        $this->assertNull($member->fresh()->active_household_id);
    }

    public function test_owner_cannot_leave_household_through_web_or_api(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);

        $web = $this->actingAs($owner)
            ->from(route('households.settings.edit', $household))
            ->post(route('households.leave', $household));

        $web->assertRedirect(route('households.settings.edit', $household));
        $web->assertSessionHasErrors(['leave' => __('app.permissions.owner_transfer_required')]);

        $this->assertDatabaseHas('household_members', [
            'household_id' => $household->id,
            'user_id' => $owner->id,
        ]);

        Sanctum::actingAs($owner);

        $this->postJson(route('api.v1.households.leave', $household))
            ->assertConflict()
            ->assertJsonPath('code', 'conflict')
            ->assertJsonPath('message', __('app.permissions.owner_transfer_required'));

        $this->assertDatabaseHas('household_members', [
            'household_id' => $household->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_sole_admin_with_other_members_cannot_leave_household_through_web_or_api(): void
    {
        $creator = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $creator->id]);
        $adminMembership = HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $admin->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);

        $web = $this->actingAs($admin)
            ->from(route('households.settings.edit', $household))
            ->post(route('households.leave', $household));

        $web->assertRedirect(route('households.settings.edit', $household));
        $web->assertSessionHasErrors(['leave' => __('app.errors.cannot_remove_only_admin')]);

        $this->assertDatabaseHas('household_members', ['id' => $adminMembership->id]);

        Sanctum::actingAs($admin);

        $this->postJson(route('api.v1.households.leave', $household))
            ->assertConflict()
            ->assertJsonPath('code', 'conflict')
            ->assertJsonPath('message', __('app.errors.cannot_remove_only_admin'));

        $this->assertDatabaseHas('household_members', ['id' => $adminMembership->id]);
    }

    public function test_admin_with_another_admin_can_leave_household(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        $ownerMembership = HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $admin->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('households.leave', $household))
            ->assertRedirect(route('households.index'));

        $this->assertDatabaseMissing('household_members', [
            'household_id' => $household->id,
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('household_members', ['id' => $ownerMembership->id]);
    }

    public function test_plain_member_can_leave_household_through_api_and_loses_household_access(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);
        $member->update(['active_household_id' => $household->id]);

        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.households.leave', $household))
            ->assertNoContent();

        $this->assertDatabaseMissing('household_members', [
            'household_id' => $household->id,
            'user_id' => $member->id,
        ]);
        $this->assertNull($member->fresh()->active_household_id);

        $this->getJson(route('api.v1.households.show', $household))
            ->assertForbidden();
    }

    public function test_non_member_cannot_leave_household_through_api(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($outsider);

        $this->postJson(route('api.v1.households.leave', $household))
            ->assertForbidden();

        $this->assertDatabaseHas('household_members', [
            'household_id' => $household->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_leaving_clears_the_household_access_cache(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);

        $this->actingAs($member);
        $access = app(HouseholdAccess::class);

        $this->assertTrue($access->allows($member, $household, 'shopping_lists'));

        app(LeaveHousehold::class)->execute($household, $member);

        $this->assertNull($access->membership($member, $household));
        $this->assertFalse($access->allows($member, $household, 'shopping_lists'));
    }
}
