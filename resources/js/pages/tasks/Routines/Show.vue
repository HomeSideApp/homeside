<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Archive,
    CheckCircle2,
    Circle,
    Clock,
    Copy,
    ExternalLink,
    Pause,
    Pencil,
    Play,
    Repeat,
    Square,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskCommentsThread from '@/components/tasks/TaskCommentsThread.vue';
import TaskConfirmDialog from '@/components/tasks/TaskConfirmDialog.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import {
    formatMinutes,
    formatRelativeDate,
    formatTaskDate,
    memberLabel,
} from '@/lib/tasks';
import { edit as taskEdit, show as taskShow } from '@/routes/households/tasks';
import { show as executionShow } from '@/routes/households/tasks/executions';
import {
    archive as routineArchive,
    duplicate as routineDuplicate,
    finish as routineFinish,
    index as routinesIndex,
    pause as routinePause,
    resume as routineResume,
    start as routineStart,
} from '@/routes/households/tasks/routines';
import { complete as stepComplete } from '@/routes/households/tasks/routines/steps';
import type {
    TaskBreadcrumb,
    TaskComment,
    TaskFormOptions,
    TaskMember,
    TaskProgress,
    TaskProgressStep,
    TaskRecord,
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
    routine: TaskRecord;
    progress: TaskProgress;
    comments: TaskComment[];
    members: TaskMember[];
    options: TaskFormOptions;
}>();

const { t, locale } = useI18n();
const finishOpen = ref(false);
const archiveOpen = ref(false);
const actionProcessing = ref(false);

const editUrl = computed(() =>
    taskEdit.url({
        household: props.household.id,
        task: props.routine.id,
    }),
);

const detailUrl = computed(() =>
    taskShow.url({
        household: props.household.id,
        task: props.routine.id,
    }),
);

const activeOccurrence = computed(() => {
    const occurrenceId = props.progress.occurrence_id;

    if (!occurrenceId) {
        return null;
    }

    return (
        props.routine.occurrences?.find(
            (occurrence) => occurrence.id === occurrenceId,
        ) ?? null
    );
});

const occurrenceStatus = computed(
    () =>
        props.progress.occurrence_status ??
        activeOccurrence.value?.status ??
        'pending',
);

const statusLabel = computed(() => {
    if (occurrenceStatus.value === 'in_progress') {
        return t('tasks.routines.status.inProgress', {
            percent: props.progress.percent,
        });
    }

    if (occurrenceStatus.value === 'paused') {
        return t('tasks.routines.status.paused');
    }

    if (props.routine.routine_mode === 'on_demand') {
        return t('tasks.routines.status.onDemand');
    }

    return t(`tasks.occurrenceStatuses.${occurrenceStatus.value}`);
});

const dateLabel = computed(() => {
    const date = activeOccurrence.value?.due_date ?? props.routine.due_date;

    if (!date) {
        return '';
    }

    const today = new Date();
    const todayIso = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

    return `${formatRelativeDate(t, date, todayIso, locale.value)}, ${formatTaskDate(date, locale.value, { day: 'numeric', month: 'short', year: undefined })}`;
});

const subtitle = computed(() => {
    const parts: string[] = [];

    if (dateLabel.value) {
        parts.push(dateLabel.value);
    }

    parts.push(
        t('tasks.routines.progressMeta', {
            completed: props.progress.completed,
            total: props.progress.total,
        }),
    );

    if (props.progress.remaining_minutes > 0) {
        parts.push(
            t('tasks.routines.remainingTime', {
                minutes: formatMinutes(t, props.progress.remaining_minutes),
            }),
        );
    }

    return parts.join(' · ');
});

const groups = computed(() => [
    {
        key: 'pending' as const,
        label: t('tasks.routines.groups.pending'),
        items: props.progress.groups.pending,
        icon: Circle,
    },
    {
        key: 'in_progress' as const,
        label: t('tasks.routines.groups.inProgress'),
        items: props.progress.groups.in_progress,
        icon: Clock,
    },
    {
        key: 'completed' as const,
        label: t('tasks.routines.groups.completed'),
        items: props.progress.groups.completed,
        icon: CheckCircle2,
    },
]);

function stepMember(step: TaskProgressStep): string {
    if (step.assigned_member_name) {
        return step.assigned_member_name;
    }

    return memberLabel(t, step.assigned_member_id, props.members);
}

