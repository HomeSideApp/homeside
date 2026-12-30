<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Services\Tasks\MaintenanceQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * API v1 parity for the maintenance dashboard aggregate.
 */
final class MaintenanceController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household, MaintenanceQuery $query): JsonResponse
    {
        $dashboard = $query->dashboard($household, $this->user($request), Carbon::today());

        return response()->json(['data' => $dashboard]);
    }
}
