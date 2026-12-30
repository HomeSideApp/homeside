<?php

namespace Tests\Feature;

use App\Actions\Ai\AcceptAiActionProposal;
use App\Actions\Economy\GetHouseholdsComparison;
use App\Actions\Households\AcceptInvitation;
use App\Actions\Households\DeleteHousehold;
use App\Actions\Households\InviteMember;
use App\Actions\Households\RemoveMember;
use App\Actions\Households\TransferHouseholdOwnership;
use App\Actions\Households\UpdateMemberPermissions;
use App\Actions\Recipes\AddToShoppingList;
use App\Actions\ShoppingLists\ListShoppingLists;
use App\Ai\Tools\GetShoppingListsTool;
use App\Data\Households\InviteMemberData;
use App\Data\Recipes\AddToListData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\HouseholdRole;
use App\Models\Contact;
use App\Models\ContactSource;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRecipe;
use App\Models\ListItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\RecipeReference;
use App\Models\RecipeStep;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Models\AiActionProposal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HouseholdPermissionsTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['recipes.update'])]
    #[TestWith(['api.v1.recipes.update'])]
    public function test_recipe_update_authorizes_before_validating_an_invalid_payload(string $routeName): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$user] = $this->household();
        $user->assignRole('user');
        $recipe = Recipe::factory()->create();
        $name = $recipe->name;

        $this->actingAs($user)->putJson(route($routeName, $recipe), ['name' => []])->assertForbidden();

        $this->assertSame($name, $recipe->refresh()->name);
    }

    #[TestWith(['lists.items.update', 'POST'])]
    #[TestWith(['api.v1.lists.items.update', 'PUT'])]
    public function test_list_item_update_rejects_a_foreign_item_before_validating_the_payload(string $routeName, string $httpMethod): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$user] = $this->household();
        $user->assignRole('user');
        $list = ShoppingList::factory()->create(['household_id' => null, 'created_by' => $user->id]);
        $item = ListItem::factory()->create();
        $quantity = $item->quantity;

        $this->actingAs($user)->json($httpMethod, route($routeName, [$list, $item]), ['quantity' => 'invalid'], ['Idempotency-Key' => 'foreign-item-before-validation'])->assertNotFound();

        $this->assertSame($quantity, $item->refresh()->quantity);
    }

    #[TestWith(['households.show'])]
    #[TestWith(['households.settings.edit'])]
    public function test_household_forms_receive_access_profile_defaults_from_the_server(string $routeName): void
    {
        [$owner, $household] = $this->household();
        $collaboration = ['shopping_lists' => 'write', 'recipes' => 'write', 'economy' => 'write', 'contacts' => 'write', 'inventory' => 'write', 'tasks' => 'write'];
        $defaults = [
            'admin' => $collaboration,
            'member' => $collaboration,
            'buyer' => ['shopping_lists' => 'write', 'recipes' => 'read', 'economy' => 'none', 'contacts' => 'none', 'inventory' => 'read', 'tasks' => 'read'],
            'reader' => ['shopping_lists' => 'read', 'recipes' => 'read', 'economy' => 'read', 'contacts' => 'read', 'inventory' => 'read', 'tasks' => 'read'],
        ];

        $this->actingAs($owner)->get(route($routeName, $household))
            ->assertInertia(fn ($page) => $page->where('householdAccessDefaults', $defaults));
    }

    public function test_recipe_ingredients_require_collaboration_in_the_recipe_and_destination(): void
    {
        [$owner, $household] = $this->household();
        $user = User::factory()->create();
        $member = HouseholdMember::factory()->create(['household_id' => $household->id, 'user_id' => $user->id, 'access_profile' => 'reader']);
        $recipe = Recipe::factory()->create(['owner_id' => $owner->id]);
        HouseholdRecipe::create(['household_id' => $household->id, 'recipe_id' => $recipe->id, 'shared_by' => $owner->id]);
        $list = ShoppingList::factory()->create(['household_id' => null, 'created_by' => $user->id]);
        RecipeIngredient::factory()->create(['recipe_id' => $recipe->id, 'optional' => false]);
        $action = app(AddToShoppingList::class);
        try {
            $action->execute($recipe, $list, new AddToListData(1), $user);
            $this->fail('Reading a shared recipe must not permit adding ingredients.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $member->update(['module_access' => array_replace($member->permissions(), ['recipes' => 'write'])]);
        $this->assertCount(1, $action->execute($recipe, $list, new AddToListData(1), $user));
        $foreignList = ShoppingList::factory()->create(['household_id' => $household->id]);
        $this->expectException(AuthorizationException::class);
        $action->execute($recipe, $foreignList, new AddToListData(1), $user);
    }

    public function test_personal_recipe_does_not_embed_an_original_after_household_access_is_revoked(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$owner, $household] = $this->household();
        $user = User::factory()->create();
        $user->assignRole('user');
        $member = HouseholdMember::factory()->create(['household_id' => $household->id, 'user_id' => $user->id, 'access_profile' => 'reader']);
        $source = Recipe::factory()->create(['owner_id' => $owner->id]);
        HouseholdRecipe::create(['household_id' => $household->id, 'recipe_id' => $source->id, 'shared_by' => $owner->id]);
        $personal = Recipe::factory()->create(['owner_id' => $user->id, 'derived_from_recipe_id' => $source->id]);
        $step = RecipeStep::factory()->create(['recipe_id' => $personal->id]);
        RecipeReference::factory()->create(['recipe_id' => $personal->id, 'recipe_step_id' => $step->id, 'referenced_recipe_id' => $source->id]);
        $this->actingAs($user)->getJson(route('api.v1.recipes.show', $personal))->assertOk()->assertJsonPath('data.derived_from.id', $source->id);
        $member->update(['module_access' => array_replace($member->permissions(), ['recipes' => 'none'])]);
        $this->getJson(route('api.v1.recipes.show', $personal))->assertOk()->assertJsonPath('data.derived_from', null);
        $this->get(route('recipes.cook', $personal))->assertOk()->assertInertia(fn ($page) => $page->where('recipe.derived_from', null)->where('recipe.steps.0.recipe_references.0.referenced_recipe', null));
        $this->get(route('recipes.edit', $personal))->assertOk()->assertInertia(fn ($page) => $page->where('recipe.steps.0.recipe_references.0.referenced_recipe', null));
    }

    public function test_recipe_detail_hides_other_households_after_read_access_is_revoked(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$owner, $household] = $this->household();
        $owner->assignRole('user');
        $user = User::factory()->create();
        $user->assignRole('user');
        $member = HouseholdMember::factory()->create(['household_id' => $household->id, 'user_id' => $user->id, 'access_profile' => 'reader']);
        $other = Household::factory()->create();
        $recipe = Recipe::factory()->create(['owner_id' => $owner->id]);
        foreach ([$household, $other] as $destination) {
            HouseholdRecipe::create(['household_id' => $destination->id, 'recipe_id' => $recipe->id, 'shared_by' => $owner->id]);
        }
        $this->actingAs($user)->get(route('recipes.show', $recipe))->assertOk()->assertInertia(fn ($page) => $page
            ->has('recipe.households', 1)->where('recipe.households.0.id', $household->id));
        $member->update(['module_access' => array_replace($member->permissions(), ['recipes' => 'none'])]);
        $this->get(route('recipes.show', $recipe))->assertForbidden();
    }

    public function test_profiles_and_overrides_are_independent_in_each_household(): void
    {
        $user = User::factory()->create();
        $first = Household::factory()->create();
        $second = Household::factory()->create();
        $member = HouseholdMember::factory()->create(['user_id' => $user->id, 'household_id' => $first->id, 'access_profile' => HouseholdAccessProfile::Reader]);
        HouseholdMember::factory()->create(['user_id' => $user->id, 'household_id' => $second->id, 'access_profile' => HouseholdAccessProfile::Buyer]);
        $access = app(HouseholdAccess::class);
        foreach (['shopping_lists', 'recipes', 'economy', 'contacts', 'inventory', 'tasks'] as $area) {
            $this->assertTrue($access->allows($user, $first, $area));
            $this->assertFalse($access->allows($user, $first, $area, true));
        }
        $this->assertTrue($access->allows($user, $second, 'shopping_lists', true));
        $this->assertFalse($access->allows($user, $second, 'economy'));
        $member->update(['module_access' => array_replace($member->permissions(), ['economy' => 'none'])]);
        $this->assertFalse($access->allows($user, $first, 'economy'));
        $member->delete();
        $this->assertFalse($access->allows($user, $first, 'shopping_lists'));
    }

    public function test_permissions_endpoint_rejects_other_households_and_unknown_access(): void
    {
        [$owner, $household, $admin] = $this->household();
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $this->actingAs($owner)->patchJson(route('households.members.permissions', [$household, $member]), ['module_access' => ['bad' => 'write']])->assertUnprocessable();
        $this->patchJson(route('households.members.permissions', [$household, $member]), ['access_profile' => 'reader', 'module_access' => ['economy' => 'none']])->assertOk()->assertJsonPath('data.role', 'member')->assertJsonPath('data.module_access.economy', 'none');
        $this->assertSame('read', $member->refresh()->permissions()['shopping_lists']);
        $alien = HouseholdMember::factory()->create();
        $this->patchJson(route('households.members.permissions', [$household, $alien]), ['access_profile' => 'member'])->assertNotFound();
        $this->actingAs($member->user)->patchJson(route('households.members.permissions', [$household, $admin]), ['access_profile' => 'member'])->assertForbidden();
    }

    public function test_administration_is_separate_from_content_and_owner_cannot_be_demoted(): void
    {
        [$owner, $household, $admin] = $this->household();
        $action = app(UpdateMemberPermissions::class);
        $action->execute($household, $admin, $owner, ['module_access' => ['economy' => 'none']]);
        $this->assertTrue(app(HouseholdAccess::class)->manages($owner, $household));
        $this->assertFalse(app(HouseholdAccess::class)->allows($owner, $household, 'economy'));
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('app.permissions.owner_transfer_required'));
        $action->execute($household, $admin, $owner, ['access_profile' => 'member']);
    }

    public function test_stale_owner_cannot_delete_or_transfer_a_household_after_another_transfer(): void
    {
        [$owner, $household] = $this->household();
        $next = HouseholdMember::factory()->create(['household_id' => $household->id, 'role' => 'admin']);
        $action = app(TransferHouseholdOwnership::class);
        $action->execute($household, $owner, $next->id);
        $this->actingAs($owner);
        try {
            app(DeleteHousehold::class)->execute($household);
            $this->fail('A stale owner must not delete a transferred household.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        try {
            $action->execute($household, $owner, $next->id);
            $this->fail('A stale owner must not transfer ownership again.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertDatabaseHas('households', ['id' => $household->id, 'owner_id' => $next->user_id]);
    }

    public function test_household_survives_former_creator_deletion_after_ownership_transfer(): void
    {
        [$owner, $household, $admin] = $this->household();
        $next = HouseholdMember::factory()->create(['household_id' => $household->id, 'role' => HouseholdRole::Admin]);
        app(TransferHouseholdOwnership::class)->execute($household, $owner, $next->id);
        $owner->delete();
        $this->assertDatabaseHas('households', ['id' => $household->id, 'owner_id' => $next->user_id, 'created_by' => null]);
    }

    public function test_reader_cannot_write_lists_and_personal_lists_remain_owned(): void
    {
        $reader = HouseholdMember::factory()->create(['access_profile' => HouseholdAccessProfile::Reader]);
        $list = ShoppingList::factory()->create(['household_id' => $reader->household_id]);
        $this->assertTrue($reader->user->can('view', $list));
        $this->assertFalse($reader->user->can('update', $list));
        $private = ShoppingList::factory()->create(['household_id' => null, 'created_by' => $reader->user_id]);
        $this->assertTrue($reader->user->can('update', $private));
        $reader->household->modules()->where('module', 'shopping_lists')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($reader->user_id);
        $this->assertFalse($reader->user->can('view', $list));
    }

    public function test_reader_economy_is_equal_on_web_and_api_and_excludes_private_data(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$owner, $household] = $this->household();
        $reader = User::factory()->create();
        $reader->assignRole('user');
        HouseholdMember::factory()->create(['household_id' => $household->id, 'user_id' => $reader->id, 'access_profile' => 'reader']);
        $shared = EconomicTransaction::factory()->forHousehold($household)->createdBy($owner)->shared()->create();
        $private = EconomicTransaction::factory()->forHousehold($household)->createdBy($owner)->create();
        $this->actingAs($reader)->get(route('households.economy.show', [$household, $shared]))->assertOk();
        $this->getJson(route('api.v1.households.economy.transactions.show', [$household, $shared]))->assertOk();
        $this->get(route('households.economy.show', [$household, $private]))->assertForbidden();
        $this->getJson(route('api.v1.households.economy.transactions.show', [$household, $private]))->assertForbidden();
        $this->putJson(route('api.v1.households.economy.transactions.update', [$household, $shared]), ['title' => 'Blocked'], ['Idempotency-Key' => 'reader-blocked-update'])->assertForbidden();
        $this->get(route('households.economy.create', $household))->assertForbidden();
        $this->assertFalse($reader->can('update', $shared));
    }

    public function test_personal_list_catalog_exposes_only_allowed_households_and_their_write_capability(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');
        $reader = HouseholdMember::factory()->create(['user_id' => $user->id, 'access_profile' => 'reader']);
        $writer = HouseholdMember::factory()->create(['user_id' => $user->id, 'access_profile' => 'member']);
        HouseholdMember::factory()->create(['user_id' => $user->id, 'module_access' => ['shopping_lists' => 'none']]);
        $user->update(['active_household_id' => $reader->household_id]);
        $private = ShoppingList::factory()->create(['household_id' => null, 'created_by' => $user->id]);
        $this->actingAs($user)->get(route('lists.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->has('households', 2)->has('lists', 1)->where('lists.0.id', $private->id)
            ->where('households', fn ($homes) => collect($homes)->keyBy('id')->get($reader->household_id)['can_write'] === false
                && collect($homes)->keyBy('id')->get($writer->household_id)['can_write'] === true));
    }

    public function test_contact_destinations_require_write_access_and_source_destinations_require_administration(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');
        HouseholdMember::factory()->create(['user_id' => $user->id, 'access_profile' => 'reader']);
        $writer = HouseholdMember::factory()->create(['user_id' => $user->id, 'role' => 'member']);
        $this->actingAs($user)->get(route('contacts.index'))->assertOk()->assertInertia(fn ($page) => $page->has('households', 1)->where('households.0.id', $writer->household_id));
        $this->get(route('contacts.sources.index'))->assertOk()->assertInertia(fn ($page) => $page->has('households', 0));
        $writer->update(['role' => 'admin', 'access_profile' => 'admin', 'module_access' => array_replace($writer->permissions(), ['contacts' => 'none'])]);
        $this->get(route('contacts.sources.index'))->assertOk()->assertInertia(fn ($page) => $page->has('households', 1)->where('households.0.id', $writer->household_id));
        $this->get(route('contacts.index'))->assertOk()->assertInertia(fn ($page) => $page->has('households', 0));
    }

    public function test_ai_proposal_rechecks_write_access_and_cannot_execute_twice_from_a_stale_copy(): void
    {
        $member = HouseholdMember::factory()->create();
        $user = $member->user;
        $list = ShoppingList::factory()->create(['household_id' => $member->household_id]);
        $proposal = AiActionProposal::create([
            'user_id' => $user->id, 'household_id' => $member->household_id, 'type' => 'add_shopping_items', 'status' => 'pending',
            'payload' => ['list_id' => $list->id, 'items' => [['custom_name' => 'Milk', 'quantity' => 1]]],
        ]);
        $stale = $proposal->fresh();
        app(HouseholdAccess::class)->capabilities($user, $member->household_id);
        $member->update(['module_access' => array_replace($member->permissions(), ['shopping_lists' => 'read'])]);
        $action = app(AcceptAiActionProposal::class);
        try {
            $action->execute($user, $proposal);
            $this->fail('An AI proposal must not retain revoked write access.');
        } catch (AuthorizationException) {
            $this->assertDatabaseMissing('list_items', ['list_id' => $list->id]);
            $this->assertSame('pending', $proposal->refresh()->status);
        }
        $member->update(['module_access' => array_replace($member->permissions(), ['shopping_lists' => 'write'])]);
        $action->execute($user, $proposal);
        try {
            $action->execute($user, $stale);
            $this->fail('A stale pending proposal must not execute twice.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertSame(1, $list->items()->count());
    }

    public function test_shared_movements_cannot_publish_another_users_private_document(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$owner, $household] = $this->household();
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $document = EconomicDocument::factory()->forHousehold($household)->uploadedBy($owner)->create();
        $this->assertFalse($member->user->can('view', $document));
        $this->actingAs($member->user)->postJson(route('api.v1.households.economy.transactions.store', $household), [
            'type' => 'expense', 'scope' => 'shared', 'title' => 'Invalid document', 'amount' => 12, 'currency' => 'EUR', 'source_document_id' => $document->id,
        ], ['Idempotency-Key' => 'shared-movement-private-document'])->assertUnprocessable()->assertJsonValidationErrors('source_document_id');
        EconomicTransaction::factory()->forHousehold($household)->createdBy($owner)->shared()->create(['source_document_id' => $document->id]);
        $reader = HouseholdMember::factory()->create(['household_id' => $household->id, 'access_profile' => 'reader']);
        $this->assertTrue($reader->user->can('view', $document));
        $this->actingAs($reader->user)->getJson(route('api.v1.households.economy.documents.show', [$household, $document]))->assertOk();
    }

    public function test_revocation_removes_cross_household_totals_and_ai_results(): void
    {
        $member = HouseholdMember::factory()->create();
        $user = $member->user;
        $household = $member->household;
        $list = ShoppingList::factory()->create(['household_id' => $household->id, 'created_by' => $user->id]);
        EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create(['amount_minor' => 1234, 'occurred_at' => now()]);
        $tool = new GetShoppingListsTool(new AiExecutionContextData(userId: $user->id));
        $this->assertStringContainsString($list->id, $tool->handle(new Request([])));
        $this->assertSame(1234, app(GetHouseholdsComparison::class)->execute($user)['totals']['own_minor']);
        $member->update(['module_access' => array_replace($member->permissions(), ['economy' => 'none', 'shopping_lists' => 'none'])]);
        $this->assertSame(0, app(GetHouseholdsComparison::class)->execute($user)['totals']['own_minor']);
        $this->assertSame('[]', $tool->handle(new Request([])));
        $this->assertCount(0, app(ListShoppingLists::class)->execute($user));
    }

    public function test_shared_contacts_follow_local_levels_and_sources_require_administration(): void
    {
        $member = HouseholdMember::factory()->create(['access_profile' => 'reader']);
        $contact = Contact::create(['household_id' => $member->household_id, 'display_name' => 'Shared', 'type' => 'person']);
        $source = new ContactSource(['household_id' => $member->household_id, 'user_id' => null]);
        $this->assertTrue($member->user->can('view', $contact));
        $this->assertFalse($member->user->can('update', $contact));
        $this->assertFalse($member->user->can('update', $source));
        $member->update(['module_access' => array_replace($member->permissions(), ['contacts' => 'none'])]);
        $this->assertFalse($member->user->can('view', $contact));
        $this->assertCount(0, Contact::query()->visibleTo($member->user)->get());
    }

    public function test_profile_resets_defaults_and_partial_patch_preserves_other_areas(): void
    {
        [$owner, $household, $admin] = $this->household();
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $action = app(UpdateMemberPermissions::class);
        $action->execute($household, $member, $owner, ['access_profile' => 'buyer', 'module_access' => ['contacts' => 'read']]);
        $action->execute($household, $member, $owner, ['module_access' => ['economy' => 'read']]);
        $this->assertSame(['shopping_lists' => 'write', 'recipes' => 'read', 'economy' => 'read', 'contacts' => 'read', 'inventory' => 'read', 'tasks' => 'read'], $member->refresh()->permissions());
        $action->execute($household, $member, $owner, ['access_profile' => 'reader']);
        $this->assertSame(HouseholdAccessProfile::Reader->permissions(), $member->refresh()->permissions());
    }

    public function test_owner_cannot_leave_or_delete_account_before_transferring(): void
    {
        [$owner, $household, $admin] = $this->household();
        $next = HouseholdMember::factory()->create(['household_id' => $household->id, 'role' => 'admin']);
        try {
            app(RemoveMember::class)->execute($household, $admin);
            $this->fail('Owner membership must remain.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('household_members', ['id' => $admin->id]);
        }
        $this->expectException(ValidationException::class);
        $owner->delete();
    }

    public function test_all_levels_are_enforced_independently_for_each_area(): void
    {
        $member = HouseholdMember::factory()->create(['module_access' => array_fill_keys(['shopping_lists', 'recipes', 'economy', 'contacts', 'inventory', 'tasks'], 'none')]);
        foreach (['shopping_lists', 'recipes', 'economy', 'contacts', 'inventory', 'tasks'] as $area) {
            foreach (['none', 'read', 'write'] as $level) {
                $member->update(['module_access' => array_replace(array_fill_keys(['shopping_lists', 'recipes', 'economy', 'contacts', 'inventory', 'tasks'], 'none'), [$area => $level])]);
                $this->assertSame($level !== 'none', app(HouseholdAccess::class)->allows($member->user, $member->household_id, $area));
                $this->assertSame($level === 'write', app(HouseholdAccess::class)->allows($member->user, $member->household_id, $area, true));
            }
        }
    }

    public function test_global_administrator_does_not_gain_household_content_access(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('admin');
        $household = Household::factory()->create();
        $list = ShoppingList::factory()->create(['household_id' => $household->id]);
        $this->assertFalse($administrator->can('view', $list));
        $this->assertFalse(app(HouseholdAccess::class)->allows($administrator, $household, 'economy'));
        $this->actingAs($administrator)->getJson(route('api.v1.households.show', $household))->assertForbidden();
    }

    public function test_custom_invitation_permissions_are_copied_atomically(): void
    {
        Notification::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
        [$owner, $household] = $this->household();
        $user = User::factory()->create();
        $invitation = app(InviteMember::class)->execute(InviteMemberData::fromArray([
            'email' => $user->email, 'access_profile' => 'reader', 'module_access' => ['recipes' => 'none'],
        ]), $household, $owner);
        app(AcceptInvitation::class)->execute($invitation->token, $user);
        $member = $household->members()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('read', $member->permissions()['economy']);
        $this->assertSame('none', $member->permissions()['recipes']);
        $this->actingAs($user)->postJson(route('api.v1.households.invitations.accept', $invitation))->assertConflict();
        $this->assertSame(1, $household->members()->where('user_id', $user->id)->count());
    }

    /** @return array{User, Household, HouseholdMember} */
    private function household(): array
    {
        $owner = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        $admin = HouseholdMember::factory()->create(['household_id' => $household->id, 'user_id' => $owner->id, 'role' => HouseholdRole::Admin]);

        return [$owner, $household, $admin];
    }
}
