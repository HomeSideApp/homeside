<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    ExternalLink,
    MapPin,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import ResolveIncidentModal from '@/components/tasks/ResolveIncidentModal.vue';
import TaskCommentsThread from '@/components/tasks/TaskCommentsThread.vue';
import TaskConfirmDialog from '@/components/tasks/TaskConfirmDialog.vue';
import TaskPhotoUpload from '@/components/tasks/TaskPhotoUpload.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    formatDocumentSize,
    formatTaskDate,
    formatTaskDateTime,
    formatTaskMoney,
    incidentSeverityLabel,
    maintenanceTypeLabel,
    operationalStatusLabel,
    taskPriorityLabel,
    taskStateLabel,
} from '@/lib/tasks';
import {
    create as taskCreate,
    show as taskShow,
} from '@/routes/households/tasks';
import {
    destroy as incidentDestroy,
    edit as incidentEdit,
    index as incidentsIndex,
} from '@/routes/households/tasks/incidents';
import type {
    IncidentRecord,
    TaskBreadcrumb,
    TaskComment,
    TaskFormOptions,
    TaskIncidentTask,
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
    incident: IncidentRecord;
    comments: TaskComment[];
    linkable_tasks: TaskIncidentTask[];
    options: TaskFormOptions;
}>();

const { t, locale } = useI18n();
const resolveOpen = ref(false);
const deleteOpen = ref(false);
const pendingPhotos = ref<File[]>([]);
const photoUploading = ref(false);
const selectedLinkTaskId = ref('');
let photoUploadInFlight = false;

const photoStoreUrl = computed(
    () =>
        `/households/${props.household.id}/tasks/incidents/${props.incident.id}/photos`,
);

watch(pendingPhotos, (files) => {
    if (!props.can.write || files.length === 0 || photoUploadInFlight) {
        return;
    }

    photoUploadInFlight = true;
    photoUploading.value = true;
    router.post(
        photoStoreUrl.value,
        { photos: files },
        {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                pendingPhotos.value = [];
            },
            onError: () => {
                toast.error(t('tasks.incidents.detail.photoError'));
            },
            onFinish: () => {
                photoUploadInFlight = false;
                photoUploading.value = false;
            },
        },
    );
});

function deleteIncidentPhoto(photoId: string): void {
    if (!props.can.write) {
        return;
    }

    router.delete(
        `/households/${props.household.id}/tasks/incidents/${props.incident.id}/photos/${photoId}`,
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.incidents.detail.photoError'));
            },
        },
    );
}

function linkTask(): void {
    if (!props.can.write || !selectedLinkTaskId.value) {
        return;
    }

    router.post(
        `/households/${props.household.id}/tasks/incidents/${props.incident.id}/tasks`,
        { task_id: selectedLinkTaskId.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedLinkTaskId.value = '';
            },
            onError: () => {
                toast.error(t('tasks.incidents.detail.linkTaskError'));
            },
        },
    );
}

function unlinkTask(taskId: string): void {
    if (!props.can.write) {
        return;
    }

    router.delete(
        `/households/${props.household.id}/tasks/incidents/${props.incident.id}/tasks/${taskId}`,
        {
            preserveScroll: true,
            onError: () => {
                toast.error(t('tasks.incidents.detail.linkTaskError'));
            },
        },
    );
}

const title = computed(
    () => `${props.incident.display_number} · ${props.incident.title}`,
);

const subtitle = computed(() => {
    const detected = t('tasks.incidents.detail.detectedOn', {
        date: formatTaskDate(props.incident.detected_on, locale.value),
    });
    const severity = t('tasks.incidents.detail.severity', {
        severity: incidentSeverityLabel(t, props.incident.severity),
    });
    const parts = [detected, severity];

    if (props.incident.is_open) {
        parts.push(t('tasks.incidents.detail.confirmationNote'));
    }

    return parts.join(' · ');
});

