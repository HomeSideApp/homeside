<?php

namespace Tests\Feature\Tasks;

use App\Data\Tasks\TaskReminderData;
use App\Notifications\TaskReminderNotification;

class TaskT5TranslationsTest extends TasksWebTestCase
{
    public function test_task_translation_files_cover_toasts_notifications_and_validation_keys(): void
    {
        $keys = [
            'tasks.toasts.comment_created',
            'tasks.toasts.execution_completed',
            'tasks.toasts.execution_paused',
            'tasks.toasts.execution_photo_deleted',
            'tasks.toasts.execution_photo_uploaded',
            'tasks.toasts.execution_progress_saved',
            'tasks.toasts.execution_resumed',
            'tasks.toasts.execution_started',
            'tasks.toasts.incident_created',
            'tasks.toasts.incident_deleted',
            'tasks.toasts.incident_photo_deleted',
            'tasks.toasts.incident_photo_uploaded',
            'tasks.toasts.incident_resolved',
            'tasks.toasts.incident_updated',
            'tasks.toasts.corrective_task_linked',
            'tasks.toasts.corrective_task_unlinked',
            'tasks.toasts.maintenance_finalized',
            'tasks.toasts.rotation_updated',
            'tasks.toasts.routine_archived',
            'tasks.toasts.routine_duplicated',
            'tasks.toasts.routine_finished',
            'tasks.toasts.routine_paused',
            'tasks.toasts.routine_resumed',
            'tasks.toasts.routine_started',
            'tasks.toasts.step_completed',
            'tasks.toasts.step_reopened',
            'tasks.toasts.task_archived',
            'tasks.toasts.task_cancelled',
            'tasks.toasts.task_completed',
            'tasks.toasts.task_created',
            'tasks.toasts.task_duplicated',
            'tasks.toasts.task_paused',
            'tasks.toasts.task_reassigned',
            'tasks.toasts.task_rescheduled',
            'tasks.toasts.task_resumed',
            'tasks.toasts.task_started',
            'tasks.toasts.task_updated',
            'tasks.toasts.template_created',
            'tasks.toasts.template_deleted',
            'tasks.toasts.template_updated',
            'tasks.toasts.template_used',
            'tasks.notifications.reminder.message',
            'tasks.notifications.reminder.greeting',
            'tasks.notifications.reminder.greeting_generic',
            'tasks.notifications.reminder.household',
            'tasks.notifications.reminder.action',
            'tasks.notifications.reminder.footer',
            'tasks.validation.occurrence_not_in_task',
            'tasks.validation.execution_completed',
            'tasks.validation.step_not_in_task',
            'tasks.validation.sequential_step',
            'tasks.validation.unsupported_photo_type',
            'tasks.validation.photo_too_large',
            'tasks.validation.photo_not_in_task',
            'tasks.validation.photo_not_in_incident',
        ];
        $replacements = [
            'count' => 2,
            'due' => '2026-12-25 09:00',
            'name' => 'Ana',
            'household' => 'Casa',
        ];

        foreach (['es-ES', 'en-US'] as $locale) {
            app()->setLocale($locale);
            foreach ($keys as $key) {
                $value = (string) __($key, $replacements);
                $this->assertNotSame($key, $value, "Missing {$locale} translation for {$key}");
                $this->assertNotSame('', trim($value), "Empty {$locale} translation for {$key}");
            }
        }

        app()->setLocale('es-ES');
        $this->assertSame('Tarea guardada en el hogar.', __('tasks.toasts.task_created'));
        $this->assertStringContainsString('2', (string) __('tasks.toasts.template_used', ['count' => 2]));

        app()->setLocale('en-US');
        $this->assertSame('Task saved to your household.', __('tasks.toasts.task_created'));
        $this->assertStringContainsString('2', (string) __('tasks.toasts.template_used', ['count' => 2]));
    }

    public function test_web_flash_toasts_and_reminder_mail_use_translated_copy(): void
    {
        app()->setLocale('es-ES');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $user->forceFill(['locale' => 'es-ES'])->save();

        $this->actingAs($user)->post(route('households.tasks.store', $household), [
            'title' => 'Tarea traducida',
        ])->assertRedirect()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Tarea guardada en el hogar.']);

        $data = new TaskReminderData(
            'task_reminder:test',
            $household->id,
            $household->name,
            'task-id',
            'occurrence-id',
            'Tarea traducida',
            __('tasks.notifications.reminder.message', ['due' => '2026-12-25 09:00']),
            'http://example.test/tasks',
            '2026-12-25',
            '09:00:00',
            $member->id,
        );
        $mail = (new TaskReminderNotification($data))->toMail($user);
        $this->assertSame('Ver tarea', $mail->actionText);
        $this->assertSame('Puedes revisar esta tarea en Tareas de la casa.', $mail->outroLines[0] ?? null);

        app()->setLocale('en-US');
        $mailEnglish = (new TaskReminderNotification($data))->toMail($user);
        $this->assertSame('View task', $mailEnglish->actionText);
    }
}
