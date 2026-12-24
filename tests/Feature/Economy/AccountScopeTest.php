<?php

namespace Tests\Feature\Economy;

use App\Actions\Economy\CreateEconomicAccount;
use App\Actions\Economy\CreateEconomicTransaction;
use App\Actions\Economy\DeleteEconomicAccount;
use App\Actions\Economy\DeletePaymentMethod;
use App\Actions\Economy\ListAvailableAccounts;
use App\Actions\Economy\UpdateEconomicAccount;
use App\Actions\Economy\UpdateEconomicTransaction;
use App\Data\Economy\CreateEconomicTransactionData;
use App\Data\Economy\EconomicAccountData;
use App\Data\Economy\UpdateEconomicTransactionData;
use App\Enums\ContactRelation;
use App\Enums\HouseholdRole;
use App\Enums\PaymentMethodKind;
use App\Enums\ReimbursementStatus;
use App\Enums\SplitType;
use App\Enums\TransactionPaymentStatus;
use App\Models\Category;
use App\Models\Contact;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Verifies household common account scope rules and the new transaction validation rules.
 */
final class AccountScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    private Household $household;

    private Household $otherHousehold;

    private HouseholdMember $adminMembership;

    private HouseholdMember $memberMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->member = User::factory()->create(['name' => 'Member']);
        $this->other = User::factory()->create(['name' => 'Other']);

        $this->household = Household::factory()->create(['created_by' => $this->admin->id, 'owner_id' => $this->admin->id]);
        $this->otherHousehold = Household::factory()->create(['created_by' => $this->other->id, 'owner_id' => $this->other->id]);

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
        HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->other->id,
            'role' => HouseholdRole::Member,
        ]);
        HouseholdMember::factory()->create([
            'household_id' => $this->otherHousehold->id,
            'user_id' => $this->other->id,
            'role' => HouseholdRole::Admin,
        ]);
    }

    private function globalMethod(): PaymentMethod
    {
        return PaymentMethod::factory()->global()->create([
            'name' => 'Cash',
            'slug' => 'cash-'.uniqid(),
            'kind' => PaymentMethodKind::Cash,
        ]);
    }

    private function createAccount(User $owner, array $methodIds, ?Household $household = null): EconomicAccount
    {
        return (new CreateEconomicAccount)->execute(new EconomicAccountData(
            payment_method_ids: $methodIds,
            name: 'Account '.uniqid(),
            currency: 'EUR',
            household_id: $household?->id,
            household_id_provided: $household !== null,
        ), $owner, $household);
    }

    private function assertValidationKey(string $key, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException with key [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }

    public function test_only_household_admins_can_create_update_and_delete_common_accounts(): void
    {
        $global = $this->globalMethod();

        $this->assertValidationKey('household_id', fn () => $this->createAccount($this->member, [$global->id], $this->household));

        $common = $this->createAccount($this->admin, [$global->id], $this->household);
        $this->assertTrue($common->isHouseholdCommon());
        $this->assertSame($this->household->id, $common->household_id);
        $this->assertTrue($common->isVisibleTo($this->member));
        $this->assertTrue($common->isVisibleTo($this->other));
        $outsider = User::factory()->create();
        $this->assertFalse($common->isVisibleTo($outsider));

        $this->assertValidationKey('account', fn () => (new UpdateEconomicAccount)->execute(
            $common,
            new EconomicAccountData([$global->id], 'Renamed', 'EUR'),
            $this->member,
        ));
        $this->assertValidationKey('account', fn () => (new DeleteEconomicAccount)->execute($common, $this->member));

        $updated = (new UpdateEconomicAccount)->execute(
            $common,
            new EconomicAccountData([$global->id], 'Renamed', 'EUR'),
            $this->admin,
        );
        $this->assertSame('Renamed', $updated->name);

        (new DeleteEconomicAccount)->execute($common, $this->admin);
        $this->assertDatabaseMissing('economic_accounts', ['id' => $common->id]);
    }

    public function test_personal_accounts_stay_owner_only_and_context_listing_separates_scopes(): void
    {
        $global = $this->globalMethod();
        $adminPersonal = $this->createAccount($this->admin, [$global->id]);
        $memberPersonal = $this->createAccount($this->member, [$global->id]);
        $common = $this->createAccount($this->admin, [$global->id], $this->household);

        $this->assertTrue($adminPersonal->isPersonal());
        $this->assertTrue($adminPersonal->isVisibleTo($this->admin));
        $this->assertFalse($adminPersonal->isVisibleTo($this->member));
        $this->assertFalse($memberPersonal->isVisibleTo($this->admin));

        $request = Request::create('/');
        $personalIds = collect((new ListAvailableAccounts)->execute($this->admin, $request))
            ->pluck('id')->all();
        $this->assertContains($adminPersonal->id, $personalIds);
        $this->assertNotContains($common->id, $personalIds);
        $this->assertNotContains($memberPersonal->id, $personalIds);

        $householdIds = collect((new ListAvailableAccounts)->execute($this->admin, $request, $this->household))
            ->pluck('id')->all();
        $this->assertContains($adminPersonal->id, $householdIds);
        $this->assertContains($common->id, $householdIds);
        $this->assertNotContains($memberPersonal->id, $householdIds);
    }

    public function test_common_account_links_global_and_creator_personal_methods_only(): void
    {
        $global = $this->globalMethod();
        $adminPersonalMethod = PaymentMethod::factory()->forUser($this->admin)->create();
        $memberMethod = PaymentMethod::factory()->forUser($this->member)->create();

        $common = $this->createAccount($this->admin, [$global->id, $adminPersonalMethod->id], $this->household);
        $this->assertCount(2, $common->paymentMethods);

        $this->assertValidationKey('payment_method_ids', fn () => $this->createAccount(
            $this->admin,
            [$memberMethod->id],
            $this->household,
        ));

        $this->assertSame(1, $adminPersonalMethod->usageCount());
    }

    public function test_payment_method_usage_count_and_delete_blocked_while_linked(): void
    {
        $method = PaymentMethod::factory()->forUser($this->admin)->create();
        $account = $this->createAccount($this->admin, [$method->id]);

        $this->assertSame(1, $method->fresh()->usageCount());

        $this->assertValidationKey('name', fn () => app(DeletePaymentMethod::class)
            ->execute($method->fresh()));
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
    }

    public function test_common_account_transaction_rules(): void
    {
        $global = $this->globalMethod();
        $common = $this->createAccount($this->admin, [$global->id], $this->household);

        $create = fn (array $overrides = []) => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray(array_merge([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Common expense',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $common->id,
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ], $overrides)),
            $this->household,
            $this->admin,
        );

        $this->assertValidationKey('account_id', fn () => $create(['scope' => 'personal']));

        $transaction = $create(['paid_by_member_id' => null]);
        $this->assertNull($transaction->paid_by_member_id);
        $this->assertSame($common->id, $transaction->account_id);

        $this->assertValidationKey('paid_by_member_id', fn () => $create([
            'paid_by_member_id' => $this->adminMembership->id,
        ]));

        // Other household member cannot use this household's common account.
        $otherMembership = HouseholdMember::query()
            ->where('household_id', $this->otherHousehold->id)
            ->where('user_id', $this->other->id)
            ->firstOrFail();

        $this->assertValidationKey('account_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Foreign common',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $common->id,
                'participants' => [['household_member_id' => $otherMembership->id, 'split_type' => 'equal']],
            ]),
            $this->otherHousehold,
            $this->other,
        ));
    }

    public function test_shared_personal_or_no_account_expense_defaults_payer_to_creator_membership(): void
    {
        $transaction = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'No account shared',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ]),
            $this->household,
            $this->admin,
        );

        $this->assertSame($this->adminMembership->id, $transaction->paid_by_member_id);

        $private = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Private',
                'amount_minor' => 500,
                'currency' => 'EUR',
            ]),
            $this->household,
            $this->admin,
        );
        $this->assertNull($private->paid_by_member_id);

        $this->assertValidationKey('paid_by_member_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Private with payer',
                'amount_minor' => 500,
                'currency' => 'EUR',
                'paid_by_member_id' => $this->adminMembership->id,
            ]),
            $this->household,
            $this->admin,
        ));
    }

    public function test_payment_method_must_belong_to_the_selected_account_and_category_must_exist(): void
    {
        $methodA = PaymentMethod::factory()->global()->create();
        $methodB = PaymentMethod::factory()->global()->create();
        $account = $this->createAccount($this->admin, [$methodA->id]);
        $category = Category::factory()->create();

        $valid = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'With method',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $account->id,
                'payment_method_id' => $methodA->id,
                'category_id' => $category->id,
            ]),
            null,
            $this->admin,
        );
        $this->assertSame($methodA->id, $valid->payment_method_id);
        $this->assertSame($category->id, $valid->category_id);

        $this->assertValidationKey('payment_method_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Wrong method',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'account_id' => $account->id,
                'payment_method_id' => $methodB->id,
            ]),
            null,
            $this->admin,
        ));

        $this->assertValidationKey('payment_method_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Method without account',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'payment_method_id' => $methodA->id,
            ]),
            null,
            $this->admin,
        ));

        $this->assertValidationKey('category_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Wrong category',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'category_id' => '00000000-0000-0000-0000-000000000000',
            ]),
            null,
            $this->admin,
        ));
    }

    public function test_private_contact_reimbursement_fields_rules(): void
    {
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);

        $sharedWithContact = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Private shared contact',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_id' => $contact->id,
                'contact_relation' => 'shared',
                'reimbursable_amount_minor' => 500,
            ]),
            $this->household,
            $this->admin,
        );

        $this->assertSame(ContactRelation::Shared, $sharedWithContact->contact_relation);
        $this->assertSame(500, $sharedWithContact->reimbursable_amount_minor);
        $this->assertSame(ReimbursementStatus::Pending, $sharedWithContact->reimbursement_status);

        $this->assertValidationKey('reimbursable_amount_minor', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'Missing amount',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_id' => $contact->id,
                'contact_relation' => 'shared',
            ]),
            $this->household,
            $this->admin,
        ));

        $this->assertValidationKey('contact_id', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'personal',
                'title' => 'No contact',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_relation' => 'shared',
                'reimbursable_amount_minor' => 500,
            ]),
            $this->household,
            $this->admin,
        ));

        $this->assertValidationKey('contact_relation', fn () => (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Shared cannot carry contact',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'contact_relation' => 'shared',
                'reimbursable_amount_minor' => 500,
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ]),
            $this->household,
            $this->admin,
        ));
    }

    public function test_payment_status_update_is_limited_to_creator_or_household_admin(): void
    {
        $transaction = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Shared expense',
                'amount_minor' => 1000,
                'currency' => 'EUR',
                'participants' => [
                    ['household_member_id' => $this->adminMembership->id, 'split_type' => 'equal'],
                    ['household_member_id' => $this->memberMembership->id, 'split_type' => 'equal'],
                ],
            ]),
            $this->household,
            $this->member,
        );

        // Household admin who is not the creator can change the payment state.
        $updated = (app(UpdateEconomicTransaction::class))->execute(
            $transaction,
            UpdateEconomicTransactionData::fromArray(['payment_status' => 'pending']),
            $this->admin,
        );
        $this->assertSame(TransactionPaymentStatus::Pending, $updated->payment_status);

        // A regular member who is not the creator has the field silently ignored.
        $ignored = (app(UpdateEconomicTransaction::class))->execute(
            $updated,
            UpdateEconomicTransactionData::fromArray(['payment_status' => 'paid']),
            $this->other,
        );
        $this->assertSame(TransactionPaymentStatus::Pending, $ignored->payment_status);

        // The creator can change it.
        $creatorUpdated = (app(UpdateEconomicTransaction::class))->execute(
            $ignored,
            UpdateEconomicTransactionData::fromArray(['payment_status' => 'paid']),
            $this->member,
        );
        $this->assertSame(TransactionPaymentStatus::Paid, $creatorUpdated->payment_status);
    }

    public function test_mixed_split_transaction_persists_flags_and_amounts(): void
    {
        $transaction = (app(CreateEconomicTransaction::class))->execute(
            CreateEconomicTransactionData::fromArray([
                'type' => 'expense',
                'scope' => 'shared',
                'title' => 'Mixed dinner',
                'amount_minor' => 5000,
                'currency' => 'EUR',
                'participants' => [
                    [
                        'household_member_id' => $this->adminMembership->id,
                        'split_type' => 'mixed',
                        'amount_minor' => 2000,
                        'is_variable' => false,
                    ],
                    [
                        'household_member_id' => $this->memberMembership->id,
                        'split_type' => 'mixed',
                        'is_variable' => true,
                    ],
                    [
                        'display_name' => 'Juan',
                        'split_type' => 'mixed',
                        'is_variable' => true,
                    ],
                ],
            ]),
            $this->household,
            $this->admin,
        );

        $participants = $transaction->participants()->orderBy('amount_minor', 'desc')->get();
        $this->assertSame(2000, $participants[0]->amount_minor);
        $this->assertFalse($participants[0]->is_variable);
        $this->assertSame(1500, $participants[1]->amount_minor);
        $this->assertTrue($participants[1]->is_variable);
        $this->assertSame(1500, $participants[2]->amount_minor);
        $this->assertTrue($participants[2]->is_variable);
        $this->assertSame(SplitType::Mixed, $participants[0]->split_type);
        $this->assertSame(5000, (int) $transaction->participants()->sum('amount_minor'));
    }
}
