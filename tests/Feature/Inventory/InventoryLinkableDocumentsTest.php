<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\ListLinkableInventoryDocuments;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\EconomicTransactionAttachment;
use App\Models\Household;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryLinkableDocumentsTest extends InventoryWebTestCase
{
    /**
     * @return array{household: Household, user: User, document: EconomicDocument, attachment: EconomicTransactionAttachment, foreignDocument: EconomicDocument, foreignAttachment: EconomicTransactionAttachment, hiddenAttachment: EconomicTransactionAttachment, deletedAttachment: EconomicTransactionAttachment}
     */
    private function seedDocuments(): array
    {
        [$household, $user] = $this->makeAdminHousehold();
        $document = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'original_filename' => 'factura.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1234,
            'created_at' => now()->subDay(),
        ]);
        $transaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'title' => 'Compra ferretería',
            'occurred_at' => now()->subDays(2),
        ]);
        $attachment = EconomicTransactionAttachment::factory()->create([
            'transaction_id' => $transaction->id,
            'uploaded_by' => $user->id,
            'original_filename' => 'ticket.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 456,
            'created_at' => now()->subHours(2),
        ]);

        [$otherHousehold, $otherUser] = $this->makeAdminHousehold();
        $foreignDocument = EconomicDocument::factory()->forHousehold($otherHousehold)->uploadedBy($otherUser)->create();
        $foreignTransaction = EconomicTransaction::factory()->forHousehold($otherHousehold)->createdBy($otherUser)->shared()->create();
        $foreignAttachment = EconomicTransactionAttachment::factory()->create([
            'transaction_id' => $foreignTransaction->id,
            'uploaded_by' => $otherUser->id,
        ]);

        $otherMember = User::factory()->create();
        $hiddenTransaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($otherMember)->create([
            'scope' => 'personal',
        ]);
        $hiddenAttachment = EconomicTransactionAttachment::factory()->create([
            'transaction_id' => $hiddenTransaction->id,
            'uploaded_by' => $otherMember->id,
        ]);

        $deletedTransaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create();
        $deletedAttachment = EconomicTransactionAttachment::factory()->create([
            'transaction_id' => $deletedTransaction->id,
            'uploaded_by' => $user->id,
        ]);
        $deletedTransaction->delete();

        return [
            'household' => $household,
            'user' => $user,
            'document' => $document,
            'attachment' => $attachment,
            'foreignDocument' => $foreignDocument,
            'foreignAttachment' => $foreignAttachment,
            'hiddenAttachment' => $hiddenAttachment,
            'deletedAttachment' => $deletedAttachment,
        ];
    }

    public function test_action_lists_household_documents_and_transaction_attachments_as_candidates(): void
    {
        $fixtures = $this->seedDocuments();

        $candidates = app(ListLinkableInventoryDocuments::class)->execute($fixtures['household'], $fixtures['user']);
        $indexed = collect($candidates)->keyBy(fn (array $candidate): string => $candidate['linked_document_type'].':'.$candidate['linked_document_id']);

        $documentKey = 'economic_document:'.$fixtures['document']->id;
        $attachmentKey = 'economic_transaction_attachment:'.$fixtures['attachment']->id;

        $this->assertCount(2, $candidates);
        $this->assertTrue($indexed->has($documentKey));
        $this->assertTrue($indexed->has($attachmentKey));
        $this->assertFalse($indexed->has('economic_document:'.$fixtures['foreignDocument']->id));
        $this->assertFalse($indexed->has('economic_transaction_attachment:'.$fixtures['foreignAttachment']->id));
        $this->assertFalse($indexed->has('economic_transaction_attachment:'.$fixtures['hiddenAttachment']->id));
        $this->assertFalse($indexed->has('economic_transaction_attachment:'.$fixtures['deletedAttachment']->id));

        $documentCandidate = $indexed->get($documentKey);
        $this->assertSame([
            'date',
            'linked_document_id',
            'linked_document_type',
            'mime',
            'size',
            'subtitle',
            'title',
        ], $this->sortedKeys($documentCandidate));
        $this->assertSame('factura.pdf', $documentCandidate['title']);
        $this->assertSame('application/pdf', $documentCandidate['mime']);
        $this->assertSame(1234, $documentCandidate['size']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $documentCandidate['date']);
        $this->assertNotNull($documentCandidate['subtitle']);

        $attachmentCandidate = $indexed->get($attachmentKey);
        $this->assertSame([
            'date',
            'linked_document_id',
            'linked_document_type',
            'mime',
            'size',
            'subtitle',
            'title',
        ], $this->sortedKeys($attachmentCandidate));
        $this->assertSame('ticket.jpg', $attachmentCandidate['title']);
        $this->assertSame('Compra ferretería', $attachmentCandidate['subtitle']);
        $this->assertSame('image/jpeg', $attachmentCandidate['mime']);
        $this->assertSame(456, $attachmentCandidate['size']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $attachmentCandidate['date']);
    }

    public function test_item_create_edit_and_show_pages_expose_linkable_documents_prop(): void
    {
        $fixtures = $this->seedDocuments();
        $item = $this->makeItem($fixtures['household'], $fixtures['user'], ['name' => 'Lavadora', 'quantity' => 1]);

        foreach ([
            route('households.inventory.items.create', $fixtures['household']),
            route('households.inventory.items.edit', [$fixtures['household'], $item]),
            route('households.inventory.items.show', [$fixtures['household'], $item]),
        ] as $url) {
            $this->actingAs($fixtures['user'])->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->has('linkable_documents', 2)
                    ->where('linkable_documents', function ($documents) use ($fixtures): bool {
                        $types = collect($documents)->pluck('linked_document_type')->all();
                        sort($types);
                        $ids = collect($documents)->pluck('linked_document_id')->all();

                        return $types === ['economic_document', 'economic_transaction_attachment']
                            && in_array($fixtures['document']->id, $ids, true)
                            && in_array($fixtures['attachment']->id, $ids, true);
                    })
                );
        }
    }

    /**
     * @param  array<string, mixed>  $candidate
     * @return list<string>
     */
    private function sortedKeys(array $candidate): array
    {
        $keys = array_keys($candidate);
        sort($keys);

        return $keys;
    }
}
