<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Services\Tasks\FamilyResponsibilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * API v1 parity for household family responsibilities and rotations.
 */
final class FamilyController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household, FamilyResponsibilityQuery $query): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['week', 'month'])],
        ]);
        $dashboard = $query->dashboard(
            $household,
            (string) ($validated['period'] ?? 'week'),
            $this->user($request),
            Carbon::today(),
        );

        return response()->json(['data' => $dashboard]);
    }
}
