<?php

namespace Tests\Feature;

use App\Actions\Households\GetHouseholdSettings;
use App\Enums\HouseholdAccessProfile;
use App\Enums\InvitationStatus;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use App\Notifications\HouseholdInvitationNotification;
use App\Notifications\HouseholdInviteNewUserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HouseholdCreateWithInvitesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['key' => 'households']);
        Permission::create(['route_name' => 'households.index', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.create', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.store', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.edit', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.edit', 'permission_group_id' => $group->id]);

        $this->role = Role::create(['name' => 'user', 'slug' => 'user']);
        $this->role->syncPermissions(Permission::all());

        Role::firstOrCreate(['slug' => 'user-invitation'], ['name' => 'User - Invitation', 'is_system' => true]);

        $this->user = User::factory()->create();
        $this->user->assignRole($this->role);
    }

    public function test_web_create_with_invites_creates_pending_member_invitations_and_sends_emails(): void
    {
        Notification::fake();

        $existingInvitee = User::factory()->create(['email' => 'existente@example.com']);

        $response = $this->actingAs($this->user)->post(route('households.store'), [
            'name' => 'Hogar con invitados',
            'invites' => ['existente@example.com', 'nuevo@example.com'],
        ]);

        $response->assertRedirect(route('dashboard'));

        $household = Household::where('name', 'Hogar con invitados')->firstOrFail();
        $invitations = HouseholdInvitation::where('household_id', $household->id)->get();

        $this->assertCount(2, $invitations);
        foreach ($invitations as $invitation) {
            $this->assertSame(InvitationStatus::Pending, $invitation->status);
            $this->assertSame(HouseholdAccessProfile::Member, $invitation->access_profile);
            $this->assertEquals(HouseholdAccessProfile::Member->permissions(), $invitation->module_access);
            $this->assertNull($invitation->accepted_at);
        }

        Notification::assertSentTo($existingInvitee, HouseholdInvitationNotification::class);

        $newUser = User::where('email', 'nuevo@example.com')->firstOrFail();
        Notification::assertSentTo($newUser, HouseholdInviteNewUserNotification::class);
    }

    public function test_api_create_with_invites_creates_pending_member_invitations_and_sends_emails(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->user);

        $existingInvitee = User::factory()->create(['email' => 'invitada@example.com']);

        $response = $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar API con invitados',
            'invites' => ['invitada@example.com', 'nueva@example.com'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('warnings', []);

        $household = Household::where('name', 'Hogar API con invitados')->firstOrFail();
        $invitations = HouseholdInvitation::where('household_id', $household->id)->get();

        $this->assertCount(2, $invitations);
        foreach ($invitations as $invitation) {
            $this->assertSame(InvitationStatus::Pending, $invitation->status);
            $this->assertSame(HouseholdAccessProfile::Member, $invitation->access_profile);
            $this->assertEquals(HouseholdAccessProfile::Member->permissions(), $invitation->module_access);
        }

        Notification::assertSentTo($existingInvitee, HouseholdInvitationNotification::class);

        $newUser = User::where('email', 'nueva@example.com')->firstOrFail();
        Notification::assertSentTo($newUser, HouseholdInviteNewUserNotification::class);
    }

    public function test_web_create_persists_default_split_type_readable_from_settings(): void
    {
        $response = $this->actingAs($this->user)->post(route('households.store'), [
            'name' => 'Hogar porcentual',
            'default_split_type' => 'percentage',
        ]);

        $response->assertRedirect(route('dashboard'));

        $household = Household::where('name', 'Hogar porcentual')->firstOrFail();

        $this->assertDatabaseHas('household_modules', [
            'household_id' => $household->id,
            'module' => 'economy',
        ]);
        $this->assertSame('percentage', (new GetHouseholdSettings)->execute($household)['default_split_type']);
    }

    public function test_api_create_persists_default_split_type_and_icon(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar API configurado',
            'icon' => 'mountain',
            'default_split_type' => 'fixed',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.icon', 'mountain');

        $household = Household::where('name', 'Hogar API configurado')->firstOrFail();
        $this->assertSame('mountain', $household->icon);
        $this->assertSame('fixed', (new GetHouseholdSettings)->execute($household)['default_split_type']);
    }

    public function test_api_create_skips_already_member_email_with_warning(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->user);

        $response = $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar con advertencia',
            'invites' => [$this->user->email, 'valida@example.com'],
        ]);

        $response->assertCreated()
            ->assertJsonCount(1, 'warnings')
            ->assertJsonPath('warnings.0.type', 'invitation')
            ->assertJsonPath('warnings.0.email', $this->user->email)
            ->assertJsonPath('warnings.0.severity', 'warning');

        $household = Household::where('name', 'Hogar con advertencia')->firstOrFail();
        $this->assertDatabaseMissing('household_invitations', [
            'household_id' => $household->id,
            'email' => $this->user->email,
        ]);
        $this->assertDatabaseHas('household_invitations', [
            'household_id' => $household->id,
            'email' => 'valida@example.com',
        ]);
        Notification::assertSentTo(
            User::where('email', 'valida@example.com')->firstOrFail(),
            HouseholdInviteNewUserNotification::class,
        );
    }

    public function test_web_create_skips_already_member_email_with_warning(): void
    {
        $response = $this->actingAs($this->user)->post(route('households.store'), [
            'name' => 'Hogar web con advertencia',
            'invites' => [$this->user->email],
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertInertiaFlash('warnings');
        $response->assertInertiaFlash('warnings', [
            [
                'type' => 'invitation',
                'email' => $this->user->email,
                'message' => 'Este usuario ya es miembro del hogar.',
                'severity' => 'warning',
            ],
        ]);

        $household = Household::where('name', 'Hogar web con advertencia')->firstOrFail();
        $this->assertDatabaseMissing('household_invitations', [
            'household_id' => $household->id,
            'email' => $this->user->email,
        ]);
    }

    public function test_wizard_routes_are_removed(): void
    {
        $household = Household::factory()->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user)->get("/households/{$household->id}/wizard")->assertNotFound();
        $this->actingAs($this->user)->post("/households/{$household->id}/wizard/complete")->assertNotFound();
        $this->actingAs($this->user)->get("/households/{$household->id}/wizard/catalog/search")->assertNotFound();
    }

    public function test_create_validates_invites_and_default_split_type_without_creating_the_household(): void
    {
        Sanctum::actingAs($this->user);
        $householdsBefore = Household::count();

        $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar inválido',
            'invites' => ['duplicada@example.com', 'duplicada@example.com'],
            'default_split_type' => 'banana',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['invites.0', 'invites.1', 'default_split_type']);

        $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar inválido',
            'invites' => array_map(fn (int $i): string => "user{$i}@example.com", range(1, 11)),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['invites']);

        $this->postJson(route('api.v1.households.store'), [
            'name' => 'Hogar inválido',
            'invites' => ['no-es-un-email'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['invites.0']);

        $this->assertSame($householdsBefore, Household::count());
        $this->assertDatabaseMissing('households', ['name' => 'Hogar inválido']);
    }
}
