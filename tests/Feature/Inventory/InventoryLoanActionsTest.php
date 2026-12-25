<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\ArchiveInventoryItem;
use App\Actions\Inventory\CreateInventoryLoan;
use App\Actions\Inventory\ReturnInventoryLoan;
use App\Data\Inventory\CreateInventoryLoanData;
use App\Data\Inventory\InventoryArchiveData;
use App\Data\Inventory\ReturnInventoryLoanData;
use App\Models\Contact;
use App\Models\InventoryLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryLoanActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_create_loans_with_free_text_and_validate_availability_and_borrower(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 5]);

        $loan = app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
            'borrower_name' => 'Luis',
            'quantity' => 3,
            'loaned_at' => '2026-06-01',
            'expected_return_at' => '2026-06-10',
            'notes' => 'Para la reunión',
        ]), $user);

        $this->assertSame('Luis', $loan->borrower_name);
        $this->assertSame(0.0, $loan->returned_quantity);
        $this->assertNull($loan->returned_at);
        $this->assertNull($loan->contact_id);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'loan.created', 'subject_id' => $item->id]);

        try {
            app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
                'borrower_name' => 'Otro',
                'quantity' => 3,
            ]), $user);
            $this->fail('Insufficient available stock should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        try {
            app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
                'quantity' => 1,
            ]), $user);
            $this->fail('Missing borrower should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('borrower_name', $exception->errors());
        }

        try {
            app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
                'borrower_name' => 'Luis',
                'quantity' => 1,
                'loaned_at' => '2026-06-10',
                'expected_return_at' => '2026-06-01',
            ]), $user);
            $this->fail('Expected return before loan should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('expected_return_at', $exception->errors());
        }

        $archivedItem = $this->makeItem($household, $user, ['name' => 'Archivado', 'quantity' => 1]);
        app(ArchiveInventoryItem::class)->execute(
            $archivedItem,
            InventoryArchiveData::fromArray([]),
            $user,
        );
        try {
            app(CreateInventoryLoan::class)->execute($archivedItem->fresh(), CreateInventoryLoanData::fromArray([
                'borrower_name' => 'Luis',
                'quantity' => 1,
            ]), $user);
            $this->fail('Archived item should not be loaned.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('item', $exception->errors());
        }
    }

    public function test_create_loan_with_existing_contact_and_quick_new_contact(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Escalera', 'quantity' => 4]);
        $contact = Contact::query()->create([
            'user_id' => $user->id,
            'household_id' => null,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        $stranger = User::factory()->create();
        $privateContact = Contact::query()->create([
            'user_id' => $stranger->id,
            'household_id' => null,
            'type' => 'person',
            'display_name' => 'Desconocida',
        ]);

        $contactLoan = app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
            'contact_id' => $contact->id,
            'quantity' => 1,
        ]), $user);
        $this->assertSame($contact->id, $contactLoan->contact_id);
        $this->assertSame('Marta', $contactLoan->borrower_name);

        try {
            app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
                'contact_id' => $privateContact->id,
                'quantity' => 1,
            ]), $user);
            $this->fail('Private foreign contact should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('contact_id', $exception->errors());
        }

        $newContactLoan = app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
            'new_contact' => ['name' => 'Carlos', 'phone' => '600123123', 'email' => 'carlos@example.com'],
            'quantity' => 2,
        ]), $user);

        $this->assertNotNull($newContactLoan->contact_id);
        $this->assertSame('Carlos', $newContactLoan->borrower_name);
        $created = Contact::query()->findOrFail($newContactLoan->contact_id);
        $this->assertSame($user->id, $created->user_id);
        $this->assertSame('Carlos', $created->display_name);
        $this->assertDatabaseHas('contact_emails', ['contact_record_id' => $created->records()->firstOrFail()->id, 'value' => 'carlos@example.com']);
    }

    public function test_partial_and_full_returns_and_guards(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['quantity' => 3]);
        $loan = app(CreateInventoryLoan::class)->execute($item, CreateInventoryLoanData::fromArray([
            'borrower_name' => 'Ana',
            'quantity' => 2,
        ]), $user);

        $partial = app(ReturnInventoryLoan::class)->execute($loan, ReturnInventoryLoanData::fromArray([
            'return_quantity' => 0.5,
            'notes' => 'Devuelve parte',
        ]), $user);
        $this->assertSame(0.5, $partial->returned_quantity);
        $this->assertNull($partial->returned_at);
        $this->assertSame(1.5, $partial->outstandingQuantity());

        try {
            app(ReturnInventoryLoan::class)->execute($partial, ReturnInventoryLoanData::fromArray([
                'return_quantity' => 5,
            ]), $user);
            $this->fail('Over return should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('return_quantity', $exception->errors());
        }

        $completed = app(ReturnInventoryLoan::class)->execute($partial, ReturnInventoryLoanData::fromArray([]), $user);
        $this->assertSame(2.0, $completed->returned_quantity);
        $this->assertNotNull($completed->returned_at);
        $this->assertSame(0.0, $completed->outstandingQuantity());
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'loan.returned', 'subject_id' => $item->id]);

        try {
            app(ReturnInventoryLoan::class)->execute($completed, ReturnInventoryLoanData::fromArray([]), $user);
            $this->fail('Returning twice should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('loan', $exception->errors());
        }

        $active = InventoryLoan::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertTrue($active->returned_at !== null);
    }
}
