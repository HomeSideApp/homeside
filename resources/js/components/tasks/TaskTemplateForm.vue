<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
    maintenanceTypeLabel,
    numberInputValue,
    parseOptionalNumber,
    taskCategoryLabel,
    taskKindLabel,
    taskPriorityLabel,
} from '@/lib/tasks';
import {
    index as templatesIndex,
    store as templateStore,
    update as templateUpdate,
} from '@/routes/households/tasks/templates';
import type {
    TaskBreadcrumb,
    TaskCategory,
    TaskFormOptions,
    TaskKind,
    TaskMaintenanceType,
    TaskPriority,
    TaskTemplate,
} from '@/types/tasks';

interface TemplateItemDraft {
    id?: string | null;
    kind: TaskKind;
    title: string;
    description: string;
    category: string;
    priority: string;
    maintenance_type: string;
    estimated_minutes: string;
    inventory_item_id: string;
    location_id: string;
    professional_contact_id: string;
    steps: string;
}

interface TemplateFormModel {
    name: string;
    description: string;
    category: string;
    suggested_frequency: string;
    recurrence_frequency: string;
    recurrence_interval: string;
    items: TemplateItemDraft[];
}

const props = defineProps<{
    household: { id: string; name: string };
    breadcrumbs: TaskBreadcrumb[];
    template: TaskTemplate | null;
    options: TaskFormOptions;
    canWrite: boolean;
}>();

const { t } = useI18n();
const isEdit = computed(() => props.template !== null);
const itemModalOpen = ref(false);
const editingIndex = ref<number | null>(null);
const itemError = ref<string | null>(null);
const itemDraft = ref<TemplateItemDraft>(emptyItem());

const categoryOptions = computed(() =>
    props.options.categories.map((category) => ({
        value: category,
        label: taskCategoryLabel(t, category),
    })),
);

const kindOptions = computed<TaskKind[]>(() => [
    'task',
    'routine',
    'maintenance',
]);

const priorityOptions = computed(() =>
    (['low', 'normal', 'high'] as TaskPriority[]).map((priority) => ({
        value: priority,
        label: taskPriorityLabel(t, priority),
    })),
);

const maintenanceOptions = computed(() =>
    (
        [
            'preventive',
            'corrective',
            'technical_review',
            'installation_improvement',
        ] as TaskMaintenanceType[]
    ).map((value) => ({
        value,
        label: maintenanceTypeLabel(t, value),
    })),
);

const frequencyOptions = computed(() =>
    (['daily', 'weekly', 'monthly', 'yearly'] as const).map((value) => ({
        value,
        label: t(`tasks.recurrence.frequencies.${value}`),
    })),
);

function emptyItem(): TemplateItemDraft {
    return {
        kind: 'task',
        title: '',
        description: '',
        category: '',
        priority: 'normal',
        maintenance_type: '',
        estimated_minutes: '',
        inventory_item_id: '',
        location_id: '',
        professional_contact_id: '',
        steps: '',
    };
}

function buildInitial(): TemplateFormModel {
    return {
        name: props.template?.name ?? '',
        description: props.template?.description ?? '',
        category: props.template?.category ?? '',
        suggested_frequency: props.template?.suggested_frequency ?? '',
        recurrence_frequency:
            props.template?.recurrence_frequency ?? '__none__',
        recurrence_interval: String(props.template?.recurrence_interval ?? 1),
        items: (props.template?.items ?? []).map((item) => ({
            id: item.id,
            kind: item.kind,
            title: item.title,
            description: item.description ?? '',
            category: item.category ?? '',
            priority: item.priority ?? 'normal',
            maintenance_type: item.maintenance_type ?? '',
            estimated_minutes:
                item.estimated_minutes !== null &&
                item.estimated_minutes !== undefined
                    ? String(item.estimated_minutes)
                    : '',
            inventory_item_id: item.inventory_item_id ?? '',
            location_id: item.location_id ?? '',
            professional_contact_id: item.professional_contact_id ?? '',
            steps: (item.steps ?? []).join('\n'),
        })),
    };
}

const storeUrl = computed(() => templateStore.url(props.household.id));
const updateUrl = computed(() =>
    props.template
        ? templateUpdate.url({
              household: props.household.id,
              template: props.template.id,
          })
        : storeUrl.value,
);
const submitUrl = computed(() =>
    isEdit.value ? updateUrl.value : storeUrl.value,
);
const cancelHref = computed(() =>
    props.template
        ? templatesIndex.url(props.household.id)
        : templatesIndex.url(props.household.id),
);

