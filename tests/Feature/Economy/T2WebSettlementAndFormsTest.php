<?php

namespace Tests\Feature\Economy;

use App\Enums\ContactRelation;
use App\Enums\HouseholdRole;
use App\Enums\ReimbursementStatus;
use App\Enums\SettlementCloseReason;
use App\Enums\SettlementPaymentStatus;
use App\Enums\TransactionPaymentStatus;
use App\Enums\TransactionScope;
use App\Models\Category;
use App\Models\Contact;
use App\Models\CryptoAsset;
use App\Models\EconomicAccount;
use App\Models\EconomicDocument;
use App\Models\EconomicImport;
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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class T2WebSettlementAndFormsTest extends TestCase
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

        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Admin Ana']);
        $this->admin->assignRole('user');
        $this->member = User::factory()->create(['name' => 'Member Luis']);
        $this->member->assignRole('user');

        $this->household = Household::factory()->create([
            'name' => 'Casa Test',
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
    }

    public function test_household_and_personal_account_pages_expose_scope_and_payment_method_props(): void
    {
        $cryptoAsset = CryptoAsset::factory()->create(['symbol' => 'BTC', 'name' => 'Bitcoin']);
        $global = PaymentMethod::factory()->global()->create(['name' => 'Cash']);
        $personalMethod = PaymentMethod::factory()->forUser($this->admin)->create(['name' => 'Mi Bizum']);
        $personal = EconomicAccount::factory()->forUser($this->admin)->create(['name' => 'Personal']);
        $common = EconomicAccount::factory()->forUser($this->admin)->create([
            'name' => 'Común',
            'household_id' => $this->household->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('households.economy.accounts.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Accounts/Index')
                ->where('household.id', $this->household->id)
                ->where('can_manage_household', true)
                ->has('accounts', 2)
                ->has('payment_methods', 2)
                ->has('crypto_assets', 1)
                ->where('crypto_assets.0.id', $cryptoAsset->id)
                ->where('cryptoAssets.0.symbol', 'BTC')
                ->where('payment_methods', function ($methods): bool {
                    $methods = collect($methods);

                    return $methods->contains(fn ($m) => $m['origin'] === 'global')
                        && $methods->contains(fn ($m) => $m['origin'] === 'personal' && $m['slug'] !== '');
                })
                ->where('accounts', function ($accounts) use ($common, $personal): bool {
                    $ids = collect($accounts)->pluck('id')->all();

                    return in_array($common->id, $ids, true) && in_array($personal->id, $ids, true);
                })
            );

        $this->actingAs($this->admin)
            ->get(route('economy.me.accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Accounts/Index')
                ->where('household', null)
                ->where('can_manage_household', false)
                ->has('accounts', 1)
                ->where('accounts.0.id', $personal->id)
                ->has('payment_methods', 2)
                ->has('crypto_assets', 1)
                ->where('cryptoAssets.0.id', $cryptoAsset->id)
            );

        $this->assetPaymentMethodExists($global, $personalMethod);
    }

    private function assetPaymentMethodExists(PaymentMethod $global, PaymentMethod $personal): void
    {
        $this->actingAs($this->admin)
            ->get(route('households.economy.accounts.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('payment_methods', function ($methods) use ($global, $personal): bool {
                    $methods = collect($methods);

                    return $methods->contains(fn ($m) => $m['id'] === $global->id && $m['origin'] === 'global')
                        && $methods->contains(fn ($m) => $m['id'] === $personal->id && $m['kind'] !== null);
                })
            );
    }

    public function test_household_accounts_crud_respects_personal_and_common_scopes(): void
    {
        $method = PaymentMethod::factory()->global()->create();

        $this->actingAs($this->member)
            ->post(route('households.economy.accounts.store', $this->household), [
                'name' => 'Mi cuenta personal',
                'scope' => 'personal',
                'currency' => 'EUR',
                'payment_method_ids' => [$method->id],
            ])
            ->assertRedirect(route('households.economy.accounts.index', $this->household));

        $this->assertDatabaseHas('economic_accounts', [
            'user_id' => $this->member->id,
            'household_id' => null,
            'name' => 'Mi cuenta personal',
        ]);

        $this->actingAs($this->member)
            ->post(route('households.economy.accounts.store', $this->household), [
                'name' => 'Cuenta común prohibida',
                'scope' => 'common',
                'currency' => 'EUR',
                'payment_method_ids' => [$method->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('economic_accounts', ['name' => 'Cuenta común prohibida']);

        $this->actingAs($this->admin)
            ->post(route('households.economy.accounts.store', $this->household), [
                'name' => 'Cuenta común',
                'scope' => 'common',
                'currency' => 'EUR',
                'payment_method_ids' => [$method->id],
            ])
            ->assertRedirect(route('households.economy.accounts.index', $this->household));

        $common = EconomicAccount::query()->where('name', 'Cuenta común')->firstOrFail();
        $this->assertSame($this->household->id, $common->household_id);

        $this->actingAs($this->admin)
            ->put(route('households.economy.accounts.update', [$this->household, $common]), [
                'name' => 'Cuenta común editada',
                'scope' => 'common',
                'currency' => 'EUR',
                'payment_method_ids' => [$method->id],
            ])
            ->assertRedirect(route('households.economy.accounts.index', $this->household));

        $this->assertSame('Cuenta común editada', $common->fresh()->name);

        $this->actingAs($this->member)
            ->delete(route('households.economy.accounts.destroy', [$this->household, $common]))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('households.economy.accounts.destroy', [$this->household, $common]))
            ->assertRedirect(route('households.economy.accounts.index', $this->household));

        $this->assertDatabaseMissing('economic_accounts', ['id' => $common->id]);
    }

    public function test_payment_methods_page_exposes_origin_usage_and_kind_label(): void
    {
        $method = PaymentMethod::factory()->forUser($this->admin)->create([
            'name' => 'Bizum familiar',
            'slug' => 'bizum-familiar',
        ]);
        EconomicAccount::factory()->forUser($this->admin)->withPaymentMethods([$method])->create();

        $this->actingAs($this->admin)
            ->get(route('economy.me.payment-methods.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/PaymentMethods/Index')
                ->where('payment_methods', function ($methods): bool {
                    $method = collect($methods)->firstWhere('slug', 'bizum-familiar');

                    return $method !== null
                        && $method['origin'] === 'personal'
                        && $method['usage_count'] === 1
                        && $method['accounts_count'] === 1
                        && array_key_exists('kind_label', $method);
                })
            );
    }

    public function test_settlement_page_props_close_and_mark_paid_flows(): void
    {
        $global = PaymentMethod::factory()->global()->create();
        $common = EconomicAccount::factory()->forUser($this->admin)->create([
            'household_id' => $this->household->id,
            'name' => 'Cuenta casa',
            'currency' => 'EUR',
        ]);
        $common->paymentMethods()->sync([$global->id]);

        $liquidable = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->shared()->create([
            'title' => 'Cena',
            'amount_minor' => 1500,
            'payment_status' => TransactionPaymentStatus::Paid,
            'paid_by_member_id' => $this->adminMembership->id,
        ]);
        foreach ([
            ['household_member_id' => $this->adminMembership->id],
            ['household_member_id' => $this->memberMembership->id],
            ['display_name' => 'Juan'],
        ] as $participant) {
            EconomicTransactionParticipant::create([
                'transaction_id' => $liquidable->id,
                'household_member_id' => $participant['household_member_id'] ?? null,
                'display_name' => $participant['display_name'] ?? null,
                'split_type' => 'fixed',
                'amount_minor' => 500,
            ]);
        }

        $pending = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->shared()->create([
            'title' => 'Pendiente',
            'amount_minor' => 400,
            'payment_status' => TransactionPaymentStatus::Pending,
        ]);
        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->shared()->create([
            'title' => 'Común',
            'amount_minor' => 800,
            'payment_status' => TransactionPaymentStatus::Paid,
            'account_id' => $common->id,
            'paid_by_member_id' => null,
        ]);

        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        $reimbursement = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'title' => 'Regalo',
            'amount_minor' => 1000,
            'currency' => 'EUR',
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);
        $reimbursement->contacts()->attach($contact->id, ['role' => 'related']);

        $this->actingAs($this->admin)
            ->get(route('households.economy.settle.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Settle')
                ->where('household.id', $this->household->id)
                ->where('open_cycle.id', null)
                ->where('last_closed_cycle', null)
                ->where('can_close_cycle', true)
                ->where('has_liquidable', true)
                ->has('currencies', 1)
                ->where('currencies.0.currency', 'EUR')
                ->where('currencies.0.liquidable_count', 1)
                ->where('currencies.0.total_minor', 1500)
                ->where('currencies.0.pending_count', 1)
                ->where('currencies.0.pending_amount_minor', 400)
                ->has('currencies.0.common_account_expenses', 1)
                ->has('currencies.0.balances', 3)
                ->has('currencies.0.expected_payments', 2)
                ->has('external_reimbursements', 1)
                ->where('external_reimbursements.0.transaction_id', $reimbursement->id)
                ->where('external_reimbursements.0.contact_name', 'Marta')
                ->where('external_reimbursements.0.amount_minor', 500)
                ->where('external_reimbursements.0.can_mark_paid', true)
                ->has('history', 0)
            );

        $this->assertSame(0, SettlementCycle::query()->count());

        $this->actingAs($this->admin)
            ->from(route('households.economy.settle.index', $this->household))
            ->post(route('households.economy.settle.close', $this->household))
            ->assertRedirect(route('households.economy.settle.index', $this->household));

        $cycle = SettlementCycle::query()->sole();
        $this->assertNotNull($cycle->closed_at);
        $this->assertSame(SettlementCloseReason::Manual, $cycle->close_reason);
        $this->assertSame($cycle->id, $liquidable->fresh()->settlement_cycle_id);
        $this->assertNull($pending->fresh()->settlement_cycle_id);
        $this->assertSame(2, SettlementPayment::query()->count());

        $this->actingAs($this->admin)
            ->get(route('households.economy.settle.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('last_closed_cycle.id', $cycle->id)
                ->where('last_closed_cycle.expenses_count', 1)
                ->where('last_closed_cycle.currencies.0.currency', 'EUR')
                ->where('last_closed_cycle.currencies.0.total_minor', 1500)
                ->has('history', 1)
                ->where('history.0.id', $cycle->id)
                ->where('history.0.totals.0.currency', 'EUR')
                ->where('currencies.0.payments', fn ($payments): bool => collect($payments)->count() === 2
                    && collect($payments)->every(fn ($p) => $p['status'] === 'pending'))
            );

        $memberPayment = SettlementPayment::query()
            ->where('from_member_id', $this->memberMembership->id)
            ->firstOrFail();

        $this->actingAs($this->member)
            ->from(route('households.economy.settle.index', $this->household))
            ->post(route('households.economy.settle.payments.paid', [$this->household, $memberPayment]))
            ->assertRedirect(route('households.economy.settle.index', $this->household));

        $this->assertSame(SettlementPaymentStatus::Paid, $memberPayment->fresh()->status);
        $this->assertSame($this->member->id, $memberPayment->fresh()->marked_by);

        $this->actingAs($this->admin)
            ->from(route('households.economy.settle.index', $this->household))
            ->post(route('households.economy.reimbursements.paid', [$this->household, $reimbursement]))
            ->assertRedirect(route('households.economy.settle.index', $this->household));

        $this->assertSame(ReimbursementStatus::Paid, $reimbursement->fresh()->reimbursement_status);
    }

    public function test_personal_reimbursement_route_and_non_creator_denial(): void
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

        $this->actingAs($this->member)
            ->post(route('economy.me.reimbursements.paid', $transaction))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->from(route('economy.me.index'))
            ->post(route('economy.me.reimbursements.paid', $transaction))
            ->assertRedirect(route('economy.me.index'));

        $this->assertSame(ReimbursementStatus::Paid, $transaction->fresh()->reimbursement_status);
    }

    public function test_transaction_form_props_and_new_fields_round_trip_and_policy_flags(): void
    {
        $mixedModule = $this->household->modules()->where('module', 'economy')->firstOrFail();
        $mixedModule->update(['settings' => ['default_split_type' => 'mixed']]);

        $global = PaymentMethod::factory()->global()->create();
        $personalAccount = EconomicAccount::factory()->forUser($this->admin)->create([
            'name' => 'Personal',
            'currency' => 'EUR',
            'household_id' => null,
        ]);
        $personalAccount->paymentMethods()->sync([$global->id]);
        $commonAccount = EconomicAccount::factory()->forUser($this->admin)->create([
            'name' => 'Común',
            'currency' => 'EUR',
            'household_id' => $this->household->id,
        ]);
        $commonAccount->paymentMethods()->sync([$global->id]);
        $category = Category::factory()->create(['name' => 'Comida', 'slug' => 'comida', 'color' => '#123456']);
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);

        $this->actingAs($this->admin)
            ->get(route('households.economy.create', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Create')
                ->where('default_destination_id', $this->household->id)
                ->has('destinations', 1)
                ->where('destinations.0.type', 'household')
                ->where('destinations.0.locked', true)
                ->where('default_split_type', 'mixed')
                ->where('split_types', fn ($types): bool => collect($types)->contains('mixed'))
                ->has('categories', 1)
                ->where('categories.0.id', $category->id)
                ->where('categories.0.name', 'Comida')
                ->where('categories.0.color', '#123456')
                ->where('accounts', function ($accounts) use ($personalAccount, $commonAccount): bool {
                    $ids = collect($accounts)->pluck('id')->all();

                    return in_array($personalAccount->id, $ids, true) && in_array($commonAccount->id, $ids, true);
                })
                ->where('accounts', fn ($accounts): bool => collect($accounts)
                    ->every(fn ($account) => array_key_exists('payment_methods', $account)))
            );

        $this->actingAs($this->admin)
            ->get(route('economy.me.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Create')
                ->where('default_destination_id', 'personal')
                ->where('destinations', fn ($destinations): bool => collect($destinations)->contains(fn ($d) => $d['type'] === 'personal')
                    && collect($destinations)->contains(fn ($d) => $d['id'] === $this->household->id))
                ->where('accounts', fn ($accounts): bool => collect($accounts)->contains('id', $commonAccount->id))
            );

        $response = $this->actingAs($this->admin)->post(route('households.economy.store', $this->household), [
            'type' => 'expense',
            'scope' => 'shared',
            'title' => 'Cena mixta',
            'amount' => '50.00',
            'currency' => 'EUR',
            'account_id' => $personalAccount->id,
            'payment_method_id' => $global->id,
            'category_id' => $category->id,
            'payment_status' => 'pending',
            'participants' => [
                ['household_member_id' => $this->adminMembership->id, 'split_type' => 'mixed', 'amount' => '20.00', 'is_variable' => false],
                ['household_member_id' => $this->memberMembership->id, 'split_type' => 'mixed', 'is_variable' => true],
                ['display_name' => 'Juan', 'split_type' => 'mixed', 'is_variable' => true],
            ],
        ]);
        $response->assertSessionHasNoErrors();

        $transaction = EconomicTransaction::query()->latest('created_at')->firstOrFail();
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertSame($global->id, $transaction->payment_method_id);
        $this->assertSame(TransactionPaymentStatus::Pending, $transaction->payment_status);
        $this->assertSame(3, $transaction->participants()->count());
        $this->assertSame(5000, (int) $transaction->participants()->sum('amount_minor'));

        $private = EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);
        $private->contacts()->attach($contact->id, ['role' => 'related']);

        $this->actingAs($this->admin)
            ->get(route('households.economy.show', [$this->household, $private]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('transaction.contact.id', $contact->id)
                ->where('can_mark_reimbursement_paid', true)
            );

        $this->actingAs($this->admin)
            ->get(route('households.economy.show', [$this->household, $transaction]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Show')
                ->where('transaction.id', $transaction->id)
                ->where('transaction.category.id', $category->id)
                ->where('transaction.payment_method.id', $global->id)
                ->where('can_edit', true)
                ->where('can_delete', true)
                ->where('can_change_payment_status', true)
                ->where('can_mark_reimbursement_paid', false)
                ->has('categories', 1)
            );

        $this->actingAs($this->member)
            ->get(route('households.economy.show', [$this->household, $transaction]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('can_edit', false)
                ->where('can_delete', false)
                ->where('can_change_payment_status', false)
                ->where('can_mark_reimbursement_paid', false)
            );

        $this->actingAs($this->admin)
            ->put(route('households.economy.update', [$this->household, $transaction]), [
                'title' => 'Cena editada por admin',
                'payment_status' => 'paid',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('Cena editada por admin', $transaction->fresh()->title);
        $this->assertSame(TransactionPaymentStatus::Paid, $transaction->fresh()->payment_status);

        $this->actingAs($this->member)
            ->put(route('households.economy.update', [$this->household, $transaction]), ['title' => 'No'])
            ->assertForbidden();

        $transaction->update(['settlement_cycle_id' => SettlementCycle::create([
            'household_id' => $this->household->id,
            'opened_at' => now(),
            'closed_at' => now(),
            'close_reason' => SettlementCloseReason::Manual,
        ])->id]);

        $this->actingAs($this->admin)
            ->from(route('households.economy.show', [$this->household, $transaction]))
            ->put(route('households.economy.update', [$this->household, $transaction]), ['title' => 'No permitido'])
            ->assertRedirect(route('households.economy.show', [$this->household, $transaction]))
            ->assertSessionHasErrors('transaction');

        $this->actingAs($this->admin)
            ->get(route('households.economy.show', [$this->household, $transaction]))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('transaction.is_read_only', true)
                ->where('can_edit', false)
                ->where('can_delete', false)
            );
    }

    public function test_overview_by_category_personal_block_and_personal_index_props(): void
    {
        $category = Category::factory()->create(['name' => 'Ocio', 'slug' => 'ocio', 'color' => '#abcdef']);
        EconomicTransaction::factory()->forHousehold($this->household)->createdBy($this->admin)->shared()->create([
            'title' => 'Cine',
            'amount_minor' => 2500,
            'currency' => 'EUR',
            'category_id' => $category->id,
            'payment_status' => TransactionPaymentStatus::Paid,
        ]);
        EconomicTransaction::factory()->private()->createdBy($this->admin)->create([
            'title' => 'Libro',
            'amount_minor' => 1000,
            'currency' => 'EUR',
            'category_id' => $category->id,
        ]);
        $contact = Contact::create([
            'user_id' => $this->admin->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);
        $private = EconomicTransaction::factory()->private()->createdBy($this->admin)->create([
            'scope' => TransactionScope::Personal,
            'title' => 'Entrada',
            'amount_minor' => 1200,
            'contact_relation' => ContactRelation::Shared,
            'reimbursable_amount_minor' => 600,
            'reimbursement_status' => ReimbursementStatus::Pending,
        ]);
        $private->contacts()->attach($contact->id, ['role' => 'related']);

        $this->actingAs($this->admin)
            ->get(route('households.economy.index', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/Index')
                ->where('stats.by_category.0.category_id', $category->id)
                ->where('stats.by_category.0.name', 'Ocio')
                ->where('stats.by_category.0.color', '#abcdef')
                ->where('stats.by_category.0.amount_minor', 2500)
                ->where('has_liquidable_settlement', true)
                ->where('settle_url', route('households.economy.settle.index', $this->household))
                ->where('personal.currency', 'EUR')
                ->has('personal.totals')
                ->has('personal.transactions')
                ->where('personal.transactions', fn ($transactions): bool => collect($transactions)
                    ->contains(fn ($t) => $t['id'] === $private->id))
                ->has('personal.external_reimbursements', 1)
                ->where('personal.external_reimbursements.0.amount_minor', 600)
            );

        $this->actingAs($this->admin)
            ->get(route('economy.me.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/PersonalIndex')
                ->where('currency', 'EUR')
                ->has('external_reimbursements', 1)
                ->where('external_reimbursements.0.transaction_id', $private->id)
                ->has('summary.by_category')
            );
    }

    public function test_import_pages_expose_categories_destinations_and_category_suggestion(): void
    {
        $category = Category::factory()->create(['name' => 'Supermercado', 'slug' => 'supermercado']);
        $document = EconomicDocument::factory()->private()->uploadedBy($this->admin)->create();
        $import = EconomicImport::factory()->private()->createdBy($this->admin)->extracted([
            'title' => 'Ticket',
            'amount' => '12.00',
            'currency' => 'EUR',
            'place' => 'Supermercado Central',
            'items' => [['name' => 'Pan', 'quantity' => 1, 'unit_amount' => '1.00', 'total' => '1.00']],
        ])->create([
            'document_id' => $document->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('economy.me.imports.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/imports/Create')
                ->has('categories', 1)
                ->where('destinations', function ($destinations): bool {
                    $destinations = collect($destinations);

                    return $destinations->contains('type', 'personal')
                        && $destinations->contains('id', $this->household->id);
                })
            );

        $this->actingAs($this->admin)
            ->get(route('economy.me.imports.show', $import))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('economy/imports/Review')
                ->has('categories', 1)
                ->where('suggested_category_id', $category->id)
                ->where('destinations', function ($destinations): bool {
                    $destinations = collect($destinations);

                    return $destinations->contains('type', 'personal')
                        && $destinations->contains('id', $this->household->id);
                })
            );

        $this->actingAs($this->admin)
            ->post(route('economy.me.imports.confirm', $import), [
                'category_id' => $category->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('economic_transactions', [
            'category_id' => $category->id,
            'title' => 'Ticket',
        ]);
    }
}
