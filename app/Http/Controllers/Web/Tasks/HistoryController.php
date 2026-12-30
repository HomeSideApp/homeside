<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Models\Household;
use App\Models\TaskOccurrence;
use App\Services\Tasks\TaskHistoryQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the completed execution history list and detail pages.
 */
final class HistoryController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household, TaskHistoryQuery $query): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'series' => $props->stringOrNull($request->query('series')),
            'result' => $props->stringOrNull($request->query('result')),
            'from' => $props->stringOrNull($request->query('from')),
            'to' => $props->stringOrNull($request->query('to')),
            'kind' => $props->stringOrNull($request->query('kind')),
            'per_page' => max(1, min(100, (int) $request->query('per_page', 20))),
        ];
        $paginator = $query->execute($household, $filters, $user, $filters['per_page']);
        foreach ($paginator->items() as $occurrence) {
            $occurrence->loadMissing(['task', 'assignedMember.user', 'completedByMember.user', 'paidByMember.user', 'economicTransaction']);
        }

        return Inertia::render('tasks/History/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Historial']])),
            'executions' => [
                'data' => TaskOccurrenceResource::collection($paginator->items())->resolve($request),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url(max(1, $paginator->lastPage())),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Household $household, TaskOccurrence $occurrence, TaskHistoryQuery $query): Response
    {
        $this->assertOccurrenceBelongsToHousehold($household, $occurrence);
        $user = $this->user($request);
        $props = $this->props();
        $detail = $query->detail($occurrence);

        return Inertia::render('tasks/History/Show', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Historial', 'href' => route('households.tasks.history.index', $household)],
                ['title' => (string) $detail['title']],
            ])),
            'execution' => $detail,
        ]);
    }
}