const form = useForm<TemplateFormModel>(
    props.template ? 'put' : 'post',
    submitUrl.value,
    buildInitial(),
);

const errorsMap = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const errorEntries = computed(() =>
    Object.entries(errorsMap.value)
        .filter(([, message]) => Boolean(message))
        .map(([key, message]) => ({ key, message: String(message) })),
);

function openAddItem(): void {
    editingIndex.value = null;
    itemDraft.value = emptyItem();
    itemError.value = null;
    itemModalOpen.value = true;
}

function openEditItem(index: number): void {
    const item = form.items[index];

    if (!item) {
        return;
    }

    editingIndex.value = index;
    itemDraft.value = { ...item };
    itemError.value = null;
    itemModalOpen.value = true;
}

function saveItem(): void {
    if (itemDraft.value.title.trim() === '') {
        itemError.value = t('tasks.templatesForm.errors.title');

        return;
    }

    const next: TemplateItemDraft = {
        ...itemDraft.value,
        title: itemDraft.value.title.trim(),
        description: itemDraft.value.description.trim(),
        estimated_minutes: numberInputValue(
            itemDraft.value.estimated_minutes,
        ).trim(),
    };

    if (editingIndex.value === null) {
        form.items = [...form.items, next];
    } else {
        form.items = form.items.map((item, index) =>
            index === editingIndex.value ? next : item,
        );
    }

    itemModalOpen.value = false;
}

function removeItem(index: number): void {
    form.items = form.items.filter((_, current) => current !== index);
}

function transformPayload(): Record<string, unknown> {
    return {
        name: form.name.trim(),
        description: form.description.trim() || null,
        category: form.category || null,
        suggested_frequency: form.suggested_frequency.trim() || null,
        recurrence_frequency:
            form.recurrence_frequency === '__none__'
                ? null
                : form.recurrence_frequency,
        recurrence_interval: Math.max(
            1,
            parseOptionalNumber(form.recurrence_interval) ?? 1,
        ),
        items: form.items.map((item, index) => ({
            ...(item.id ? { id: item.id } : {}),
            position: index,
            kind: item.kind,
            title: item.title.trim(),
            description: item.description.trim() || null,
            category: item.category || null,
            priority: item.priority || null,
            maintenance_type: item.maintenance_type || null,
            estimated_minutes: parseOptionalNumber(item.estimated_minutes),
            inventory_item_id: item.inventory_item_id || null,
            location_id: item.location_id || null,
            professional_contact_id: item.professional_contact_id || null,
            steps: item.steps
                .split('\n')
                .map((step) => step.trim())
                .filter((step) => step !== ''),
        })),
    };
}

function submit(): void {
    if (form.items.length === 0) {
        form.setError('items', t('tasks.templatesForm.errors.items'));

        return;
    }

    form.clearErrors();
    form.transform(transformPayload);

    if (isEdit.value) {
        form.put(updateUrl.value, { preserveScroll: true });

        return;
    }

    form.post(storeUrl.value, { preserveScroll: true });
}

function inventoryLabel(id: string): string {
    return (
        props.options.inventory_items.find((item) => item.id === id)?.name ??
        t('tasks.templatesForm.itemInventoryNone')
    );
}

function locationLabel(id: string): string {
    const location = props.options.locations.find((entry) => entry.id === id);

    if (!location) {
        return t('tasks.templatesForm.itemLocationNone');
    }

    return location.breadcrumb_names && location.breadcrumb_names.length > 0
        ? location.breadcrumb_names.join(' > ')
        : location.name;
}

function contactLabel(id: string): string {
    return (
        props.options.contacts.find((contact) => contact.id === id)?.name ??
        t('tasks.templatesForm.itemProfessionalNone')
    );
}

function itemCategoryLabel(item: TemplateItemDraft): string {
    return item.category
        ? taskCategoryLabel(t, item.category as TaskCategory)
        : t('tasks.templatesForm.categoryNone');
}
</script>

