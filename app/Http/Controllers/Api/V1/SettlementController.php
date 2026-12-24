<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Economy\CloseSettlementCycle;
use App\Actions\Economy\GetEconomicTransaction;
use App\Actions\Economy\GetSettlementOverview;
use App\Actions\Economy\MarkExternalReimbursementPaid;
use App\Actions\Economy\MarkSettlementPaymentPaid;
use App\Http\Controllers\Controller;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\SettlementPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Household settlement cycle and reimbursement API.
 */
final class SettlementController extends Controller
{
    public function index(
        Request $request,
        Household $household,
        GetSettlementOverview $overview,
    ): JsonResponse {
        return response()->json([
            'data' => $overview->execute($household, $this->authenticatedUser($request)),
        ]);
    }

    public function close(
        Request $request,
        Household $household,
        CloseSettlementCycle $action,
        GetSettlementOverview $overview,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);
        $cycle = $action->execute($household, $user);

        return response()->json([
            'data' => $overview->execute($household, $user),
            'message' => $cycle === null
                ? __('app.toast.settlement_nothing_to_close')
                : __('app.toast.settlement_closed'),
        ]);
    }

    public function markPaymentPaid(
        Request $request,
        Household $household,
        SettlementPayment $payment,
        MarkSettlementPaymentPaid $action,
        GetSettlementOverview $overview,
    ): JsonResponse {
        abort_unless($payment->household_id === $household->id, 404);

        $payment = $action->execute($payment, $this->authenticatedUser($request));

        return response()->json([
            'data' => $overview->formatPayment($payment),
            'message' => __('app.toast.settlement_payment_marked_paid'),
        ]);
    }

    public function markReimbursementPaid(
        Request $request,
        Household $household,
        EconomicTransaction $transaction,
        MarkExternalReimbursementPaid $action,
        GetEconomicTransaction $loader,
    ): JsonResponse {
        abort_unless($transaction->household_id === $household->id, 404);

        $transaction = $action->execute($transaction, $this->authenticatedUser($request));

        return response()->json([
            'data' => (new EconomicTransactionResource($loader->execute($transaction)))->resolve($request),
            'message' => __('app.toast.reimbursement_marked_paid'),
        ]);
    }

    public function markPersonalReimbursementPaid(
        Request $request,
        EconomicTransaction $transaction,
        MarkExternalReimbursementPaid $action,
        GetEconomicTransaction $loader,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);
        abort_unless($transaction->created_by === $user->id, 403);

        $transaction = $action->execute($transaction, $user);

        return response()->json([
            'data' => (new EconomicTransactionResource($loader->execute($transaction)))->resolve($request),
            'message' => __('app.toast.reimbursement_marked_paid'),
        ]);
    }
}
