<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ExternalLink,
    Package,
    Pause,
    Play,
    Trash2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import TaskMeasurementRows from '@/components/tasks/TaskMeasurementRows.vue';
import type { MeasurementRow } from '@/components/tasks/TaskMeasurementRows.vue';
import TaskPhotoUpload from '@/components/tasks/TaskPhotoUpload.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Progress } from '@/components/ui/progress';
import { Textarea } from '@/components/ui/textarea';
import {
    executionDraftKey,
    formatMinutes,
    memberLabel,
    occurrenceStatusLabel,
    performTaskAction,
    readExecutionDraft,
    writeExecutionDraft,
} from '@/lib/tasks';
import {
    complete as executionComplete,
    pause as executionPause,
    resume as executionResume,
    start as executionStart,
} from '@/routes/households/tasks/executions';
import { show as finalizeShow } from '@/routes/households/tasks/executions/finalize';
import { create as incidentCreate } from '@/routes/households/tasks/incidents';
import type {
    TaskBreadcrumb,
    TaskFormOptions,
    TaskIncidentSummary,
    TaskMaterial,
    TaskOccurrencePhoto,
    TaskOccurrenceRecord,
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
    task: TaskRecord;
    occurrence: TaskOccurrenceRecord | null;
    progress: TaskProgress;
    materials: TaskMaterial[];
    incident_options: TaskIncidentSummary[];
    inventory_item_url: string | null;
    options: TaskFormOptions;
}>();

const { t, locale } = useI18n();
const actionProcessing = ref(false);
const uploadProcessing = ref(false);
const saveState = ref<'idle' | 'saving' | 'saved' | 'error'>('idle');
const notes = ref(props.occurrence?.notes ?? '');
const measurements = ref<MeasurementRow[]>(
    Object.entries(props.occurrence?.measurements ?? {}).map(
        ([label, value]) => ({
            label,
            value: String(value ?? ''),
        }),
    ),
);
const photos = ref<File[]>([]);
let initialized = false;
let pendingSave = false;

const isMaintenance = computed(() => props.task.kind === 'maintenance');
const occurrenceStatus = computed(
    () =>
        props.occurrence?.status ??
        props.progress.occurrence_status ??
        'pending',
);
const occurrenceId = computed(
    () => props.occurrence?.id ?? props.progress.occurrence_id ?? null,
);
const draftKey = computed(() =>
    executionDraftKey(props.task.id, occurrenceId.value),
);
const savedPhotos = computed<TaskOccurrencePhoto[]>(
    () => props.occurrence?.photos ?? [],
);
const progressUrl = computed(
    () =>
        `/households/${props.household.id}/tasks/executions/${props.task.id}/progress`,
);
const photoStoreUrl = computed(
    () =>
        `/households/${props.household.id}/tasks/executions/${props.task.id}/photos`,
);

const statusLabel = computed(() => {
    if (occurrenceStatus.value === 'in_progress') {
        return t('tasks.execution.inProgress');
    }

    if (occurrenceStatus.value === 'paused') {
        return t('tasks.execution.paused');
    }

    return occurrenceStatusLabel(t, occurrenceStatus.value);
});

const startedTime = computed(() => {
    if (!props.occurrence?.started_at) {
        return '';
    }

    const date = new Date(props.occurrence.started_at);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    try {
        return new Intl.DateTimeFormat(locale.value, {
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    } catch {
        return props.occurrence.started_at.slice(11, 16);
    }
});

const startedAgo = computed(() => {
    if (!props.occurrence?.started_at) {
        return '';
    }

    const started = new Date(props.occurrence.started_at).getTime();

    if (Number.isNaN(started)) {
        return '';
    }

    const minutes = Math.max(0, Math.round((Date.now() - started) / 60000));

    return t('tasks.execution.startedAgo', {
        minutes: formatMinutes(t, minutes),
    });
});

const subtitle = computed(() => {
    const parts: string[] = [];

    if (occurrenceStatus.value === 'in_progress' && startedTime.value) {
        parts.push(t('tasks.execution.startedAt', { time: startedTime.value }));

        if (startedAgo.value) {
            parts.push(startedAgo.value);
        }
    } else if (occurrenceStatus.value !== 'pending') {
        parts.push(statusLabel.value);
    }

    parts.push(
        `${t('tasks.execution.responsible')}: ${
            props.occurrence?.assigned_member_name ??
            memberLabel(
                t,
                props.occurrence?.assigned_member_id ??
                    props.task.assigned_member_id,
                props.options.members,
            )
        }`,
    );

    if (props.task.location?.name) {
        parts.push(
            props.task.location.breadcrumb_names?.length
                ? props.task.location.breadcrumb_names.join(' > ')
                : props.task.location.name,
        );
    }

    return parts.join(' · ');
});

const steps = computed<TaskProgressStep[]>(() => {
    const groups = props.progress.groups;

    return [...groups.in_progress, ...groups.pending, ...groups.completed].sort(
        (a, b) => (a.position ?? 0) - (b.position ?? 0),
    );
});

const effectiveSteps = computed(() => steps.value);

const completedCount = computed(
    () => effectiveSteps.value.filter((step) => step.completed).length,
);

const totalCount = computed(
    () => effectiveSteps.value.length || props.progress.total,
);

const percent = computed(() =>
    totalCount.value > 0
        ? Math.round((completedCount.value / totalCount.value) * 100)
        : 0,
);

function isStepDone(step: TaskProgressStep): boolean {
    return step.completed;
}

function toggleStep(step: TaskProgressStep): void {
    if (!props.can.write) {
        return;
    }

    router.post(
        `/households/${props.household.id}/tasks/executions/${props.task.id}/steps/${step.id}`,
        {
            occurrence_id: occurrenceId.value,
            completed: !step.completed,
        },
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.execution.errors.generic'));
            },
        },
    );
}

