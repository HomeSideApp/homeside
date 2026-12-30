<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Models\Household;
use App\Services\Tasks\FamilyResponsibilityQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the family responsibilities and active rotations tab.
 */
final class FamilyController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household, FamilyResponsibilityQuery $query): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $period = $request->query('period') === 'month' ? 'month' : 'week';
        $dashboard = $query->dashboard($household, $period, $user, Carbon::today());

        return Inertia::render('tasks/Family/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Familia']])),
            ...$dashboard,
            'member_options' => $props->members($household, $request),
        ]);
    }
}
