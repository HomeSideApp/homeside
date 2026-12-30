<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\ListLinkableTaskDocuments;
use App\Data\Tasks\TaskData;
use App\Models\Contact;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskQuickCreateTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_unified_create_quick_creates_professional_contact_and_single_linked_expense(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisar caldera Vaillant',
            'kind' => 'maintenance',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
            'assigned_member_id' => $member->id,
            'budget_minor' => 12000,
            'material_cost_minor' => 1450,
            'new_professional_contact' => [
                'display_name' => 'David Navarro',
                'type' => 'organization',
                'email' => 'david@example.com',
                'phone' => '+34612440198',
            ],
            'new_expense' => [
                'title' => 'Revisión caldera Vaillant',
                'amount_minor' => 9200,
                'currency' => 'EUR',
            ],
        ]), $user);

        $contact = Contact::query()->where('household_id', $household->id)->where('display_name', 'David Navarro')->firstOrFail();
        $this->assertSame($contact->id, $task->professional_contact_id);

        $this->assertSame(1, EconomicTransaction::query()->where('household_id', $household->id)->count());
        $transaction = EconomicTransaction::query()->where('household_id', $household->id)->firstOrFail();
        $this->assertSame(9200, $transaction->amount_minor);
        $this->assertSame('EUR', $transaction->currency);
        $this->assertSame('Revisión caldera Vaillant', $transaction->title);
        $this->assertSame($transaction->id, $task->economic_transaction_id);
        $this->assertSame(12000, $task->budget_minor);
        $this->assertSame(1450, $task->material_cost_minor);

        $document = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'original_filename' => 'Presupuesto.pdf',
        ]);
        $candidates = app(ListLinkableTaskDocuments::class)->execute($household, $user);
        $this->assertNotSame([], $candidates);
        $this->assertSame($document->id, collect($candidates)->firstWhere('linked_document_id', $document->id)['linked_document_id'] ?? null);
    }
}
