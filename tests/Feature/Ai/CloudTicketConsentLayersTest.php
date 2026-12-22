<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Contracts\ReceiptTextExtractor;
use App\Enums\EconomicImportStatus;
use App\Exceptions\Ai\CloudAiConsentRequiredException;
use App\Exceptions\Ai\CloudAiDisabledException;
use App\Jobs\AnalyzeEconomicDocumentJob;
use App\Models\EconomicImport;
use App\Models\Household;
use App\Models\HouseholdAiSetting;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Services\Ai\CloudAiConsent;
use App\Services\Ai\InstallationAiSettings;
use App\Services\Economy\OfflineTicketAnalysis;
use App\Services\Economy\ReceiptTextParser;
use App\Services\Economy\TicketAnalyzer;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\AiAgents\AiAgentManager;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Models\AiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CloudTicketConsentLayersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
        Storage::disk('local')->put('ticket.png', 'fake-bytes');
    }

    private function provider(string $privacy, ?string $householdId = null): AiProvider
    {
        return AiProvider::factory()->create([
            'household_id' => $householdId,
            'name' => 'Proveedor '.$privacy,
            'module' => 'economy',
            'enabled' => true,
            'privacy_level' => $privacy,
            'fallback_policy' => 'allow_cloud',
        ]);
    }

    /**
     * @return array{0: User, 1: Household}
     */
    private function householdUser(): array
    {
        $user = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $user->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $user->update(['active_household_id' => $household->id]);

        return [$user, $household];
    }

    public function test_installation_policy_blocks_cloud_tickets_even_with_user_consent(): void
    {
        [$user] = $this->householdUser();
        $user->forceFill(['ai_receipt_consent_at' => now()])->save();
        $this->provider('cloud');
        app(InstallationAiSettings::class)->setAllowCloudTickets(false);

        try {
            app(CloudAiConsent::class)->assertGranted(
                'economy',
                new AiExecutionContextData(userId: $user->id, tenantId: null),
            );
            $this->fail('Expected CloudAiDisabledException');
        } catch (CloudAiDisabledException $exception) {
            $this->assertSame(CloudAiDisabledException::INSTALLATION, $exception->reason);
            $this->assertSame('ai_disabled_by_installation', $exception->errorCode);
        }
    }

    public function test_household_policy_blocks_cloud_tickets_even_with_user_consent(): void
    {
        [$user, $household] = $this->householdUser();
        $user->forceFill(['ai_receipt_consent_at' => now()])->save();
        $this->provider('cloud');
        HouseholdAiSetting::create([
            'household_id' => $household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);

        try {
            app(CloudAiConsent::class)->assertGranted(
                'economy',
                new AiExecutionContextData(userId: $user->id, tenantId: $household->id),
            );
            $this->fail('Expected CloudAiDisabledException');
        } catch (CloudAiDisabledException $exception) {
            $this->assertSame(CloudAiDisabledException::HOUSEHOLD, $exception->reason);
            $this->assertSame('ai_disabled_by_household', $exception->errorCode);
        }
    }

    public function test_missing_user_consent_still_requires_profile_permission(): void
    {
        [$user, $household] = $this->householdUser();
        $user->forceFill(['ai_receipt_consent_at' => null])->save();
        $this->provider('cloud');

        $this->expectException(CloudAiConsentRequiredException::class);

        app(CloudAiConsent::class)->assertGranted(
            'economy',
            new AiExecutionContextData(userId: $user->id, tenantId: $household->id),
        );
    }

    public function test_local_and_self_hosted_providers_are_exempt_from_every_layer(): void
    {
        [$user, $household] = $this->householdUser();
        $user->forceFill(['ai_receipt_consent_at' => null])->save();
        app(InstallationAiSettings::class)->setAllowCloudTickets(false);
        HouseholdAiSetting::create([
            'household_id' => $household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);

        foreach (['local', 'self_hosted'] as $privacy) {
            AiProvider::query()->where('module', 'economy')->delete();
            $this->provider($privacy);

            app(CloudAiConsent::class)->assertGranted(
                'economy',
                new AiExecutionContextData(userId: $user->id, tenantId: $household->id),
            );
        }

        $this->assertTrue(true);
    }

    public function test_ticket_analyzer_applies_installation_policy_before_calling_the_agent(): void
    {
        $user = User::factory()->create(['ai_receipt_consent_at' => now()]);
        $this->provider('cloud');
        app(InstallationAiSettings::class)->setAllowCloudTickets(false);

        $this->mock(AiAgentManager::class, function ($mock): void {
            $mock->shouldNotReceive('run');
        });

        $this->expectException(CloudAiDisabledException::class);

        (new TicketAnalyzer(
            app(AiAgentManager::class),
            $this->mock(ReceiptTextExtractor::class),
            new ReceiptTextParser,
        ))->analyze(
            'local',
            'ticket.png',
            'image/png',
            ['place' => true],
            AiExecutionContextData::fromRequest(userId: (string) $user->id, tenantId: null),
        );
    }

    public function test_job_surfaces_a_distinct_code_when_household_policy_blocks_cloud_tickets(): void
    {
        $user = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $user->id]);
        HouseholdMember::create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        HouseholdAiSetting::create([
            'household_id' => $household->id,
            'use_own_ai' => true,
            'allow_cloud_tickets' => false,
        ]);
        $import = EconomicImport::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'status' => EconomicImportStatus::Pending,
        ]);
        Storage::disk('local')->put($import->document->path, 'fake-image');

        $this->mock(TicketAnalyzer::class, function ($mock): void {
            $mock->shouldReceive('readOffline')->once()->andReturn(new OfflineTicketAnalysis(null, true));
            $mock->shouldReceive('analyze')->once()->andThrow(CloudAiDisabledException::household());
        });

        (new AnalyzeEconomicDocumentJob($import->id))->handle(app(TicketAnalyzer::class));

        $import->refresh();

        $this->assertSame(EconomicImportStatus::AiUnavailable, $import->status);
        $this->assertSame('ai_disabled_by_household', $import->error_code);
    }

    public function test_cloud_consent_uses_context_tenant_configuration_flag(): void
    {
        [$user, $household] = $this->householdUser();
        $user->forceFill(['ai_receipt_consent_at' => null])->save();

        $this->provider('cloud', $household->id);
        $this->provider('self_hosted', null);

        // Ignoring household configuration resolves the installation self-hosted provider.
        app(CloudAiConsent::class)->assertGranted(
            'economy',
            new AiExecutionContextData(
                userId: $user->id,
                tenantId: $household->id,
                useTenantConfiguration: false,
            ),
        );

        $this->expectException(CloudAiConsentRequiredException::class);

        app(CloudAiConsent::class)->assertGranted(
            'economy',
            new AiExecutionContextData(
                userId: $user->id,
                tenantId: $household->id,
                useTenantConfiguration: true,
            ),
        );
    }
}
