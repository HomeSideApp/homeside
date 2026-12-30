<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Archive,
    Copy,
    Pause,
    Pencil,
    Play,
    Plus,
    Repeat,
    Sparkles,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskConfirmDialog from '@/components/tasks/TaskConfirmDialog.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import {
    formatMinutes,
    formatRecurrence,
    formatRelativeDate,
    formatTaskTime,
    localTodayIso,
    routineStatusKey,
    taskStateLabel,
} from '@/lib/tasks';
import {
    create as tasksCreate,
    edit as taskEdit,
} from '@/routes/households/tasks';
import {
    archive as routineArchive,
    duplicate as routineDuplicate,
    pause as routinePause,
    resume as routineResume,
    show as routineShow,
    start as routineStart,
} from '@/routes/households/tasks/routines';
import type {
    TaskBreadcrumb,
    TaskRecord,
    TaskMember,
    TasksCan,
    TasksHousehold,
    TasksPermissions,
} from '@/types/tasks';

const props = defineProps<{
    household: TasksHousehold;
    enabled_modules: string[];
    breadcrumbs: TaskBreadcrumb[];
    permissions: TasksPermissions;
    can: TasksCan;
    routines: TaskRecord[];
    filters: {
        search: string;
        state: string | null;
        routine_mode: string | null;
    };
    members: TaskMember[];
}>();

const { t, locale } = useI18n();
const archiveOpen = ref(false);
const archiveTarget = ref<TaskRecord | null>(null);
const today = computed(() => localTodayIso());

function statusKey(routine: TaskRecord) {
    return routineStatusKey(routine);
}

function statusLabel(routine: TaskRecord): string {
    const key = statusKey(routine);

    if (key === 'in_progress') {
        return t('tasks.routines.status.inProgress', {
            percent: routine.progress?.percent ?? 0,
        });
    }

    if (key === 'archived') {
        return taskStateLabel(t, 'archived');
    }

    return t(`tasks.routines.status.${key}`);
}

function taskCount(routine: TaskRecord): number {
    return routine.progress?.total ?? routine.checklist_steps?.length ?? 0;
}

function participants(routine: TaskRecord): string {
    const rotationNames =
        routine.rotation?.members
            .map((member) => member.member_name)
            .filter((name): name is string => Boolean(name)) ?? [];

    if (rotationNames.length > 0) {
        return rotationNames.join(', ');
    }

    if (routine.assigned_member_name) {
        return routine.assigned_member_name;
    }

    return t('tasks.routines.allFamily');
}

function metaLabel(routine: TaskRecord): string {
    const count = taskCount(routine);
    const countLabel = t('tasks.routines.taskCount', { count });

    if (routine.routine_mode === 'on_demand') {
        const modeLabel =
            routine.execution_mode === 'independent'
                ? t('tasks.routines.modes.independent')
                : t('tasks.routines.modes.sequential');

        return `${countLabel} · ${modeLabel} · ${participants(routine)}`;
    }

    const recurrence =
        formatRecurrence(
            t,
            locale.value,
            routine.recurrence_frequency,
            routine.recurrence_interval,
            routine.recurrence_weekdays,
        ) || t('tasks.routines.noRecurrence');

    return `${countLabel} · ${recurrence} · ${participants(routine)}`;
}

function nextExecutionLabel(routine: TaskRecord): string {
    if (routine.routine_mode === 'on_demand' || !routine.due_date) {
        return '';
    }

    const date = formatRelativeDate(
        t,
        routine.due_date,
        today.value,
        locale.value,
    );
    const time = formatTaskTime(routine.due_time);
    const minutes =
        routine.progress?.remaining_minutes ?? routine.estimated_minutes ?? 0;
    const due = time ? `${date} · ${time}` : date;

    if (minutes > 0) {
        return t('tasks.routines.nextExecutionWithTime', {
            date: due,
            minutes: formatMinutes(t, minutes),
        });
    }

    return t('tasks.routines.nextExecution', { date: due });
}

function showUrl(routine: TaskRecord): string {
    return routineShow.url({
        household: props.household.id,
        task: routine.id,
    });
}

function editUrl(routine: TaskRecord): string {
    return taskEdit.url({
        household: props.household.id,
        task: routine.id,
    });
}