const editHref = computed(() =>
    incidentEdit.url({
        household: props.household.id,
        incident: props.incident.id,
    }),
);

const inventoryHref = computed(() =>
    props.incident.inventory_item_id
        ? `/households/${props.household.id}/inventory/items/${props.incident.inventory_item_id}`
        : null,
);

const lockedTasks = computed(() => props.incident.tasks ?? []);

const correctiveTaskHref = computed(() =>
    taskCreate.url(props.household.id, {
        query: {
            ...(props.incident.inventory_item_id
                ? { inventory_item_id: props.incident.inventory_item_id }
                : {}),
            ...(props.incident.location_id
                ? { location_id: props.incident.location_id }
                : {}),
            incident_id: props.incident.id,
            kind: 'maintenance',
            category: 'maintenance',
        },
    }),
);

const statusHistory = computed(() =>
    [...(props.incident.status_history ?? [])].sort((a, b) =>
        (b.created_at ?? '').localeCompare(a.created_at ?? ''),
    ),
);

const canDelete = computed(
    () =>
        props.can.write &&
        props.incident.is_open &&
        lockedTasks.value.length === 0,
);

function operationalClass(status: string): string {
    if (status === 'out_of_service') {
        return 'text-destructive';
    }

    if (status === 'partial') {
        return 'text-warning-foreground';
    }

    return 'bg-accent text-accent-foreground';
}

function taskUrl(taskId: string): string {
    return taskShow.url({
        household: props.household.id,
        task: taskId,
    });
}

function historyEntryLabel(entry: {
    status?: string | null;
    operational_status?: string | null;
}): string {
    if (entry.operational_status) {
        return operationalStatusLabel(t, entry.operational_status);
    }

    if (entry.status === 'resolved') {
        return t('tasks.incidentStatuses.resolved');
    }

    if (entry.status === 'open') {
        return t('tasks.incidentStatuses.open');
    }

    return '—';
}

function photoMeta(photo: { size?: number | null }): string {
    return photo.size ? formatDocumentSize(photo.size) : '';
}
</script>

