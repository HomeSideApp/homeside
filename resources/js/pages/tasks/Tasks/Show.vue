<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarClock,
    CheckCircle2,
    ExternalLink,
    FileText,
    MapPin,
    Package,
    Pause,
    Pencil,
    Play,
    Plus,
    Repeat,
    RotateCcw,
    UserRound,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import CompleteTaskModal from '@/components/tasks/CompleteTaskModal.vue';
import ManageRotationsModal from '@/components/tasks/ManageRotationsModal.vue';
import ReassignModal from '@/components/tasks/ReassignModal.vue';
import RescheduleModal from '@/components/tasks/RescheduleModal.vue';
import TaskBadges from '@/components/tasks/TaskBadges.vue';
import TaskCommentsThread from '@/components/tasks/TaskCommentsThread.vue';
import TaskConfirmDialog from '@/components/tasks/TaskConfirmDialog.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { inventoryItemUrl } from '@/lib/inventory';
import {
    formatMeasurementValue,
    formatMinutes,
    formatRecurrence,
    formatRelativeDate,
    formatTaskDate,
    formatTaskMoney,
    formatTaskTime,
    localTodayIso,
    maintenanceTypeLabel,
    memberLabel,
    occurrenceStatusLabel,
    taskCategoryLabel,
    taskKindLabel,
    taskPriorityLabel,
    taskStateLabel,
} from '@/lib/tasks';
import {
    destroy as taskDestroy,
    edit as taskEdit,
    pause as taskPause,
    resume as taskResume,
    start as taskStart,
} from '@/routes/households/tasks';
import { show as executionShow } from '@/routes/households/tasks/executions';
import { show as finalizeShow } from '@/routes/households/tasks/executions/finalize';
import { complete as stepComplete } from '@/routes/households/tasks/routines/steps';
import type {
    TaskBreadcrumb,
    TaskComment,
    TaskFamilyRotation,
    TaskFormOptions,
    TaskMaterial,
    TaskOccurrenceRecord,
    TaskProgress,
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
    task: TaskRecord;
    occurrence: TaskOccurrenceRecord | null;
    progress: TaskProgress;
    materials: TaskMaterial[];
    comments: TaskComment[];
    options: TaskFormOptions;
    next_dates: string[];
}>();

const { t, locale } = useI18n();
const completeOpen = ref(false);
const rescheduleOpen = ref(false);
const reassignOpen = ref(false);
const rotationOpen = ref(false);
const cancelOpen = ref(false);
const actionProcessing = ref(false);
const activeTab = ref('general');
const localStepState = ref<Record<string, boolean>>(initialStepState());

function initialStepState(): Record<string, boolean> {
    const state: Record<string, boolean> = {};

    for (const step of props.progress.groups.completed ?? []) {
        state[step.id] = true;
    }

    for (const step of props.task.checklist_steps ?? []) {
        if (step.completed_at) {
            state[step.id] = true;
        }
    }

    return state;
}

const isMaintenance = computed(() => props.task.kind === 'maintenance');
const isRoutine = computed(() => props.task.kind === 'routine');
const today = computed(() => localTodayIso());

const activeDueDate = computed(
    () => props.occurrence?.due_date ?? props.task.due_date ?? null,
);
const activeDueTime = computed(
    () => props.occurrence?.due_time ?? props.task.due_time ?? null,
);

const statusLabel = computed(() => {
    const status = props.occurrence?.status ?? props.progress.occurrence_status;

    if (status) {
        return occurrenceStatusLabel(t, status);
    }

    return taskStateLabel(t, props.task.state);
});

const statusClass = computed(() => {
    const status = props.occurrence?.status ?? props.progress.occurrence_status;

    if (status === 'completed' || props.task.state === 'completed') {
        return 'bg-accent text-accent-foreground';
    }

    if (status === 'in_progress' || props.task.state === 'in_progress') {
        return 'bg-primary/15 text-primary';
    }

    if (status === 'paused' || props.task.state === 'waiting') {
        return 'bg-warning/20 text-warning-foreground';
    }

    return 'bg-secondary text-secondary-foreground';
});

const dateLabel = computed(() => {
    if (!activeDueDate.value) {
        return '';
    }

    const relative = formatRelativeDate(
        t,
        activeDueDate.value,
        today.value,
        locale.value,
    );
    const formatted = formatTaskDate(activeDueDate.value, locale.value, {
        day: 'numeric',
        month: 'short',
        year: undefined,
    });

    return activeDueTime.value
        ? `${relative} · ${formatted}, ${formatTaskTime(activeDueTime.value)}`
        : `${relative} · ${formatted}`;
});

const subtitle = computed(() => {
    if (isMaintenance.value) {
        return t('tasks.detail.maintenance.subtitle', {
            type: maintenanceTypeLabel(
                t,
                props.task.maintenance_type ?? 'preventive',
            ),
            date: activeDueDate.value
                ? formatTaskDate(activeDueDate.value, locale.value)
                : t('tasks.form.summary.emptyValue'),
            household: props.household.name,
        });
    }

    const parts: string[] = [];

    if (props.task.category) {
        parts.push(taskCategoryLabel(t, props.task.category));
    } else {
        parts.push(taskKindLabel(t, props.task.kind));
    }

    if (dateLabel.value) {
        parts.push(dateLabel.value);
    }

    parts.push(
        `${t('tasks.detail.fields.household')}: ${props.household.name}`,
    );

    return parts.join(' · ');
});