function startRoutine(routine: TaskRecord): void {
    router.post(
        routineStart.url({
            household: props.household.id,
            task: routine.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function pauseRoutine(routine: TaskRecord): void {
    router.post(
        routinePause.url({
            household: props.household.id,
            task: routine.id,
        }),
        { occurrence_id: routine.progress?.occurrence_id ?? null },
        { preserveScroll: true },
    );
}

function resumeRoutine(routine: TaskRecord): void {
    router.post(
        routineResume.url({
            household: props.household.id,
            task: routine.id,
        }),
        { occurrence_id: routine.progress?.occurrence_id ?? null },
        { preserveScroll: true },
    );
}

function duplicateRoutine(routine: TaskRecord): void {
    router.post(
        routineDuplicate.url({
            household: props.household.id,
            task: routine.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function openArchive(routine: TaskRecord): void {
    archiveTarget.value = routine;
    archiveOpen.value = true;
}

const archiveUrl = computed(() =>
    archiveTarget.value
        ? routineArchive.url({
              household: props.household.id,
              task: archiveTarget.value.id,
          })
        : '',
);
</script>

<template>
    <Head :title="t('tasks.tabs.routines')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="routines"
    >
        <TaskEmptyState
            v-if="routines.length === 0"
            :title="t('tasks.routines.empty.title')"
            :description="t('tasks.routines.empty.description')"
            :icon="Repeat"
        >
            <Button v-if="can.write" as-child>
                <Link
                    :href="
                        tasksCreate.url(household.id, {
                            query: { kind: 'routine' },
                        })
                    "
                >
                    <Plus aria-hidden="true" />
                    {{ t('tasks.header.newRoutine') }}
                </Link>
            </Button>
        </TaskEmptyState>

        <div
            v-else
            class="grid items-stretch gap-5 md:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="routine in routines"
                :key="routine.id"
                class="flex flex-col justify-between gap-4 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"
                        >
                            <Sparkles class="size-5" aria-hidden="true" />
                        </div>
                        <Badge
                            variant="secondary"
                            :class="
                                statusKey(routine) === 'in_progress'
                                    ? 'bg-accent text-accent-foreground'
                                    : statusKey(routine) === 'on_demand'
                                      ? 'bg-muted text-info-foreground'
                                      : 'bg-secondary text-secondary-foreground'
                            "
                        >
                            {{ statusLabel(routine) }}
                        </Badge>
                    </div>

                    <div>
                        <h2 class="font-title text-title-md text-foreground">
                            {{ routine.title }}
                        </h2>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ metaLabel(routine) }}
                        </p>
                    </div>

                    <p
                        v-if="routine.description"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ routine.description }}
                    </p>

                    <Progress
                        v-if="statusKey(routine) === 'in_progress'"
                        :value="routine.progress?.percent ?? 0"
                    />

                    <p
                        v-if="nextExecutionLabel(routine)"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ nextExecutionLabel(routine) }}
                    </p>
                </div>

                <div
                    class="flex items-center justify-between gap-2 border-t border-border pt-3"
                >
                    <template v-if="can.write">
                        <Button
                            v-if="statusKey(routine) === 'on_demand'"
                            as-child
                            size="sm"
                        >
                            <Link :href="showUrl(routine)">
                                {{ t('tasks.routines.actions.execute') }}
                            </Link>
                        </Button>
                        <Button
                            v-else-if="statusKey(routine) === 'in_progress'"
                            as-child
                            size="sm"
                        >
                            <Link :href="showUrl(routine)">
                                {{ t('tasks.routines.actions.continue') }}
                            </Link>
                        </Button>
                        <Button
                            v-else-if="statusKey(routine) === 'scheduled'"
                            type="button"
                            size="sm"
                            @click="startRoutine(routine)"
                        >
                            <Play aria-hidden="true" />
                            {{ t('tasks.routines.actions.startNow') }}
                        </Button>
                        <Button v-else as-child variant="outline" size="sm">
                            <Link :href="showUrl(routine)">
                                {{ t('tasks.common.open') }}
                            </Link>
                        </Button>
                    </template>
                    <Button v-else as-child variant="outline" size="sm">
                        <Link :href="showUrl(routine)">
                            {{ t('tasks.common.open') }}
                        </Link>
                    </Button>

                    <div v-if="can.write" class="flex items-center gap-0.5">
                        <Button
                            as-child
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.routines.actions.edit')"
                            :title="t('tasks.routines.actions.edit')"
                        >
                            <Link :href="editUrl(routine)">
                                <Pencil aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button
                            v-if="statusKey(routine) === 'in_progress'"
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.routines.actions.pause')"
                            :title="t('tasks.routines.actions.pause')"
                            @click="pauseRoutine(routine)"
                        >
                            <Pause aria-hidden="true" />
                        </Button>
                        <Button
                            v-if="
                                routine.progress?.occurrence_status === 'paused'
                            "
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.routines.actions.resume')"
                            :title="t('tasks.routines.actions.resume')"
                            @click="resumeRoutine(routine)"
                        >
                            <Play aria-hidden="true" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.routines.actions.duplicate')"
                            :title="t('tasks.routines.actions.duplicate')"
                            @click="duplicateRoutine(routine)"
                        >
                            <Copy aria-hidden="true" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.routines.actions.archive')"
                            :title="t('tasks.routines.actions.archive')"
                            @click="openArchive(routine)"
                        >
                            <Archive aria-hidden="true" />
                        </Button>
                    </div>
                </div>
            </article>
        </div>

        <TaskConfirmDialog
            v-model:open="archiveOpen"
            :title="t('tasks.routines.archiveConfirm.title')"
            :description="
                t('tasks.routines.archiveConfirm.description', {
                    title: archiveTarget?.title ?? '',
                })
            "
            :confirm-label="t('tasks.routines.actions.archive')"
            :url="archiveUrl"
            method="post"
            destructive
        />
    </TasksShell>
</template>
