<?php

namespace Tests\Feature\Economy;

use App\Enums\EconomicImportStatus;
use App\Jobs\AnalyzeEconomicDocumentJob;
use App\Models\EconomicImport;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Los estados terminales nuevos se reintentan y se cuentan igual que un fallo.
 *
 * `OcrEmpty`, `AiUnavailable` y `ConsentRequired` no son `Failed`, pero dejan la
 * importación igual de trabada: si el reintento manual y el contador del panel
 * sólo miran `Failed`, la pantalla las muestra y no deja hacer nada con ellas.
 */
class EconomicImportFailureStatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(): User
    {
        $user = User::factory()->create(['ai_receipt_consent_at' => null]);
        $user->assignRole('user');

        return $user;
    }

    /**
     * Estados terminales desde los que la persona puede pedir otro intento.
     *
     * @return array<string, array{EconomicImportStatus, string}> El estado y el código de error que lo acompaña.
     */
    public static function retryableStates(): array
    {
        return [
            'ocr vacío' => [EconomicImportStatus::OcrEmpty, 'ocr_empty'],
            'ia no disponible' => [EconomicImportStatus::AiUnavailable, 'no_provider'],
            'consentimiento pendiente' => [EconomicImportStatus::ConsentRequired, 'ai_consent_required'],
            'fallo genérico' => [EconomicImportStatus::Failed, 'provider_error'],
            'consentimiento legado' => [EconomicImportStatus::Failed, 'ai_consent_required'],
        ];
    }

    #[DataProvider('retryableStates')]
    public function test_every_terminal_failure_can_be_retried(EconomicImportStatus $status, string $errorCode): void
    {
        $user = $this->user();
        $import = EconomicImport::factory()->private()->createdBy($user)->create([
            'status' => $status,
            'error_code' => $errorCode,
            'error_message' => 'motivo visible',
        ]);

        $this->actingAs($user)
            ->post(route('economy.me.imports.retry', $import))
            ->assertRedirect();

        $import->refresh();

        $this->assertSame(EconomicImportStatus::Pending, $import->status);
        $this->assertNull($import->error_code);
        $this->assertNull($import->error_message);

        Queue::assertPushed(AnalyzeEconomicDocumentJob::class);
    }

    /**
     * Estados que ya no esperan otra pasada del análisis.
     *
     * @return array<string, array{EconomicImportStatus}> El estado que no se reintenta.
     */
    public static function settledStates(): array
    {
        return [
            'en curso' => [EconomicImportStatus::Pending],
            'esperando revisión' => [EconomicImportStatus::ReadyForReview],
            'confirmada' => [EconomicImportStatus::Confirmed],
            'descartada' => [EconomicImportStatus::Discarded],
        ];
    }

    #[DataProvider('settledStates')]
    public function test_a_settled_import_still_refuses_a_manual_retry(EconomicImportStatus $status): void
    {
        $user = $this->user();
        $import = EconomicImport::factory()->private()->createdBy($user)->create([
            'status' => $status,
            'error_code' => null,
        ]);

        $this->actingAs($user)
            ->post(route('economy.me.imports.retry', $import))
            ->assertStatus(409);

        $this->assertSame($status, $import->refresh()->status);

        Queue::assertNothingPushed();
    }

    public function test_the_dashboard_counts_the_new_terminal_states_as_unresolved(): void
    {
        $user = $this->user();

        foreach ([
            EconomicImportStatus::Failed,
            EconomicImportStatus::OcrEmpty,
            EconomicImportStatus::AiUnavailable,
            EconomicImportStatus::ConsentRequired,
        ] as $status) {
            EconomicImport::factory()->private()->createdBy($user)->create([
                'status' => $status,
                'error_code' => 'motivo',
            ]);
        }

        // Una importación que sigue su curso no es una importación sin resolver.
        EconomicImport::factory()->private()->createdBy($user)->create([
            'status' => EconomicImportStatus::ReadyForReview,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/Dashboard')
                ->loadDeferredProps(fn (Assert $deferred): Assert => $deferred
                    ->where('pendingImports.failed_personal', 4)
                )
            );
    }
}