function completedBy(step: TaskProgressStep): string {
    if (step.completed_by_member_id) {
        return memberLabel(t, step.completed_by_member_id, props.members);
    }

    return stepMember(step);
}

function completedTime(step: TaskProgressStep): string {
    if (!step.completed_at) {
        return '';
    }

    if (step.completed_at.includes(' ')) {
        return step.completed_at.slice(11, 16);
    }

    return step.completed_at.slice(0, 5);
}

function startRoutine(): void {
    actionProcessing.value = true;
    router.post(
        routineStart.url({
            household: props.household.id,
            task: props.routine.id,
        }),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

function pauseRoutine(): void {
    router.post(
        routinePause.url({
            household: props.household.id,
            task: props.routine.id,
        }),
        { occurrence_id: props.progress.occurrence_id },
        { preserveScroll: true },
    );
}

function resumeRoutine(): void {
    router.post(
        routineResume.url({
            household: props.household.id,
            task: props.routine.id,
        }),
        { occurrence_id: props.progress.occurrence_id },
        { preserveScroll: true },
    );
}

function duplicateRoutine(): void {
    router.post(
        routineDuplicate.url({
            household: props.household.id,
            task: props.routine.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function completeStep(step: TaskProgressStep): void {
    router.post(
        stepComplete.url({
            household: props.household.id,
            task: props.routine.id,
            step: step.id,
        }),
        { occurrence_id: props.progress.occurrence_id },
        { preserveScroll: true },
    );
}

const finishUrl = computed(() =>
    routineFinish.url({
        household: props.household.id,
        task: props.routine.id,
    }),
);

const archiveUrl = computed(() =>
    routineArchive.url({
        household: props.household.id,
        task: props.routine.id,
    }),
);

const executionUrl = computed(() =>
    executionShow.url(
        {
            household: props.household.id,
            task: props.routine.id,
        },
        { query: { occurrence_id: props.progress.occurrence_id } },
    ),
);
</script>

<template>
    <Head :title="routine.title" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="routinesIndex.url(household.id)"
        :back-label="t('tasks.common.back')"
        :title="routine.title"
        :subtitle="subtitle"
    >
        <template #badge>
            <Badge
                variant="secondary"
                :class="
                    occurrenceStatus === 'in_progress'
                        ? 'bg-accent text-accent-foreground'
                        : 'bg-secondary text-secondary-foreground'
                "
            >
                {{ statusLabel }}
            </Badge>
        </template>

        <template #actions>
            <Button
                v-if="can.write && occurrenceStatus === 'pending'"
                type="button"
                :disabled="actionProcessing"
                @click="startRoutine"
            >
                <Play aria-hidden="true" />
                {{ t('tasks.routines.actions.start') }}
            </Button>
            <Button
                v-if="can.write && occurrenceStatus === 'in_progress'"
                type="button"
                variant="outline"
                @click="pauseRoutine"
            >
                <Pause aria-hidden="true" />
                {{ t('tasks.routines.actions.pause') }}
            </Button>
            <Button
                v-if="can.write && occurrenceStatus === 'paused'"
                type="button"
                variant="outline"
                @click="resumeRoutine"
            >
                <Play aria-hidden="true" />
                {{ t('tasks.routines.actions.resume') }}
            </Button>
            <Button v-if="can.write" type="button" @click="finishOpen = true">
                <Square aria-hidden="true" />
                {{ t('tasks.routines.actions.finish') }}
            </Button>
            <Button
                v-if="can.write"
                as-child
                variant="outline"
                size="icon-sm"
                :aria-label="t('tasks.routines.actions.edit')"
                :title="t('tasks.routines.actions.edit')"
            >
                <Link :href="editUrl">
                    <Pencil aria-hidden="true" />
                </Link>
            </Button>
            <Button
                v-if="can.write"
                type="button"
                variant="outline"
                size="icon-sm"
                :aria-label="t('tasks.routines.actions.duplicate')"
                :title="t('tasks.routines.actions.duplicate')"
                @click="duplicateRoutine"
            >
                <Copy aria-hidden="true" />
            </Button>
            <Button
                v-if="can.write"
                type="button"
                variant="outline"
                size="icon-sm"
                :aria-label="t('tasks.routines.actions.archive')"
                :title="t('tasks.routines.actions.archive')"
                @click="archiveOpen = true"
            >
                <Archive aria-hidden="true" />
            </Button>
        </template>

        <TaskEmptyState
            v-if="progress.total === 0"
            :title="t('tasks.routines.emptySteps.title')"
            :description="t('tasks.routines.emptySteps.description')"
            :icon="Repeat"
        />

        <template v-else>
            <section
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.routines.overallProgress') }}
                    </h2>
                    <span
                        class="font-label text-label-md text-primary tabular-nums"
                    >
                        {{
                            t('tasks.routines.percentLabel', {
                                percent: progress.percent,
                                completed: progress.completed,
                                total: progress.total,
                            })
                        }}
                    </span>
                </div>
                <Progress :value="progress.percent" />
                <div
                    v-if="progress.members.length > 0"
                    class="flex flex-wrap items-center gap-2"
                >
                    <span
                        v-for="member in progress.members"
                        :key="member.member_id ?? 'unassigned'"
                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background px-2.5 py-1 font-caption text-caption text-foreground"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="
                                member.percent >= 100
                                    ? 'bg-primary'
                                    : 'bg-warning'
                            "
                        />
                        {{
                            member.member_name ?? t('tasks.members.unassigned')
                        }}
                        ({{ member.completed }}/{{ member.total }})
                    </span>
                </div>
            </section>

            <section
                v-for="group in groups"
                :key="group.key"
                class="flex flex-col gap-2"
            >
                <h2 class="font-title text-title-md text-foreground">
                    {{ group.label }} ({{ group.items.length }})
                </h2>

                <p
                    v-if="group.items.length === 0"
                    class="rounded-md border border-dashed border-border px-3 py-3 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.routines.groups.empty') }}
                </p>

                <div
                    v-else
                    class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
                >
                    <article
                        v-for="step in group.items"
                        :key="step.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex min-w-0 items-start gap-3">
                            <component
                                :is="group.icon"
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div class="min-w-0">
                                <p
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ step.title }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    <template v-if="group.key === 'completed'">
                                        {{ completedBy(step) }}
                                        <template v-if="completedTime(step)">
                                            · {{ completedTime(step) }}
                                        </template>
                                    </template>
                                    <template v-else>
                                        {{ stepMember(step) }}
                                        <template v-if="step.instructions">
                                            · {{ step.instructions }}
                                        </template>
                                        <template v-if="step.estimated_minutes">
                                            ·
                                            {{
                                                formatMinutes(
                                                    t,
                                                    step.estimated_minutes,
                                                )
                                            }}
                                            {{ t('tasks.routines.estimated') }}
                                        </template>
                                    </template>
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="can.write"
                            class="flex shrink-0 flex-wrap items-center gap-2"
                        >
                            <Button
                                v-if="group.key !== 'completed'"
                                type="button"
                                variant="secondary"
                                size="xs"
                                @click="completeStep(step)"
                            >
                                {{ t('tasks.routines.actions.markDone') }}
                            </Button>
                            <Button
                                v-if="group.key === 'in_progress'"
                                as-child
                                variant="outline"
                                size="xs"
                            >
                                <Link :href="executionUrl">
                                    <ExternalLink aria-hidden="true" />
                                    {{
                                        t(
                                            'tasks.routines.actions.openExecution',
                                        )
                                    }}
                                </Link>
                            </Button>
                            <Button
                                v-else-if="group.key === 'pending'"
                                as-child
                                variant="outline"
                                size="xs"
                            >
                                <Link :href="detailUrl">
                                    {{ t('tasks.common.viewDetail') }}
                                </Link>
                            </Button>
                        </div>
                    </article>
                </div>
            </section>
        </template>

        <TaskCommentsThread
            :household-id="household.id"
            target-type="task"
            :target-id="routine.id"
            :comments="comments"
            :can-write="can.write"
            thread-kind="task"
        />

        <TaskConfirmDialog
            v-model:open="finishOpen"
            :title="t('tasks.routines.finishConfirm.title')"
            :description="t('tasks.routines.finishConfirm.description')"
            :confirm-label="t('tasks.routines.actions.finish')"
            :url="finishUrl"
            method="post"
            :payload="{ occurrence_id: progress.occurrence_id }"
        />

        <TaskConfirmDialog
            v-model:open="archiveOpen"
            :title="t('tasks.routines.archiveConfirm.title')"
            :description="
                t('tasks.routines.archiveConfirm.description', {
                    title: routine.title,
                })
            "
            :confirm-label="t('tasks.routines.actions.archive')"
            :url="archiveUrl"
            method="post"
            destructive
        />
    </TasksSubpageHeader>
</template>
