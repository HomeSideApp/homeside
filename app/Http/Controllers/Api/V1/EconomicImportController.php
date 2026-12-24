<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Economy\ConfirmEconomicImport;
use App\Actions\Economy\CreateEconomicImport;
use App\Actions\Economy\DiscardEconomicImport;
use App\Actions\Economy\ListAvailableAccounts;
use App\Actions\Economy\ListCategoryOptions;
use App\Actions\Economy\ListDestinationOptions;
use App\Actions\Economy\ReprocessEconomicImport;
use App\Actions\Economy\RetryEconomicImport;
use App\Actions\Economy\SuggestCategoryForImport;
use App\Data\Economy\ConfirmEconomicImportData;
use App\Data\Economy\CreateEconomicImportData;
use App\Data\Economy\ImageProcessingData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmEconomicImportApiRequest;
use App\Http\Requests\DiscardEconomicImportRequest;
use App\Http\Requests\ReprocessEconomicImportRequest;
use App\Http\Requests\RetryEconomicImportRequest;
use App\Http\Requests\StoreEconomicImportRequest;
use App\Http\Requests\ViewEconomicImportRequest;
use App\Http\Resources\Economy\EconomicImportResource;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Models\EconomicImport;
use App\Models\Household;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Handles the API economic import lifecycle.
 */
final class EconomicImportController extends Controller
{
    /**
     * Create an economic import.
     *
     * @param  StoreEconomicImportRequest  $request  The incoming HTTP request.
     * @param  CreateEconomicImport  $action  The action responsible for the operation.
     * @return JsonResponse The JSON response.
     */
    public function store(StoreEconomicImportRequest $request, CreateEconomicImport $action): JsonResponse
    {
        $household = $this->resolveHousehold($request);
        $data = CreateEconomicImportData::fromArray($request->validated());
        $import = $action->execute($data, $household, $this->authenticatedUser($request));

        return EconomicImportResource::make($import)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show an economic import together with the review options used by the web screen.
     */
    public function show(ViewEconomicImportRequest $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $household = $this->resolveHousehold($request);
        $import = $this->resolveImport($request);
        $import->load(['document', 'aiRun']);

        return response()->json([
            'data' => (new EconomicImportResource($import))->resolve($request),
            'categories' => (new ListCategoryOptions)->execute(),
            'suggested_category_id' => (new SuggestCategoryForImport)->execute($import),
            'accounts' => (new ListAvailableAccounts)->execute($user, $request, $household),
            'destinations' => (new ListDestinationOptions)->execute($user, $household),
            'default_destination_id' => $household !== null ? $household->id : 'personal',
        ]);
    }

    /**
     * Confirm an import and create the transaction.
     *
     * @param  ConfirmEconomicImportApiRequest  $request  The incoming HTTP request.
     * @param  ConfirmEconomicImport  $action  The action responsible for the operation.
     * @return EconomicTransactionResource The EconomicTransaction resource.
     */
    public function confirm(ConfirmEconomicImportApiRequest $request, ConfirmEconomicImport $action): EconomicTransactionResource
    {
        $import = $request->route('import') instanceof EconomicImport ? $request->route('import') : EconomicImport::query()->whereKey($request->route('import'))->firstOrFail();
        $data = ConfirmEconomicImportData::fromArray($request->validated());
        $transaction = $action->execute($import, $data, $this->authenticatedUser($request));

        return new EconomicTransactionResource($transaction);
    }

    /**
     * Retry a failed import analysis.
     *
     * @param  RetryEconomicImport  $action  The action responsible for the operation.
     * @return JsonResponse The JSON response.
     */
    public function retry(RetryEconomicImportRequest $request, RetryEconomicImport $action): JsonResponse
    {
        $import = $request->route('import') instanceof EconomicImport ? $request->route('import') : EconomicImport::query()->whereKey($request->route('import'))->firstOrFail();
        $import = $action->execute($import);

        return EconomicImportResource::make($import)->response();
    }

    /**
     * Regenerate the analysed image with new adjustments and restart the analysis.
     */
    public function reprocess(
        ReprocessEconomicImportRequest $request,
        ReprocessEconomicImport $action,
    ): JsonResponse {
        $import = $action->execute(
            $this->resolveImport($request),
            ImageProcessingData::fromArray($request->validated('image_processing')),
        );

        return EconomicImportResource::make($import)->response();
    }

    /**
     * Record the AI receipt consent and retry the import analysis.
     */
    public function allowAi(
        RetryEconomicImportRequest $request,
        RetryEconomicImport $action,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);
        $user->forceFill(['ai_receipt_consent_at' => $user->ai_receipt_consent_at ?? now()])->save();

        $import = $action->execute($this->resolveImport($request));

        return EconomicImportResource::make($import)->response();
    }

    /**
     * Discard an economic import.
     *
     * @param  DiscardEconomicImport  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function discard(DiscardEconomicImportRequest $request, DiscardEconomicImport $action): Response
    {
        $import = $request->route('import') instanceof EconomicImport ? $request->route('import') : EconomicImport::query()->whereKey($request->route('import'))->firstOrFail();
        $action->execute($import);

        return response()->noContent();
    }

    /**
     * Resolve the routed import whether or not the binding replaced the parameter.
     */
    private function resolveImport(Request $request): EconomicImport
    {
        $param = $request->route('import');

        return $param instanceof EconomicImport
            ? $param
            : EconomicImport::query()->whereKey($param)->firstOrFail();
    }

    /**
     * Resolve the household from the route if present (null in economy/me/* routes).
     *
     * @return Household|null The routed household, or null for a private economy route.
     */
    private function resolveHousehold(Request $request): ?Household
    {
        $param = $request->route('household');

        if ($param instanceof Household) {
            return $param;
        }

        return is_string($param) ? Household::query()->whereKey($param)->firstOrFail() : null;
    }

    /**
     * Ensure that an import belongs to the household represented by the current route.
     *
     * @param  string|null  $resourceHouseholdId  The household identifier stored on the import.
     * @return void This guard does not return a value.
     */
}
