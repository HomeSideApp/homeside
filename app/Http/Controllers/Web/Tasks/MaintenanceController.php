<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Models\Household;
use App\Services\Tasks\MaintenanceQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the maintenance dashboard tab.
 */
final class MaintenanceController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household, MaintenanceQuery $query): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $dashboard = $query->dashboard($household, $user, Carbon::today());

        return Inertia::render('tasks/Maintenance/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Mantenimiento']])),
            ...$dashboard,
            'prefill' => $props->prefill($request),
        ]);
    }
}
