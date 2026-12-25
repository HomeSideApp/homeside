<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\Contact;
use Laravel\Sanctum\Sanctum;

class InventoryLoansApiTest extends InventoryApiTestCase
{
    public function test_loans_index_and_borrower_modes(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 5]);
        $contact = Contact::query()->create([
            'user_id' => $user->id,
            'household_id' => null,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'borrower_name' => 'Luis',
            'expected_return_at' => '2026-12-31',
            'notes' => 'Reunión',
        ])->assertCreated()
            ->assertJsonPath('data.borrower_name', 'Luis')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.remaining_quantity', 2)
            ->assertJsonPath('data.item.id', $item->id);

        $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'contact_id' => $contact->id,
        ])->assertCreated()
            ->assertJsonPath('data.borrower_name', 'Marta')
            ->assertJsonPath('data.contact_id', $contact->id);

        $newContactLoan = $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'new_contact' => [
                'name' => 'Carlos',
                'phone' => '600123123',
                'email' => 'carlos@example.com',
            ],
        ])->assertCreated()
            ->assertJsonPath('data.borrower_name', 'Carlos');

        $this->assertNotNull($newContactLoan->json('data.contact_id'));
        $this->assertDatabaseHas('contacts', [
            'id' => $newContactLoan->json('data.contact_id'),
            'display_name' => 'Carlos',
            'user_id' => $user->id,
        ]);

        $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('borrower_name');

        $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'borrower_name' => 'Ana',
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        $this->getJson(route('api.v1.households.inventory.loans.index', $household))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);
    }

    public function test_partial_and_full_loan_returns_and_guards(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Escalera', 'quantity' => 3]);
        Sanctum::actingAs($user);

        $loan = $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'borrower_name' => 'Ana',
        ])->assertCreated();
        $loanId = $loan->json('data.id');

        $this->postJson(route('api.v1.households.inventory.loans.return', [$household, $loanId]), [
            'return_quantity' => 0.5,
            'notes' => 'Devuelve parte',
        ])->assertOk()
            ->assertJsonPath('data.returned_quantity', 0.5)
            ->assertJsonPath('data.remaining_quantity', 1.5)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_partially_returned', true);

        $this->postJson(route('api.v1.households.inventory.loans.return', [$household, $loanId]), [])
            ->assertOk()
            ->assertJsonPath('data.returned_quantity', 2)
            ->assertJsonPath('data.remaining_quantity', 0)
            ->assertJsonPath('data.status', 'returned');

        $this->assertNotNull($loan->json('data.loaned_at'));

        $this->postJson(route('api.v1.households.inventory.loans.return', [$household, $loanId]), [])
            ->assertStatus(422)->assertJsonValidationErrors('loan');

        $secondLoan = $this->postJson(route('api.v1.households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'borrower_name' => 'Luis',
        ])->assertCreated();

        $this->postJson(route('api.v1.households.inventory.loans.return', [$household, $secondLoan->json('data.id')]), [
            'return_quantity' => 2,
        ])->assertStatus(422)->assertJsonValidationErrors('return_quantity');
    }
}
