<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, FileText, Info, Package, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    formatMeasurementValue,
    formatMinutes,
    formatTaskDate,
    formatTaskDateTime,
    formatTaskMoney,
    formatTaskTime,
    taskResultLabel,
    taskStateLabel,
} from '@/lib/tasks';
import { index as historyIndex } from '@/routes/households/tasks/history';
import type {
    TaskBreadcrumb,
    TaskHistoryDetail,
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
    execution: TaskHistoryDetail;
}>();

const { t, locale } = useI18n();

const subtitle = computed(() => {
    const date = formatTaskDate(
        props.execution.completed_at ?? props.execution.due_date,
        locale.value,
    );
    const performer =
        props.execution.completed_by_name ?? t('tasks.history.noPerformer');

    return t('tasks.history.detailSubtitle', { date, performer });
});

const measurementEntries = computed(() =>
    Object.entries(props.execution.measurements ?? {}),
);

const resultText = computed(() => {
    if (props.execution.result === 'correct') {
        return t('tasks.results.correctNoIncidents');
    }

    return props.execution.result
        ? taskResultLabel(t, props.execution.result)
        : '—';
});

const economicTransactionUrl = computed(() =>
    props.execution.economic_transaction_id
        ? `/households/${props.household.id}/economy/${props.execution.economic_transaction_id}`
        : null,
);

function documentKindLabel(kind: string): string {
    return t(`tasks.documentKinds.${kind}`);
}
</script>

<template>
    <Head :title="execution.title" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="historyIndex.url(household.id)"
        :back-label="t('tasks.history.back')"
        :title="execution.title"
        :subtitle="subtitle"
    >
        <template #badge>
            <Badge variant="secondary" class="bg-accent text-accent-foreground">
                {{ taskStateLabel(t, 'completed') }}
            </Badge>
        </template>

        <template #actions>
            <Badge variant="outline">
                {{
                    execution.kind === 'maintenance'
                        ? t('tasks.tabs.maintenance')
                        : t(`tasks.kinds.${execution.kind}`)
                }}
            </Badge>
        </template>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article
                class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
            >
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.history.detail.plannedDate') }}
                </span>
                <span class="font-label text-label-md text-foreground">
                    {{ formatTaskDate(execution.due_date, locale) || '—' }}
                    <template v-if="execution.due_time">
                        · {{ formatTaskTime(execution.due_time) }}
                    </template>
                </span>
            </article>
            <article
                class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
            >
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.history.detail.realDate') }}
                </span>
                <span class="font-label text-label-md text-foreground">
                    {{
                        formatTaskDateTime(execution.completed_at, locale) ||
                        '—'
                    }}
                </span>
            </article>
            <article
                class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
            >
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.history.detail.realDuration') }}
                </span>
                <span class="font-label text-label-md text-foreground">
                    {{
                        execution.real_duration_minutes
                            ? formatMinutes(t, execution.real_duration_minutes)
                            : '—'
                    }}
                </span>
            </article>
            <article
                class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
            >
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.history.detail.result') }}
                </span>
                <span class="font-label text-label-md text-foreground">
                    {{ resultText }}
                </span>
            </article>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center gap-2">
                    <Info
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.history.detail.measurementsTitle') }}
                    </h2>
                </div>
                <p
                    v-if="measurementEntries.length === 0"
                    class="font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.history.detail.noMeasurements') }}
                </p>
                <dl v-else class="grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="[label, value] in measurementEntries"
                        :key="label"
                        class="flex flex-col gap-0.5 rounded-md border border-border bg-background px-3 py-2"
                    >
                        <dt
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ label }}
                        </dt>
                        <dd class="font-label text-label-md text-foreground">
                            {{ formatMeasurementValue(value) }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center gap-2">
                    <Package
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.history.detail.materialsTitle') }}
                    </h2>
                </div>

                <p
                    v-if="execution.materials.length === 0"
                    class="font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.history.detail.noMaterials') }}
                </p>
                <ul v-else class="grid gap-2">
                    <li
                        v-for="material in execution.materials"
                        :key="
                            material.id ??
                            `${material.name}-${material.quantity}`
                        "
                        class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-background px-3 py-2"
                    >
                        <span class="font-label text-label-md text-foreground">
                            {{ material.name }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ material.quantity }}
                            {{ material.unit ?? '' }}
                            <template v-if="material.stock_discounted_at">
                                · {{ t('tasks.history.detail.discounted') }}
                            </template>
                        </span>
                    </li>
                </ul>

                <div
                    class="flex flex-col gap-2 rounded-md border border-border bg-background px-3 py-2.5"
                >
                    <div class="flex items-center gap-2">
                        <Wallet
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="font-label text-label-md text-foreground">
                            {{ t('tasks.history.detail.economyLink') }}
                        </span>
                    </div>
                    <div
                        v-if="
                            execution.real_cost_minor !== null &&
                            execution.real_cost_minor !== undefined
                        "
                        class="flex flex-wrap items-center justify-between gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <span>
                            {{
                                formatTaskMoney(
                                    execution.real_cost_minor,
                                    execution.currency ?? 'EUR',
                                    locale,
                                )
                            }}
                        </span>
                        <Button
                            v-if="economicTransactionUrl"
                            as-child
                            variant="outline"
                            size="xs"
                        >
                            <Link :href="economicTransactionUrl">
                                {{ t('tasks.common.open') }}
                            </Link>
                        </Button>
                    </div>
                    <p
                        v-else
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.history.detail.noEconomyLink') }}
                    </p>
                </div>
            </section>
        </div>

        <section
            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <FileText
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.history.detail.observationsTitle') }}
                    </h2>
                </div>
                <Badge variant="outline">
                    {{
                        t('tasks.history.detail.attachmentsCount', {
                            count:
                                execution.documents.length +
                                execution.photos.length,
                        })
                    }}
                </Badge>
            </div>

            <p
                v-if="execution.notes"
                class="font-body text-body-sm text-foreground"
            >
                {{ execution.notes }}
            </p>
            <p v-else class="font-body text-body-sm text-muted-foreground">
                {{ t('tasks.history.detail.noNotes') }}
            </p>

            <p
                v-if="execution.inventory_item_name || execution.location_name"
                class="font-caption text-caption text-muted-foreground"
            >
                <template v-if="execution.inventory_item_name">
                    {{ t('tasks.history.detail.equipment') }}:
                    {{ execution.inventory_item_name }}
                </template>
                <template
                    v-if="
                        execution.inventory_item_name && execution.location_name
                    "
                >
                    ·
                </template>
                <template v-if="execution.location_name">
                    {{ t('tasks.history.detail.location') }}:
                    {{ execution.location_name }}
                </template>
            </p>

            <div class="grid gap-2 lg:grid-cols-2">
                <div
                    v-for="document in execution.documents"
                    :key="document.id"
                    class="flex items-center gap-2 rounded-md border border-border bg-background px-3 py-2"
                >
                    <CheckCircle2
                        class="size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{
                                document.title ??
                                documentKindLabel(document.kind)
                            }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ documentKindLabel(document.kind) }}
                        </p>
                    </div>
                </div>
                <div
                    v-for="photo in execution.photos"
                    :key="photo.id"
                    class="flex items-center gap-2 rounded-md border border-border bg-background px-3 py-2"
                >
                    <FileText
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{
                                photo.original_filename ??
                                t('tasks.history.detail.photo')
                            }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.history.detail.photo') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </TasksSubpageHeader>
</template>
