<?php

namespace Tests\Feature;

use App\Enums\HouseholdRole;
use App\Enums\InvitationStatus;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use App\Notifications\HouseholdInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HouseholdInvitationResendTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Household $household;

    protected Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['key' => 'households']);
        Permission::create(['route_name' => 'households.edit', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.invite', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.edit', 'permission_group_id' => $group->id]);

        $this->role = Role::create(['name' => 'user', 'slug' => 'user']);
        $this->role->syncPermissions(Permission::all());

        Role::firstOrCreate(['slug' => 'user-invitation'], ['name' => 'User - Invitation', 'is_system' => true]);

        $this->user = User::factory()->create();
        $this->user->assignRole($this->role);

        $this->household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $this->user->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);
    }

    public function test_web_resend_renews_expired_invitation_restores_pending_and_resends_notification(): void
    {
        $this->freezeSecond();
        Notification::fake();

        $invitee = User::factory()->create();
        $token = Str::random(64);
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => $invitee->email,
            'status' => InvitationStatus::Expired,
            'token' => $token,
            'expires_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('households.invitations.resend', [$this->household, $invitation]));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $fresh = $invitation->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(InvitationStatus::Pending, $fresh->status);
        $this->assertSame($token, $fresh->token);
        $this->assertNull($fresh->accepted_at);
        $this->assertTrue($fresh->expires_at->equalTo(now()->addDays(7)));

        Notification::assertSentTo(
            $invitee,
            HouseholdInvitationNotification::class,
            fn (HouseholdInvitationNotification $notification): bool => $notification->invitation->id === $fresh->id,
        );
    }

    public function test_api_resend_renews_expired_derived_invitation_and_restores_pending(): void
    {
        $this->freezeSecond();
        Notification::fake();
        Sanctum::actingAs($this->user);

        $invitee = User::factory()->create();
        $token = Str::random(64);
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => $invitee->email,
            'status' => InvitationStatus::Pending,
            'token' => $token,
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->postJson(route('api.v1.households.invitations.resend', [$this->household, $invitation]));

        $response->assertOk()
            ->assertJsonPath('data.id', $invitation->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.accepted_at', null)
            ->assertJsonPath('data.expires_at', now()->addDays(7)->toISOString())
            ->assertJsonPath('message', __('app.toast.invitation_sent'));

        $fresh = $invitation->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(InvitationStatus::Pending, $fresh->status);
        $this->assertSame($token, $fresh->token);
        $this->assertTrue($fresh->expires_at->equalTo(now()->addDays(7)));

        Notification::assertSentTo(
            $invitee,
            HouseholdInvitationNotification::class,
            fn (HouseholdInvitationNotification $notification): bool => $notification->invitation->id === $fresh->id,
        );
    }

    public function test_web_resend_refuses_accepted_invitation(): void
    {
        Notification::fake();

        $invitee = User::factory()->create();
        $acceptedAt = now()->subHour()->startOfSecond();
        $expiresAt = now()->addDays(2)->startOfSecond();
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => $invitee->email,
            'status' => InvitationStatus::Accepted,
            'token' => Str::random(64),
            'expires_at' => $expiresAt,
            'accepted_at' => $acceptedAt,
        ]);

        $response = $this->actingAs($this->user)
            ->from(route('households.settings.edit', $this->household))
            ->post(route('households.invitations.resend', [$this->household, $invitation]));

        $response->assertRedirect(route('households.settings.edit', $this->household));
        $response->assertSessionHasErrors('invitation');

        $fresh = $invitation->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(InvitationStatus::Accepted, $fresh->status);
        $this->assertTrue($fresh->accepted_at->equalTo($acceptedAt));
        $this->assertTrue($fresh->expires_at->equalTo($expiresAt));

        Notification::assertNothingSent();
    }

    public function test_api_resend_refuses_accepted_invitation(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->user);

        $invitee = User::factory()->create();
        $acceptedAt = now()->subHour()->startOfSecond();
        $expiresAt = now()->addDays(2)->startOfSecond();
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => $invitee->email,
            'status' => InvitationStatus::Accepted,
            'token' => Str::random(64),
            'expires_at' => $expiresAt,
            'accepted_at' => $acceptedAt,
        ]);

        $this->postJson(route('api.v1.households.invitations.resend', [$this->household, $invitation]))
            ->assertConflict()
            ->assertJsonPath('code', 'conflict');

        $fresh = $invitation->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(InvitationStatus::Accepted, $fresh->status);
        $this->assertTrue($fresh->accepted_at->equalTo($acceptedAt));
        $this->assertTrue($fresh->expires_at->equalTo($expiresAt));

        Notification::assertNothingSent();
    }

    public function test_web_resend_is_admin_only(): void
    {
        $member = User::factory()->create();
        $member->assignRole($this->role);
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);

        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => 'member-invite@example.com',
            'status' => InvitationStatus::Pending,
            'token' => Str::random(64),
            'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($member)
            ->post(route('households.invitations.resend', [$this->household, $invitation]))
            ->assertForbidden();
    }

    public function test_api_resend_is_admin_only(): void
    {
        $member = User::factory()->create();
        $member->assignRole($this->role);
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $member->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);

        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => 'member-invite@example.com',
            'status' => InvitationStatus::Pending,
            'token' => Str::random(64),
            'expires_at' => now()->addDays(3),
        ]);

        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.households.invitations.resend', [$this->household, $invitation]))
            ->assertForbidden();
    }
}
