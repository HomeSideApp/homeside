<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\Ai\CloudAiConsentRequiredException;
use App\Models\User;
use HomeSide\AiAgents\Enums\PrivacyLevel;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Support\Facades\Auth;

/**
 * The single "may this user's data leave this server?" gate for AI a user did
 * not explicitly ask for.
 *
 * `users.ai_receipt_consent_at` (exposed to clients as `allow_cloud_ai`) is the
 * one global permission, so a module that sends data on the user's behalf
 * without them pressing an AI button reuses this guard instead of keeping its
 * own copy of the rule. A self-hosted or local provider needs no permission
 * because nothing leaves the installation; cloud and unknown do, because an
 * unclassified provider may be hosted anywhere.
 *
 * Explicit AI actions are out of scope on purpose: generating a recipe starts
 * from a button that says so, and asking again spends a decision the user has
 * already made.
 */
final class CloudAiConsent
{
    public function __construct(private readonly ProviderResolver $providers) {}

    /**
     * Refuse the AI call unless the resolved provider keeps the data in-house
     * or the user has already allowed cloud AI.
     *
     * @param  string  $module  The AI module about to call a provider.
     * @param  AiExecutionContextData  $context  The user and tenant whose data would be sent.
     * @return void This method does not return a value.
     *
     * @throws CloudAiConsentRequiredException When the provider is not local and consent is missing.
     */
    public function assertGranted(string $module, AiExecutionContextData $context): void
    {
        $provider = $this->providers->resolve($module, $context->userId, $context->tenantId);

        // No provider means nothing will be sent anywhere: the caller's own
        // "no provider configured" failure already owns that case.
        if ($provider === null) {
            return;
        }

        $level = PrivacyLevel::fromColumn($provider->privacy_level);

        if ($level->isAtLeast(PrivacyLevel::SelfHosted)) {
            return;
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
