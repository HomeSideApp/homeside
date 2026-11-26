<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Recipes\GenerateRecipeWithAi;
use App\Contracts\EntitlementGate;
use App\Exceptions\Ai\CloudAiConsentRequiredException;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateRecipeRequest;
use App\Services\Ai\CloudAiConsent;
use App\Support\CapabilityRegistry;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Handles AI-powered recipe generation through the API.
 */
final class RecipeAiController extends Controller
{
    public function __construct(
        private readonly EntitlementGate $entitlements,
        private readonly CapabilityRegistry $capabilities,
    ) {}

    /**
     * Metering: one ai_assistant credit is reserved per accepted request and
     * committed on success / released on failure. v0.1 has no stable business
     * id for a generation attempt, so the caller id is a fresh uuid used only
     * as an idempotency hint; HTTP replays are protected by this route's
     * idempotency middleware. The reservation's canonical id is returned by the
     * port and is the only value handed to commit/release. All checks are inert
     * while SaaS is disabled.
     */
    public function generate(GenerateRecipeRequest $request, GenerateRecipeWithAi $action): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        $this->entitlements->assertFeature($user, 'ai_assistant');

        // Refuse before reserving: a request the user has not allowed yet must
        // not spend a credit, and the refusal is a decision, not a failure.
        $context = AiExecutionContextData::fromRequest(
            userId: (string) $user->id,
            tenantId: $user->active_household_id,
        );

        try {
            app(CloudAiConsent::class)->assertGranted('recipes', $context);
        } catch (CloudAiConsentRequiredException $exception) {
            return response()->json([
                'message' => 'Cloud AI needs this user\'s permission before any prompt leaves the server.',
                'code' => 'ai_consent_required',
                'provider' => $exception->providerName,
                'errors' => (object) [],
            ], 403);
        }

        $callerOperationId = 'recipeai:'.(string) Str::uuid();
        $canonicalOperationId = $this->entitlements->reserveUsage($user, (string) ($this->capabilities->metric('ai_assistant') ?? 'ai_assistant_monthly'), 1, $callerOperationId);

        try {
            $payload = $action->execute($user, $request->validated('prompt'));
        } catch (RuntimeException $exception) {
            $this->entitlements->releaseUsage($canonicalOperationId);

            // Sin esto el fallo es indistinguible de un proveedor caído.
            report($exception);

            return response()->json([
                'message' => 'The AI provider could not produce a valid recipe draft.',
                'code' => 'recipe_generation_failed',
                // El motivo concreto: sin esto, "no pudo" es indistinguible de
                // un proveedor caído y no hay forma de arreglarlo.
                'detail' => $exception->getMessage(),
                'errors' => (object) [],
            ], 422);
        } catch (Throwable $exception) {
            $this->entitlements->releaseUsage($canonicalOperationId);

            throw $exception;
        }

        $this->entitlements->commitUsage($canonicalOperationId);

        return response()->json([
            'data' => $payload,
            'warnings' => [],
        ]);
    }
}
