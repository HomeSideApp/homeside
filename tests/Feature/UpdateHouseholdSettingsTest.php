<?php

namespace Tests\Feature;

use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\HouseholdInviteLink;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UpdateHouseholdSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected Household $household;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Create permissions
        $group = PermissionGroup::create(['key' => 'households']);
        Permission::create(['route_name' => 'households.edit', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.update', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.edit', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.update', 'permission_group_id' => $group->id]);

        // Create role with permissions
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['households.edit', 'households.update', 'households.settings.edit', 'households.settings.update']);

        // Create user and assign role
        $this->user = User::factory()->create();
        $this->user->assignRole($role);

        // Create household
        $this->household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $this->household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);
    }

    public function test_admin_can_update_household_name(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => 'Mi hogar actualizado',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('households', [
            'id' => $this->household->id,
            'name' => 'Mi hogar actualizado',
        ]);
    }

    public function test_admin_can_update_description(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'description' => 'Una descripción de prueba',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('households', [
            'id' => $this->household->id,
            'description' => 'Una descripción de prueba',
        ]);
    }

    public function test_admin_can_upload_image(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('household.jpg', 200, 200);

        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'image' => $image,
            ]);

        $response->assertRedirect();
        $this->assertNotNull($this->household->fresh()->image_url);
    }

    public function test_admin_can_remove_image(): void
    {
        Storage::fake('local');

        // First, set an image on the household
        $this->household->update(['image_url' => 'households/'.$this->household->id.'/test.jpg']);

        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'remove_image' => true,
            ]);

        $response->assertRedirect();
        $this->assertNull($this->household->fresh()->image_url);
    }

    public function test_admin_can_toggle_modules(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'modules' => [
                    'shopping_lists' => true,
                    'recipes' => false,
                    'economy' => true,
                ],
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('household_modules', [
            'household_id' => $this->household->id,
            'module' => 'recipes',
            'enabled' => false,
        ]);

        $this->assertDatabaseHas('household_modules', [
            'household_id' => $this->household->id,
            'module' => 'shopping_lists',
            'enabled' => true,
        ]);
    }

    public function test_admin_can_add_predefined_tags(): void
    {
        Tag::create(['name' => 'Familia', 'slug' => 'familia', 'type' => 'predefined']);
        Tag::create(['name' => 'Pareja', 'slug' => 'pareja', 'type' => 'predefined']);

        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'tags' => ['Familia', 'Pareja'],
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('tags', ['slug' => 'familia']);
        $this->assertDatabaseHas('tags', ['slug' => 'pareja']);
        $this->assertCount(2, $this->household->fresh()->tags);
    }

    public function test_admin_can_create_custom_tags(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'tags' => ['Mi tag personalizado'],
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('tags', [
            'slug' => 'mi-tag-personalizado',
            'type' => 'custom',
        ]);
        $this->assertCount(1, $this->household->fresh()->tags);
    }

    public function test_non_member_is_redirected(): void
    {
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->post("/households/{$this->household->id}/settings", [
                'name' => 'Hogar hackeado',
            ]);

        // Middleware redirects non-members before controller can check authorization
        $response->assertRedirect();
    }

    public function test_member_without_permission_is_redirected(): void
    {
        $member = User::factory()->create();
        HouseholdMember::create([
            'user_id' => $member->id,
            'household_id' => $this->household->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($member)
            ->post("/households/{$this->household->id}/settings", [
                'name' => 'Hogar modificado',
            ]);

        // Member gets 403 from permission middleware (no permission)
        $response->assertForbidden();
    }

    public function test_name_is_required(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => '',
            ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_description_max_length(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'description' => str_repeat('a', 1001),
            ]);

        $response->assertSessionHasErrors('description');
    }

    public function test_edit_settings_page_loads(): void
    {
        $response = $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit");

        $response->assertOk();
    }

    public function test_admin_can_set_default_split_type(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'default_split_type' => 'percentage',
            ]);

        $response->assertRedirect();

        $module = $this->household->fresh()->modules()
            ->where('module', 'economy')
            ->first();

        $this->assertNotNull($module);
        $this->assertSame('percentage', $module->settings['default_split_type'] ?? null);
    }

    public function test_the_settings_endpoint_is_post_only_and_validates_the_uploaded_image_precognitively(): void
    {
        Storage::fake('public');

        $url = "/households/{$this->household->id}/settings";

        // Multipart bodies are only parsed by PHP on POST, so the verb that
        // carries the `image` upload must be POST and PUT must be gone.
        $this->actingAs($this->user)->put($url, ['name' => 'Otro nombre'])->assertStatus(405);

        // A precognitive POST does reach the rules with the file attached: a
        // PDF is not an image, so the field is rejected and nothing persists.
        $this->actingAs($this->user)
            ->withPrecognition()
            ->post($url, [
                'name' => $this->household->name,
                'image' => UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');

        $this->assertNull($this->household->fresh()->image_url);
    }

    public function test_default_split_type_rejects_unknown_values(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'default_split_type' => 'banana',
            ]);

        $response->assertSessionHasErrors('default_split_type');
    }

    public function test_edit_settings_page_exposes_default_split_type(): void
    {
        $this->household->modules()->updateOrCreate(
            ['module' => 'economy'],
            ['enabled' => true, 'settings' => ['default_split_type' => 'fixed']],
        );

        $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('default_split_type', 'fixed'));
    }

    public function test_edit_settings_page_exposes_non_cancelled_invitations_with_derived_statuses_and_accepted_at(): void
    {
        $acceptedAt = now()->subMinutes(1)->startOfSecond();
        $accepted = $this->createInvitation([
            'email' => 'accepted@example.com',
            'status' => 'accepted',
            'accepted_at' => $acceptedAt,
            'expires_at' => now()->addDays(3),
            'created_at' => now()->subMinutes(1),
        ]);
        $expiredDerived = $this->createInvitation([
            'email' => 'expired@example.com',
            'status' => 'pending',
            'expires_at' => now()->subDay(),
            'created_at' => now()->subMinutes(2),
        ]);
        $pending = $this->createInvitation([
            'email' => 'pending@example.com',
            'status' => 'pending',
            'expires_at' => now()->addDays(5),
            'created_at' => now()->subMinutes(3),
        ]);
        $cancelled = $this->createInvitation([
            'email' => 'cancelled@example.com',
            'status' => 'cancelled',
            'expires_at' => now()->addDays(5),
            'created_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('can_manage', true)
                ->where('role', 'admin')
                ->where('household.invite_code', $this->household->invite_code)
                ->has('household.pending_invitations', 1)
                ->has('invitations', 3)
                ->where('invitations.0.id', $accepted->id)
                ->where('invitations.0.status', 'accepted')
                ->where('invitations.0.accepted_at', $acceptedAt->toISOString())
                ->where('invitations.1.id', $expiredDerived->id)
                ->where('invitations.1.status', 'expired')
                ->where('invitations.1.accepted_at', null)
                ->where('invitations.2.id', $pending->id)
                ->where('invitations.2.status', 'pending')
                ->where('invitations.2.accepted_at', null)
                ->where('invitations', fn ($invitations): bool => $invitations->every(
                    fn (array $invitation): bool => ! array_key_exists('token', $invitation)
                ) && $invitations->every(
                    fn (array $invitation): bool => $invitation['id'] !== $cancelled->id
                )));
    }

    public function test_plain_member_can_open_settings_edit_read_only_with_role_invitations_and_invite_code(): void
    {
        $member = User::factory()->create();
        HouseholdMember::create([
            'user_id' => $member->id,
            'household_id' => $this->household->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);
        $invitation = $this->createInvitation([
            'email' => 'pending@example.com',
            'status' => 'pending',
            'expires_at' => now()->addDays(3),
            'created_at' => now(),
        ]);

        $this->actingAs($member)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('can_manage', false)
                ->where('role', 'member')
                ->where('household.invite_code', $this->household->invite_code)
                ->has('invitations', 1)
                ->where('invitations.0.id', $invitation->id)
                ->has('householdAccessDefaults'));
    }

    public function test_plain_member_cannot_update_settings_or_regenerate_invite_code(): void
    {
        $member = User::factory()->create();
        HouseholdMember::create([
            'user_id' => $member->id,
            'household_id' => $this->household->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);
        $originalName = $this->household->name;
        $originalCode = $this->household->invite_code;

        $this->actingAs($member)
            ->post("/households/{$this->household->id}/settings", ['name' => 'Hogar hackeado'])
            ->assertForbidden();

        $this->assertSame($originalName, $this->household->fresh()->name);

        $this->actingAs($member)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'regenerate_invite_code' => true,
            ])
            ->assertForbidden();

        $this->assertSame($originalCode, $this->household->fresh()->invite_code);
    }

    public function test_plain_member_cannot_invite_resend_manage_links_permissions_or_remove_other_members(): void
    {
        $member = User::factory()->create();
        HouseholdMember::create([
            'user_id' => $member->id,
            'household_id' => $this->household->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);
        $otherMember = HouseholdMember::create([
            'user_id' => User::factory()->create()->id,
            'household_id' => $this->household->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);
        $invitation = $this->createInvitation([
            'email' => 'pending@example.com',
            'status' => 'pending',
            'expires_at' => now()->addDays(3),
            'created_at' => now(),
        ]);
        $link = HouseholdInviteLink::create([
            'household_id' => $this->household->id,
            'created_by' => $this->user->id,
            'token' => 'token-'.Str::random(40),
        ]);

        $this->actingAs($member)
            ->post(route('households.invite', $this->household), ['email' => 'new@example.com'])
            ->assertForbidden();
        $this->actingAs($member)
            ->post(route('households.invitations.resend', [$this->household, $invitation]))
            ->assertForbidden();
        $this->actingAs($member)
            ->post(route('households.invite-links.store', $this->household), [])
            ->assertForbidden();
        $this->actingAs($member)
            ->delete(route('households.invite-links.destroy', [$this->household, $link]))
            ->assertForbidden();
        $this->actingAs($member)
            ->patch(route('households.members.permissions', [$this->household, $otherMember]), ['access_profile' => 'member'])
            ->assertForbidden();
        $this->actingAs($member)
            ->delete(route('households.remove', [$this->household, $otherMember]))
            ->assertForbidden();

        $this->assertDatabaseMissing('household_invitations', [
            'household_id' => $this->household->id,
            'email' => 'new@example.com',
        ]);
        $this->assertDatabaseHas('household_invitations', [
            'id' => $invitation->id,
            'status' => 'pending',
        ]);
        $this->assertNull($link->fresh()->revoked_at);
        $this->assertDatabaseHas('household_members', ['id' => $otherMember->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createInvitation(array $attributes): HouseholdInvitation
    {
        $invitation = HouseholdInvitation::create([
            'household_id' => $this->household->id,
            'invited_by' => $this->user->id,
            'email' => $attributes['email'],
            'status' => $attributes['status'],
            'token' => Str::random(64),
            'expires_at' => $attributes['expires_at'],
            'accepted_at' => $attributes['accepted_at'] ?? null,
        ]);

        DB::table('household_invitations')
            ->where('id', $invitation->id)
            ->update([
                'created_at' => $attributes['created_at'],
                'updated_at' => $attributes['created_at'],
            ]);

        return $invitation->fresh();
    }

    public function test_admin_can_set_mixed_default_split_type(): void
    {
        $response = $this->actingAs($this->user)
            ->post("/households/{$this->household->id}/settings", [
                'name' => $this->household->name,
                'default_split_type' => 'mixed',
            ]);

        $response->assertRedirect();

        $module = $this->household->fresh()->modules()
            ->where('module', 'economy')
            ->first();

        $this->assertNotNull($module);
        $this->assertSame('mixed', $module->settings['default_split_type'] ?? null);

        $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('default_split_type', 'mixed'));
    }

    public function test_edit_settings_page_exposes_open_settlement_expenses_flag(): void
    {
        $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('has_open_settlement_expenses', false));

        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->user)->shared()->create([
            'amount_minor' => 1000,
        ]);

        $this->actingAs($this->user)
            ->get("/households/{$this->household->id}/settings/edit")
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('has_open_settlement_expenses', true));
    }
}
