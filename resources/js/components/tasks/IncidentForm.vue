<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { MapPin, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import TaskInventoryItemPicker from '@/components/tasks/TaskInventoryItemPicker.vue';
import TaskLocationPicker from '@/components/tasks/TaskLocationPicker.vue';
import TaskPhotoUpload from '@/components/tasks/TaskPhotoUpload.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    incidentSeverityLabel,
    localTodayIso,
    operationalStatusLabel,
    taskPriorityLabel,
} from '@/lib/tasks';
import {
    index as incidentsIndex,
    store as incidentStore,
    update as incidentUpdate,
} from '@/routes/households/tasks/incidents';
import type {
    IncidentOperationalStatus,
    IncidentRecord,
    IncidentSeverity,
    TaskBreadcrumb,
    TaskFormOptions,
    TaskPrefill,
    TaskPriority,
} from '@/types/tasks';

interface IncidentFormModel {
    title: string;
    description: string;
    detected_on: string;
    severity: IncidentSeverity;
    operational_status: IncidentOperationalStatus;
    inventory_item_id: string;
    location_id: string;
    create_corrective_task: boolean;
    corrective_title: string;
    corrective_due_date: string;
    corrective_priority: string;
    history_note: string;
}

const props = defineProps<{
    household: { id: string; name: string };
    breadcrumbs: TaskBreadcrumb[];
    incident: IncidentRecord | null;
    prefill: TaskPrefill;
    options: TaskFormOptions;
    canWrite: boolean;
}>();

const { t } = useI18n();
const isEdit = computed(() => props.incident !== null);
const locationPickerOpen = ref(false);
const photos = ref<File[]>([]);

const severityOptions = computed(() =>
    (['low', 'medium', 'high', 'critical'] as IncidentSeverity[]).map(
        (severity) => ({
            value: severity,
            label: incidentSeverityLabel(t, severity),
        }),
    ),
);

const operationalOptions = computed(() =>
    (
        ['working', 'partial', 'out_of_service'] as IncidentOperationalStatus[]
    ).map((status) => ({
        value: status,
        label: operationalStatusLabel(t, status),
    })),
);

const correctivePriorityOptions = computed(() =>
    (['low', 'normal', 'high'] as TaskPriority[]).map((priority) => ({
        value: priority,
        label: taskPriorityLabel(t, priority),
    })),
);

function buildInitial(): IncidentFormModel {
    return {
        title: props.incident?.title ?? '',
        description: props.incident?.description ?? '',
        detected_on: props.incident?.detected_on ?? localTodayIso(),
        severity: props.incident?.severity ?? 'medium',
        operational_status: props.incident?.operational_status ?? 'working',
        inventory_item_id:
            props.incident?.inventory_item_id ??
            props.prefill.inventory_item_id ??
            '',
        location_id:
            props.incident?.location_id ?? props.prefill.location_id ?? '',
        create_corrective_task: false,
        corrective_title: '',
        corrective_due_date: '',
        corrective_priority: 'normal',
        history_note: '',
    };
}

const storeUrl = computed(() => incidentStore.url(props.household.id));
const updateUrl = computed(() =>
    props.incident
        ? incidentUpdate.url({
              household: props.household.id,
              incident: props.incident.id,
          })
        : storeUrl.value,
);
const submitUrl = computed(() =>
    isEdit.value ? updateUrl.value : storeUrl.value,
);
const backHref = computed(() =>
    props.incident
        ? `/households/${props.household.id}/tasks/incidents/${props.incident.id}`
        : incidentsIndex.url(props.household.id),
);

const form = useForm<IncidentFormModel>(
    props.incident ? 'put' : 'post',
    submitUrl.value,
    buildInitial(),
);

const errorsMap = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const errorEntries = computed(() =>
    Object.entries(errorsMap.value)
        .filter(([, message]) => Boolean(message))
        .map(([key, message]) => ({
            key,
            label: key.replaceAll('_', ' ').replaceAll('.', ' · '),
            message: String(message),
        })),
);

const selectedLocationLabel = computed(() => {
    if (!form.location_id) {
        return '';
    }

    const location = props.options.locations.find(
        (entry) => entry.id === form.location_id,
    );

    if (!location) {
        return '';
    }

    return location.breadcrumb_names && location.breadcrumb_names.length > 0
        ? location.breadcrumb_names.join(' > ')
        : location.name;
});