function stepMeta(step: TaskProgressStep): string {
    const parts: string[] = [];

    if (step.assigned_member_name) {
        parts.push(step.assigned_member_name);
    } else if (step.assigned_member_id) {
        parts.push(
            memberLabel(t, step.assigned_member_id, props.options.members),
        );
    }

    if (step.estimated_minutes) {
        parts.push(formatMinutes(t, step.estimated_minutes));
    }

    return parts.join(' · ');
}

const inventoryHref = computed(() => props.inventory_item_url ?? null);

const incidentUrl = computed(() =>
    incidentCreate.url(props.household.id, {
        query: {
            ...(props.task.inventory_item_id
                ? { inventory_item_id: props.task.inventory_item_id }
                : {}),
            ...(props.task.location_id
                ? { location_id: props.task.location_id }
                : {}),
        },
    }),
);

const finalizeUrl = computed(() =>
    finalizeShow.url(
        { household: props.household.id, task: props.task.id },
        {
            query: props.occurrence?.id
                ? { occurrence_id: props.occurrence.id }
                : {},
        },
    ),
);

const startUrl = computed(() =>
    executionStart.url({ household: props.household.id, task: props.task.id }),
);
const pauseUrl = computed(() =>
    executionPause.url({ household: props.household.id, task: props.task.id }),
);
const resumeUrl = computed(() =>
    executionResume.url({ household: props.household.id, task: props.task.id }),
);
const completeUrl = computed(() =>
    executionComplete.url({
        household: props.household.id,
        task: props.task.id,
    }),
);

function postAction(url: string, onFinish?: () => void): void {
    actionProcessing.value = true;
    router.post(
        url,
        { occurrence_id: occurrenceId.value },
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.execution.errors.generic'));
            },
            onFinish: () => {
                actionProcessing.value = false;
                onFinish?.();
            },
        },
    );
}

function completeTask(): void {
    actionProcessing.value = true;
    router.post(
        completeUrl.value,
        {
            occurrence_id: occurrenceId.value,
            notes: notes.value.trim() || null,
        },
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.execution.errors.generic'));
            },
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
}

const materialList = computed(() => props.materials);

let persistTimer: ReturnType<typeof setTimeout> | undefined;
let uploadInFlight = false;

function measurementsPayload(): Record<string, string> {
    const payload: Record<string, string> = {};

    for (const row of measurements.value) {
        const label = row.label.trim();
        const value = row.value.trim();

        if (label !== '' && value !== '') {
            payload[label] = value;
        }
    }

    return payload;
}

function persistDraft(): void {
    writeExecutionDraft(draftKey.value, {
        measurements: measurements.value.map((row) => ({ ...row })),
        notes: notes.value,
        photos: [],
    });
}

async function persistProgress(): Promise<void> {
    if (!props.can.write || !pendingSave) {
        return;
    }

    pendingSave = false;
    clearTimeout(persistTimer);
    persistTimer = undefined;
    saveState.value = 'saving';

    const result = await performTaskAction(progressUrl.value, 'post', {
        occurrence_id: occurrenceId.value,
        measurements: measurementsPayload(),
        notes: notes.value.trim() === '' ? null : notes.value,
    });

    if (result.ok) {
        saveState.value = 'saved';
    } else {
        saveState.value = 'error';
        toast.error(t('tasks.execution.errors.generic'));
    }
}

function schedulePersist(): void {
    if (!props.can.write) {
        return;
    }

    pendingSave = true;
    clearTimeout(persistTimer);
    persistTimer = setTimeout(() => {
        void persistProgress();
    }, 500);
}

