<?php

namespace Tests\Feature\Economy;

use App\Actions\Economy\AutoCloseCycleForMemberExit;
use App\Actions\Economy\CloseSettlementCycle;
use App\Actions\Economy\ComputeSettlementBalances;
use App\Actions\Economy\CreateEconomicAccount;
use App\Actions\Economy\DeleteEconomicTransaction;
use App\Actions\Economy\DeleteTransactionAttachment;
use App\Actions\Economy\GetAccountBalances;
use App\Actions\Economy\GetOrCreateOpenCycle;
use App\Actions\Economy\MarkExternalReimbursementPaid;
use App\Actions\Economy\MarkSettlementPaymentPaid;
use App\Actions\Economy\UpdateEconomicTransaction;
use App\Actions\Economy\UploadTransactionAttachment;
use App\Data\Economy\EconomicAccountData;
use App\Data\Economy\UpdateEconomicTransactionData;
use App\Enums\ContactRelation;
use App\Enums\HouseholdRole;
use App\Enums\ReimbursementStatus;
use App\Enums\SettlementCloseReason;
use App\Enums\SettlementPaymentStatus;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Models\Contact;
use App\Models\EconomicTransaction;
use App\Models\EconomicTransactionAttachment;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\SettlementCycle;
use App\Models\SettlementPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Verifies the settlement cycle engine, authorizations and read-only history rules.
 */
