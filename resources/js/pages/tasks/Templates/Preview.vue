<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Check, MapPin, UserCheck, Wrench } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskBadges from '@/components/tasks/TaskBadges.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    formatMinutes,
    formatRecurrence,
    taskCategoryLabel,
} from '@/lib/tasks';
import {
    index as templatesIndex,
    preview as templatePreview,
    use as templateUse,
} from '@/routes/households/tasks/templates';
import type {
    TaskBreadcrumb,
    TaskFormOptions,
    TaskTemplate,
    TaskTemplatePreview,
    TaskTemplatePreviewItem,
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
    template: TaskTemplate;
    preview: TaskTemplatePreview;
    mode: 'show' | 'preview';
    options: TaskFormOptions;
}>();

const { t, locale } = useI18n();
const items = ref<TaskTemplatePreviewItem[]>([]);
const processing = ref(false);
const error = ref<string | null>(null);

function cloneItems(): TaskTemplatePreviewItem[] {
    return props.preview.items.map((item) => ({
        ...item,
        steps: item.steps ? [...item.steps] : [],
    }));
}

watch(
    () => props.preview,
    () => {
        items.value = cloneItems();
        error.value = null;
    },
    { immediate: true, deep: true },
);

const enabledCount = computed(
    () => items.value.filter((item) => item.enabled).length,
);

const isPreviewMode = computed(() => props.mode === 'preview');

const previewHref = computed(() =>
    templatePreview.url({
        household: props.household.id,
        template: props.template.id,
    }),
);

const suggestedFrequency = computed(() => {
    const frequency =
        props.preview.recurrence_frequency ??
        props.template.recurrence_frequency ??
        props.template.suggested_frequency;

    if (!frequency) {
        return '';
    }

    if (['daily', 'weekly', 'monthly', 'yearly'].includes(frequency)) {
        return formatRecurrence(
            t,
            locale.value,
            frequency,
            props.preview.recurrence_interval ??
                props.template.recurrence_interval ??
                1,
        );
    }

    return frequency;
});

function locationLabel(locationId: string | null | undefined): string {
    if (!locationId) {
        return '';
    }

    const location = props.options.locations.find(
        (entry) => entry.id === locationId,
    );

    if (!location) {
        return '';
    }

    if (
        Array.isArray(location.breadcrumb_names) &&
        location.breadcrumb_names.length > 0
    ) {
        return location.breadcrumb_names.join(' > ');
    }

    return location.name;
}

function contactLabel(contactId: string | null | undefined): string {
    if (!contactId) {
        return '';
    }

    return (
        props.options.contacts.find((contact) => contact.id === contactId)
            ?.name ?? ''
    );
}

function memberNameLabel(memberId: string | null | undefined): string {
    if (!memberId) {
        return '';
    }

    const member = props.options.members.find((entry) => entry.id === memberId);

    return member?.user?.name ?? member?.user?.email ?? '';
}

function inventoryLabel(itemId: string | null | undefined): string {
    if (!itemId) {
        return '';
    }

    return (
        props.options.inventory_items.find((item) => item.id === itemId)
            ?.name ?? ''
    );
}

function setField(
    item: TaskTemplatePreviewItem,
    field:
        | 'assigned_member_id'
        | 'location_id'
        | 'professional_contact_id'
        | 'inventory_item_id',
    value: unknown,
): void {
    const next =
        typeof value === 'string' && value !== '__none__' ? value : null;

    if (field === 'assigned_member_id') {
        item.assigned_member_id = next;

        return;
    }

    if (field === 'location_id') {
        item.location_id = next;

        return;
    }

    if (field === 'professional_contact_id') {
        item.professional_contact_id = next;

        return;
    }

    item.inventory_item_id = next;
}

function toggleItem(item: TaskTemplatePreviewItem, checked: boolean): void {
    item.enabled = checked;
}

function useUrl(): string {
    return templateUse.url({
        household: props.household.id,
        template: props.template.id,
    });
}

