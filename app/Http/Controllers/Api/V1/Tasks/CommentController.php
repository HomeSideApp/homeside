<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Actions\Tasks\CreateTaskComment;
use App\Data\Tasks\TaskCommentData;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTaskCommentRequest;
use App\Http\Resources\Tasks\TaskCommentResource;
use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use Illuminate\Http\JsonResponse;

/**
 * API v1 parity for task and incident comment creation.
 */
final class CommentController extends Controller
{
    use InteractsWithTasksApi;

    public function storeForTask(StoreTaskCommentRequest $request, Household $household, Task $task, CreateTaskComment $action): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $comment = $action->execute($household, $task, TaskCommentData::fromArray($request->validated()), $this->user($request));

        return (new TaskCommentResource($comment->load(['authorMember.user', 'replies.authorMember.user'])))
            ->response()
            ->setStatusCode(201);
    }

    public function storeForIncident(StoreTaskCommentRequest $request, Household $household, Incident $incident, CreateTaskComment $action): JsonResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $comment = $action->execute($household, $incident, TaskCommentData::fromArray($request->validated()), $this->user($request));

        return (new TaskCommentResource($comment->load(['authorMember.user', 'replies.authorMember.user'])))
            ->response()
            ->setStatusCode(201);
    }
}