<template>
    <Head
        :title="
            isEdit
                ? t('tasks.templatesForm.editTitle')
                : t('tasks.templatesForm.createTitle')
        "
    />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="cancelHref"
        :back-label="t('tasks.templatesForm.back')"
        :title="
            isEdit
                ? t('tasks.templatesForm.editTitle')
                : t('tasks.templatesForm.createTitle')
        "
        :subtitle="t('tasks.templatesForm.subtitle')"
    >
        <template #actions>
            <Button as-child variant="outline">
                <Link :href="cancelHref">{{
                    t('tasks.templatesForm.cancel')
                }}</Link>
            </Button>
            <Button
                type="button"
                :disabled="form.processing || !canWrite"
                @click="submit"
            >
                {{
                    form.processing
                        ? t('tasks.templatesForm.saving')
                        : t('tasks.templatesForm.save')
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
                    {{ entry.key }}: {{ entry.message }}
                </li>
            </ul>
        </div>

        <section
            class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-6"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="template-name">
                        {{ t('tasks.templatesForm.name') }} *
                    </Label>
                    <Input
                        id="template-name"
                        v-model="form.name"
                        maxlength="255"
                        :placeholder="t('tasks.templatesForm.namePlaceholder')"
                    />
                    <InputError :message="errorsMap.name" />
                </div>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="template-description">
                        {{ t('tasks.templatesForm.description') }}
                    </Label>
                    <Textarea
                        id="template-description"
                        v-model="form.description"
                        rows="2"
                        maxlength="5000"
                        :placeholder="
                            t('tasks.templatesForm.descriptionPlaceholder')
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="template-category">
                        {{ t('tasks.templatesForm.category') }}
                    </Label>
                    <Select
                        :model-value="form.category || '__none__'"
                        @update:model-value="
                            (value) =>
                                (form.category =
                                    String(value) === '__none__'
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="template-category">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">
                                {{ t('tasks.templatesForm.categoryNone') }}
                            </SelectItem>
                            <SelectItem
                                v-for="option in categoryOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="template-suggested-frequency">
                        {{ t('tasks.templatesForm.suggestedFrequency') }}
                    </Label>
                    <Input
                        id="template-suggested-frequency"
                        v-model="form.suggested_frequency"
                        maxlength="120"
                        :placeholder="
                            t(
                                'tasks.templatesForm.suggestedFrequencyPlaceholder',
                            )
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="template-recurrence-frequency">
                        {{ t('tasks.templatesForm.recurrenceFrequency') }}
                    </Label>
                    <Select v-model="form.recurrence_frequency">
                        <SelectTrigger id="template-recurrence-frequency">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">
                                {{
                                    t(
                                        'tasks.templatesForm.recurrenceFrequencyNone',
                                    )
                                }}
                            </SelectItem>
                            <SelectItem
                                v-for="option in frequencyOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="template-recurrence-interval">
                        {{ t('tasks.templatesForm.recurrenceInterval') }}
                    </Label>
                    <Input
                        id="template-recurrence-interval"
                        :model-value="
                            numberInputValue(form.recurrence_interval)
                        "
                        type="number"
                        min="1"
                        max="365"
                        @update:model-value="
                            (value) =>
                                (form.recurrence_interval =
                                    numberInputValue(value))
                        "
                    />
                </div>
            </div>
        </section>

        <section
            class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-6"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.templatesForm.itemsTitle') }}
                    </h2>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{ t('tasks.templatesForm.itemsHint') }}
                    </p>
                </div>
                <Button type="button" variant="outline" @click="openAddItem">
                    <Plus aria-hidden="true" />
                    {{ t('tasks.templatesForm.addItem') }}
                </Button>
            </div>

            <p
                v-if="form.items.length === 0"
                class="rounded-md border border-dashed border-border px-3 py-5 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.templatesForm.noItems') }}
            </p>

            <div v-else class="flex flex-col gap-3">
                <article
                    v-for="(item, index) in form.items"
                    :key="item.id ?? `item-${index}`"
                    class="flex flex-col gap-2 rounded-md border border-border bg-background p-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-label text-label-md text-foreground">
                            {{ index + 1 }}. {{ item.title }}
                        </p>
                        <p
                            v-if="item.description"
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ item.description }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ taskKindLabel(t, item.kind) }} ·
                            {{ itemCategoryLabel(item) }}
                            <template v-if="item.inventory_item_id">
                                · {{ inventoryLabel(item.inventory_item_id) }}
                            </template>
                            <template v-if="item.location_id">
                                · {{ locationLabel(item.location_id) }}
                            </template>
                            <template v-if="item.professional_contact_id">
                                ·
                                {{ contactLabel(item.professional_contact_id) }}
                            </template>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.templatesForm.editItem')"
                            @click="openEditItem(index)"
                        >
                            <Pencil aria-hidden="true" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.templatesForm.removeItem')"
                            @click="removeItem(index)"
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                </article>
            </div>
            <InputError :message="errorsMap.items" />
        </section>

        <Dialog v-model:open="itemModalOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingIndex === null
                                ? t('tasks.templatesForm.addItem')
                                : t('tasks.templatesForm.editItem')
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('tasks.templatesForm.itemsHint') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-3">
                    <div class="grid gap-1.5">
                        <Label for="template-item-title">
                            {{ t('tasks.templatesForm.itemTitle') }} *
                        </Label>
                        <Input
                            id="template-item-title"
                            v-model="itemDraft.title"
                            maxlength="255"
                            :placeholder="
                                t('tasks.templatesForm.itemTitlePlaceholder')
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="template-item-description">
                            {{ t('tasks.templatesForm.itemDescription') }}
                        </Label>
                        <Textarea
                            id="template-item-description"
                            v-model="itemDraft.description"
                            rows="2"
                            maxlength="5000"
                        />
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="template-item-kind">
                                {{ t('tasks.templatesForm.itemKind') }}
                            </Label>
                            <Select v-model="itemDraft.kind">
                                <SelectTrigger id="template-item-kind">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="kind in kindOptions"
                                        :key="kind"
                                        :value="kind"
                                    >
                                        {{ taskKindLabel(t, kind) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-category">
                                {{ t('tasks.templatesForm.itemCategory') }}
                            </Label>
                            <Select
                                :model-value="itemDraft.category || '__none__'"
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.category =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="template-item-category">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templatesForm.categoryNone',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="option in categoryOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-priority">
                                {{ t('tasks.templatesForm.itemPriority') }}
                            </Label>
                            <Select v-model="itemDraft.priority">
                                <SelectTrigger id="template-item-priority">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in priorityOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-maintenance">
                                {{
                                    t('tasks.templatesForm.itemMaintenanceType')
                                }}
                            </Label>
                            <Select
                                :model-value="
                                    itemDraft.maintenance_type || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.maintenance_type =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="template-item-maintenance">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{ t('tasks.form.blocks.maint.title') }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="option in maintenanceOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-minutes">
                                {{
                                    t(
                                        'tasks.templatesForm.itemEstimatedMinutes',
                                    )
                                }}
                            </Label>
                            <Input
                                id="template-item-minutes"
                                :model-value="
                                    numberInputValue(
                                        itemDraft.estimated_minutes,
                                    )
                                "
                                type="number"
                                min="1"
                                step="1"
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.estimated_minutes =
                                            numberInputValue(value))
                                "
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-inventory">
                                {{ t('tasks.templatesForm.itemInventory') }}
                            </Label>
                            <Select
                                :model-value="
                                    itemDraft.inventory_item_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.inventory_item_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="template-item-inventory">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templatesForm.itemInventoryNone',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="item in options.inventory_items"
                                        :key="item.id"
                                        :value="item.id"
                                    >
                                        {{ item.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-location">
                                {{ t('tasks.templatesForm.itemLocation') }}
                            </Label>
                            <Select
                                :model-value="
                                    itemDraft.location_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.location_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="template-item-location">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templatesForm.itemLocationNone',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="location in options.locations"
                                        :key="location.id"
                                        :value="location.id"
                                    >
                                        {{
                                            location.breadcrumb_names &&
                                            location.breadcrumb_names.length > 0
                                                ? location.breadcrumb_names.join(
                                                      ' > ',
                                                  )
                                                : location.name
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="template-item-professional">
                                {{ t('tasks.templatesForm.itemProfessional') }}
                            </Label>
                            <Select
                                :model-value="
                                    itemDraft.professional_contact_id ||
                                    '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (itemDraft.professional_contact_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="template-item-professional">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templatesForm.itemProfessionalNone',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="contact in options.contacts"
                                        :key="contact.id"
                                        :value="contact.id"
                                    >
                                        {{ contact.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="template-item-steps">
                            {{ t('tasks.templatesForm.itemSteps') }}
                        </Label>
                        <Textarea
                            id="template-item-steps"
                            v-model="itemDraft.steps"
                            rows="4"
                            :placeholder="
                                t('tasks.templatesForm.itemStepsPlaceholder')
                            "
                        />
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.templatesForm.itemStepsHint') }}
                        </p>
                    </div>
                    <p
                        v-if="itemError"
                        class="font-body text-body-sm text-destructive"
                        role="alert"
                    >
                        {{ itemError }}
                    </p>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="itemModalOpen = false"
                    >
                        {{ t('tasks.templatesForm.cancelItem') }}
                    </Button>
                    <Button type="button" @click="saveItem">
                        {{ t('tasks.templatesForm.saveItem') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </TasksSubpageHeader>
</template>
