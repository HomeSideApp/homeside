<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskResult;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Models\Household;
use App\Models\TaskOccurrence;
use App\Services\Tasks\TaskHistoryQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * API v1 parity for completed execution history list and detail.
 */
final class HistoryController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household, TaskHistoryQuery $query): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'series' => ['nullable', 'string', 'max:255'],
            'result' => ['nullable', Rule::enum(TaskResult::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'kind' => ['nullable', Rule::enum(TaskKind::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 20);
        unset($filters['per_page'], $filters['page']);
        $paginator = $query->execute($household, $filters, $this->user($request), $perPage);
        foreach ($paginator->items() as $occurrence) {
            $occurrence->loadMissing(['task', 'assignedMember.user', 'completedByMember.user', 'paidByMember.user', 'economicTransaction']);
        }

        return TaskOccurrenceResource::collection($paginator);
    }

    public function show(Request $request, Household $household, TaskOccurrence $occurrence, TaskHistoryQuery $query): JsonResponse
    {
        $this->assertHouseholdMatches($household, $occurrence->household_id);

        return response()->json(['data' => $query->detail($occurrence)]);
    }
}
