<?php

namespace Tests\Feature\Api\V1;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API endpoints added for the mobile T4 (Hogares) designs: join by code,
 * household settings payload and invite links index.
 */
class HouseholdT4ApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Role $role;

    protected Household $household;

    protected HouseholdMember $ownerMember;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['key' => 'households']);
        foreach (['households.index', 'households.store', 'households.show', 'households.update', 'households.destroy', 'households.invite', 'households.remove', 'households.switch', 'households.edit'] as $routeName) {
            Permission::create(['route_name' => $routeName, 'permission_group_id' => $group->id]);
        }

        $this->role = Role::create(['name' => 'user', 'slug' => 'user']);
        $this->role->syncPermissions(Permission::all());

        Role::firstOrCreate(['slug' => 'user-invitation'], ['name' => 'User - Invitation', 'is_system' => true]);

        $this->user = User::factory()->create();
        $this->user->assignRole($this->role);

        $this->household = Household::factory()->create([
            'created_by' => $this->user->id,
            'invite_code' => 'JOIN1234',
        ]);
        $this->ownerMember = HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $this->user->id,
            'role' => HouseholdRole::Admin,
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($this->user);
    }

    private function makeMember(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['active_household_id' => null], $attributes));
        $user->assignRole($this->role);

        return $user;
    }

    public function test_join_by_code_adds_membership_and_sets_active_household(): void
    {
        $joiner = $this->makeMember();
        Sanctum::actingAs($joiner);

        $response = $this->postJson(route('api.v1.households.join'), ['code' => 'JOIN1234']);

        $response->assertOk()
            ->assertJsonPath('data.id', $this->household->id)
            ->assertJsonPath('data.members_count', 2);

        $this->assertDatabaseHas('household_members', [
            'household_id' => $this->household->id,
            'user_id' => $joiner->id,
            'role' => HouseholdRole::Member->value,
        ]);
        $this->assertSame($this->household->id, $joiner->fresh()->active_household_id);
    }

    public function test_join_by_code_rejects_an_unknown_code(): void
    {
        $joiner = $this->makeMember();
        Sanctum::actingAs($joiner);

        $this->postJson(route('api.v1.households.join'), ['code' => 'NOPE0000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertDatabaseMissing('household_members', ['user_id' => $joiner->id]);
    }

    public function test_join_by_code_is_idempotent_for_existing_members(): void
    {
        $response = $this->postJson(route('api.v1.households.join'), ['code' => 'JOIN1234']);

        $response->assertOk()->assertJsonPath('data.id', $this->household->id);
        $this->assertSame(1, HouseholdMember::where('household_id', $this->household->id)->count());
    }

    public function test_settings_endpoint_returns_modules_tags_and_default_split_for_members(): void
    {
        $memberUser = $this->makeMember();
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $memberUser->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($memberUser);

        $response = $this->getJson(route('api.v1.households.settings.show', $this->household));

        $response->assertOk()
            ->assertJsonPath('data.household.id', $this->household->id)
            ->assertJsonPath('data.default_split_type', 'equal')
            ->assertJsonStructure([
                'data' => [
                    'household' => ['id', 'name'],
                    'modules',
                    'tags',
                    'available_tags',
                    'features',
                    'warnings',
                    'has_open_settlement_expenses',
                ],
            ]);
    }

    public function test_invite_links_index_lists_created_links(): void
    {
        $created = $this->postJson(route('api.v1.households.invite-links.store', $this->household), [
            'max_uses' => 5,
        ]);
        $created->assertCreated();

        $response = $this->getJson(route('api.v1.households.invite-links.index', $this->household));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'token', 'url', 'uses_count', 'max_uses', 'usable']]])
            ->assertJsonPath('data.0.max_uses', 5)
            ->assertJsonPath('data.0.usable', true);

        // Un miembro no administrador también puede ver los enlaces activos (modo lectura).
        $memberUser = $this->makeMember();
        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $memberUser->id,
            'role' => HouseholdRole::Member,
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($memberUser);

        $this->getJson(route('api.v1.households.invite-links.index', $this->household))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
