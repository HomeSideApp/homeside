<?php

namespace Tests\Feature\Tasks;

use App\Models\Task;
use App\Models\TaskDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TaskDocumentPreservationTest extends TasksWebTestCase
{
    public function test_update_task_merges_new_documents_and_removes_only_explicit_ids(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminTasksHousehold();

        $this->actingAs($user)->post(route('households.tasks.store', $household), [
            'title' => 'Revisar caldera',
            'kind' => 'maintenance',
            'documents' => [UploadedFile::fake()->create('manual.pdf', 50, 'application/pdf')],
            'document_meta' => [['kind' => 'manual', 'title' => 'Manual original']],
        ])->assertRedirect();

        $task = Task::query()->where('household_id', $household->id)->firstOrFail();
        $original = TaskDocument::query()->where('task_id', $task->id)->firstOrFail();

        $this->actingAs($user)->post(route('households.tasks.update', [$household, $task]), [
            '_method' => 'PUT',
            'title' => 'Revisar caldera editada',
            'kind' => 'maintenance',
            'documents' => [UploadedFile::fake()->create('certificado.pdf', 50, 'application/pdf')],
            'document_meta' => [['kind' => 'certificate', 'title' => 'Certificado nuevo']],
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));

        $this->assertDatabaseHas('task_documents', ['id' => $original->id, 'title' => 'Manual original']);
        $this->assertSame(2, TaskDocument::query()->where('task_id', $task->id)->count());
        $new = TaskDocument::query()->where('task_id', $task->id)->where('id', '!=', $original->id)->firstOrFail();

        $this->actingAs($user)->put(route('households.tasks.update', [$household, $task]), [
            'title' => 'Revisar caldera editada',
            'kind' => 'maintenance',
            'remove_document_ids' => [$original->id],
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));

        $this->assertDatabaseMissing('task_documents', ['id' => $original->id]);
        $this->assertDatabaseHas('task_documents', ['id' => $new->id]);
    }
}