<template>
    <Head :title="title" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="incidentsIndex.url(household.id)"
        :back-label="t('tasks.incidents.detail.back')"
        :title="title"
        :subtitle="subtitle"
    >
        <template #badge>
            <Badge
                variant="secondary"
                :class="operationalClass(incident.operational_status)"
            >
                {{ operationalStatusLabel(t, incident.operational_status) }}
            </Badge>
            <Badge
                variant="secondary"
                :class="
                    incident.severity === 'critical' ||
                    incident.severity === 'high'
                        ? 'text-destructive'
                        : incident.severity === 'medium'
                          ? 'text-warning-foreground'
                          : 'bg-secondary text-secondary-foreground'
                "
            >
                {{ incidentSeverityLabel(t, incident.severity) }}
            </Badge>
            <Badge
                variant="outline"
                :class="
                    incident.is_open
                        ? 'text-warning-foreground'
                        : 'text-primary'
                "
            >
                {{
                    incident.is_open
                        ? t('tasks.incidentStatuses.open')
                        : t('tasks.incidentStatuses.resolved')
                }}
            </Badge>
        </template>

        <template #actions>
            <Button
                v-if="can.write && incident.is_open"
                type="button"
                @click="resolveOpen = true"
            >
                <CheckCircle2 aria-hidden="true" />
                {{ t('tasks.incidents.detail.resolveAction') }}
            </Button>
            <Button v-if="can.write" as-child variant="outline">
                <Link :href="editHref">
                    <Pencil aria-hidden="true" />
                    {{ t('tasks.incidents.detail.edit') }}
                </Link>
            </Button>
            <Button
                v-if="canDelete"
                type="button"
                variant="destructive"
                size="icon-sm"
                :aria-label="t('tasks.incidents.detail.delete')"
                :title="t('tasks.incidents.detail.delete')"
                @click="deleteOpen = true"
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </template>

        <section
            v-if="!incident.is_open"
            class="flex flex-col gap-2 rounded-lg border border-primary/30 bg-primary/5 p-4"
        >
            <div class="flex flex-wrap items-center gap-2">
                <CheckCircle2 class="size-4 text-primary" aria-hidden="true" />
                <span class="font-label text-label-md text-foreground">
                    {{
                        incident.resolved_by_name
                            ? t('tasks.incidents.detail.resolvedBy', {
                                  name: incident.resolved_by_name,
                              })
                            : t('tasks.incidentStatuses.resolved')
                    }}
                </span>
                <span
                    v-if="incident.resolved_at"
                    class="font-caption text-caption text-muted-foreground"
                >
                    ·
                    {{
                        t('tasks.incidents.detail.resolvedAt', {
                            date: formatTaskDateTime(
                                incident.resolved_at,
                                locale,
                            ),
                        })
                    }}
                </span>
            </div>
            <p
                v-if="incident.resolution_notes"
                class="font-body text-body-sm text-foreground"
            >
                {{ incident.resolution_notes }}
            </p>
        </section>

        <div class="grid grid-cols-12 items-start gap-5">
            <div class="col-span-12 flex flex-col gap-5 lg:col-span-8">
                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.incidents.detail.equipmentLocationTitle') }}
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div
                            class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('tasks.history.detail.equipment') }}
                            </span>
                            <template v-if="incident.inventory_item">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ incident.inventory_item.name }}
                                </span>
                                <span
                                    v-if="incident.inventory_item.serial_number"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.detail.maintenance.serialNumber',
                                            {
                                                serial: incident.inventory_item
                                                    .serial_number,
                                            },
                                        )
                                    }}
                                </span>
                                <Button
                                    v-if="inventoryHref"
                                    as-child
                                    variant="outline"
                                    size="xs"
                                    class="mt-1 w-fit"
                                >
                                    <Link :href="inventoryHref">
                                        <ExternalLink aria-hidden="true" />
                                        {{
                                            t(
                                                'tasks.incidents.detail.openInventory',
                                            )
                                        }}
                                    </Link>
                                </Button>
                            </template>
                            <span
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('tasks.incidents.detail.noEquipment') }}
                            </span>
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('tasks.history.detail.location') }}
                            </span>
                            <template v-if="incident.location">
                                <span
                                    class="flex items-center gap-1.5 font-label text-label-md text-foreground"
                                >
                                    <MapPin
                                        class="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    {{
                                        incident.location.breadcrumb_names
                                            ?.length
                                            ? incident.location.breadcrumb_names.join(
                                                  ' > ',
                                              )
                                            : incident.location.name
                                    }}
                                </span>
                            </template>
                            <span
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('tasks.incidents.detail.noLocation') }}
                            </span>
                        </div>
                    </div>
                    <p
                        v-if="incident.description"
                        class="font-body text-body-sm text-foreground"
                    >
                        {{ incident.description }}
                    </p>
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.incidents.detail.photosTitle') }}
                        </h2>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ incident.photos.length }}
                        </span>
                    </div>
                    <p
                        v-if="incident.photos.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.incidents.detail.photosEmpty') }}
                    </p>
                    <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div
                            v-for="photo in incident.photos"
                            :key="photo.id"
                            class="relative flex flex-col overflow-hidden rounded-md border border-border"
                        >
                            <a
                                :href="photo.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex flex-col"
                            >
                                <img
                                    :src="photo.url"
                                    :alt="photo.original_filename ?? 'photo'"
                                    class="h-28 w-full object-cover"
                                />
                                <span
                                    class="truncate px-2 py-1.5 font-caption text-caption text-muted-foreground"
                                >
                                    {{ photo.original_filename ?? 'photo' }}
                                    <template v-if="photoMeta(photo)">
                                        · {{ photoMeta(photo) }}
                                    </template>
                                </span>
                            </a>
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                class="absolute top-1 right-1 bg-background/80"
                                :aria-label="
                                    t('tasks.incidents.detail.deletePhoto')
                                "
                                @click="deleteIncidentPhoto(photo.id)"
                            >
                                <Trash2 aria-hidden="true" />
                            </Button>
                        </div>
                    </div>
                    <div v-if="can.write" class="flex flex-col gap-1.5">
                        <TaskPhotoUpload
                            v-model="pendingPhotos"
                            :drop-label="t('tasks.incidents.detail.addPhoto')"
                            :hint-label="t('tasks.incidents.photosHint')"
                        />
                        <p
                            v-if="photoUploading"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.incidents.detail.uploadingPhoto') }}
                        </p>
                    </div>
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.incidents.detail.linkedTasksTitle') }}
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'tasks.incidents.detail.linkedTasksCount',
                                        { count: lockedTasks.length },
                                    )
                                }}
                            </span>
                        </h2>
                        <Button
                            v-if="can.write"
                            as-child
                            variant="outline"
                            size="sm"
                        >
                            <Link :href="correctiveTaskHref">
                                <Plus aria-hidden="true" />
                                {{
                                    t(
                                        'tasks.incidents.detail.addCorrectiveTask',
                                    )
                                }}
                            </Link>
                        </Button>
                    </div>
                    <div
                        v-if="can.write && linkable_tasks.length > 0"
                        class="flex flex-wrap items-center gap-2 rounded-md border border-dashed border-border bg-background p-3"
                    >
                        <Select v-model="selectedLinkTaskId">
                            <SelectTrigger class="min-w-56 flex-1">
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'tasks.incidents.detail.linkExistingTaskPlaceholder',
                                        )
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="candidate in linkable_tasks"
                                    :key="candidate.id"
                                    :value="candidate.id"
                                >
                                    {{ candidate.title }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            type="button"
                            size="sm"
                            :disabled="!selectedLinkTaskId"
                            @click="linkTask"
                        >
                            {{
                                t(
                                    'tasks.incidents.detail.linkExistingTaskAction',
                                )
                            }}
                        </Button>
                    </div>
                    <p
                        v-if="lockedTasks.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.incidents.detail.linkedTasksEmpty') }}
                    </p>
                    <ol v-else class="flex flex-col gap-2">
                        <li
                            v-for="(linked, index) in lockedTasks"
                            :key="linked.id"
                            class="flex flex-col gap-2 rounded-md border border-border bg-background p-3 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="min-w-0">
                                <p
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ index + 1 }}. {{ linked.title }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    <template v-if="linked.due_date">
                                        {{
                                            t(
                                                'tasks.incidents.detail.taskMeta',
                                                {
                                                    date: formatTaskDate(
                                                        linked.due_date,
                                                        locale,
                                                    ),
                                                },
                                            )
                                        }}
                                    </template>
                                    <template v-if="linked.maintenance_type">
                                        ·
                                        {{
                                            maintenanceTypeLabel(
                                                t,
                                                linked.maintenance_type,
                                            )
                                        }}
                                    </template>
                                    ·
                                    {{ taskPriorityLabel(t, linked.priority) }}
                                </p>
                            </div>
                            <div
                                class="flex shrink-0 flex-wrap items-center gap-2"
                            >
                                <Badge
                                    variant="secondary"
                                    :class="
                                        linked.state === 'completed'
                                            ? 'bg-accent text-accent-foreground'
                                            : 'bg-secondary text-secondary-foreground'
                                    "
                                >
                                    {{ taskStateLabel(t, linked.state) }}
                                </Badge>
                                <Button as-child size="xs" variant="outline">
                                    <Link :href="taskUrl(linked.id)">
                                        {{
                                            t('tasks.incidents.detail.openTask')
                                        }}
                                    </Link>
                                </Button>
                                <Button
                                    v-if="can.write"
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="
                                        t('tasks.incidents.detail.unlinkTask')
                                    "
                                    :title="
                                        t('tasks.incidents.detail.unlinkTask')
                                    "
                                    @click="unlinkTask(linked.id)"
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </div>
                        </li>
                    </ol>
                </section>

                <TaskCommentsThread
                    :household-id="household.id"
                    target-type="incident"
                    :target-id="incident.id"
                    :comments="comments"
                    :can-write="can.write"
                    thread-kind="incident"
                />
            </div>

            <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <div class="flex items-center gap-2">
                        <Clock
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.incidents.detail.statusHistoryTitle') }}
                        </h2>
                    </div>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{
                            t('tasks.incidents.detail.statusHistoryDescription')
                        }}
                    </p>
                    <p
                        v-if="statusHistory.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.incidents.detail.statusHistoryEmpty') }}
                    </p>
                    <ol v-else class="flex flex-col gap-3">
                        <li
                            v-for="(entry, index) in statusHistory"
                            :key="entry.id"
                            class="flex flex-col gap-1 border-b border-border pb-3 last:border-b-0 last:pb-0"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge
                                    v-if="index === 0"
                                    variant="secondary"
                                    class="bg-accent text-accent-foreground"
                                >
                                    {{ t('tasks.incidents.detail.lastChange') }}
                                </Badge>
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ historyEntryLabel(entry) }}
                                </span>
                            </div>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    formatTaskDateTime(entry.created_at, locale)
                                }}
                                <template v-if="entry.changed_by_name">
                                    · {{ entry.changed_by_name }}
                                </template>
                            </p>
                            <p
                                v-if="entry.note"
                                class="font-body text-body-sm text-foreground"
                            >
                                {{ entry.note }}
                            </p>
                        </li>
                    </ol>
                </section>

                <section
                    class="flex flex-col gap-2 rounded-lg border border-border bg-card p-4"
                >
                    <p
                        v-if="incident.created_by_name"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('tasks.incidents.detail.createdBy', {
                                name: incident.created_by_name,
                            })
                        }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('tasks.incidents.detail.detectedOn', {
                                date: formatTaskDate(
                                    incident.detected_on,
                                    locale,
                                ),
                            })
                        }}
                    </p>
                    <div
                        v-if="
                            incident.cost_minor !== null &&
                            incident.cost_minor !== undefined
                        "
                        class="flex items-center justify-between gap-2"
                    >
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.incidents.detail.costLabel') }}
                        </span>
                        <span class="font-label text-label-md text-foreground">
                            {{
                                formatTaskMoney(
                                    incident.cost_minor,
                                    incident.currency ?? 'EUR',
                                    locale,
                                )
                            }}
                        </span>
                    </div>
                    <div
                        v-if="incident.economic_transaction"
                        class="flex flex-col gap-0.5 rounded-md border border-border bg-background p-2"
                    >
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.incidents.detail.linkedExpense') }}
                        </span>
                        <span class="font-label text-label-md text-foreground">
                            {{ incident.economic_transaction.title }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                formatTaskMoney(
                                    incident.economic_transaction.amount_minor,
                                    incident.economic_transaction.currency,
                                    locale,
                                )
                            }}
                        </span>
                    </div>
                </section>
            </aside>
        </div>

        <ResolveIncidentModal
            v-model:open="resolveOpen"
            :household-id="household.id"
            :incident="incident"
        />

        <TaskConfirmDialog
            v-model:open="deleteOpen"
            :title="t('tasks.incidents.deleteConfirm.title')"
            :description="
                t('tasks.incidents.deleteConfirm.description', {
                    number: incident.number,
                    title: incident.title,
                })
            "
            :confirm-label="t('tasks.incidents.detail.delete')"
            :url="
                incidentDestroy.url({
                    household: household.id,
                    incident: incident.id,
                })
            "
            method="delete"
            destructive
        />
    </TasksSubpageHeader>
</template>