final class SettlementEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private Household $household;

    private HouseholdMember $adminMembership;

    private HouseholdMember $memberMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Admin Ana']);
        $this->member = User::factory()->create(['name' => 'Member Luis']);
        $this->household = Household::factory()->create(['created_by' => $this->admin->id, 'owner_id' => $this->admin->id]);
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
    }

    /**
     * Create a shared liquidable expense paid by a member.
     *
     * @param  array<int, array<string, mixed>>  $participants
     * @param  array<string, mixed>  $extra
     */
    private function sharedExpense(
        array $participants,
        array $extra = [],
        ?User $creator = null,
        int $amountMinor = 1000,
    ): EconomicTransaction {
        $creator ??= $this->admin;

        $transaction = EconomicTransaction::factory()
            ->forHousehold($this->household)
            ->createdBy($creator)
            ->shared()
            ->create(array_merge([
                'amount_minor' => $amountMinor,
                'currency' => 'EUR',
                'payment_status' => TransactionPaymentStatus::Paid,
                'paid_by_member_id' => $creator->id === $this->admin->id
                    ? $this->adminMembership->id
                    : $this->memberMembership->id,
            ], $extra));

        foreach ($participants as $participant) {
            $transaction->participants()->create(array_merge([
                'split_type' => 'fixed',
                'amount_minor' => 0,
            ], $participant));
        }

        return $transaction;
    }

    public function test_compute_balances_excludes_non_liquidable_expenses_and_includes_external_participants(): void
    {
        // Liquidable: admin pays 30, admin owes 10, member owes 10, external "Juan" owes 10.
        $liquidable = $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 1000],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 1000],
            ['display_name' => 'Juan', 'amount_minor' => 1000],
        ], [], $this->admin, 3000);

        // Excluded: pending payment.
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], ['payment_status' => TransactionPaymentStatus::Pending], $this->admin, 1000);

        // Excluded: private expense.
        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'amount_minor' => 900,
            'payment_status' => TransactionPaymentStatus::Paid,
        ]);

        // Excluded: invitation relation on a private expense.
        $invitation = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'amount_minor' => 900,
            'payment_status' => TransactionPaymentStatus::Paid,
            'contact_relation' => ContactRelation::Invitation,
        ]);

        // Excluded: common account expense.
        $global = PaymentMethod::factory()->global()->create();
        $common = (new CreateEconomicAccount)->execute(new EconomicAccountData(
            payment_method_ids: [$global->id],
            name: 'Cuenta común',
            currency: 'EUR',
            household_id: $this->household->id,
            household_id_provided: true,
        ), $this->admin, $this->household);
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 400],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 400],
        ], ['account_id' => $common->id, 'paid_by_member_id' => null], $this->admin, 800);

        $computed = (new ComputeSettlementBalances)->execute($this->household);

        $this->assertCount(1, $computed['currencies']);
        $eur = $computed['currencies'][0];
        $this->assertSame('EUR', $eur['currency']);
        $this->assertSame(1, $eur['expenses_count']);
        $this->assertSame(3000, $eur['total_minor']);
        $this->assertSame([$liquidable->id], $eur['transaction_ids']);

        $rows = collect($eur['balances']);
        $adminRow = $rows->firstWhere('household_member_id', $this->adminMembership->id);
        $memberRow = $rows->firstWhere('household_member_id', $this->memberMembership->id);
        $externalRow = $rows->firstWhere('name', 'Juan');

        $this->assertSame(3000, $adminRow['paid_minor']);
        $this->assertSame(1000, $adminRow['share_minor']);
        $this->assertSame(2000, $adminRow['net_minor']);
        $this->assertSame(0, $memberRow['paid_minor']);
        $this->assertSame(1000, $memberRow['share_minor']);
        $this->assertSame(-1000, $memberRow['net_minor']);
        $this->assertSame(-1000, $externalRow['net_minor']);
        $this->assertSame('external', $externalRow['type']);
        $this->assertNull($invitation->settlement_cycle_id);
    }

    public function test_compute_balances_groups_per_currency_without_conversion(): void
    {
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], ['currency' => 'EUR'], $this->admin, 1000);

        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 300],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 300],
        ], ['currency' => 'USD'], $this->admin, 600);

        $computed = (new ComputeSettlementBalances)->execute($this->household);

        $this->assertSame(['EUR', 'USD'], array_column($computed['currencies'], 'currency'));
        $this->assertSame(1000, $computed['currencies'][0]['total_minor']);
        $this->assertSame(600, $computed['currencies'][1]['total_minor']);
    }

    public function test_greedy_payments_pair_debtors_with_creditors_deterministically(): void
    {
        $computed = (new ComputeSettlementBalances)->execute($this->household);
        $this->assertSame([], $computed['currencies']);

        $bucket = [
            'currency' => 'EUR',
            'balances' => [
                ['key' => 'member:a', 'type' => 'member', 'household_member_id' => 'a', 'name' => 'A', 'contact_id' => null, 'paid_minor' => 0, 'share_minor' => 1000, 'net_minor' => -1000],
                ['key' => 'member:b', 'type' => 'member', 'household_member_id' => 'b', 'name' => 'B', 'contact_id' => null, 'paid_minor' => 0, 'share_minor' => 500, 'net_minor' => -500],
                ['key' => 'member:c', 'type' => 'member', 'household_member_id' => 'c', 'name' => 'C', 'contact_id' => null, 'paid_minor' => 1000, 'share_minor' => 0, 'net_minor' => 1000],
                ['key' => 'external:juan', 'type' => 'external', 'household_member_id' => null, 'name' => 'Juan', 'contact_id' => null, 'paid_minor' => 500, 'share_minor' => 0, 'net_minor' => 500],
            ],
        ];

        $payments = (new ComputeSettlementBalances)->greedyPayments($bucket, 'EUR');

        $this->assertCount(2, $payments);
        $this->assertSame('member:a', $payments[0]['from_key']);
        $this->assertSame('member:c', $payments[0]['to_key']);
        $this->assertSame(1000, $payments[0]['amount_minor']);
        $this->assertSame('member:b', $payments[1]['from_key']);
        $this->assertTrue($payments[1]['to_external']);
        $this->assertSame('Juan', $payments[1]['to_name']);
        $this->assertSame(500, $payments[1]['amount_minor']);
    }

    public function test_admin_closes_cycle_generates_pending_payments_and_stamps_transactions_idempotently(): void
    {
        $liquidable = $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
            ['display_name' => 'Juan', 'amount_minor' => 500],
        ], [], $this->admin, 1500);

        $pending = $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 200],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 200],
        ], ['payment_status' => TransactionPaymentStatus::Pending], $this->admin, 400);

        $open = (new GetOrCreateOpenCycle)->execute($this->household);

        $cycle = (app(CloseSettlementCycle::class))->execute($this->household, $this->admin);

        $this->assertNotNull($cycle);
        $this->assertSame($open->id, $cycle->id);
        $this->assertSame(SettlementCloseReason::Manual, $cycle->close_reason);
        $this->assertSame($this->admin->id, $cycle->closed_by);
        $this->assertNotNull($cycle->closed_at);

        $liquidable->refresh();
        $pending->refresh();
        $this->assertSame($cycle->id, $liquidable->settlement_cycle_id);
        $this->assertNull($pending->settlement_cycle_id);

        $payments = SettlementPayment::query()->where('settlement_cycle_id', $cycle->id)->get();
        $this->assertCount(2, $payments);
        $this->assertTrue($payments->every(fn (SettlementPayment $payment): bool => $payment->status === SettlementPaymentStatus::Pending));

        $memberPayment = $payments->firstWhere('from_member_id', $this->memberMembership->id);
        $externalPayment = $payments->firstWhere('from_external', true);
        $this->assertNotNull($memberPayment);
        $this->assertSame('Member Luis', $memberPayment->from_name);
        $this->assertSame('Admin Ana', $memberPayment->to_name);
        $this->assertSame(500, $memberPayment->amount_minor);
        $this->assertNotNull($externalPayment);
        $this->assertSame('Juan', $externalPayment->from_name);
        $this->assertSame(500, $externalPayment->amount_minor);

        // Idempotent: closing again does not duplicate payments or create a second cycle.
        $second = (app(CloseSettlementCycle::class))->execute($this->household, $this->admin);
        $this->assertNull($second);
        $this->assertSame(1, SettlementCycle::query()->count());
        $this->assertSame(2, SettlementPayment::query()->count());
    }

    public function test_non_admin_cannot_close_the_cycle_manually(): void
    {
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], [], $this->admin, 1000);

        $this->expectException(ValidationException::class);

        (app(CloseSettlementCycle::class))->execute($this->household, $this->member);
    }

    public function test_auto_close_on_member_exit_records_reason_name_and_preserves_history(): void
    {
        $expense = $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], [], $this->admin, 1000);

        $cycle = (app(AutoCloseCycleForMemberExit::class))->execute($this->household, $this->memberMembership);

        $this->assertNotNull($cycle);
        $this->assertSame(SettlementCloseReason::MemberLeft, $cycle->close_reason);
        $this->assertSame('Member Luis', $cycle->left_member_name);
        $this->assertSame($cycle->id, $expense->refresh()->settlement_cycle_id);

        $payment = SettlementPayment::query()->where('settlement_cycle_id', $cycle->id)->firstOrFail();
        $this->assertSame('Member Luis', $payment->from_name);

        // Deleting the membership preserves the participant row with a display snapshot and keeps
        // the payment's name snapshot even though the FK nulls out.
        $this->memberMembership->delete();
        $payment->refresh();

        $this->assertNull($payment->from_member_id);
        $this->assertSame('Member Luis', $payment->from_name);

        $participant = $expense->participants()->whereNull('household_member_id')->first();
        $this->assertNotNull($participant);
        $this->assertSame('Member Luis', $participant->display_name);
        $this->assertSame(500, $participant->amount_minor);
    }

    public function test_auto_close_does_nothing_when_there_are_no_liquidable_expenses(): void
    {
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], ['payment_status' => TransactionPaymentStatus::Pending], $this->admin, 1000);

        $this->assertNull((app(AutoCloseCycleForMemberExit::class))->execute($this->household, $this->memberMembership));
        $this->assertSame(0, SettlementCycle::query()->count());
    }

    public function test_mark_settlement_payment_paid_authorizes_admin_and_debtor_only(): void
    {
        $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], [], $this->admin, 1000);

        $cycle = (app(CloseSettlementCycle::class))->execute($this->household, $this->admin);
        $payment = SettlementPayment::query()->where('settlement_cycle_id', $cycle->id)->firstOrFail();

        // Another member who is neither admin nor debtor cannot mark it paid.
        $third = User::factory()->create();
        HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $third->id,
            'role' => HouseholdRole::Member,
        ]);

        try {
            (new MarkSettlementPaymentPaid)->execute($payment, $third);
            $this->fail('A non-admin non-debtor member must not mark the payment paid.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $paid = (new MarkSettlementPaymentPaid)->execute($payment, $this->member);
        $this->assertSame(SettlementPaymentStatus::Paid, $paid->status);
        $this->assertSame($this->member->id, $paid->marked_by);
        $this->assertNotNull($paid->marked_at);

        $adminPayment = SettlementPayment::create([
            'settlement_cycle_id' => $cycle->id,
            'household_id' => $this->household->id,
            'currency' => 'EUR',
            'from_member_id' => $this->adminMembership->id,
            'from_name' => 'Admin Ana',
            'to_member_id' => $this->memberMembership->id,
            'to_name' => 'Member Luis',
            'amount_minor' => 100,
            'status' => SettlementPaymentStatus::Pending,
        ]);

        $adminPaid = (new MarkSettlementPaymentPaid)->execute($adminPayment, $this->admin);
        $this->assertSame(SettlementPaymentStatus::Paid, $adminPaid->status);
    }

    public function test_mark_external_reimbursement_paid_requires_creator_and_pending_shared_contact(): void
    {
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);

        $transaction = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);
        $transaction->contacts()->attach($contact->id, ['role' => 'related']);

        try {
            (new MarkExternalReimbursementPaid)->execute($transaction, $this->member);
            $this->fail('Only the expense creator may mark the reimbursement paid.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('transaction', $exception->errors());
        }

        $paid = (new MarkExternalReimbursementPaid)->execute($transaction, $this->admin);
        $this->assertSame(ReimbursementStatus::Paid, $paid->reimbursement_status);

        $invitation = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'contact_relation' => ContactRelation::Invitation,
            'reimbursement_status' => null,
        ]);
        $invitation->contacts()->attach($contact->id, ['role' => 'related']);

        $this->expectException(ValidationException::class);
        (new MarkExternalReimbursementPaid)->execute($invitation, $this->admin);
    }

    public function test_transactions_in_closed_cycle_are_read_only_for_update_delete_and_attachments(): void
    {
        Storage::fake('local');
        $transaction = $this->sharedExpense([
            ['household_member_id' => $this->adminMembership->id, 'amount_minor' => 500],
            ['household_member_id' => $this->memberMembership->id, 'amount_minor' => 500],
        ], [], $this->admin, 1000);
        $attachment = EconomicTransactionAttachment::factory()->create([
            'transaction_id' => $transaction->id,
            'uploaded_by' => $this->admin->id,
        ]);

        (app(CloseSettlementCycle::class))->execute($this->household, $this->admin);
        $transaction->refresh();

        $this->assertValidationKey('transaction', fn () => (app(UpdateEconomicTransaction::class))->execute(
            $transaction,
            UpdateEconomicTransactionData::fromArray(['title' => 'Cambio']),
            $this->admin,
        ));
        $this->assertValidationKey('transaction', fn () => (new DeleteEconomicTransaction)->execute($transaction));
        $this->assertValidationKey('transaction', fn () => (new UploadTransactionAttachment)->execute(
            $transaction,
            UploadedFile::fake()->image('x.jpg'),
            $this->admin,
        ));
        $this->assertValidationKey('transaction', fn () => (new DeleteTransactionAttachment)->execute($attachment));

        $this->assertDatabaseHas('economic_transactions', [
            'id' => $transaction->id,
            'title' => $transaction->title,
            'deleted_at' => null,
        ]);
    }

    /**
     * Assert that a callable throws a validation exception containing the expected key.
     */
    private function assertValidationKey(string $key, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException with key [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }

    public function test_common_account_balance_includes_all_household_transactions(): void
    {
        $global = PaymentMethod::factory()->global()->create();
        $common = (new CreateEconomicAccount)->execute(new EconomicAccountData(
            payment_method_ids: [$global->id],
            name: 'Cuenta común',
            currency: 'EUR',
            household_id: $this->household->id,
            household_id_provided: true,
        ), $this->admin, $this->household);

        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->shared()->create([
            'account_id' => $common->id,
            'amount_minor' => 1000,
            'scope' => TransactionScope::Shared,
        ]);
        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->member)->shared()->create([
            'account_id' => $common->id,
            'amount_minor' => 250,
            'scope' => TransactionScope::Shared,
        ]);

        $balances = (new GetAccountBalances)->execute($this->admin, collect([$common->fresh()]));

        $this->assertSame($common->initial_balance_minor - 1250, $balances[$common->id]);
    }
}
