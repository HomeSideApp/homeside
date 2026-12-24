<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ContactRelation;
use App\Enums\EconomicImportStatus;
use App\Enums\HouseholdRole;
use App\Enums\ReimbursementStatus;
use App\Enums\TransactionPaymentStatus;
use App\Jobs\AnalyzeEconomicDocumentJob;
use App\Models\Category;
use App\Models\Contact;
use App\Models\EconomicAccount;
use App\Models\EconomicDocument;
use App\Models\EconomicImport;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EconomicImportParityApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create(['ai_receipt_consent_at' => null]);
        $this->user->assignRole('user');

        $this->household = Household::factory()->create([
            'created_by' => $this->user->id,
            'owner_id' => $this->user->id,
        ]);
        HouseholdMember::factory()->create([
            'household_id' => $this->household->id,
            'user_id' => $this->user->id,
            'role' => HouseholdRole::Admin,
        ]);
    }

    private function readyPrivateImport(array $extracted = []): EconomicImport
    {
        $path = 'economy/documents/user-'.$this->user->id.'/original.jpg';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('ticket.jpg', 900, 700)->get());

        $document = EconomicDocument::factory()->private()->uploadedBy($this->user)->create([
            'disk' => 'local',
            'path' => $path,
            'mime_type' => 'image/jpeg',
            'ai_path' => $path,
        ]);

        return EconomicImport::factory()->private()->createdBy($this->user)->extracted(array_merge([
            'title' => 'Ticket',
            'amount' => '12.00',
            'currency' => 'EUR',
            'place' => 'Supermercado Central',
            'items' => [['name' => 'Pan', 'quantity' => 1, 'unit_amount' => '1.00', 'total' => '1.00']],
        ], $extracted))->create(['document_id' => $document->id]);
    }

    private function idempotency(string $key): array
    {
        return ['Idempotency-Key' => $key];
    }

    public function test_private_import_show_returns_review_options_and_suggested_category(): void
    {
        $category = Category::factory()->create(['name' => 'Supermercado', 'slug' => 'supermercado', 'color' => '#123456']);
        $personal = EconomicAccount::factory()->forUser($this->user)->create(['household_id' => null]);
        $import = $this->readyPrivateImport();

        Sanctum::actingAs($this->user);

        $response = $this->getJson(route('api.v1.economy.me.imports.show', $import))
            ->assertOk()
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', 'review_required')
            ->assertJsonPath('categories.0.id', $category->id)
            ->assertJsonPath('categories.0.name', 'Supermercado')
            ->assertJsonPath('categories.0.slug', 'supermercado')
            ->assertJsonPath('categories.0.color', '#123456')
            ->assertJsonPath('suggested_category_id', $category->id)
            ->assertJsonPath('default_destination_id', 'personal');

        $this->assertContains($personal->id, array_column($response->json('accounts'), 'id'));
        $destinations = collect($response->json('destinations'));
        $this->assertTrue($destinations->contains(fn ($d) => $d['id'] === 'personal' && $d['type'] === 'personal'));
        $this->assertTrue($destinations->contains(fn ($d) => $d['id'] === $this->household->id && $d['type'] === 'household'));
    }

    public function test_household_import_show_exposes_locked_destination_and_accounts(): void
    {
        Category::factory()->create(['name' => 'Supermercado', 'slug' => 'supermercado']);
        $personal = EconomicAccount::factory()->forUser($this->user)->create(['household_id' => null]);
        $common = EconomicAccount::factory()->forUser($this->user)->create(['household_id' => $this->household->id]);
        $document = EconomicDocument::factory()->forHousehold($this->household)->uploadedBy($this->user)->create();
        $import = EconomicImport::factory()
            ->forHousehold($this->household)
            ->createdBy($this->user)
            ->extracted([
                'title' => 'Ticket',
                'amount' => '12.00',
                'currency' => 'EUR',
                'place' => 'Supermercado Central',
            ])
            ->create(['document_id' => $document->id]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson(route('api.v1.households.economy.imports.show', [$this->household, $import]))
            ->assertOk()
            ->assertJsonPath('default_destination_id', $this->household->id)
            ->assertJsonCount(1, 'destinations')
            ->assertJsonPath('destinations.0.id', $this->household->id)
            ->assertJsonPath('destinations.0.locked', true)
            ->assertJsonPath('suggested_category_id', Category::query()->sole()->id);

        $accountIds = array_column($response->json('accounts'), 'id');
        $this->assertContains($personal->id, $accountIds);
        $this->assertContains($common->id, $accountIds);
    }

    public function test_confirm_forwards_category_and_new_transaction_fields(): void
    {
        $category = Category::factory()->create();
        $method = PaymentMethod::factory()->global()->create();
        $account = EconomicAccount::factory()->forUser($this->user)->create(['household_id' => null]);
        $account->paymentMethods()->sync([$method->id]);
        $contact = Contact::create([
            'user_id' => $this->user->id,
            'type' => 'person',
            'display_name' => 'Ana',
        ]);
        $import = $this->readyPrivateImport();

        Sanctum::actingAs($this->user);

        $response = $this->postJson(
            route('api.v1.economy.me.imports.confirm', $import),
            [
                'category_id' => $category->id,
                'account_id' => $account->id,
                'payment_method_id' => $method->id,
                'contact_id' => $contact->id,
                'contact_relation' => ContactRelation::Shared->value,
                'reimbursable_amount_minor' => 500,
                'payment_status' => TransactionPaymentStatus::Pending->value,
            ],
            $this->idempotency('confirm-category-fields'),
        )->assertCreated()
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.payment_method.id', $method->id)
            ->assertJsonPath('data.contact_relation', ContactRelation::Shared->value)
            ->assertJsonPath('data.reimbursable_amount_minor', 500)
            ->assertJsonPath('data.reimbursement_status', ReimbursementStatus::Pending->value)
            ->assertJsonPath('data.payment_status', TransactionPaymentStatus::Pending->value);

        $this->assertDatabaseHas('economic_transactions', [
            'id' => $response->json('data.id'),
            'category_id' => $category->id,
            'payment_method_id' => $method->id,
            'reimbursable_amount_minor' => 500,
            'reimbursement_status' => ReimbursementStatus::Pending->value,
            'payment_status' => TransactionPaymentStatus::Pending->value,
        ]);
    }

    public function test_reprocess_regenerates_the_ai_version_and_restarts_analysis(): void
    {
        $import = $this->readyPrivateImport();
        Sanctum::actingAs($this->user);

        $this->postJson(route('api.v1.economy.me.imports.reprocess', $import), [
            'image_processing' => [
                'crop' => ['x' => 0, 'y' => 0, 'width' => 0.8, 'height' => 0.8],
            ],
        ])->assertOk()
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', 'queued');

        $import->refresh();
        $document = $import->document;

        $this->assertSame(EconomicImportStatus::Pending, $import->status);
        $this->assertNull($import->extracted_payload);
        $this->assertSame(0.8, $document->processing_meta['crop']['width']);
        Queue::assertPushed(AnalyzeEconomicDocumentJob::class);
    }

    public function test_reprocess_rejects_pdf_and_foreign_imports(): void
    {
        $document = EconomicDocument::factory()->private()->uploadedBy($this->user)->create([
            'mime_type' => 'application/pdf',
        ]);
        $pdfImport = EconomicImport::factory()->private()->createdBy($this->user)->status(EconomicImportStatus::ReadyForReview)->create([
            'document_id' => $document->id,
        ]);
        $imageImport = $this->readyPrivateImport();

        Sanctum::actingAs($this->user);
        $this->postJson(route('api.v1.economy.me.imports.reprocess', $pdfImport), [
            'image_processing' => ['brightness' => 10],
        ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['image_processing']);
        $this->assertSame(EconomicImportStatus::ReadyForReview, $pdfImport->refresh()->status);

        $intruder = User::factory()->create();
        $intruder->assignRole('user');
        Sanctum::actingAs($intruder);
        $this->postJson(route('api.v1.economy.me.imports.reprocess', $imageImport), [
            'image_processing' => ['brightness' => 10],
        ])->assertForbidden();
    }

    public function test_allow_ai_records_consent_and_retries_import(): void
    {
        $import = EconomicImport::factory()->private()->createdBy($this->user)->create([
            'status' => EconomicImportStatus::ConsentRequired,
            'error_code' => 'ai_consent_required',
            'error_message' => 'falta el permiso',
        ]);

        Sanctum::actingAs($this->user);

        $this->postJson(route('api.v1.economy.me.imports.allow-ai', $import))
            ->assertOk()
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', 'queued');

        $this->assertNotNull($this->user->refresh()->ai_receipt_consent_at);

        $import->refresh();
        $this->assertSame(EconomicImportStatus::Pending, $import->status);
        $this->assertNull($import->error_code);
        $this->assertNull($import->error_message);
        Queue::assertPushed(AnalyzeEconomicDocumentJob::class);
    }

    public function test_allow_ai_keeps_existing_consent_timestamp_and_checks_ownership(): void
    {
        $granted = now()->subDay()->startOfDay();
        $this->user->forceFill(['ai_receipt_consent_at' => $granted])->save();
        $import = EconomicImport::factory()->private()->createdBy($this->user)->create([
            'status' => EconomicImportStatus::ConsentRequired,
            'error_code' => 'ai_consent_required',
        ]);

        Sanctum::actingAs($this->user);
        $this->postJson(route('api.v1.economy.me.imports.allow-ai', $import))->assertOk();
        $this->assertSame($granted->toDateTimeString(), $this->user->refresh()->ai_receipt_consent_at?->toDateTimeString());

        $intruder = User::factory()->create();
        $intruder->assignRole('user');
        $other = EconomicImport::factory()->private()->createdBy($this->user)->create([
            'status' => EconomicImportStatus::ConsentRequired,
            'error_code' => 'ai_consent_required',
        ]);
        Sanctum::actingAs($intruder);
        $this->postJson(route('api.v1.economy.me.imports.allow-ai', $other))->assertForbidden();
    }

    public function test_household_reprocess_and_allow_ai_use_the_same_actions(): void
    {
        $path = 'economy/documents/'.$this->household->id.'/original.jpg';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('ticket.jpg', 700, 500)->get());
        $document = EconomicDocument::factory()->forHousehold($this->household)->uploadedBy($this->user)->create([
            'disk' => 'local',
            'path' => $path,
            'mime_type' => 'image/jpeg',
            'ai_path' => $path,
        ]);
        $import = EconomicImport::factory()
            ->forHousehold($this->household)
            ->createdBy($this->user)
            ->extracted(['title' => 'Ticket', 'amount' => '12.00', 'currency' => 'EUR'])
            ->create(['document_id' => $document->id]);

        Sanctum::actingAs($this->user);

        $this->postJson(route('api.v1.households.economy.imports.reprocess', [$this->household, $import]), [
            'image_processing' => ['brightness' => 10],
        ])->assertOk()
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', 'queued');

        $this->assertSame(EconomicImportStatus::Pending, $import->refresh()->status);

        $import->update([
            'status' => EconomicImportStatus::ConsentRequired,
            'error_code' => 'ai_consent_required',
        ]);

        $this->postJson(route('api.v1.households.economy.imports.allow-ai', [$this->household, $import]))
            ->assertOk()
            ->assertJsonPath('data.status', 'queued');

        $this->assertSame(EconomicImportStatus::Pending, $import->refresh()->status);
        $this->assertNotNull($this->user->refresh()->ai_receipt_consent_at);
    }
}
