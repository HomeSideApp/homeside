<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContactRelation;
use App\Enums\HouseholdRole;
use App\Enums\ReimbursementStatus;
use App\Enums\SettlementCloseReason;
use App\Enums\SettlementPaymentStatus;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Models\Contact;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\EconomicTransactionParticipant;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\SettlementCycle;
use App\Models\SettlementPayment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettlementApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    private Household $household;

    private HouseholdMember $adminMembership;

    private HouseholdMember $memberMembership;

    private HouseholdMember $otherMembership;

    private EconomicTransaction $liquidable;

    private EconomicTransaction $reimbursement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Admin Ana']);
        $this->admin->assignRole('user');
        $this->member = User::factory()->create(['name' => 'Member Luis']);
        $this->member->assignRole('user');
        $this->other = User::factory()->create(['name' => 'Other Eva']);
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

        $global = PaymentMethod::factory()->global()->create();
        $common = EconomicAccount::factory()->forUser($this->admin)->create([
            'household_id' => $this->household->id,
            'name' => 'Cuenta casa',
            'currency' => 'EUR',
        ]);
        $common->paymentMethods()->sync([$global->id]);

        $this->liquidable = EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->admin)
            ->shared()
            ->create([
                'title' => 'Cena',
                'amount_minor' => 1500,
                'currency' => 'EUR',
                'payment_status' => TransactionPaymentStatus::Paid,
                'paid_by_member_id' => $this->adminMembership->id,
            ]);
        foreach ([
            ['household_member_id' => $this->adminMembership->id],
            ['household_member_id' => $this->memberMembership->id],
            ['display_name' => 'Juan'],
        ] as $participant) {
            EconomicTransactionParticipant::create([
                'transaction_id' => $this->liquidable->id,
                'household_member_id' => $participant['household_member_id'] ?? null,
                'display_name' => $participant['display_name'] ?? null,
                'split_type' => 'fixed',
                'amount_minor' => 500,
            ]);
        }

        EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->admin)
            ->shared()
            ->create([
                'title' => 'Pendiente',
                'amount_minor' => 400,
                'currency' => 'EUR',
                'payment_status' => TransactionPaymentStatus::Pending,
            ]);

        EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->admin)
            ->shared()
            ->create([
                'title' => 'Común',
                'amount_minor' => 800,
                'currency' => 'EUR',
                'payment_status' => TransactionPaymentStatus::Paid,
                'account_id' => $common->id,
                'paid_by_member_id' => null,
            ]);

        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        $this->reimbursement = EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($this->admin)
            ->create([
                'scope' => TransactionScope::Personal,
                'title' => 'Regalo',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_relation' => ContactRelation::Shared,
                'reimbursable_amount_minor' => 500,
                'reimbursement_status' => ReimbursementStatus::Pending,
            ]);
        $this->reimbursement->contacts()->attach($contact->id, ['role' => 'related']);
    }

    public function test_settlement_overview_matches_web_payload_and_permissions(): void
    {
        Sanctum::actingAs($this->member);

        $this->getJson(route('api.v1.households.economy.settle.index', $this->household))
            ->assertOk()
            ->assertJsonPath('data.household.id', $this->household->id)
            ->assertJsonPath('data.open_cycle.id', null)
            ->assertJsonPath('data.last_closed_cycle', null)
            ->assertJsonPath('data.can_close_cycle', false)
            ->assertJsonPath('data.has_liquidable', true)
            ->assertJsonCount(1, 'data.currencies')
            ->assertJsonPath('data.currencies.0.currency', 'EUR')
            ->assertJsonPath('data.currencies.0.liquidable_count', 1)
            ->assertJsonPath('data.currencies.0.total_minor', 1500)
            ->assertJsonPath('data.currencies.0.pending_count', 1)
            ->assertJsonPath('data.currencies.0.pending_amount_minor', 400)
            ->assertJsonCount(1, 'data.currencies.0.common_account_expenses')
            ->assertJsonCount(4, 'data.currencies.0.balances')
            ->assertJsonCount(2, 'data.currencies.0.expected_payments')
            ->assertJsonCount(2, 'data.expected_payments')
            ->assertJsonPath('data.payments', [])
            ->assertJsonPath('data.history', [])
            ->assertJsonCount(0, 'data.external_reimbursements');

        Sanctum::actingAs($this->admin);
        $this->getJson(route('api.v1.households.economy.settle.index', $this->household))
            ->assertOk()
            ->assertJsonPath('data.can_close_cycle', true)
            ->assertJsonCount(1, 'data.external_reimbursements')
            ->assertJsonPath('data.external_reimbursements.0.transaction_id', $this->reimbursement->id)
            ->assertJsonPath('data.external_reimbursements.0.contact_name', 'Marta')
            ->assertJsonPath('data.external_reimbursements.0.amount_minor', 500)
            ->assertJsonPath('data.external_reimbursements.0.can_mark_paid', true);

        $this->assertSame(0, SettlementCycle::query()->count());

        Sanctum::actingAs(User::factory()->create());
        $this->getJson(route('api.v1.households.economy.settle.index', $this->household))
            ->assertForbidden();
    }

    public function test_close_is_admin_only_and_returns_updated_payload(): void
    {
        Sanctum::actingAs($this->member);
        $this->postJson(route('api.v1.households.economy.settle.close', $this->household))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['close']);
        $this->assertSame(0, SettlementCycle::query()->count());
        $this->assertNull($this->liquidable->fresh()->settlement_cycle_id);

        Sanctum::actingAs($this->admin);
        $response = $this->postJson(route('api.v1.households.economy.settle.close', $this->household))
            ->assertOk()
            ->assertJsonPath('message', __('app.toast.settlement_closed'))
            ->assertJsonPath('data.last_closed_cycle.expenses_count', 1)
            ->assertJsonPath('data.last_closed_cycle.close_reason', SettlementCloseReason::Manual->value)
            ->assertJsonPath('data.last_closed_cycle.currencies.0.currency', 'EUR')
            ->assertJsonPath('data.last_closed_cycle.currencies.0.total_minor', 1500)
            ->assertJsonPath('data.history.0.id', SettlementCycle::query()->sole()->id)
            ->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.open_cycle.id', null)
            ->assertJsonPath('data.can_close_cycle', true)
            ->assertJsonPath('data.has_liquidable', false)
            ->assertJsonCount(2, 'data.currencies.0.payments')
            ->assertJsonCount(2, 'data.payments');

        $cycle = SettlementCycle::query()->sole();
        $this->assertNotNull($cycle->closed_at);
        $this->assertSame(SettlementCloseReason::Manual, $cycle->close_reason);
        $this->assertSame($this->admin->id, $cycle->closed_by);
        $this->assertSame($cycle->id, $this->liquidable->fresh()->settlement_cycle_id);
        $this->assertSame(2, SettlementPayment::query()->count());
        $this->assertSame(0, $response->json('data.currencies.0.liquidable_count'));

        $second = $this->postJson(route('api.v1.households.economy.settle.close', $this->household))
            ->assertOk()
            ->assertJsonPath('message', __('app.toast.settlement_nothing_to_close'));

        $this->assertSame(1, SettlementCycle::query()->count());
        $this->assertSame($cycle->id, $second->json('data.last_closed_cycle.id'));
    }

    public function test_mark_settlement_payment_paid_respects_admin_and_debtor_rules(): void
    {
        Sanctum::actingAs($this->admin);
        $this->postJson(route('api.v1.households.economy.settle.close', $this->household))
            ->assertOk();

        $memberPayment = SettlementPayment::query()
            ->where('from_member_id', $this->memberMembership->id)
            ->firstOrFail();
        $externalPayment = SettlementPayment::query()
            ->where('from_external', true)
            ->firstOrFail();

        Sanctum::actingAs($this->other);
        $this->postJson(route('api.v1.households.economy.settle.payments.paid', [$this->household, $memberPayment]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['payment']);
        $this->assertSame(SettlementPaymentStatus::Pending, $memberPayment->fresh()->status);

        Sanctum::actingAs($this->member);
        $this->postJson(route('api.v1.households.economy.settle.payments.paid', [$this->household, $memberPayment]))
            ->assertOk()
            ->assertJsonPath('message', __('app.toast.settlement_payment_marked_paid'))
            ->assertJsonPath('data.id', $memberPayment->id)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.can_mark_paid', false);

        $this->assertSame(SettlementPaymentStatus::Paid, $memberPayment->fresh()->status);
        $this->assertSame($this->member->id, $memberPayment->fresh()->marked_by);

        Sanctum::actingAs($this->admin);
        $this->postJson(route('api.v1.households.economy.settle.payments.paid', [$this->household, $externalPayment]))
            ->assertOk()
            ->assertJsonPath('data.id', $externalPayment->id)
            ->assertJsonPath('data.status', 'paid');

        $this->assertSame($this->admin->id, $externalPayment->fresh()->marked_by);

        $foreignHousehold = Household::factory()->create([
            'created_by' => $this->admin->id,
            'owner_id' => $this->admin->id,
        ]);
        HouseholdMember::factory()->create([
            'household_id' => $foreignHousehold->id,
            'user_id' => $this->admin->id,
            'role' => HouseholdRole::Admin,
        ]);
        $foreignPayment = SettlementPayment::create([
            'settlement_cycle_id' => $memberPayment->settlement_cycle_id,
            'household_id' => $foreignHousehold->id,
            'currency' => 'EUR',
            'from_name' => 'A',
            'to_name' => 'B',
            'amount_minor' => 100,
            'status' => SettlementPaymentStatus::Pending,
        ]);

        $this->postJson(route('api.v1.households.economy.settle.payments.paid', [$this->household, $foreignPayment]))
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    public function test_household_reimbursement_mark_paid_is_creator_only(): void
    {
        Sanctum::actingAs($this->member);
        $this->postJson(route('api.v1.households.economy.reimbursements.paid', [$this->household, $this->reimbursement]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['transaction']);
        $this->assertSame(ReimbursementStatus::Pending, $this->reimbursement->fresh()->reimbursement_status);

        Sanctum::actingAs($this->admin);
        $this->postJson(route('api.v1.households.economy.reimbursements.paid', [$this->household, $this->reimbursement]))
            ->assertOk()
            ->assertJsonPath('message', __('app.toast.reimbursement_marked_paid'))
            ->assertJsonPath('data.id', $this->reimbursement->id)
            ->assertJsonPath('data.reimbursement_status', 'paid');

        $this->assertSame(ReimbursementStatus::Paid, $this->reimbursement->fresh()->reimbursement_status);

        $otherHousehold = Household::factory()->create([
            'created_by' => $this->admin->id,
            'owner_id' => $this->admin->id,
        ]);
        HouseholdMember::factory()->create([
            'household_id' => $otherHousehold->id,
            'user_id' => $this->admin->id,
            'role' => HouseholdRole::Admin,
        ]);
        $foreign = EconomicTransaction::factory()->forHousehold($otherHousehold)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);

        $this->postJson(route('api.v1.households.economy.reimbursements.paid', [$this->household, $foreign]))
            ->assertNotFound();
    }

    public function test_personal_reimbursement_mark_paid_is_creator_only(): void
    {
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        $transaction = EconomicTransaction::factory()->private()->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);
        $transaction->contacts()->attach($contact->id, ['role' => 'related']);

        Sanctum::actingAs($this->member);
        $this->postJson(route('api.v1.economy.me.reimbursements.paid', $transaction))
            ->assertForbidden();
        $this->assertSame(ReimbursementStatus::Pending, $transaction->fresh()->reimbursement_status);

        Sanctum::actingAs($this->admin);
        $this->postJson(route('api.v1.economy.me.reimbursements.paid', $transaction))
            ->assertOk()
            ->assertJsonPath('message', __('app.toast.reimbursement_marked_paid'))
            ->assertJsonPath('data.id', $transaction->id)
            ->assertJsonPath('data.reimbursement_status', 'paid');

        $this->assertSame(ReimbursementStatus::Paid, $transaction->fresh()->reimbursement_status);
    }
}