function submitUse(): void {
    if (enabledCount.value === 0) {
        error.value = t('tasks.templates.preview.noEnabledItems');

        return;
    }

    error.value = null;
    processing.value = true;

    router.post(
        useUrl(),
        {
            starts_at: props.preview.starts_at,
            recurrence_frequency: props.preview.recurrence_frequency ?? null,
            recurrence_interval: props.preview.recurrence_interval,
            items: items.value.map((item) => ({
                id: item.id,
                enabled: item.enabled,
                title: item.title,
                priority: item.priority ?? null,
                estimated_minutes: item.estimated_minutes ?? null,
                assigned_member_id: item.assigned_member_id ?? null,
                location_id: item.location_id ?? null,
                professional_contact_id: item.professional_contact_id ?? null,
                inventory_item_id: item.inventory_item_id ?? null,
            })),
        },
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
            },
            onError: (errors: Record<string, string>) => {
                error.value =
                    errors.form ??
                    Object.values(errors)[0] ??
                    t('tasks.errors.generic');
            },
        },
    );
}
</script>

<template>
    <Head :title="template.name" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="templatesIndex.url(household.id)"
        :back-label="t('tasks.common.back')"
        :title="t('tasks.templates.preview.title', { name: template.name })"
        :subtitle="t('tasks.templates.preview.description')"
    >
        <template #badge>
            <TaskBadges :category="template.category" />
        </template>

        <template #actions>
            <Button
                type="button"
                :disabled="processing || enabledCount === 0"
                @click="submitUse"
            >
                <Check aria-hidden="true" />
                {{
                    processing
                        ? t('tasks.common.saving')
                        : t('tasks.templates.preview.cta', {
                              household: household.name,
                          })
                }}
            </Button>
        </template>

        <section
            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <p class="font-label text-label-md text-foreground">
                        {{
                            t('tasks.templates.preview.includedCount', {
                                count: enabledCount,
                            })
                        }}
                    </p>
                    <p
                        v-if="suggestedFrequency"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('tasks.templates.preview.suggestedFrequency', {
                                frequency: suggestedFrequency,
                            })
                        }}
                        ·
                        {{ t('tasks.templates.preview.hint') }}
                    </p>
                    <p
                        v-else
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.templates.preview.hint') }}
                    </p>
                </div>
                <Button
                    v-if="!isPreviewMode && can.write"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="previewHref">
                        {{ t('tasks.templates.preview.personalize') }}
                    </Link>
                </Button>
            </div>
            <p
                v-if="template.description"
                class="font-body text-body-sm text-muted-foreground"
            >
                {{ template.description }}
            </p>
            <p
                v-if="error"
                class="font-body text-body-sm text-destructive"
                role="alert"
            >
                {{ error }}
            </p>
        </section>

        <section class="flex flex-col gap-3">
            <p
                v-if="items.length === 0"
                class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.templates.preview.empty') }}
            </p>

            <article
                v-for="(item, index) in items"
                :key="item.id"
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                :class="item.enabled ? '' : 'opacity-60'"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <Checkbox
                            v-if="isPreviewMode && can.write"
                            :model-value="item.enabled"
                            :aria-label="
                                t('tasks.templates.preview.toggleItem', {
                                    title: item.title,
                                })
                            "
                            @update:model-value="
                                (value) => toggleItem(item, value === true)
                            "
                        />
                        <div class="min-w-0">
                            <p class="font-label text-label-md text-foreground">
                                {{ index + 1 }}. {{ item.title }}
                            </p>
                            <p
                                v-if="item.description"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                        <TaskBadges
                            :kind="item.kind"
                            :show-kind="true"
                            :priority="item.priority"
                            :show-priority="
                                Boolean(
                                    item.priority && item.priority !== 'normal',
                                )
                            "
                            :maintenance-type="item.maintenance_type"
                        />
                    </div>
                </div>

                <div
                    v-if="item.steps && item.steps.length > 0"
                    class="flex flex-wrap gap-1.5"
                >
                    <span
                        v-for="(step, stepIndex) in item.steps"
                        :key="`${item.id}-step-${stepIndex}`"
                        class="rounded-full border border-border bg-background px-2 py-0.5 font-caption text-caption text-muted-foreground"
                    >
                        {{ step }}
                    </span>
                </div>

                <template v-if="isPreviewMode && can.write">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label :for="`preview-member-${item.id}`">
                                {{ t('tasks.templates.preview.assignee') }}
                            </Label>
                            <Select
                                :model-value="
                                    item.assigned_member_id ?? '__none__'
                                "
                                :disabled="!item.enabled"
                                @update:model-value="
                                    (value) =>
                                        setField(
                                            item,
                                            'assigned_member_id',
                                            value,
                                        )
                                "
                            >
                                <SelectTrigger
                                    :id="`preview-member-${item.id}`"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templates.preview.noAssignee',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="member in options.members"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{
                                            member.user?.name ??
                                            member.user?.email ??
                                            t('tasks.members.unnamed')
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label :for="`preview-location-${item.id}`">
                                {{ t('tasks.templates.preview.location') }}
                            </Label>
                            <Select
                                :model-value="item.location_id ?? '__none__'"
                                :disabled="!item.enabled"
                                @update:model-value="
                                    (value) =>
                                        setField(item, 'location_id', value)
                                "
                            >
                                <SelectTrigger
                                    :id="`preview-location-${item.id}`"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templates.preview.noLocation',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="location in options.locations"
                                        :key="location.id"
                                        :value="location.id"
                                    >
                                        {{
                                            Array.isArray(
                                                location.breadcrumb_names,
                                            ) &&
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
                            <Label :for="`preview-professional-${item.id}`">
                                {{ t('tasks.templates.preview.professional') }}
                            </Label>
                            <Select
                                :model-value="
                                    item.professional_contact_id ?? '__none__'
                                "
                                :disabled="!item.enabled"
                                @update:model-value="
                                    (value) =>
                                        setField(
                                            item,
                                            'professional_contact_id',
                                            value,
                                        )
                                "
                            >
                                <SelectTrigger
                                    :id="`preview-professional-${item.id}`"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templates.preview.noProfessional',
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

                        <div class="grid gap-1.5">
                            <Label :for="`preview-equipment-${item.id}`">
                                {{ t('tasks.templates.preview.equipment') }}
                            </Label>
                            <Select
                                :model-value="
                                    item.inventory_item_id ?? '__none__'
                                "
                                :disabled="!item.enabled"
                                @update:model-value="
                                    (value) =>
                                        setField(
                                            item,
                                            'inventory_item_id',
                                            value,
                                        )
                                "
                            >
                                <SelectTrigger
                                    :id="`preview-equipment-${item.id}`"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.templates.preview.noEquipment',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="inventoryItem in options.inventory_items"
                                        :key="inventoryItem.id"
                                        :value="inventoryItem.id"
                                    >
                                        {{ inventoryItem.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                </template>

                <div
                    v-else
                    class="grid gap-2 font-caption text-caption text-muted-foreground sm:grid-cols-2"
                >
                    <p
                        v-if="inventoryLabel(item.inventory_item_id)"
                        class="flex items-center gap-1.5"
                    >
                        <Wrench class="size-3.5" aria-hidden="true" />
                        {{ t('tasks.templates.preview.equipment') }}:
                        {{ inventoryLabel(item.inventory_item_id) }}
                    </p>
                    <p
                        v-if="contactLabel(item.professional_contact_id)"
                        class="flex items-center gap-1.5"
                    >
                        <UserCheck class="size-3.5" aria-hidden="true" />
                        {{ t('tasks.templates.preview.professional') }}:
                        {{ contactLabel(item.professional_contact_id) }}
                    </p>
                    <p
                        v-if="memberNameLabel(item.assigned_member_id)"
                        class="flex items-center gap-1.5"
                    >
                        <Building2 class="size-3.5" aria-hidden="true" />
                        {{ t('tasks.templates.preview.assignee') }}:
                        {{ memberNameLabel(item.assigned_member_id) }}
                    </p>
                    <p
                        v-if="locationLabel(item.location_id)"
                        class="flex items-center gap-1.5"
                    >
                        <MapPin class="size-3.5" aria-hidden="true" />
                        {{ locationLabel(item.location_id) }}
                    </p>
                    <p
                        v-if="item.estimated_minutes"
                        class="flex items-center gap-1.5"
                    >
                        {{ formatMinutes(t, item.estimated_minutes) }}
                    </p>
                    <p v-if="item.category">
                        {{ taskCategoryLabel(t, item.category) }}
                    </p>
                </div>
            </article>
        </section>

        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card p-4"
        >
            <Button as-child variant="outline">
                <Link :href="templatesIndex.url(household.id)">
                    {{ t('tasks.common.back') }}
                </Link>
            </Button>
            <Button
                type="button"
                :disabled="processing || enabledCount === 0"
                @click="submitUse"
            >
                <Check aria-hidden="true" />
                {{
                    processing
                        ? t('tasks.common.saving')
                        : t('tasks.templates.preview.cta', {
                              household: household.name,
                          })
                }}
            </Button>
        </div>
    </TasksSubpageHeader>
</template>