watch(
    [measurements, notes],
    () => {
        if (!initialized) {
            return;
        }

        persistDraft();
        schedulePersist();
    },
    { deep: true },
);

watch(photos, (files) => {
    if (!props.can.write || files.length === 0 || uploadInFlight) {
        return;
    }

    uploadInFlight = true;
    uploadProcessing.value = true;
    router.post(
        photoStoreUrl.value,
        {
            occurrence_id: occurrenceId.value,
            photos: files,
        },
        {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                photos.value = [];
            },
            onError: () => {
                toast.error(t('tasks.execution.errors.generic'));
            },
            onFinish: () => {
                uploadInFlight = false;
                uploadProcessing.value = false;
            },
        },
    );
});

function deletePhoto(photo: TaskOccurrencePhoto): void {
    if (!props.can.write) {
        return;
    }

    router.delete(
        `/households/${props.household.id}/tasks/executions/${props.task.id}/photos/${photo.id}`,
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.execution.errors.generic'));
            },
        },
    );
}

onMounted(() => {
    const draft = readExecutionDraft(draftKey.value);
    let restored = false;

    if (draft) {
        if (
            draft.measurements.length > 0 &&
            measurements.value.every(
                (row) => row.label === '' && row.value === '',
            )
        ) {
            measurements.value = draft.measurements;
            restored = true;
        }

        if (draft.notes && notes.value === '') {
            notes.value = draft.notes;
            restored = true;
        }
    }

    initialized = true;

    if (restored) {
        schedulePersist();
    }
});

onBeforeUnmount(() => {
    if (persistTimer && pendingSave) {
        void persistProgress();
    }

    clearTimeout(persistTimer);
});
</script>

