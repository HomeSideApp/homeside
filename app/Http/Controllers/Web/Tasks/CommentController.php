<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Actions\Tasks\CreateTaskComment;
use App\Data\Tasks\TaskCommentData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\StoreTaskCommentRequest;
use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

/**
 * Handles threaded comments on tasks and incidents.
 */
final class CommentController extends Controller
{
    use InteractsWithTasksWeb;

    public function storeForTask(StoreTaskCommentRequest $request, Household $household, Task $task, CreateTaskComment $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($household, $task, TaskCommentData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.comment_created'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function storeForIncident(StoreTaskCommentRequest $request, Household $household, Incident $incident, CreateTaskComment $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $action->execute($household, $incident, TaskCommentData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.comment_created'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }
}
