<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarClock, List, Search, Timeline } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskBadges from '@/components/tasks/TaskBadges.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    formatMeasurementValue,
    formatMinutes,
    formatTaskDate,
    formatTaskMoney,
} from '@/lib/tasks';
import { index as historyIndex } from '@/routes/households/tasks/history';
import { show as historyShow } from '@/routes/households/tasks/history';
import type {
    TaskBreadcrumb,
    TaskHistoryFilters,
    TaskOccurrenceRecord,
    TaskPaginator,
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
    executions: TaskPaginator<TaskOccurrenceRecord>;
    filters: TaskHistoryFilters;
}>();

const { t, locale } = useI18n();
const view = ref<'list' | 'timeline'>('list');
const search = ref(props.filters.search);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let suppressSearchWatch = false;

const seriesValue = computed(() => props.filters.series ?? '__all__');
const resultValue = computed(() => props.filters.result ?? '__all__');

const seriesOptions = computed(() => {
    const seen = new Map<string, string>();

    for (const execution of props.executions.data) {
        const taskId = execution.task_id;

        if (!seen.has(taskId)) {
            seen.set(
                taskId,
                execution.title ??
                    execution.task?.title ??
                    t('tasks.history.unknownSeries'),
            );
        }
    }

    if (props.filters.series && !seen.has(props.filters.series)) {
        seen.set(props.filters.series, t('tasks.history.selectedSeries'));
    }

    return [...seen.entries()].map(([id, label]) => ({ id, label }));
});

const resultOptions = computed(() => [
    { value: '__all__', label: t('tasks.history.filters.allResults') },
    {
        value: 'correct',
        label: t('tasks.history.filters.resultOption', {
            value: t('tasks.results.correct'),
        }),
    },
    {
        value: 'with_incidents',
        label: t('tasks.history.filters.resultOption', {
            value: t('tasks.results.with_incidents'),
        }),
    },
    {
        value: 'incorrect',
        label: t('tasks.history.filters.resultOption', {
            value: t('tasks.results.incorrect'),
        }),
    },
]);

function applyFilters(
    overrides: Partial<TaskHistoryFilters> & { page?: number } = {},
): void {
    const merged = { ...props.filters, ...overrides };
    const query: Record<string, string> = {};

    if (merged.search) {
        query.search = merged.search;
    }

    if (merged.series) {
        query.series = merged.series;
    }

    if (merged.result) {
        query.result = merged.result;
    }

    if (merged.kind) {
        query.kind = merged.kind;
    }

    if (merged.per_page && merged.per_page !== 20) {
        query.per_page = String(merged.per_page);
    }

    if (overrides.page && overrides.page > 1) {
        query.page = String(overrides.page);
    }

    router.get(historyIndex.url(props.household.id), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(
    () => props.filters.search,
    (value) => {
        if (value !== search.value) {
            suppressSearchWatch = true;
            search.value = value;
        }
    },
);

watch(search, (value) => {
    if (suppressSearchWatch) {
        suppressSearchWatch = false;

        return;
    }

    if (value === props.filters.search) {
        return;
    }

    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters({ search: value.trim() });
    }, 300);
});

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});

function changeSeries(value: unknown): void {
    const next = String(value);

    applyFilters({ series: next === '__all__' ? null : next });
}

function changeResult(value: unknown): void {
    const next = String(value);

    applyFilters({ result: next === '__all__' ? null : next });
}

function executionTitle(execution: TaskOccurrenceRecord): string {
    return (
        execution.title ?? execution.task?.title ?? t('tasks.history.untitled')
    );
}

function executionDate(execution: TaskOccurrenceRecord): string {
    return formatTaskDate(
        execution.completed_at ?? execution.due_date,
        locale.value,
    );
}

function executionMeta(execution: TaskOccurrenceRecord): string {
    const parts: string[] = [executionDate(execution)];

    parts.push(
        execution.completed_by_name ??
            execution.assigned_member_name ??
            t('tasks.history.noPerformer'),
    );

    if (execution.real_duration_minutes) {
        parts.push(formatMinutes(t, execution.real_duration_minutes));
    }

    if (
        execution.real_cost_minor !== null &&
        execution.real_cost_minor !== undefined
    ) {
        parts.push(
            formatTaskMoney(
                execution.real_cost_minor,
                execution.currency ?? 'EUR',
                locale.value,
            ),
        );
    }

    if (execution.measurements) {
        const first = Object.entries(execution.measurements)[0];

        if (first) {
            parts.push(`${first[0]} ${formatMeasurementValue(first[1])}`);
        }
    }

    return parts.join(' · ');
}

function executionUrl(execution: TaskOccurrenceRecord): string {
    return historyShow.url({
        household: props.household.id,
        occurrence: execution.id,
    });
}

