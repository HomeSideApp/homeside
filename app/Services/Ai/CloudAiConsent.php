<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\Ai\CloudAiConsentRequiredException;
use App\Exceptions\Ai\CloudAiDisabledException;
use App\Models\User;
use HomeSide\AiAgents\Enums\PrivacyLevel;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Support\Facades\Auth;

/**
 * The single gate for "may this receipt's data leave this server?".
 *
 * Effective permission is layered:
 *   1. a local/self-hosted provider is always allowed (nothing leaves);
 *   2. installation allow_cloud_tickets (default true);
 *   3. household allow_cloud_tickets (default true);
 *   4. the user's own ai_receipt_consent_at consent.
 *
 * Installation and household blocks surface a dedicated policy exception so
 * the user sees that the limit is a policy decision, not a missing profile
 * permission; only the last layer raises the profile consent question.
 */
final class CloudAiConsent
{
    public function __construct(
        private readonly ProviderResolver $providers,
        private readonly ?InstallationAiSettings $installation = null,
        private readonly ?HouseholdAiSettings $households = null,
    ) {}

    /**
     * Refuse the AI call unless every applicable policy layer allows it.
     *
     * @param  string  $module  The AI module about to call a provider.
     * @param  AiExecutionContextData  $context  The user and tenant whose data would be sent.
     * @return void This method does not return a value.
     *
     * @throws CloudAiDisabledException When installation or household policy forbids cloud tickets.
     * @throws CloudAiConsentRequiredException When the provider is not local and user consent is missing.
     */
    public function assertGranted(string $module, AiExecutionContextData $context): void
    {
        $provider = $this->providers->resolve(
            $module,
            $context->userId,
            $context->tenantId,
            $context->useTenantConfiguration,
        );

        // No provider means nothing will be sent anywhere: the caller's own
        // "no provider configured" failure already owns that case.
        if ($provider === null) {
            return;
        }

        $level = PrivacyLevel::fromColumn($provider->privacy_level);

        if ($level->isAtLeast(PrivacyLevel::SelfHosted)) {
            return;
        }

        if (! ($this->installation ?? app(InstallationAiSettings::class))->allowCloudTickets()) {
            throw CloudAiDisabledException::installation();
        }

        if ($context->tenantId !== null && ! ($this->households ?? app(HouseholdAiSettings::class))->allowCloudTickets($context->tenantId)) {
            throw CloudAiDisabledException::household();
        }

        if ($this->hasConsent($context->userId)) {
            return;
        }

        throw CloudAiConsentRequiredException::forProvider($provider->name, $level->value);
    }

    /**
     * Whether the user behind the execution context has allowed cloud AI.
     *
     * The session user answers the interactive flows; the database answers the
     * queued ones, which run without a session.
     *
     * @param  int|string  $userId  The user the execution context belongs to.
     */
    private function hasConsent(int|string $userId): bool
    {
        return Auth::user()?->ai_receipt_consent_at !== null
            || User::query()
                ->whereKey($userId)
                ->whereNotNull('ai_receipt_consent_at')
                ->exists();
    }
}