const editHref = computed(() =>
    taskEdit.url({ household: props.household.id, task: props.task.id }),
);

const executionHref = computed(() =>
    executionShow.url(
        { household: props.household.id, task: props.task.id },
        {
            query: props.occurrence?.id
                ? { occurrence_id: props.occurrence.id }
                : {},
        },
    ),
);

const finalizeHref = computed(() =>
    finalizeShow.url(
        { household: props.household.id, task: props.task.id },
        {
            query: props.occurrence?.id
                ? { occurrence_id: props.occurrence.id }
                : {},
        },
    ),
);

const inventoryHref = computed(() =>
    props.task.inventory_item_id
        ? inventoryItemUrl(props.household.id, props.task.inventory_item_id)
        : null,
);

const checklistSteps = computed(() => props.task.checklist_steps ?? []);

function isStepDone(stepId: string): boolean {
    if (isRoutine.value) {
        return (
            props.progress.groups.completed.some(
                (step) => step.id === stepId,
            ) || Boolean(localStepState.value[stepId])
        );
    }

    return Boolean(localStepState.value[stepId]);
}

function toggleStep(stepId: string): void {
    if (!props.can.write) {
        return;
    }

    if (isRoutine.value) {
        router.post(
            stepComplete.url({
                household: props.household.id,
                task: props.task.id,
                step: stepId,
            }),
            { occurrence_id: props.progress.occurrence_id },
            {
                preserveScroll: true,
                onError: () => {
                    toast.error(t('tasks.errors.generic'));
                },
            },
        );

        return;
    }

    localStepState.value = {
        ...localStepState.value,
        [stepId]: !localStepState.value[stepId],
    };
}

const rotationNames = computed(() => {
    const members = props.task.rotation?.members ?? [];

    return members
        .map(
            (member) =>
                member.member_name ??
                memberLabel(
                    t,
                    member.household_member_id,
                    props.options.members,
                ),
        )
        .filter(Boolean);
});

const rotationList = computed<TaskFamilyRotation[]>(() =>
    props.task.rotation
        ? [
              {
                  id: props.task.rotation.id,
                  task_id: props.task.id,
                  title: props.task.title,
                  next_member_id: props.task.rotation.next_member_id ?? null,
                  member_ids: props.task.rotation.member_ids,
                  turns: [],
              },
          ]
        : [],
);

const recurrenceSummary = computed(() => {
    if (!props.task.recurrence_frequency) {
        return t('tasks.detail.noRecurrence');
    }

    return formatRecurrence(
        t,
        locale.value,
        props.task.recurrence_frequency,
        props.task.recurrence_interval,
        props.task.recurrence_weekdays,
    );
});

const nextTurnName = computed(() => {
    const nextId =
        props.task.rotation?.next_member_id ??
        props.task.assigned_member_id ??
        null;

    return nextId
        ? memberLabel(t, nextId, props.options.members)
        : t('tasks.members.unassigned');
});

const nextTurnDate = computed(() => {
    const date = props.next_dates[0] ?? activeDueDate.value;

    if (!date) {
        return '';
    }

    return formatTaskDate(date, locale.value, {
        day: 'numeric',
        month: 'short',
        year: undefined,
    });
});

const nextTurnSummary = computed(() =>
    nextTurnDate.value
        ? t('tasks.detail.rotationNextTurn', {
              name: nextTurnName.value,
              date: nextTurnDate.value,
          })
        : t('tasks.detail.rotationNextTurnNoDate', {
              name: nextTurnName.value,
          }),
);

const procedureMeta = computed(() => {
    const parts: string[] = [
        formatRelativeDate(
            t,
            activeDueDate.value ?? '',
            today.value,
            locale.value,
        ) || formatTaskDate(activeDueDate.value, locale.value),
    ];

    if (props.task.assigned_member_name) {
        parts.push(props.task.assigned_member_name);
    }

    if (props.task.location?.breadcrumb_names?.length) {
        parts.push(props.task.location.breadcrumb_names.join(' > '));
    } else if (props.task.location?.name) {
        parts.push(props.task.location.name);
    }

    return parts.filter(Boolean).join(' · ');
});

const maintenanceOccurrences = computed(() =>
    (props.task.occurrences ?? [])
        .filter((occurrence) => occurrence.status === 'completed')
        .sort((a, b) =>
            (b.completed_at ?? b.due_date).localeCompare(
                a.completed_at ?? a.due_date,
            ),
        ),
);

const materialsList = computed(() =>
    props.materials.length > 0 ? props.materials : (props.task.materials ?? []),
);

const documentsList = computed(() => props.task.documents ?? []);

function maintenanceStatusText(): string {
    if (props.task.state === 'in_progress') {
        return t('tasks.occurrenceStatuses.in_progress');
    }

    if (props.task.state === 'waiting') {
        return t('tasks.occurrenceStatuses.paused');
    }

    if (props.task.state === 'completed') {
        return t('tasks.occurrenceStatuses.completed');
    }

    return occurrenceStatusLabel(t, 'pending');
}