function goToPage(page: number): void {
    if (
        page < 1 ||
        page > props.executions.meta.last_page ||
        page === props.executions.meta.current_page
    ) {
        return;
    }

    applyFilters({ page });
}
</script>

<template>
    <Head :title="t('tasks.tabs.history')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="history"
    >
        <section class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div
                    class="inline-flex shrink-0 gap-1 rounded-md border border-border bg-card p-1"
                    role="group"
                    :aria-label="t('tasks.history.viewLabel')"
                >
                    <Button
                        type="button"
                        size="xs"
                        :variant="view === 'list' ? 'default' : 'ghost'"
                        @click="view = 'list'"
                    >
                        <List aria-hidden="true" />
                        {{ t('tasks.history.views.list') }}
                    </Button>
                    <Button
                        type="button"
                        size="xs"
                        :variant="view === 'timeline' ? 'default' : 'ghost'"
                        @click="view = 'timeline'"
                    >
                        <Timeline aria-hidden="true" />
                        {{ t('tasks.history.views.timeline') }}
                    </Button>
                </div>
            </div>

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative min-w-0 flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-10"
                        :placeholder="
                            t('tasks.history.filters.searchPlaceholder')
                        "
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Select
                        :model-value="seriesValue"
                        @update:model-value="changeSeries"
                    >
                        <SelectTrigger
                            class="w-64"
                            :aria-label="t('tasks.history.filters.seriesAria')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">
                                {{ t('tasks.history.filters.allSeries') }}
                            </SelectItem>
                            <SelectItem
                                v-for="option in seriesOptions"
                                :key="option.id"
                                :value="option.id"
                            >
                                {{
                                    t('tasks.history.filters.seriesOption', {
                                        value: option.label,
                                    })
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        :model-value="resultValue"
                        @update:model-value="changeResult"
                    >
                        <SelectTrigger
                            class="w-48"
                            :aria-label="t('tasks.history.filters.resultAria')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in resultOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
        </section>

        <TaskEmptyState
            v-if="executions.data.length === 0"
            :title="t('tasks.history.empty.title')"
            :description="t('tasks.history.empty.description')"
            :icon="CalendarClock"
        />

        <section
            v-else-if="view === 'list'"
            class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
        >
            <article
                v-for="execution in executions.data"
                :key="execution.id"
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <Link
                        :href="executionUrl(execution)"
                        class="font-label text-label-md text-foreground hover:underline"
                    >
                        {{ executionTitle(execution) }}
                    </Link>
                    <p
                        class="mt-1 font-caption text-caption text-muted-foreground"
                    >
                        {{ executionMeta(execution) }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <TaskBadges :result="execution.result ?? 'correct'" />
                    <Button as-child variant="outline" size="xs">
                        <Link :href="executionUrl(execution)">
                            {{ t('tasks.history.viewSheet') }}
                        </Link>
                    </Button>
                </div>
            </article>
        </section>

        <section v-else class="flex flex-col gap-0">
            <article
                v-for="execution in executions.data"
                :key="execution.id"
                class="relative flex gap-4 border-l border-border pb-5 pl-5 last:pb-0"
            >
                <span
                    class="absolute top-1.5 -left-[5px] size-2.5 rounded-full bg-primary"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ executionDate(execution) }}
                    </p>
                    <Link
                        :href="executionUrl(execution)"
                        class="font-label text-label-md text-foreground hover:underline"
                    >
                        {{ executionTitle(execution) }}
                    </Link>
                    <p
                        class="mt-0.5 font-caption text-caption text-muted-foreground"
                    >
                        {{ executionMeta(execution) }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <TaskBadges :result="execution.result ?? 'correct'" />
                        <Button as-child variant="outline" size="xs">
                            <Link :href="executionUrl(execution)">
                                {{ t('tasks.history.viewSheet') }}
                            </Link>
                        </Button>
                    </div>
                </div>
            </article>
        </section>

        <div
            v-if="executions.meta.total > 0"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card px-4 py-2.5 font-caption text-caption text-muted-foreground"
        >
            <span>
                {{
                    t('tasks.common.showing', {
                        from: executions.meta.from ?? 0,
                        to: executions.meta.to ?? 0,
                        total: executions.meta.total,
                    })
                }}
            </span>
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="executions.meta.current_page <= 1"
                    @click="goToPage(executions.meta.current_page - 1)"
                >
                    {{ t('tasks.common.previous') }}
                </Button>
                <span class="px-1 tabular-nums">
                    {{
                        t('tasks.common.page', {
                            current: executions.meta.current_page,
                            last: executions.meta.last_page,
                        })
                    }}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="
                        executions.meta.current_page >=
                        executions.meta.last_page
                    "
                    @click="goToPage(executions.meta.current_page + 1)"
                >
                    {{ t('tasks.common.next') }}
                </Button>
            </div>
        </div>
    </TasksShell>
</template>