function buildPayload(): Record<string, unknown> {
    const payload: Record<string, unknown> = {
        title: form.title.trim(),
        description: form.description.trim() || null,
        detected_on: form.detected_on || localTodayIso(),
        severity: form.severity,
        operational_status: form.operational_status,
        inventory_item_id: form.inventory_item_id || null,
        location_id: form.location_id || null,
        history_note: form.history_note.trim() || null,
        photos: photos.value,
    };

    if (!isEdit.value) {
        payload.create_corrective_task = form.create_corrective_task;

        if (form.create_corrective_task) {
            payload.corrective_task = {
                title: form.corrective_title.trim() || undefined,
                due_date: form.corrective_due_date || undefined,
                priority: form.corrective_priority || undefined,
            };
        }
    }

    return payload;
}

form.transform(() => buildPayload());

function submit(): void {
    form.clearErrors();
    form.transform(() => buildPayload());

    if (isEdit.value) {
        form.put(updateUrl.value, {
            preserveScroll: true,
            forceFormData: true,
        });

        return;
    }

    form.post(storeUrl.value, {
        preserveScroll: true,
        forceFormData: true,
    });
}
</script>

<template>
    <Head
        :title="
            isEdit
                ? t('tasks.incidents.editTitle')
                : t('tasks.incidents.registerTitle')
        "
    />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="backHref"
        :back-label="t('tasks.common.back')"
        :title="
            isEdit
                ? t('tasks.incidents.editTitle')
                : t('tasks.incidents.registerTitle')
        "
        :subtitle="
            isEdit
                ? t('tasks.incidents.editSubtitle')
                : t('tasks.incidents.registerSubtitle')
        "
    >
        <template #actions>
            <Button
                type="button"
                :disabled="form.processing || !canWrite"
                @click="submit"
            >
                {{
                    form.processing
                        ? t('tasks.incidents.saving')
                        : isEdit
                          ? t('tasks.incidents.saveEdit')
                          : t('tasks.incidents.save')
                }}
            </Button>
        </template>

        <div
            v-if="errorEntries.length > 0"
            role="alert"
            class="flex flex-col gap-2 rounded-lg border border-destructive/40 bg-destructive/10 p-4"
        >
            <p class="font-label text-label-md text-destructive">
                {{ t('tasks.form.errorSummaryTitle') }}
            </p>
            <ul class="flex list-disc flex-col gap-1 pl-5">
                <li
                    v-for="entry in errorEntries"
                    :key="entry.key"
                    class="font-body text-body-sm text-destructive"
                >
                    {{ entry.label }}: {{ entry.message }}
                </li>
            </ul>
        </div>

        <div class="grid grid-cols-12 items-start gap-5">
            <div class="col-span-12 flex flex-col gap-5 lg:col-span-8">
                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.incidents.problemDescription') }}
                    </h2>
                    <div class="grid gap-1.5">
                        <Label for="incident-title">
                            {{ t('tasks.incidents.titleLabel') }} *
                        </Label>
                        <Input
                            id="incident-title"
                            v-model="form.title"
                            maxlength="255"
                            :placeholder="t('tasks.incidents.titlePlaceholder')"
                            :aria-invalid="
                                Boolean(errorsMap.title) || undefined
                            "
                        />
                        <InputError :message="errorsMap.title" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="incident-detected-on">
                                {{ t('tasks.incidents.detectedOnLabel') }}
                            </Label>
                            <DatePicker
                                id="incident-detected-on"
                                v-model="form.detected_on"
                            />
                            <InputError :message="errorsMap.detected_on" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="incident-severity">
                                {{ t('tasks.incidents.severityLabel') }}
                            </Label>
                            <Select v-model="form.severity">
                                <SelectTrigger id="incident-severity">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'tasks.incidents.severityPlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in severityOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errorsMap.severity" />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="incident-description">
                            {{ t('tasks.incidents.descriptionLabel') }}
                        </Label>
                        <Textarea
                            id="incident-description"
                            v-model="form.description"
                            rows="3"
                            maxlength="5000"
                            :placeholder="
                                t('tasks.incidents.descriptionPlaceholder')
                            "
                        />
                        <InputError :message="errorsMap.description" />
                    </div>
                </section>

                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="grid gap-1.5">
                        <Label>
                            {{ t('tasks.incidents.inventoryLabel') }}
                        </Label>
                        <TaskInventoryItemPicker
                            :model-value="form.inventory_item_id || null"
                            :items="options.inventory_items"
                            :placeholder="
                                t('tasks.incidents.inventoryPlaceholder')
                            "
                            :empty-label="t('tasks.incidents.inventoryEmpty')"
                            @update:model-value="
                                (value) =>
                                    (form.inventory_item_id = value ?? '')
                            "
                        />
                        <InputError :message="errorsMap.inventory_item_id" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label>{{ t('tasks.incidents.locationLabel') }}</Label>
                        <div
                            v-if="form.location_id"
                            class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <MapPin
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ selectedLocationLabel }}
                                </span>
                            </span>
                            <div class="flex shrink-0 items-center gap-1">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    @click="locationPickerOpen = true"
                                >
                                    {{ t('tasks.incidents.locationChoose') }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="
                                        t('tasks.incidents.inventoryRemove')
                                    "
                                    @click="form.location_id = ''"
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                        <div v-else>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="locationPickerOpen = true"
                            >
                                <MapPin aria-hidden="true" />
                                {{ t('tasks.incidents.locationChoose') }}
                            </Button>
                        </div>
                        <InputError :message="errorsMap.location_id" />
                    </div>

                    <fieldset class="grid gap-2">
                        <legend
                            class="font-label text-label-md text-foreground"
                        >
                            {{ t('tasks.incidents.operationalStatusLabel') }}
                        </legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <label
                                v-for="option in operationalOptions"
                                :key="option.value"
                                class="flex cursor-pointer items-center gap-2 rounded-md border p-3 font-body text-body-sm"
                                :class="
                                    form.operational_status === option.value
                                        ? 'border-primary bg-secondary/40'
                                        : 'border-border bg-background'
                                "
                            >
                                <input
                                    v-model="form.operational_status"
                                    type="radio"
                                    :value="option.value"
                                    class="accent-primary"
                                />
                                <span>{{ option.label }}</span>
                            </label>
                        </div>
                        <InputError :message="errorsMap.operational_status" />
                    </fieldset>
                </section>

                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.incidents.photosTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.incidents.photosDescription') }}
                        </p>
                    </div>
                    <div
                        v-if="isEdit && (incident?.photos?.length ?? 0) > 0"
                        class="grid grid-cols-2 gap-3 sm:grid-cols-3"
                    >
                        <a
                            v-for="photo in incident?.photos ?? []"
                            :key="photo.id"
                            :href="photo.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="overflow-hidden rounded-md border border-border"
                        >
                            <img
                                :src="photo.url"
                                :alt="photo.original_filename ?? 'photo'"
                                class="h-24 w-full object-cover"
                            />
                        </a>
                    </div>
                    <TaskPhotoUpload
                        v-model="photos"
                        :drop-label="t('tasks.incidents.photosDrop')"
                        :hint-label="t('tasks.incidents.photosHint')"
                        :error="errorsMap.photos ?? errorsMap['photos.0']"
                    />
                </section>
            </div>

            <aside class="col-span-12 lg:col-span-4">
                <div class="flex flex-col gap-4 lg:sticky lg:top-6">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.incidents.correctiveTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.incidents.correctiveDescription') }}
                        </p>
                        <label
                            v-if="!isEdit"
                            class="flex items-start gap-2 rounded-md border border-border bg-background p-3"
                        >
                            <input
                                v-model="form.create_corrective_task"
                                type="checkbox"
                                class="mt-1 size-4 accent-primary"
                            />
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('tasks.incidents.correctiveToggle') }}
                            </span>
                        </label>
                        <template v-if="!isEdit && form.create_corrective_task">
                            <div class="grid gap-1.5">
                                <Label for="incident-corrective-title">
                                    {{
                                        t('tasks.incidents.correctiveTaskTitle')
                                    }}
                                </Label>
                                <Input
                                    id="incident-corrective-title"
                                    v-model="form.corrective_title"
                                    maxlength="255"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="incident-corrective-due">
                                    {{ t('tasks.incidents.correctiveTaskDue') }}
                                </Label>
                                <DatePicker
                                    id="incident-corrective-due"
                                    v-model="form.corrective_due_date"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="incident-corrective-priority">
                                    {{
                                        t(
                                            'tasks.incidents.correctiveTaskPriority',
                                        )
                                    }}
                                </Label>
                                <Select v-model="form.corrective_priority">
                                    <SelectTrigger
                                        id="incident-corrective-priority"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in correctivePriorityOptions"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </template>
                    </section>

                    <section
                        v-if="isEdit"
                        class="flex flex-col gap-2 rounded-lg border border-border bg-card p-4"
                    >
                        <Label for="incident-history-note">
                            {{ t('tasks.incidents.historyNote') }}
                        </Label>
                        <Textarea
                            id="incident-history-note"
                            v-model="form.history_note"
                            rows="3"
                            maxlength="1000"
                            :placeholder="
                                t('tasks.incidents.historyNotePlaceholder')
                            "
                        />
                    </section>
                </div>
            </aside>
        </div>

        <TaskLocationPicker
            v-model:open="locationPickerOpen"
            :locations="options.locations"
            :model-value="form.location_id || null"
            @update:model-value="(value) => (form.location_id = value ?? '')"
        />
    </TasksSubpageHeader>
</template>