function startTask(): void {
    actionProcessing.value = true;
    router.post(
        taskStart.url({ household: props.household.id, task: props.task.id }),
        { occurrence_id: props.occurrence?.id ?? null },
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

function pauseTask(): void {
    actionProcessing.value = true;
    router.post(
        taskPause.url({ household: props.household.id, task: props.task.id }),
        { occurrence_id: props.occurrence?.id ?? null },
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

function resumeTask(): void {
    actionProcessing.value = true;
    router.post(
        taskResume.url({ household: props.household.id, task: props.task.id }),
        { occurrence_id: props.occurrence?.id ?? null },
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

function resultText(result: string | null | undefined): string {
    if (result === 'correct') {
        return t('tasks.results.correctNoIncidents');
    }

    if (result) {
        return t(`tasks.results.${result}`);
    }

    return '—';
}

function occurrencePerformer(occurrence: TaskOccurrenceRecord): string {
    return (
        occurrence.completed_by_name ??
        occurrence.assigned_member_name ??
        t('tasks.history.noPerformer')
    );
}

function occurrenceDate(occurrence: TaskOccurrenceRecord): string {
    return formatTaskDate(
        occurrence.completed_at ?? occurrence.due_date,
        locale.value,
    );
}

function documentLabel(document: {
    kind: string;
    title?: string | null;
}): string {
    return document.title ?? t(`tasks.documentKinds.${document.kind}`);
}
</script>

<template>
    <Head :title="task.title" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="`/households/${household.id}/tasks`"
        :back-label="t('tasks.common.back')"
        :title="task.title"
        :subtitle="subtitle"
    >
        <template #badge>
            <Badge variant="secondary" :class="statusClass">
                {{ isMaintenance ? maintenanceStatusText() : statusLabel }}
            </Badge>
            <TaskBadges
                :priority="task.priority"
                :show-priority="true"
                :maintenance-type="task.maintenance_type"
            />
        </template>

        <template #actions>
            <template v-if="isMaintenance">
                <Button as-child variant="outline">
                    <Link :href="editHref">
                        {{ t('tasks.detail.addInfo') }}
                    </Link>
                </Button>
                <Button
                    v-if="can.write && task.state === 'pending'"
                    type="button"
                    :disabled="actionProcessing"
                    @click="startTask"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.detail.actions.startIntervention') }}
                </Button>
                <Button
                    v-if="can.write && task.state === 'in_progress'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="pauseTask"
                >
                    <Pause aria-hidden="true" />
                    {{ t('tasks.detail.actions.pause') }}
                </Button>
                <Button
                    v-if="can.write && task.state === 'waiting'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="resumeTask"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.detail.actions.resume') }}
                </Button>
                <Button
                    v-if="
                        can.write &&
                        (task.state === 'in_progress' ||
                            task.state === 'waiting')
                    "
                    as-child
                >
                    <Link :href="finalizeHref">
                        <CheckCircle2 aria-hidden="true" />
                        {{ t('tasks.detail.actions.finalizeIntervention') }}
                    </Link>
                </Button>
            </template>
            <template v-else>
                <Button
                    v-if="can.write && task.state === 'pending'"
                    type="button"
                    :disabled="actionProcessing"
                    @click="startTask"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.detail.actions.start') }}
                </Button>
                <Button
                    v-else-if="can.write && task.state === 'in_progress'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="pauseTask"
                >
                    <Pause aria-hidden="true" />
                    {{ t('tasks.detail.actions.pause') }}
                </Button>
                <Button
                    v-else-if="can.write && task.state === 'waiting'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="resumeTask"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.detail.actions.resume') }}
                </Button>
                <Button
                    v-if="
                        can.write &&
                        task.state !== 'completed' &&
                        task.state !== 'cancelled' &&
                        task.state !== 'archived'
                    "
                    type="button"
                    @click="completeOpen = true"
                >
                    <CheckCircle2 aria-hidden="true" />
                    {{ t('tasks.detail.actions.complete') }}
                </Button>
            </template>
        </template>

        <template v-if="!isMaintenance">
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.detail.fields.plannedDate') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ dateLabel || t('tasks.form.summary.emptyValue') }}
                    </span>
                </article>
                <article
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.detail.fields.assignee') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{
                            task.assigned_member_name ??
                            memberLabel(
                                t,
                                task.assigned_member_id,
                                options.members,
                            )
                        }}
                    </span>
                </article>
                <article
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.detail.fields.priority') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ taskPriorityLabel(t, task.priority) }}
                    </span>
                </article>
                <article
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.detail.fields.estimatedDuration') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{
                            task.estimated_minutes
                                ? formatMinutes(t, task.estimated_minutes)
                                : t('tasks.detail.fields.noDuration')
                        }}
                    </span>
                </article>
            </section>

            <div class="grid grid-cols-12 items-start gap-5">
                <div class="col-span-12 flex flex-col gap-5 lg:col-span-8">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('tasks.detail.quickStepsTitle') }}
                            </h2>
                            <span
                                v-if="checklistSteps.length > 0"
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ progress.completed }}/{{ progress.total }}
                            </span>
                        </div>
                        <p
                            v-if="checklistSteps.length === 0"
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('tasks.detail.noSteps') }}
                        </p>
                        <ul v-else class="flex flex-col gap-2">
                            <li
                                v-for="step in checklistSteps"
                                :key="step.id"
                                class="flex items-start gap-3 rounded-md border border-border bg-background p-3"
                            >
                                <Checkbox
                                    :model-value="isStepDone(step.id)"
                                    :disabled="!can.write"
                                    :aria-label="step.title"
                                    @update:model-value="
                                        () => toggleStep(step.id)
                                    "
                                />
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="font-label text-label-md text-foreground"
                                        :class="
                                            isStepDone(step.id)
                                                ? 'line-through opacity-60'
                                                : ''
                                        "
                                    >
                                        {{ step.title }}
                                    </p>
                                    <p
                                        v-if="step.instructions"
                                        class="font-body text-body-sm text-muted-foreground"
                                    >
                                        {{ step.instructions }}
                                    </p>
                                    <p
                                        v-if="
                                            step.assigned_member_id ||
                                            step.estimated_minutes
                                        "
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            [
                                                step.assigned_member_id
                                                    ? memberLabel(
                                                          t,
                                                          step.assigned_member_id,
                                                          options.members,
                                                      )
                                                    : '',
                                                step.estimated_minutes
                                                    ? formatMinutes(
                                                          t,
                                                          step.estimated_minutes,
                                                      )
                                                    : '',
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')
                                        }}
                                    </p>
                                </div>
                                <Badge
                                    v-if="step.is_required"
                                    variant="outline"
                                >
                                    {{
                                        t('tasks.form.checklist.requiredBadge')
                                    }}
                                </Badge>
                            </li>
                        </ul>
                    </section>

                    <TaskCommentsThread
                        :household-id="household.id"
                        target-type="task"
                        :target-id="task.id"
                        :comments="comments"
                        :can-write="can.write"
                        :thread-kind="isMaintenance ? 'maintenance' : 'task'"
                    />
                </div>

                <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                    <section
                        v-if="task.recurrence_frequency || task.rotation"
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div class="flex items-center gap-2">
                            <Repeat
                                class="size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('tasks.detail.recurrenceTitle') }}
                            </h2>
                        </div>
                        <p class="font-body text-body-sm text-foreground">
                            {{ recurrenceSummary }}
                            <template v-if="rotationNames.length > 0">
                                · {{ t('tasks.detail.rotationLabel') }}
                                {{ rotationNames.join(' → ') }}
                            </template>
                        </p>
                        <p
                            v-if="task.rotation"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ nextTurnSummary }}
                        </p>
                        <div
                            v-if="next_dates.length > 0"
                            class="flex flex-wrap gap-1.5"
                        >
                            <span
                                v-for="date in next_dates"
                                :key="date"
                                class="rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground"
                            >
                                {{
                                    formatTaskDate(date, locale, {
                                        day: 'numeric',
                                        month: 'short',
                                        year: undefined,
                                    })
                                }}
                            </span>
                        </div>
                        <Button
                            v-if="task.rotation && can.write"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="rotationOpen = true"
                        >
                            <RotateCcw aria-hidden="true" />
                            {{ t('tasks.detail.manageRotation') }}
                        </Button>
                    </section>

                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.detail.actionsTitle') }}
                        </h2>
                        <div class="flex flex-col gap-2">
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="outline"
                                @click="rescheduleOpen = true"
                            >
                                <CalendarClock aria-hidden="true" />
                                {{ t('tasks.detail.actions.postpone') }}
                            </Button>
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="outline"
                                @click="reassignOpen = true"
                            >
                                <UserRound aria-hidden="true" />
                                {{ t('tasks.detail.actions.reassign') }}
                            </Button>
                            <Button v-if="can.write" as-child variant="outline">
                                <Link :href="editHref">
                                    <Pencil aria-hidden="true" />
                                    {{ t('tasks.detail.actions.edit') }}
                                </Link>
                            </Button>
                            <Button
                                v-if="can.write && !isRoutine"
                                as-child
                                variant="outline"
                            >
                                <Link :href="executionHref">
                                    <Play aria-hidden="true" />
                                    {{
                                        t('tasks.detail.actions.openExecution')
                                    }}
                                </Link>
                            </Button>
                            <Button
                                v-if="
                                    can.write &&
                                    task.kind === 'routine' &&
                                    task.links?.routines
                                "
                                as-child
                                variant="outline"
                            >
                                <Link :href="task.links.routines">
                                    <Repeat aria-hidden="true" />
                                    {{ t('tasks.tabs.routines') }}
                                </Link>
                            </Button>
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="destructive"
                                @click="cancelOpen = true"
                            >
                                {{ t('tasks.detail.actions.cancelTask') }}
                            </Button>
                        </div>
                    </section>
                </aside>
            </div>

            <CompleteTaskModal
                v-model:open="completeOpen"
                :household-id="household.id"
                :task-id="task.id"
                :occurrence-id="occurrence?.id ?? null"
                :task-title="task.title"
                :default-date="activeDueDate"
            />

            <RescheduleModal
                v-model:open="rescheduleOpen"
                :household-id="household.id"
                :task-id="task.id"
                :occurrence-id="occurrence?.id ?? null"
                :task-title="task.title"
                :initial-date="activeDueDate"
                :initial-time="activeDueTime"
            />

            <ReassignModal
                v-model:open="reassignOpen"
                :household-id="household.id"
                :task-id="task.id"
                :task-title="task.title"
                :members="options.members"
                :current-member-id="
                    task.assigned_member_id ??
                    occurrence?.assigned_member_id ??
                    null
                "
            />

            <ManageRotationsModal
                v-model:open="rotationOpen"
                :household-id="household.id"
                :rotations="rotationList"
                :members="options.members"
            />

            <TaskConfirmDialog
                v-model:open="cancelOpen"
                :title="t('tasks.detail.cancelConfirm.title')"
                :description="
                    t('tasks.detail.cancelConfirm.description', {
                        title: task.title,
                    })
                "
                :confirm-label="t('tasks.detail.actions.cancelTask')"
                :url="
                    taskDestroy.url({ household: household.id, task: task.id })
                "
                method="delete"
                destructive
            />
        </template>

        <template v-else>
            <section
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card p-4"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary" :class="statusClass">
                        {{ maintenanceStatusText() }}
                    </Badge>
                    <TaskBadges
                        :priority="task.priority"
                        :show-priority="true"
                    />
                </div>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ procedureMeta }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="can.write"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="editHref">
                            <Pencil aria-hidden="true" />
                            {{ t('tasks.detail.actions.edit') }}
                        </Link>
                    </Button>
                    <Button
                        v-if="can.write"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="reassignOpen = true"
                    >
                        {{ t('tasks.detail.actions.reassign') }}
                    </Button>
                    <Button
                        v-if="can.write && task.state !== 'completed'"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="rescheduleOpen = true"
                    >
                        {{ t('tasks.detail.actions.postpone') }}
                    </Button>
                    <Button
                        v-if="can.write && task.state !== 'completed'"
                        type="button"
                        variant="destructive"
                        size="sm"
                        @click="cancelOpen = true"
                    >
                        {{ t('tasks.detail.actions.cancelTask') }}
                    </Button>
                </div>
            </section>

            <Tabs v-model="activeTab">
                <TabsList
                    class="w-full justify-start overflow-x-auto sm:w-auto"
                >
                    <TabsTrigger value="general">
                        {{ t('tasks.detail.maintenance.tabs.general') }}
                    </TabsTrigger>
                    <TabsTrigger value="intervention">
                        {{ t('tasks.detail.maintenance.tabs.intervention') }}
                    </TabsTrigger>
                    <TabsTrigger value="resources">
                        {{ t('tasks.detail.maintenance.tabs.resources') }}
                    </TabsTrigger>
                    <TabsTrigger value="expenses">
                        {{ t('tasks.detail.maintenance.tabs.expensesDocs') }}
                    </TabsTrigger>
                    <TabsTrigger value="history">
                        {{ t('tasks.detail.maintenance.tabs.history') }}
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="general" class="mt-2">
                    <div class="grid grid-cols-12 items-start gap-5">
                        <div
                            class="col-span-12 flex flex-col gap-5 lg:col-span-8"
                        >
                            <section
                                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.technicalSummary',
                                        )
                                    }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{
                                        task.description ??
                                        t(
                                            'tasks.detail.maintenance.noDescription',
                                        )
                                    }}
                                </p>
                                <dl class="grid gap-3 sm:grid-cols-3">
                                    <div
                                        class="flex flex-col gap-0.5 rounded-md border border-border bg-background px-3 py-2"
                                    >
                                        <dt
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.detail.maintenance.type',
                                                )
                                            }}
                                        </dt>
                                        <dd
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{
                                                maintenanceTypeLabel(
                                                    t,
                                                    task.maintenance_type ??
                                                        'preventive',
                                                )
                                            }}
                                        </dd>
                                    </div>
                                    <div
                                        class="flex flex-col gap-0.5 rounded-md border border-border bg-background px-3 py-2"
                                    >
                                        <dt
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.detail.maintenance.recurrence',
                                                )
                                            }}
                                        </dt>
                                        <dd
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{ recurrenceSummary }}
                                        </dd>
                                    </div>
                                    <div
                                        class="flex flex-col gap-0.5 rounded-md border border-border bg-background px-3 py-2"
                                    >
                                        <dt
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.detail.maintenance.estimatedDuration',
                                                )
                                            }}
                                        </dt>
                                        <dd
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{
                                                task.estimated_minutes
                                                    ? formatMinutes(
                                                          t,
                                                          task.estimated_minutes,
                                                      )
                                                    : t(
                                                          'tasks.detail.fields.noDuration',
                                                      )
                                            }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section
                                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.equipmentLocation',
                                        )
                                    }}
                                </h2>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div
                                        class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                                    >
                                        <span
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.history.detail.equipment',
                                                )
                                            }}
                                        </span>
                                        <template v-if="task.inventory_item">
                                            <span
                                                class="font-label text-label-md text-foreground"
                                            >
                                                {{ task.inventory_item.name }}
                                            </span>
                                            <span
                                                v-if="
                                                    task.inventory_item
                                                        .serial_number
                                                "
                                                class="font-caption text-caption text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'tasks.detail.maintenance.serialNumber',
                                                        {
                                                            serial: task
                                                                .inventory_item
                                                                .serial_number,
                                                        },
                                                    )
                                                }}
                                            </span>
                                        </template>
                                        <span
                                            v-else
                                            class="font-body text-body-sm text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.detail.maintenance.noEquipment',
                                                )
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                                    >
                                        <span
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.history.detail.location',
                                                )
                                            }}
                                        </span>
                                        <template v-if="task.location">
                                            <span
                                                class="font-label text-label-md text-foreground"
                                            >
                                                {{
                                                    task.location
                                                        .breadcrumb_names
                                                        ?.length
                                                        ? task.location.breadcrumb_names.join(
                                                              ' > ',
                                                          )
                                                        : task.location.name
                                                }}
                                            </span>
                                        </template>
                                        <span
                                            v-else
                                            class="font-body text-body-sm text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.form.equipment.noLocation',
                                                )
                                            }}
                                        </span>
                                    </div>
                                </div>
                                <Button
                                    v-if="inventoryHref"
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="w-fit"
                                >
                                    <Link :href="inventoryHref">
                                        <ExternalLink aria-hidden="true" />
                                        {{
                                            t(
                                                'tasks.detail.maintenance.locationAccess',
                                            )
                                        }}
                                    </Link>
                                </Button>
                            </section>

                            <TaskCommentsThread
                                :household-id="household.id"
                                target-type="task"
                                :target-id="task.id"
                                :comments="comments"
                                :can-write="can.write"
                                thread-kind="maintenance"
                            />
                        </div>

                        <aside
                            class="col-span-12 flex flex-col gap-5 lg:col-span-4"
                        >
                            <section
                                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.professionalTitle',
                                        )
                                    }}
                                </h2>
                                <template v-if="task.professional_contact">
                                    <p
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ task.professional_contact.name }}
                                    </p>
                                    <p
                                        v-if="task.professional_contact.type"
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ task.professional_contact.type }}
                                    </p>
                                </template>
                                <p
                                    v-else
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.noProfessional',
                                        )
                                    }}
                                </p>
                                <p
                                    v-if="task.appointment_at"
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.appointmentConfirmed',
                                            {
                                                date: formatTaskDate(
                                                    task.appointment_at,
                                                    locale,
                                                ),
                                            },
                                        )
                                    }}
                                </p>
                            </section>

                            <section
                                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.budgetTitle',
                                        )
                                    }}
                                </h2>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.detail.maintenance.budgetEstimate',
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            task.budget_minor !== null &&
                                            task.budget_minor !== undefined
                                                ? formatTaskMoney(
                                                      task.budget_minor,
                                                      task.currency ?? 'EUR',
                                                      locale,
                                                  )
                                                : '—'
                                        }}
                                    </span>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('tasks.detail.maintenance.paidBy')
                                        }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.detail.maintenance.sharedExpense',
                                                { household: household.name },
                                            )
                                        }}
                                    </span>
                                </div>
                                <Button
                                    v-if="can.write"
                                    as-child
                                    variant="outline"
                                    size="sm"
                                >
                                    <Link :href="editHref">
                                        <Plus aria-hidden="true" />
                                        {{
                                            t(
                                                'tasks.detail.maintenance.newExpense',
                                            )
                                        }}
                                    </Link>
                                </Button>
                            </section>
                        </aside>
                    </div>
                </TabsContent>

                <TabsContent value="intervention" class="mt-2">
                    <div class="grid gap-5 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.checklistTitle',
                                        )
                                    }}
                                </h2>
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.checklistCount',
                                            {
                                                count: checklistSteps.length,
                                            },
                                        )
                                    }}
                                </span>
                            </div>
                            <p
                                v-if="checklistSteps.length === 0"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t('tasks.detail.maintenance.checklistEmpty')
                                }}
                            </p>
                            <ol v-else class="flex flex-col gap-2">
                                <li
                                    v-for="(step, index) in checklistSteps"
                                    :key="step.id"
                                    class="flex items-start justify-between gap-3 rounded-md border border-border bg-background p-3"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{ index + 1 }}. {{ step.title }}
                                        </p>
                                        <p
                                            v-if="step.instructions"
                                            class="font-body text-body-sm text-muted-foreground"
                                        >
                                            {{ step.instructions }}
                                        </p>
                                        <p
                                            v-if="
                                                step.assigned_member_id ||
                                                step.estimated_minutes
                                            "
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                [
                                                    step.assigned_member_id
                                                        ? memberLabel(
                                                              t,
                                                              step.assigned_member_id,
                                                              options.members,
                                                          )
                                                        : '',
                                                    step.estimated_minutes
                                                        ? formatMinutes(
                                                              t,
                                                              step.estimated_minutes,
                                                          )
                                                        : '',
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')
                                            }}
                                        </p>
                                    </div>
                                    <Badge
                                        variant="secondary"
                                        :class="
                                            step.is_required
                                                ? 'bg-accent text-accent-foreground'
                                                : 'bg-secondary text-secondary-foreground'
                                        "
                                    >
                                        {{
                                            step.is_required
                                                ? t(
                                                      'tasks.form.checklist.requiredBadge',
                                                  )
                                                : t('tasks.common.optional')
                                        }}
                                    </Badge>
                                </li>
                            </ol>
                        </section>

                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t(
                                        'tasks.detail.maintenance.technicalMeasurements',
                                    )
                                }}
                            </h2>
                            <div
                                v-if="
                                    task.expected_measurement_label ||
                                    task.expected_measurement_value ||
                                    task.expected_measurement_unit
                                "
                                class="grid gap-2 rounded-md border border-border bg-background p-3 sm:grid-cols-3"
                            >
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.detail.maintenance.expectedMeasurement',
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            task.expected_measurement_label ??
                                            '—'
                                        }}
                                    </span>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.form.maintenance.measurementValue',
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            task.expected_measurement_value ??
                                            '—'
                                        }}
                                    </span>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.form.maintenance.measurementUnit',
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            task.expected_measurement_unit ??
                                            '—'
                                        }}
                                    </span>
                                </div>
                            </div>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t(
                                        'tasks.detail.maintenance.measurementsEmpty',
                                    )
                                }}
                            </p>
                            <p
                                v-if="task.measurement_mandatory"
                                class="font-caption text-caption text-warning-foreground"
                            >
                                {{
                                    t(
                                        'tasks.form.maintenance.measurementMandatory',
                                    )
                                }}
                            </p>
                            <div class="flex flex-col gap-1">
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('tasks.detail.maintenance.recurrence')
                                    }}
                                </span>
                                <span
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ recurrenceSummary }}
                                </span>
                            </div>
                        </section>
                    </div>
                </TabsContent>

                <TabsContent value="resources" class="mt-2">
                    <div class="grid gap-5 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t(
                                        'tasks.detail.maintenance.inventoryElements',
                                    )
                                }}
                            </h2>
                            <div
                                v-if="task.inventory_item"
                                class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ task.inventory_item.name }}
                                </span>
                                <span
                                    v-if="task.inventory_item.serial_number"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.serialNumber',
                                            {
                                                serial: task.inventory_item
                                                    .serial_number,
                                            },
                                        )
                                    }}
                                </span>
                                <span
                                    v-if="task.inventory_item.code"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ task.inventory_item.code }}
                                </span>
                            </div>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('tasks.detail.maintenance.noEquipment') }}
                            </p>
                            <div
                                v-if="task.location"
                                class="flex items-center gap-2 font-body text-body-sm text-foreground"
                            >
                                <MapPin
                                    class="size-4 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                {{
                                    task.location.breadcrumb_names?.length
                                        ? task.location.breadcrumb_names.join(
                                              ' > ',
                                          )
                                        : task.location.name
                                }}
                            </div>
                            <Button
                                v-if="inventoryHref"
                                as-child
                                variant="outline"
                                size="sm"
                                class="w-fit"
                            >
                                <Link :href="inventoryHref">
                                    <Package aria-hidden="true" />
                                    {{
                                        t(
                                            'tasks.detail.maintenance.locationAccess',
                                        )
                                    }}
                                </Link>
                            </Button>
                        </section>

                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('tasks.detail.maintenance.materialsTitle')
                                }}
                            </h2>
                            <p
                                v-if="materialsList.length === 0"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t('tasks.detail.maintenance.materialsEmpty')
                                }}
                            </p>
                            <ul v-else class="flex flex-col gap-2">
                                <li
                                    v-for="(material, index) in materialsList"
                                    :key="material.id ?? `material-${index}`"
                                    class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ material.name }} ({{
                                                material.quantity
                                            }}
                                            {{ material.unit ?? '' }})
                                        </p>
                                    </div>
                                    <Badge
                                        variant="secondary"
                                        :class="
                                            material.available === false
                                                ? 'text-destructive'
                                                : 'bg-accent text-accent-foreground'
                                        "
                                    >
                                        {{
                                            material.available === false
                                                ? t(
                                                      'tasks.detail.maintenance.stockMissing',
                                                  )
                                                : t(
                                                      'tasks.detail.maintenance.stockAvailable',
                                                  )
                                        }}
                                    </Badge>
                                </li>
                            </ul>
                        </section>
                    </div>
                </TabsContent>

                <TabsContent value="expenses" class="mt-2">
                    <div class="grid gap-5 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <div class="flex items-center gap-2">
                                <Wallet
                                    class="size-4 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.budgetTitle',
                                        )
                                    }}
                                </h2>
                            </div>
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.budgetEstimate',
                                        )
                                    }}
                                </span>
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        task.budget_minor !== null &&
                                        task.budget_minor !== undefined
                                            ? formatTaskMoney(
                                                  task.budget_minor,
                                                  task.currency ?? 'EUR',
                                                  locale,
                                              )
                                            : '—'
                                    }}
                                </span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.lastIntervention',
                                        )
                                    }}
                                </span>
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        maintenanceOccurrences[0]
                                            ?.real_cost_minor !== null &&
                                        maintenanceOccurrences[0]
                                            ?.real_cost_minor !== undefined
                                            ? formatTaskMoney(
                                                  maintenanceOccurrences[0]
                                                      .real_cost_minor,
                                                  maintenanceOccurrences[0]
                                                      .currency ?? 'EUR',
                                                  locale,
                                              )
                                            : '—'
                                    }}
                                </span>
                            </div>
                            <div
                                class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.linkedExpense',
                                        )
                                    }}
                                </span>
                                <template v-if="task.economic_transaction">
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ task.economic_transaction.title }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            formatTaskMoney(
                                                task.economic_transaction
                                                    .amount_minor,
                                                task.economic_transaction
                                                    .currency,
                                                locale,
                                            )
                                        }}
                                    </span>
                                </template>
                                <span
                                    v-else
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.noLinkedExpense',
                                        )
                                    }}
                                </span>
                            </div>
                            <Button
                                v-if="task.economic_transaction_id"
                                as-child
                                variant="outline"
                                size="sm"
                                class="w-fit"
                            >
                                <a
                                    :href="`/households/${household.id}/economy/${task.economic_transaction_id}`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink aria-hidden="true" />
                                    {{
                                        t(
                                            'tasks.detail.maintenance.viewExpense',
                                        )
                                    }}
                                </a>
                            </Button>
                        </section>

                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('tasks.detail.maintenance.documentsTitle')
                                }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t(
                                        'tasks.detail.maintenance.documentsDescription',
                                    )
                                }}
                            </p>
                            <p
                                v-if="documentsList.length === 0"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t('tasks.detail.maintenance.documentsEmpty')
                                }}
                            </p>
                            <ul v-else class="flex flex-col gap-2">
                                <li
                                    v-for="document in documentsList"
                                    :key="document.id"
                                    class="flex items-center justify-between gap-2 rounded-md border border-border bg-background p-3"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-2"
                                    >
                                        <FileText
                                            class="size-4 shrink-0 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <div class="min-w-0">
                                            <p
                                                class="truncate font-label text-label-md text-foreground"
                                            >
                                                {{ documentLabel(document) }}
                                            </p>
                                            <p
                                                class="font-caption text-caption text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        `tasks.documentKinds.${document.kind}`,
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                    <Button
                                        v-if="document.file_url"
                                        as-child
                                        variant="outline"
                                        size="xs"
                                    >
                                        <a
                                            :href="document.file_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            {{
                                                t(
                                                    'tasks.form.documents.openFile',
                                                )
                                            }}
                                        </a>
                                    </Button>
                                </li>
                            </ul>
                        </section>
                    </div>
                </TabsContent>

                <TabsContent value="history" class="mt-2">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.detail.maintenance.historyTitle') }}
                        </h2>
                        <p
                            v-if="maintenanceOccurrences.length === 0"
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('tasks.detail.maintenance.historyEmpty') }}
                        </p>
                        <ul v-else class="flex flex-col gap-2">
                            <li
                                v-for="occurrence in maintenanceOccurrences"
                                :key="occurrence.id"
                                class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ occurrenceDate(occurrence) }}
                                        —
                                        {{ occurrence.title ?? task.title }}
                                    </span>
                                    <Badge
                                        variant="secondary"
                                        class="bg-accent text-accent-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.detail.maintenance.historyCompleted',
                                            )
                                        }}
                                    </Badge>
                                </div>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.historyMeta',
                                            {
                                                performer:
                                                    occurrencePerformer(
                                                        occurrence,
                                                    ),
                                                duration:
                                                    occurrence.real_duration_minutes
                                                        ? formatMinutes(
                                                              t,
                                                              occurrence.real_duration_minutes,
                                                          )
                                                        : '—',
                                                cost:
                                                    occurrence.real_cost_minor !==
                                                        null &&
                                                    occurrence.real_cost_minor !==
                                                        undefined
                                                        ? formatTaskMoney(
                                                              occurrence.real_cost_minor,
                                                              occurrence.currency ??
                                                                  'EUR',
                                                              locale,
                                                          )
                                                        : '—',
                                            },
                                        )
                                    }}
                                </p>
                                <p
                                    v-if="
                                        occurrence.measurements &&
                                        Object.keys(occurrence.measurements)
                                            .length > 0
                                    "
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        Object.entries(occurrence.measurements)
                                            .map(
                                                ([key, value]) =>
                                                    `${key}: ${formatMeasurementValue(value)}`,
                                            )
                                            .join(' · ')
                                    }}
                                </p>
                                <p
                                    v-if="occurrence.result"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ resultText(occurrence.result) }}
                                </p>
                            </li>
                        </ul>
                    </section>
                </TabsContent>
            </Tabs>

            <CompleteTaskModal
                v-model:open="completeOpen"
                :household-id="household.id"
                :task-id="task.id"
                :occurrence-id="occurrence?.id ?? null"
                :task-title="task.title"
                :default-date="activeDueDate"
            />

            <RescheduleModal
                v-model:open="rescheduleOpen"
                :household-id="household.id"
                :task-id="task.id"
                :occurrence-id="occurrence?.id ?? null"
                :task-title="task.title"
                :initial-date="activeDueDate"
                :initial-time="activeDueTime"
            />

            <ReassignModal
                v-model:open="reassignOpen"
                :household-id="household.id"
                :task-id="task.id"
                :task-title="task.title"
                :members="options.members"
                :current-member-id="task.assigned_member_id ?? null"
            />

            <TaskConfirmDialog
                v-model:open="cancelOpen"
                :title="t('tasks.detail.cancelConfirm.title')"
                :description="
                    t('tasks.detail.cancelConfirm.description', {
                        title: task.title,
                    })
                "
                :confirm-label="t('tasks.detail.actions.cancelTask')"
                :url="
                    taskDestroy.url({ household: household.id, task: task.id })
                "
                method="delete"
                destructive
            />
        </template>
    </TasksSubpageHeader>
</template>
