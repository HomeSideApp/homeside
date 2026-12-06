<?php

namespace Tests\Feature\Jobs;

use App\Actions\Economy\RetryEconomicImport;
use App\Data\Economy\ReceiptAnalysisResultData;
use App\Enums\EconomicImportStatus;
use App\Exceptions\Ai\CloudAiConsentRequiredException;
use App\Exceptions\IncompleteAnalysisException;
use App\Jobs\AnalyzeEconomicDocumentJob;
use App\Models\EconomicImport;
use App\Services\Economy\OfflineTicketAnalysis;
use App\Services\Economy\TicketAnalysisResult;
use App\Services\Economy\TicketAnalyzer;
use HomeSide\AiAgents\Exceptions\NoAiProviderException;
use HomeSide\AiAgents\Models\AiRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnalyzeEconomicDocumentJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify that a successful job stores extracted data and its recorded AI run.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_changes_status_to_processing_then_ready_for_review(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/ticket.jpg', 'fake-image');

        $import = EconomicImport::factory()->create();

        // The AI run must exist because the import stores its foreign identifier.
        $run = AiRun::create([
            'user_id' => $import->created_by,
            'household_id' => $import->household_id,
            'agent' => 'economy.ticket_analyzer',
            'agent_version' => 1,
            'status' => 'ok',
            'duration_ms' => 100,
        ]);

        $this->mock(TicketAnalyzer::class, function ($mock) use ($run) {
            $mock->shouldReceive('analyze')->once()->andReturn(
                new TicketAnalysisResult(
                    data: ReceiptAnalysisResultData::fromArray([
                        'title' => 'Mercadona',
                        'amount' => '42.73',
                        'currency' => 'EUR',
                    ]),
                    runId: $run->id,
                )
            );
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::ReadyForReview, $import->status);
        $this->assertSame('42.73', $import->extracted_payload['amount']);
        $this->assertSame($run->id, $import->ai_run_id);
    }

    /**
     * Verify that incomplete structured output fails an import without scheduling a retry.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_marks_incomplete_response_without_retry(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/ticket.jpg', 'fake-image');

        $import = EconomicImport::factory()->create();

        $this->mock(TicketAnalyzer::class, function ($mock) {
            $mock->shouldReceive('analyze')->once()->andThrow(
                new IncompleteAnalysisException(__('app.economy.analysis.incomplete_response'))
            );
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::Failed, $import->status);
        $this->assertSame('incomplete_response', $import->error_code);
    }

    /**
     * Verify that a missing provider on an unreadable document is reported as an empty read.
     *
     * El ticket no dio texto y la IA no estaba disponible: se dicen las dos cosas en vez
     * de esconder la causa detrás de un `failed` genérico.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_marks_an_empty_read_when_provider_resolver_returns_none(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/ticket.jpg', 'fake-image');

        $import = EconomicImport::factory()->private()->create();

        $this->mock(TicketAnalyzer::class, function ($mock) {
            $mock->shouldReceive('analyze')->once()->andThrow(
                new NoAiProviderException(__('app.errors.no_provider_for_module', ['module' => 'economy']))
            );
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::OcrEmpty, $import->status);
        $this->assertSame('ocr_empty', $import->error_code);
        $this->assertStringContainsString('No text could be read from the receipt', (string) $import->error_message);
        $this->assertStringContainsString(__('app.economy.analysis.no_provider'), (string) $import->error_message);
    }

    /**
     * Verify that a missing provider on a legible document blames the AI, not the photo.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_marks_the_ai_as_unavailable_when_the_offline_pass_read_text(): void
    {
        Storage::fake('local');

        $import = EconomicImport::factory()->private()->create();
        Storage::disk('local')->put($import->document->path, 'fake-image');

        $this->mock(TicketAnalyzer::class, function ($mock) {
            $mock->shouldReceive('readOffline')->once()->andReturn(
                new OfflineTicketAnalysis(data: null, readText: true)
            );
            $mock->shouldReceive('analyze')->once()->andThrow(
                new NoAiProviderException(__('app.errors.no_provider_for_module', ['module' => 'economy']))
            );
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::AiUnavailable, $import->status);
        $this->assertSame('no_provider', $import->error_code);
        $this->assertSame(__('app.economy.analysis.no_provider'), $import->error_message);
    }

    /**
     * Verify that a missing cloud permission is a pending question, not a failure.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_marks_cloud_consent_as_required(): void
    {
        Storage::fake('local');

        $import = EconomicImport::factory()->private()->create();
        Storage::disk('local')->put($import->document->path, 'fake-image');

        $exception = new CloudAiConsentRequiredException(providerName: 'Proveedor cloud', privacyLevel: 'cloud');

        $this->mock(TicketAnalyzer::class, function ($mock) use ($exception) {
            $mock->shouldReceive('readOffline')->once()->andReturn(
                new OfflineTicketAnalysis(data: null, readText: true)
            );
            $mock->shouldReceive('analyze')->once()->andThrow($exception);
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::ConsentRequired, $import->status);
        $this->assertSame('ai_consent_required', $import->error_code);
        $this->assertSame($exception->getMessage(), $import->error_message);
    }

    /**
     * Verify that jobs skip imports which are no longer pending.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_is_idempotent_when_not_pending(): void
    {
        $import = EconomicImport::factory()->status(EconomicImportStatus::Confirmed)->create();

        // A completed import must not invoke the analyzer or change state.
        $this->mock(TicketAnalyzer::class, function ($mock) {
            $mock->shouldNotReceive('analyze');
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $this->assertSame(EconomicImportStatus::Confirmed, $import->fresh()->status);
    }

    /**
     * Verify that retrying an import dispatches another document analysis job.
     *
     * @return void This test method does not return a value.
     */
    public function test_job_dispatches_via_action(): void
    {
        Queue::fake();

        $import = EconomicImport::factory()->status(EconomicImportStatus::Failed)->create();

        app(RetryEconomicImport::class)->execute($import->fresh());

        Queue::assertPushed(AnalyzeEconomicDocumentJob::class);
    }
}
