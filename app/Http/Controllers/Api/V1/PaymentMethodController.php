<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Economy\CreatePaymentMethod;
use App\Actions\Economy\DeletePaymentMethod;
use App\Actions\Economy\UpdatePaymentMethod;
use App\Data\Economy\PaymentMethodData;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeletePaymentMethodRequest;
use App\Http\Requests\IndexPaymentMethodsRequest;
use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Http\Resources\Economy\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Personal payment method catalogue API.
 */
final class PaymentMethodController extends Controller
{
    public function index(IndexPaymentMethodsRequest $request): AnonymousResourceCollection
    {
        $user = $this->authenticatedUser($request);

        return PaymentMethodResource::collection(
            PaymentMethod::query()
                ->visibleTo($user->id)
                ->withCount('accounts')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
        );
    }

    public function store(StorePaymentMethodRequest $request, CreatePaymentMethod $action): JsonResponse
    {
        /** @var array{name: string, kind: string, icon?: string|null, color?: string|null, is_active?: bool|int|string, sort_order?: int|string|null} $validated */
        $validated = $request->validated();
        $method = $action->execute(
            PaymentMethodData::fromArray($validated),
            $this->authenticatedUser($request),
        );
        $method->loadCount('accounts');

        return PaymentMethodResource::make($method)
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdatePaymentMethodRequest $request,
        PaymentMethod $paymentMethod,
        UpdatePaymentMethod $action,
    ): PaymentMethodResource {
        $allowGlobal = $this->authenticatedUser($request)
            ->getPermissionRouteNames()
            ->contains('admin.payment-methods.update');

        /** @var array{name: string, kind: string, icon?: string|null, color?: string|null, is_active?: bool|int|string, sort_order?: int|string|null} $validated */
        $validated = $request->validated();
        $paymentMethod = $action->execute(
            $paymentMethod,
            PaymentMethodData::fromArray($validated),
            $allowGlobal,
        );
        $paymentMethod->loadCount('accounts');

        return new PaymentMethodResource($paymentMethod);
    }

    public function destroy(
        DeletePaymentMethodRequest $request,
        PaymentMethod $paymentMethod,
        DeletePaymentMethod $action,
    ): Response {
        $allowGlobal = $this->authenticatedUser($request)
            ->getPermissionRouteNames()
            ->contains('admin.payment-methods.destroy');

        $action->execute($paymentMethod, $allowGlobal);

        return response()->noContent();
    }
}
