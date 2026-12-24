<?php

namespace Tests\Feature\Api\V1;

use App\Enums\HouseholdRole;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EconomyAccountsApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $outsider;

    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('user');
        $this->member = User::factory()->create();
        $this->member->assignRole('user');
        $this->outsider = User::factory()->create();
        $this->outsider->assignRole('user');

        $this->household = Household::factory()->create([
            'created_by' => $this->admin->id,
            'owner_id' => $this->admin->id,
        ]);

        HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->admin->id,
            'role' => HouseholdRole::Admin,
        ]);
        HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->member->id,
            'role' => HouseholdRole::Member,
        ]);
    }

    private function method(): PaymentMethod
    {
        return PaymentMethod::factory()->global()->create();
    }

    public function test_personal_account_crud_flow_and_response_shape(): void
    {
        $method = $this->method();
        $otherMethod = $this->method();
        Sanctum::actingAs($this->admin);

        $create = $this->postJson(route('api.v1.economy.me.accounts.store'), [
            'name' => 'Cuenta nómina',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
            'initial_balance_minor' => 10000,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Cuenta nómina')
            ->assertJsonPath('data.scope', 'personal')
            ->assertJsonPath('data.bucket', 'personal')
            ->assertJsonPath('data.is_personal', true)
            ->assertJsonPath('data.is_household_common', false)
            ->assertJsonPath('data.household_id', null)
            ->assertJsonCount(1, 'data.payment_methods')
            ->assertJsonPath('data.payment_methods.0.id', $method->id);

        $accountId = $create->json('data.id');
        $this->assertDatabaseHas('economic_accounts', [
            'id' => $accountId,
            'user_id' => $this->admin->id,
            'household_id' => null,
            'initial_balance_minor' => 10000,
        ]);

        $this->getJson(route('api.v1.economy.me.accounts.show', $accountId))
            ->assertOk()
            ->assertJsonPath('data.id', $accountId)
            ->assertJsonPath('data.balance_minor', 10000)
            ->assertJsonPath('data.payment_methods.0.id', $method->id);

        $this->putJson(route('api.v1.economy.me.accounts.update', $accountId), [
            'name' => 'Cuenta editada',
            'currency' => 'EUR',
            'payment_method_ids' => [$otherMethod->id],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Cuenta editada')
            ->assertJsonCount(1, 'data.payment_methods')
            ->assertJsonPath('data.payment_methods.0.id', $otherMethod->id);

        $this->postJson(route('api.v1.economy.me.accounts.archive', $accountId), ['archived' => true])
            ->assertOk()
            ->assertJsonPath('data.is_archived', true);

        $this->assertSame([], $this->getJson(route('api.v1.economy.me.accounts.index'))->json('data'));

        $archived = $this->getJson(route('api.v1.economy.me.accounts.index', ['include_archived' => '1']))
            ->assertOk()
            ->json('data');
        $this->assertSame([$accountId], array_column($archived, 'id'));

        $this->postJson(route('api.v1.economy.me.accounts.archive', $accountId), ['archived' => false])
            ->assertOk()
            ->assertJsonPath('data.is_archived', false);

        $this->deleteJson(route('api.v1.economy.me.accounts.destroy', $accountId))
            ->assertNoContent();

        $this->assertDatabaseMissing('economic_accounts', ['id' => $accountId]);
    }

    public function test_personal_account_index_excludes_household_common_accounts(): void
    {
        $personal = EconomicAccount::factory()->forUser($this->admin)->create(['name' => 'Personal']);
        EconomicAccount::factory()->forUser($this->admin)->create([
            'name' => 'Común',
            'household_id' => $this->household->id,
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->getJson(route('api.v1.economy.me.accounts.index'))->assertOk();

        $this->assertSame([$personal->id], array_column($response->json('data'), 'id'));
    }

    public function test_personal_accounts_are_owner_only(): void
    {
        $account = EconomicAccount::factory()->forUser($this->admin)->create();
        Sanctum::actingAs($this->member);

        $this->getJson(route('api.v1.economy.me.accounts.show', $account))->assertForbidden();
        $this->putJson(route('api.v1.economy.me.accounts.update', $account), [
            'name' => 'Robada',
            'currency' => 'EUR',
            'payment_method_ids' => [$this->method()->id],
        ])->assertForbidden();
        $this->postJson(route('api.v1.economy.me.accounts.archive', $account))->assertForbidden();
        $this->deleteJson(route('api.v1.economy.me.accounts.destroy', $account))->assertForbidden();

        $this->assertDatabaseHas('economic_accounts', ['id' => $account->id, 'name' => $account->name]);
    }

    public function test_household_accounts_index_and_visibility(): void
    {
        $adminPersonal = EconomicAccount::factory()->forUser($this->admin)->create();
        $memberPersonal = EconomicAccount::factory()->forUser($this->member)->create();
        $common = EconomicAccount::factory()->forUser($this->admin)->create([
            'household_id' => $this->household->id,
        ]);

        Sanctum::actingAs($this->admin);

        $adminIds = array_column(
            $this->getJson(route('api.v1.households.economy.accounts.index', $this->household))
                ->assertOk()
                ->json('data'),
            'id',
        );

        $this->assertContains($adminPersonal->id, $adminIds);
        $this->assertContains($common->id, $adminIds);
        $this->assertNotContains($memberPersonal->id, $adminIds);

        $this->getJson(route('api.v1.households.economy.accounts.show', [$this->household, $common]))
            ->assertOk()
            ->assertJsonPath('data.scope', 'common')
            ->assertJsonPath('data.bucket', 'household')
            ->assertJsonPath('data.is_household_common', true)
            ->assertJsonPath('data.household_id', $this->household->id);

        Sanctum::actingAs($this->member);
        $memberIds = array_column(
            $this->getJson(route('api.v1.households.economy.accounts.index', $this->household))
                ->assertOk()
                ->json('data'),
            'id',
        );
        $this->assertContains($memberPersonal->id, $memberIds);
        $this->assertContains($common->id, $memberIds);
        $this->assertNotContains($adminPersonal->id, $memberIds);

        $this->getJson(route('api.v1.households.economy.accounts.show', [$this->household, $adminPersonal]))
            ->assertForbidden();
        $this->getJson(route('api.v1.households.economy.accounts.show', [$this->household, $common]))
            ->assertOk();

        Sanctum::actingAs($this->outsider);
        $this->getJson(route('api.v1.households.economy.accounts.index', $this->household))
            ->assertForbidden();
    }

    public function test_household_accounts_crud_and_common_account_admin_rules(): void
    {
        $method = $this->method();

        Sanctum::actingAs($this->member);
        $personalResponse = $this->postJson(route('api.v1.households.economy.accounts.store', $this->household), [
            'name' => 'Personal en hogar',
            'scope' => 'personal',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertCreated()
            ->assertJsonPath('data.scope', 'personal')
            ->assertJsonPath('data.household_id', null);

        $personalId = $personalResponse->json('data.id');

        $this->postJson(route('api.v1.households.economy.accounts.store', $this->household), [
            'name' => 'Común prohibida',
            'scope' => 'common',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertForbidden();

        $this->assertDatabaseMissing('economic_accounts', ['name' => 'Común prohibida']);

        Sanctum::actingAs($this->admin);
        $commonResponse = $this->postJson(route('api.v1.households.economy.accounts.store', $this->household), [
            'name' => 'Cuenta común',
            'scope' => 'common',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertCreated()
            ->assertJsonPath('data.scope', 'common')
            ->assertJsonPath('data.household_id', $this->household->id)
            ->assertJsonPath('data.is_household_common', true);

        $commonId = $commonResponse->json('data.id');

        $this->putJson(route('api.v1.households.economy.accounts.update', [$this->household, $commonId]), [
            'name' => 'Cuenta común editada',
            'scope' => 'common',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Cuenta común editada');

        $this->postJson(route('api.v1.households.economy.accounts.archive', [$this->household, $commonId]), ['archived' => true])
            ->assertOk()
            ->assertJsonPath('data.is_archived', true);

        Sanctum::actingAs($this->member);
        $this->putJson(route('api.v1.households.economy.accounts.update', [$this->household, $commonId]), [
            'name' => 'No permitido',
            'scope' => 'common',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertForbidden();
        $this->deleteJson(route('api.v1.households.economy.accounts.destroy', [$this->household, $commonId]))
            ->assertForbidden();

        $this->putJson(route('api.v1.households.economy.accounts.update', [$this->household, $personalId]), [
            'name' => 'Personal editada',
            'scope' => 'personal',
            'currency' => 'EUR',
            'payment_method_ids' => [$method->id],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Personal editada');

        Sanctum::actingAs($this->admin);
        $this->deleteJson(route('api.v1.households.economy.accounts.destroy', [$this->household, $commonId]))
            ->assertNoContent();

        $this->assertDatabaseMissing('economic_accounts', ['id' => $commonId]);
    }
}