<template>
    <Head :title="`${task.title} · ${t('tasks.execution.title')}`" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="`/households/${household.id}/tasks/${task.id}`"
        :back-label="t('tasks.common.back')"
        :title="task.title"
        :subtitle="subtitle"
    >
        <template #badge>
            <Badge
                variant="secondary"
                :class="
                    occurrenceStatus === 'in_progress'
                        ? 'bg-primary/15 text-primary'
                        : occurrenceStatus === 'paused'
                          ? 'bg-warning/20 text-warning-foreground'
                          : 'bg-secondary text-secondary-foreground'
                "
            >
                {{ statusLabel }}
            </Badge>
        </template>

        <template #actions>
            <template v-if="can.write">
                <Button
                    v-if="occurrenceStatus === 'pending'"
                    type="button"
                    :disabled="actionProcessing"
                    @click="postAction(startUrl)"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.execution.start') }}
                </Button>
                <Button
                    v-else-if="occurrenceStatus === 'in_progress'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="postAction(pauseUrl)"
                >
                    <Pause aria-hidden="true" />
                    {{ t('tasks.execution.pause') }}
                </Button>
                <Button
                    v-else-if="occurrenceStatus === 'paused'"
                    type="button"
                    variant="outline"
                    :disabled="actionProcessing"
                    @click="postAction(resumeUrl)"
                >
                    <Play aria-hidden="true" />
                    {{ t('tasks.execution.resume') }}
                </Button>

                <Button v-if="isMaintenance" as-child>
                    <Link :href="finalizeUrl">
                        <CheckCircle2 aria-hidden="true" />
                        {{ t('tasks.execution.finishIntervention') }}
                    </Link>
                </Button>
                <Button
                    v-else
                    type="button"
                    :disabled="actionProcessing"
                    @click="completeTask"
                >
                    <CheckCircle2 aria-hidden="true" />
                    {{ t('tasks.execution.completeTask') }}
                </Button>
            </template>
        </template>

        <p
            v-if="!occurrence"
            class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('tasks.execution.noOccurrence') }}
        </p>

        <div class="grid grid-cols-12 items-start gap-5">
            <div class="col-span-12 flex flex-col gap-5 lg:col-span-8">
                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.execution.progressTitle') }}
                        </h2>
                        <span
                            class="font-label text-label-md text-primary tabular-nums"
                        >
                            {{
                                t('tasks.execution.progressCount', {
                                    completed: completedCount,
                                    total: totalCount,
                                    percent,
                                })
                            }}
                        </span>
                    </div>
                    <Progress :value="percent" />
                    <p
                        v-if="effectiveSteps.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.execution.stepsEmpty') }}
                    </p>
                    <ol v-else class="flex flex-col gap-2">
                        <li
                            v-for="(step, index) in effectiveSteps"
                            :key="step.id"
                            class="flex items-start gap-3 rounded-md border border-border bg-background p-3"
                        >
                            <Checkbox
                                :model-value="isStepDone(step)"
                                :disabled="!can.write"
                                :aria-label="step.title"
                                @update:model-value="() => toggleStep(step)"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    class="font-label text-label-md text-foreground"
                                    :class="
                                        isStepDone(step)
                                            ? 'line-through opacity-60'
                                            : ''
                                    "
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
                                    v-if="stepMeta(step)"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ stepMeta(step) }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>

                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.execution.measurementNotesTitle') }}
                    </h2>
                    <TaskMeasurementRows
                        v-model="measurements"
                        :label-placeholder="
                            t('tasks.execution.measurementLabel')
                        "
                        :value-placeholder="
                            t('tasks.execution.measurementValue')
                        "
                    />
                    <div class="grid gap-1.5">
                        <label
                            for="execution-notes"
                            class="font-label text-label-md text-foreground"
                        >
                            {{ t('tasks.execution.notesLabel') }}
                        </label>
                        <Textarea
                            id="execution-notes"
                            v-model="notes"
                            rows="3"
                            maxlength="5000"
                            :placeholder="t('tasks.execution.notesPlaceholder')"
                        />
                    </div>

                    <p
                        v-if="saveState !== 'idle'"
                        class="font-caption text-caption"
                        :class="
                            saveState === 'error'
                                ? 'text-destructive'
                                : 'text-muted-foreground'
                        "
                    >
                        {{
                            saveState === 'saving'
                                ? t('tasks.execution.saving')
                                : saveState === 'saved'
                                  ? t('tasks.execution.saved')
                                  : t('tasks.execution.saveError')
                        }}
                    </p>

                    <div class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('tasks.execution.photoTitle') }}
                        </span>
                        <p
                            v-if="savedPhotos.length === 0"
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('tasks.execution.savedPhotosEmpty') }}
                        </p>
                        <div
                            v-else
                            class="grid grid-cols-2 gap-3 sm:grid-cols-3"
                        >
                            <div
                                v-for="photo in savedPhotos"
                                :key="photo.id"
                                class="relative overflow-hidden rounded-md border border-border"
                            >
                                <a
                                    v-if="photo.url"
                                    :href="photo.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <img
                                        :src="photo.url"
                                        :alt="
                                            photo.original_filename ?? 'photo'
                                        "
                                        class="h-24 w-full object-cover"
                                    />
                                </a>
                                <Button
                                    v-if="can.write"
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="absolute top-1 right-1 bg-background/80"
                                    :aria-label="
                                        t('tasks.execution.deletePhoto')
                                    "
                                    @click="deletePhoto(photo)"
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                        <TaskPhotoUpload
                            v-model="photos"
                            :drop-label="t('tasks.execution.addPhoto')"
                            :hint-label="t('tasks.execution.photoHint')"
                        />
                        <p
                            v-if="uploadProcessing"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.execution.uploadingPhoto') }}
                        </p>
                    </div>

                    <div>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="incidentUrl">
                                <AlertTriangle aria-hidden="true" />
                                {{ t('tasks.execution.detectedIncident') }}
                            </Link>
                        </Button>
                    </div>
                </section>
            </div>

            <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.execution.equipmentTitle') }}
                    </h2>
                    <template v-if="task.inventory_item">
                        <div class="flex items-center gap-2">
                            <Package
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ task.inventory_item.name }}
                            </span>
                        </div>
                        <p
                            v-if="task.location"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                task.location.breadcrumb_names?.length
                                    ? task.location.breadcrumb_names.join(' > ')
                                    : task.location.name
                            }}
                        </p>
                        <Button
                            v-if="inventoryHref"
                            as-child
                            variant="outline"
                            size="sm"
                            class="w-fit"
                        >
                            <Link :href="inventoryHref">
                                <ExternalLink aria-hidden="true" />
                                {{ t('tasks.execution.openInventory') }}
                            </Link>
                        </Button>
                    </template>
                    <p
                        v-else
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.execution.noEquipment') }}
                    </p>
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.execution.materialsTitle') }}
                    </h2>
                    <p
                        v-if="materialList.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.execution.materialsEmpty') }}
                    </p>
                    <ul v-else class="flex flex-col gap-2">
                        <li
                            v-for="(material, index) in materialList"
                            :key="material.id ?? `material-${index}`"
                            class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3"
                        >
                            <span class="min-w-0">
                                <span
                                    class="block truncate font-label text-label-md text-foreground"
                                >
                                    {{ material.name }} ({{ material.quantity }}
                                    {{ material.unit ?? '' }})
                                </span>
                            </span>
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
                                        ? t('tasks.execution.stockMissing')
                                        : t('tasks.execution.stockAvailable')
                                }}
                            </Badge>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </TasksSubpageHeader>
</template>
