<?php

namespace Tests\Feature\Api\V1;

use App\Enums\HouseholdRole;
use App\Enums\ReimbursementStatus;
use App\Enums\SettlementCloseReason;
use App\Enums\TransactionPaymentStatus;
use App\Models\Category;
use App\Models\Contact;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EconomicTransactionFieldsApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    private Household $household;

    private HouseholdMember $adminMembership;

    private HouseholdMember $memberMembership;

    private HouseholdMember $otherMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('user');
        $this->member = User::factory()->create();
        $this->member->assignRole('user');
        $this->other = User::factory()->create();
        $this->other->assignRole('user');

        $this->household = Household::factory()->create([
            'created_by' => $this->admin->id,
            'owner_id' => $this->admin->id,
        ]);

        $this->adminMembership = HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->admin->id,
            'role' => HouseholdRole::Admin,
        ]);
        $this->memberMembership = HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->member->id,
            'role' => HouseholdRole::Member,
        ]);
        $this->otherMembership = HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->other->id,
            'role' => HouseholdRole::Member,
        ]);
    }

    private function accountWithMethod(User $owner, ?Household $household = null): array
    {
        $method = PaymentMethod::factory()->global()->create();
        $account = EconomicAccount::factory()->forUser($owner)->create([
            'household_id' => $household?->id,
            'currency' => 'EUR',
        ]);
        $account->paymentMethods()->sync([$method->id]);

        return [$account, $method];
    }

    private function idempotency(string $key): array
    {
        return ['Idempotency-Key' => $key];
    }

    public function test_create_accepts_category_payment_method_status_and_mixed_split(): void
    {
        Sanctum::actingAs($this->admin);
        [$account, $method] = $this->accountWithMethod($this->admin);
        $category = Category::factory()->create();

        $response = $this->postJson(
            route('api.v1.households.economy.transactions.store', $this->household),
            [
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Cena mixta',
                'amount_minor' => 5000,
                'currency' => 'EUR',
                'account_id' => $account->id,
                'payment_method_id' => $method->id,
                'category_id' => $category->id,
                'payment_status' => 'pending',
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'mixed', 'amount_minor' => 2000, 'is_variable' => false],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'mixed', 'is_variable' => true],
                    ['display_name' => 'Juan', 'split_type' => 'mixed', 'is_variable' => true],
                ],
            ],
            $this->idempotency('mixed-create'),
        )->assertCreated()
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.payment_method.id', $method->id)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.account.id', $account->id)
            ->assertJsonCount(3, 'data.participants');

        $transaction = EconomicTransaction::query()->findOrFail($response->json('data.id'));
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertSame($method->id, $transaction->payment_method_id);
        $this->assertSame(TransactionPaymentStatus::Pending, $transaction->payment_status);
        $this->assertSame(5000, (int) $transaction->participants()->sum('amount_minor'));
        $this->assertSame(2, $transaction->participants()->where('is_variable', true)->count());
        $this->assertSame(2000, (int) $transaction->participants()
            ->where('household_member_id', $this->adminMembership->id)
            ->value('amount_minor'));
    }

    public function test_update_persists_new_fields_and_validates_payment_method_membership(): void
    {
        Sanctum::actingAs($this->admin);
        [$account, $method] = $this->accountWithMethod($this->admin);
        $otherMethod = PaymentMethod::factory()->global()->create();
        $category = Category::factory()->create();

        $transaction = EconomicTransaction::factory()->private()->createdBy($this->admin)->create([
            'amount_minor' => 1000,
            'currency' => 'EUR',
        ]);

        $this->patchJson(
            route('api.v1.economy.me.transactions.update', $transaction),
            [
                'account_id' => $account->id,
                'payment_method_id' => $method->id,
                'category_id' => $category->id,
            ],
            $this->idempotency('update-new-fields'),
        )->assertOk()
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.payment_method.id', $method->id);

        $transaction->refresh();
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertSame($method->id, $transaction->payment_method_id);

        $this->patchJson(
            route('api.v1.economy.me.transactions.update', $transaction),
            ['payment_method_id' => $otherMethod->id],
            $this->idempotency('update-wrong-method'),
        )->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['payment_method_id']);

        $this->assertSame($method->id, $transaction->fresh()->payment_method_id);

        $this->withHeader('Idempotency-Key', 'create-method-without-account')
            ->postJson(route('api.v1.economy.me.transactions.store'), [
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Sin cuenta',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'payment_method_id' => $method->id,
            ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['payment_method_id']);
    }

    public function test_private_contact_relation_and_reimbursement_amount_round_trip(): void
    {
        Sanctum::actingAs($this->admin);
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);

        $response = $this->postJson(route('api.v1.economy.me.transactions.store'), [
            'type' => 'expense',
            'scope' => 'personal',
            'title' => 'Entrada compartida',
            'amount_minor' => 1000,
            'currency' => 'EUR',
            'contact_id' => $contact->id,
            'contact_relation' => 'shared',
            'reimbursable_amount_minor' => 500,
        ], $this->idempotency('contact-reimbursement-create'))
            ->assertCreated()
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.contact_relation', 'shared')
            ->assertJsonPath('data.reimbursable_amount_minor', 500)
            ->assertJsonPath('data.reimbursement_status', 'pending');

        $transactionId = $response->json('data.id');
        $transaction = EconomicTransaction::query()->findOrFail($transactionId);
        $this->assertSame(500, $transaction->reimbursable_amount_minor);
        $this->assertSame(ReimbursementStatus::Pending, $transaction->reimbursement_status);

        $this->withHeader('Idempotency-Key', 'shared-cannot-carry-contact')
            ->postJson(route('api.v1.households.economy.transactions.store', $this->household), [
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Compartida con contacto',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_id' => $contact->id,
                'contact_relation' => 'shared',
                'reimbursable_amount_minor' => 500,
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['contact_relation']);

        $this->withHeader('Idempotency-Key', 'contact-missing-amount')
            ->postJson(route('api.v1.economy.me.transactions.store'), [
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Sin importe',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_id' => $contact->id,
                'contact_relation' => 'shared',
            ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['reimbursable_amount_minor']);
    }

    public function test_payment_status_can_be_changed_only_by_creator_or_household_admin(): void
    {
        $transaction = EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->member)
            ->shared()
            ->create([
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'payment_status' => TransactionPaymentStatus::Paid,
            ]);
        $transaction->participants()->create([
            'household_member_id' => $this->memberMembership->id,
            'split_type' => 'equal',
            'amount_minor' => 1000,
        ]);

        Sanctum::actingAs($this->member);
        $this->patchJson(
            route('api.v1.households.economy.transactions.update', [$this->household, $transaction]),
            ['payment_status' => 'pending'],
            $this->idempotency('payment-status-creator'),
        )->assertOk()->assertJsonPath('data.payment_status', 'pending');

        Sanctum::actingAs($this->admin);
        $this->patchJson(
            route('api.v1.households.economy.transactions.update', [$this->household, $transaction]),
            ['payment_status' => 'paid'],
            $this->idempotency('payment-status-admin'),
        )->assertOk()->assertJsonPath('data.payment_status', 'paid');

        Sanctum::actingAs($this->other);
        $this->patchJson(
            route('api.v1.households.economy.transactions.update', [$this->household, $transaction]),
            ['payment_status' => 'pending'],
            $this->idempotency('payment-status-other'),
        )->assertForbidden();

        $this->assertSame(TransactionPaymentStatus::Paid, $transaction->fresh()->payment_status);
    }

    public function test_common_account_rule_validation_is_exposed_through_the_api(): void
    {
        Sanctum::actingAs($this->admin);
        [$common, $method] = $this->accountWithMethod($this->admin, $this->household);

        $valid = $this->postJson(route('api.v1.households.economy.transactions.store', $this->household), [
            'type' => 'expense',
            'scope' => 'shared',
            'title' => 'Gasto cuenta común',
            'amount_minor' => 1000,
            'currency' => 'EUR',
            'account_id' => $common->id,
            'payment_method_id' => $method->id,
            'participants' => [
                ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
            ],
        ], $this->idempotency('common-account-valid'))->assertCreated()
            ->assertJsonPath('data.paid_by_member_id', null)
            ->assertJsonPath('data.account.is_household_common', true);

        $this->assertNull(EconomicTransaction::query()->findOrFail($valid->json('data.id'))->paid_by_member_id);

        $this->withHeader('Idempotency-Key', 'common-account-private')
            ->postJson(route('api.v1.households.economy.transactions.store', $this->household), [
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Privado con común',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $common->id,
            ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['account_id']);

        $this->withHeader('Idempotency-Key', 'common-account-payer')
            ->postJson(route('api.v1.households.economy.transactions.store', $this->household), [
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Común con pagador',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $common->id,
                'paid_by_member_id' => $this->adminMembership->id,
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['paid_by_member_id']);
    }

    public function test_closed_cycle_transactions_are_read_only_through_the_api(): void
    {
        $transaction = EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->admin)
            ->shared()
            ->create([
                'title' => 'Original',
                'amount_minor' => 1000,
                'currency' => 'EUR',
            ]);
        $cycle = SettlementCycle::create([
            'household_id' => $this->household->id,
            'opened_at' => now()->subWeek(),
            'closed_at' => now(),
            'closed_by' => $this->admin->id,
            'close_reason' => SettlementCloseReason::Manual,
        ]);
        $transaction->update(['settlement_cycle_id' => $cycle->id]);

        Sanctum::actingAs($this->admin);

        $this->patchJson(
            route('api.v1.households.economy.transactions.update', [$this->household, $transaction]),
            ['title' => 'No permitido'],
            $this->idempotency('closed-cycle-update'),
        )->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['transaction']);

        $this->deleteJson(
            route('api.v1.households.economy.transactions.destroy', [$this->household, $transaction]),
            [],
            $this->idempotency('closed-cycle-delete'),
        )->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['transaction']);

        $this->assertSame('Original', $transaction->fresh()->title);
        $this->assertNotNull($transaction->fresh());
    }
}
