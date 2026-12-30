<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle2,
    ChevronRight,
    Clock,
    LayoutGrid,
    List,
    ListChecks,
    Plus,
    Repeat,
    Search,
    Sparkles,
    TriangleAlert,
    Wrench,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CompleteTaskModal from '@/components/tasks/CompleteTaskModal.vue';
import TaskBadges from '@/components/tasks/TaskBadges.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TaskKpiCard from '@/components/tasks/TaskKpiCard.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    formatMinutes,
    formatRelativeDate,
    formatTaskDate,
    formatTaskTime,
    memberName,
    taskCategoryLabel,
} from '@/lib/tasks';
import {
    calendar as tasksCalendar,
    create as tasksCreate,
    index as tasksIndex,
    show as taskShow,
    start as tasksStart,
} from '@/routes/households/tasks';
import { show as taskExecutionShow } from '@/routes/households/tasks/executions';
import { show as finalizeShow } from '@/routes/households/tasks/executions/finalize';
import { index as maintenanceIndex } from '@/routes/households/tasks/maintenance';
import { show as routineShow } from '@/routes/households/tasks/routines';
import { index as templatesIndex } from '@/routes/households/tasks/templates';
import type {
    TaskBreadcrumb,
    TaskCategory,
    TaskHubData,
    TaskHubFilters,
    TaskHubItem,
    TaskMember,
    TasksCan,
    TasksHousehold,
    TasksPermissions,
} from '@/types/tasks';

const props = defineProps<
    TaskHubData & {
        household: TasksHousehold;
        enabled_modules: string[];
        breadcrumbs: TaskBreadcrumb[];
        permissions: TasksPermissions;
        can: TasksCan;
        filters: TaskHubFilters;
        members: TaskMember[];
        categories: TaskCategory[];
    }
>();

const { t, locale } = useI18n();
const search = ref(props.filters.search);
const completeOpen = ref(false);
const completeTarget = ref<TaskHubItem | null>(null);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let suppressSearchWatch = false;

const chips = computed(() => [
    {
        key: 'today',
        label: t('tasks.hub.chips.today', { count: props.kpis.today }),
    },
    { key: 'upcoming', label: t('tasks.hub.chips.upcoming') },
    { key: 'mine', label: t('tasks.hub.chips.mine') },
    { key: 'all', label: t('tasks.hub.chips.all') },
    { key: 'routines', label: t('tasks.hub.chips.routines') },
    { key: 'maintenance', label: t('tasks.hub.chips.maintenance') },
    { key: 'completed', label: t('tasks.hub.chips.completed') },
]);

const kpiCards = computed(() => [
    {
        key: 'today',
        label: t('tasks.hub.kpis.today'),
        value: props.kpis.today,
        icon: CalendarDays,
    },
    {
        key: 'pending',
        label: t('tasks.hub.kpis.pending'),
        value: props.kpis.pending,
        icon: ListChecks,
    },
    {
        key: 'overdue',
        label: t('tasks.hub.kpis.overdue'),
        value: props.kpis.overdue,
        icon: Clock,
        tone:
            props.kpis.overdue > 0 ? ('danger' as const) : ('default' as const),
    },
    {
        key: 'completed',
        label: t('tasks.hub.kpis.completed'),
        value: props.kpis.completed,
        icon: CheckCircle2,
        tone: 'success' as const,
    },
    {
        key: 'maintenance',
        label: t('tasks.hub.kpis.upcomingMaintenance'),
        value: props.kpis.upcoming_maintenance,
        icon: Wrench,
    },
]);

const todayLabel = computed(() =>
    formatTaskDate(props.today, locale.value, { year: 'numeric' }),
);

const allItems = computed<TaskHubItem[]>(() => [
    ...props.groups.overdue,
    ...props.groups.today,
    ...props.groups.upcoming,
]);

const categoryValue = computed(() => props.filters.category ?? '__all__');
const responsibleValue = computed(
    () => props.filters.assigned_member_id ?? '__all__',
);

function applyFilters(overrides: Partial<TaskHubFilters> = {}): void {
    const merged = { ...props.filters, ...overrides };
    const query: Record<string, string> = {};

    if (merged.chip && merged.chip !== 'all') {
        query.chip = merged.chip;
    }

    if (merged.search) {
        query.search = merged.search;
    }

    if (merged.category) {
        query.category = merged.category;
    }

    if (merged.assigned_member_id) {
        query.assigned_member_id = merged.assigned_member_id;
    }

    if (merged.view && merged.view !== 'list') {
        query.view = merged.view;
    }

    router.get(tasksIndex.url(props.household.id), query, {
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

function changeCategory(value: unknown): void {
    const next = String(value);

    applyFilters({ category: next === '__all__' ? null : next });
}

function changeResponsible(value: unknown): void {
    const next = String(value);

    applyFilters({ assigned_member_id: next === '__all__' ? null : next });
}

function setView(view: 'list' | 'cards'): void {
    applyFilters({ view });
}

function dueLabel(item: TaskHubItem): string {
    const relative = formatRelativeDate(
        t,
        item.due_date,
        props.today,
        locale.value,
    );
    const time = formatTaskTime(item.due_time);

    return time ? `${relative} ${time}` : relative;
}

function metaParts(item: TaskHubItem): string[] {
    const parts: string[] = [dueLabel(item)];

    if (item.assigned_member_name) {
        parts.push(item.assigned_member_name);
    }

    if (item.inventory_item_name) {
        parts.push(item.inventory_item_name);
    }

    if (item.estimated_minutes) {
        parts.push(formatMinutes(t, item.estimated_minutes));
    }

    return parts;
}

function primaryHref(item: TaskHubItem): string {
    if (item.kind === 'routine') {
        return routineShow.url({
            household: props.household.id,
            task: item.task_id,
        });
    }

    if (item.kind === 'maintenance') {
        return finalizeShow.url(
            {
                household: props.household.id,
                task: item.task_id,
            },
            { query: { occurrence_id: item.occurrence_id } },
        );
    }

    return taskExecutionShow.url(
        {
            household: props.household.id,
            task: item.task_id,
        },
        { query: { occurrence_id: item.occurrence_id } },
    );
}

function primaryLabel(item: TaskHubItem): string {
    if (item.kind === 'maintenance') {
        return t('tasks.hub.row.finish');
    }

    if (item.kind === 'routine') {
        return item.status === 'in_progress' || item.status === 'paused'
            ? t('tasks.hub.row.continue')
            : t('tasks.hub.row.open');
    }

    if (item.status === 'in_progress' || item.status === 'paused') {
        return t('tasks.hub.row.continue');
    }

    return t('tasks.hub.row.start');
}

function startTask(item: TaskHubItem): void {
    router.post(
        tasksStart.url({
            household: props.household.id,
            task: item.task_id,
        }),
        { occurrence_id: item.occurrence_id },
        { preserveScroll: true },
    );
}

function openComplete(item: TaskHubItem): void {
    completeTarget.value = item;
    completeOpen.value = true;
}

function itemUrl(item: TaskHubItem): string {
    if (item.kind === 'routine') {
        return routineShow.url({
            household: props.household.id,
            task: item.task_id,
        });
    }

    return taskShow.url({
        household: props.household.id,
        task: item.task_id,
    });
}
</script>

<template>
    <Head :title="t('tasks.tabs.hub')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="hub"
    >
        <section
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5"
            :aria-label="t('tasks.hub.kpisAria')"
        >
            <TaskKpiCard
                v-for="kpi in kpiCards"
                :key="kpi.key"
                :label="kpi.label"
                :value="kpi.value"
                :icon="kpi.icon"
                :tone="kpi.tone"
            />
        </section>

        <section class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="chip in chips"
                    :key="chip.key"
                    type="button"
                    class="h-8 rounded-full px-3 font-caption text-caption transition-colors"
                    :class="
                        filters.chip === chip.key
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-secondary text-secondary-foreground hover:bg-muted'
                    "
                    :aria-pressed="filters.chip === chip.key"
                    @click="applyFilters({ chip: chip.key })"
                >
                    {{ chip.label }}
                </button>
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
                        :placeholder="t('tasks.hub.filters.searchPlaceholder')"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Select
                        :model-value="categoryValue"
                        @update:model-value="changeCategory"
                    >
                        <SelectTrigger
                            class="w-48"
                            :aria-label="t('tasks.hub.filters.categoryAria')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">
                                {{ t('tasks.hub.filters.categoryAll') }}
                            </SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            >
                                {{
                                    t('tasks.hub.filters.categoryOption', {
                                        value: taskCategoryLabel(t, category),
                                    })
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        :model-value="responsibleValue"
                        @update:model-value="changeResponsible"
                    >
                        <SelectTrigger
                            class="w-48"
                            :aria-label="t('tasks.hub.filters.responsibleAria')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">
                                {{ t('tasks.hub.filters.responsibleAll') }}
                            </SelectItem>
                            <SelectItem
                                v-for="member in members"
                                :key="member.id"
                                :value="member.id"
                            >
                                {{
                                    t('tasks.hub.filters.responsibleOption', {
                                        value: memberName(member),
                                    })
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <div
                        class="inline-flex shrink-0 gap-1 rounded-md border border-border bg-card p-1"
                        role="group"
                        :aria-label="t('tasks.hub.views.label')"
                    >
                        <Button
                            type="button"
                            size="xs"
                            :variant="
                                filters.view === 'cards' ? 'ghost' : 'default'
                            "
                            @click="setView('list')"
                        >
                            <List aria-hidden="true" />
                            {{ t('tasks.hub.views.list') }}
                        </Button>
                        <Button
                            type="button"
                            size="xs"
                            :variant="
                                filters.view === 'cards' ? 'default' : 'ghost'
                            "
                            @click="setView('cards')"
                        >
                            <LayoutGrid aria-hidden="true" />
                            {{ t('tasks.hub.views.cards') }}
                        </Button>
                    </div>

                    <Button as-child variant="outline" size="sm">
                        <Link
                            :href="tasksCalendar.url(household.id)"
                            class="inline-flex items-center gap-1.5"
                        >
                            <CalendarDays aria-hidden="true" />
                            {{ t('tasks.hub.views.calendar') }}
                        </Link>
                    </Button>
                </div>
            </div>
        </section>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex min-w-0 flex-col gap-5">
                <TaskEmptyState
                    v-if="total === 0"
                    :title="t('tasks.hub.empty.title')"
                    :description="t('tasks.hub.empty.description')"
                    :icon="ListChecks"
                >
                    <Button
                        v-if="can.write"
                        type="button"
                        variant="outline"
                        @click="
                            applyFilters({
                                chip: 'all',
                                search: '',
                                category: null,
                                assigned_member_id: null,
                            })
                        "
                    >
                        {{ t('tasks.common.clearFilters') }}
                    </Button>
                </TaskEmptyState>

                <template v-else-if="filters.view !== 'cards'">
                    <section
                        v-if="groups.overdue.length > 0"
                        class="flex flex-col gap-2"
                    >
                        <div class="flex items-baseline gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('tasks.hub.groups.overdueCount', {
                                        count: groups.overdue.length,
                                    })
                                }}
                            </h2>
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('tasks.hub.groups.overdueHint') }}
                            </span>
                        </div>
                        <div
                            class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <article
                                v-for="item in groups.overdue"
                                :key="item.occurrence_id"
                                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <Link
                                            :href="itemUrl(item)"
                                            class="font-label text-label-md text-foreground hover:underline"
                                        >
                                            {{ item.title }}
                                        </Link>
                                        <TaskBadges
                                            :category="item.category"
                                            :priority="item.priority"
                                            :show-priority="
                                                item.priority !== 'normal'
                                            "
                                            :recurrence-frequency="
                                                item.recurrence_frequency
                                            "
                                            :rotation="item.rotation"
                                            :missing-consumable="
                                                item.missing_consumable
                                            "
                                            :is-routine="item.is_routine"
                                        />
                                    </div>
                                    <p
                                        class="mt-1 font-caption text-caption text-muted-foreground"
                                    >
                                        {{ metaParts(item).join(' · ') }}
                                        <template v-if="item.description">
                                            · {{ item.description }}
                                        </template>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind !== 'maintenance'
                                        "
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('tasks.hub.row.complete')
                                        "
                                        @click="openComplete(item)"
                                    >
                                        <CheckCircle2 aria-hidden="true" />
                                    </Button>
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind === 'task' &&
                                            item.status === 'pending'
                                        "
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="startTask(item)"
                                    >
                                        {{ t('tasks.hub.row.start') }}
                                    </Button>
                                    <Button
                                        v-else
                                        as-child
                                        variant="outline"
                                        size="sm"
                                    >
                                        <Link :href="primaryHref(item)">
                                            {{ primaryLabel(item) }}
                                        </Link>
                                    </Button>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section
                        v-if="groups.today.length > 0"
                        class="flex flex-col gap-2"
                    >
                        <div class="flex items-baseline gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('tasks.hub.groups.todayHeading', {
                                        date: todayLabel,
                                        count: groups.today.length,
                                    })
                                }}
                            </h2>
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('tasks.hub.groups.todayHint') }}
                            </span>
                        </div>
                        <div
                            class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <article
                                v-for="item in groups.today"
                                :key="item.occurrence_id"
                                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <Link
                                            :href="itemUrl(item)"
                                            class="font-label text-label-md text-foreground hover:underline"
                                        >
                                            {{ item.title }}
                                        </Link>
                                        <TaskBadges
                                            :category="item.category"
                                            :priority="item.priority"
                                            :show-priority="
                                                item.priority !== 'normal'
                                            "
                                            :recurrence-frequency="
                                                item.recurrence_frequency
                                            "
                                            :rotation="item.rotation"
                                            :missing-consumable="
                                                item.missing_consumable
                                            "
                                            :is-routine="item.is_routine"
                                        />
                                    </div>
                                    <p
                                        class="mt-1 font-caption text-caption text-muted-foreground"
                                    >
                                        {{ metaParts(item).join(' · ') }}
                                        <template v-if="item.description">
                                            · {{ item.description }}
                                        </template>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind !== 'maintenance'
                                        "
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('tasks.hub.row.complete')
                                        "
                                        @click="openComplete(item)"
                                    >
                                        <CheckCircle2 aria-hidden="true" />
                                    </Button>
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind === 'task' &&
                                            item.status === 'pending'
                                        "
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="startTask(item)"
                                    >
                                        {{ t('tasks.hub.row.start') }}
                                    </Button>
                                    <Button
                                        v-else
                                        as-child
                                        variant="outline"
                                        size="sm"
                                    >
                                        <Link :href="primaryHref(item)">
                                            {{ primaryLabel(item) }}
                                        </Link>
                                    </Button>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section
                        v-if="groups.upcoming.length > 0"
                        class="flex flex-col gap-2"
                    >
                        <div class="flex items-baseline justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    filters.chip === 'completed'
                                        ? t('tasks.hub.chips.completed')
                                        : t('tasks.hub.groups.upcoming')
                                }}
                            </h2>
                            <Link
                                v-if="filters.chip !== 'completed'"
                                :href="tasksCalendar.url(household.id)"
                                class="font-caption text-caption text-primary hover:underline"
                            >
                                {{ t('tasks.hub.groups.viewCalendar') }}
                            </Link>
                        </div>
                        <div
                            class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <article
                                v-for="item in groups.upcoming"
                                :key="item.occurrence_id"
                                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <Link
                                            :href="itemUrl(item)"
                                            class="font-label text-label-md text-foreground hover:underline"
                                        >
                                            {{ item.title }}
                                        </Link>
                                        <TaskBadges
                                            :category="item.category"
                                            :priority="item.priority"
                                            :show-priority="
                                                item.priority !== 'normal'
                                            "
                                            :recurrence-frequency="
                                                item.recurrence_frequency
                                            "
                                            :rotation="item.rotation"
                                            :missing-consumable="
                                                item.missing_consumable
                                            "
                                            :is-routine="item.is_routine"
                                        />
                                    </div>
                                    <p
                                        class="mt-1 font-caption text-caption text-muted-foreground"
                                    >
                                        {{ metaParts(item).join(' · ') }}
                                        <template v-if="item.description">
                                            · {{ item.description }}
                                        </template>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind !== 'maintenance'
                                        "
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('tasks.hub.row.complete')
                                        "
                                        @click="openComplete(item)"
                                    >
                                        <CheckCircle2 aria-hidden="true" />
                                    </Button>
                                    <Button
                                        v-if="
                                            can.write &&
                                            item.kind === 'task' &&
                                            item.status === 'pending'
                                        "
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="startTask(item)"
                                    >
                                        {{ t('tasks.hub.row.start') }}
                                    </Button>
                                    <Button
                                        v-else
                                        as-child
                                        variant="outline"
                                        size="sm"
                                    >
                                        <Link :href="primaryHref(item)">
                                            {{ primaryLabel(item) }}
                                        </Link>
                                    </Button>
                                </div>
                            </article>
                        </div>
                    </section>
                </template>

                <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="item in allItems"
                        :key="item.occurrence_id"
                        class="flex flex-col justify-between gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div class="flex flex-col gap-2">
                            <div class="flex items-start justify-between gap-2">
                                <Link
                                    :href="itemUrl(item)"
                                    class="font-title text-title-md text-foreground hover:underline"
                                >
                                    {{ item.title }}
                                </Link>
                                <span
                                    class="shrink-0 rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                >
                                    {{ dueLabel(item) }}
                                </span>
                            </div>
                            <TaskBadges
                                :category="item.category"
                                :priority="item.priority"
                                :show-priority="item.priority !== 'normal'"
                                :recurrence-frequency="
                                    item.recurrence_frequency
                                "
                                :rotation="item.rotation"
                                :missing-consumable="item.missing_consumable"
                                :is-routine="item.is_routine"
                            />
                            <p
                                v-if="item.description"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 border-t border-border pt-2"
                        >
                            <span
                                class="min-w-0 truncate font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    item.assigned_member_name ??
                                    t('tasks.members.unassigned')
                                }}
                                <template v-if="item.estimated_minutes">
                                    ·
                                    {{
                                        formatMinutes(t, item.estimated_minutes)
                                    }}
                                </template>
                            </span>
                            <div class="flex shrink-0 items-center gap-1">
                                <Button
                                    v-if="
                                        can.write && item.kind !== 'maintenance'
                                    "
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="t('tasks.hub.row.complete')"
                                    @click="openComplete(item)"
                                >
                                    <CheckCircle2 aria-hidden="true" />
                                </Button>
                                <Button as-child size="xs">
                                    <Link :href="primaryHref(item)">
                                        {{ primaryLabel(item) }}
                                        <ChevronRight aria-hidden="true" />
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </article>
                </div>
            </div>

            <aside class="flex flex-col gap-4">
                <article
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.hub.rail.routineTitle') }}
                        </h2>
                        <Badge
                            v-if="right_rail.routine_in_progress?.progress"
                            variant="secondary"
                            class="bg-accent text-accent-foreground"
                        >
                            {{
                                t('tasks.hub.rail.routineProgress', {
                                    completed:
                                        right_rail.routine_in_progress.progress
                                            .completed,
                                    total: right_rail.routine_in_progress
                                        .progress.total,
                                })
                            }}
                        </Badge>
                    </div>

                    <template v-if="right_rail.routine_in_progress">
                        <div>
                            <p class="font-label text-label-md text-foreground">
                                {{ right_rail.routine_in_progress.title }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ dueLabel(right_rail.routine_in_progress) }}
                                <template
                                    v-if="
                                        right_rail.routine_in_progress.progress
                                            ?.members.length
                                    "
                                >
                                    ·
                                    {{
                                        right_rail.routine_in_progress.progress.members
                                            .map((member) => member.member_name)
                                            .filter(Boolean)
                                            .join(', ')
                                    }}
                                </template>
                            </p>
                        </div>
                        <Progress
                            :value="
                                right_rail.routine_in_progress.progress
                                    ?.percent ?? 0
                            "
                        />
                        <Button as-child variant="secondary">
                            <Link
                                :href="
                                    routineShow.url({
                                        household: household.id,
                                        task: right_rail.routine_in_progress
                                            .task_id,
                                    })
                                "
                            >
                                <Repeat aria-hidden="true" />
                                {{ t('tasks.hub.rail.continueRoutine') }}
                            </Link>
                        </Button>
                    </template>
                    <p
                        v-else
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.hub.rail.noRoutine') }}
                    </p>
                </article>

                <article
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.hub.rail.maintenanceTitle') }}
                        </h2>
                        <Link
                            :href="maintenanceIndex.url(household.id)"
                            class="font-caption text-caption text-primary hover:underline"
                        >
                            {{ t('tasks.hub.rail.viewAll') }}
                        </Link>
                    </div>

                    <Link
                        v-if="right_rail.next_maintenance"
                        :href="
                            finalizeShow.url(
                                {
                                    household: household.id,
                                    task: right_rail.next_maintenance.task_id,
                                },
                                {
                                    query: {
                                        occurrence_id:
                                            right_rail.next_maintenance
                                                .occurrence_id,
                                    },
                                },
                            )
                        "
                        class="flex items-start gap-2.5 rounded-md border border-border bg-background p-3 hover:bg-secondary/40"
                    >
                        <Wrench
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <p class="font-label text-label-md text-foreground">
                                {{ right_rail.next_maintenance.title }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ dueLabel(right_rail.next_maintenance) }}
                            </p>
                        </div>
                    </Link>

                    <Link
                        v-if="right_rail.open_incidents > 0"
                        :href="maintenanceIndex.url(household.id)"
                        class="flex items-start gap-2.5 rounded-md border border-border bg-background p-3 hover:bg-secondary/40"
                    >
                        <TriangleAlert
                            class="mt-0.5 size-4 shrink-0 text-warning-foreground"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <p class="font-label text-label-md text-foreground">
                                {{
                                    t('tasks.hub.rail.openIncidentsCount', {
                                        count: right_rail.open_incidents,
                                    })
                                }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('tasks.hub.rail.outOfServiceCount', {
                                        count: right_rail.out_of_service_incidents,
                                    })
                                }}
                            </p>
                        </div>
                    </Link>

                    <p
                        v-if="
                            !right_rail.next_maintenance &&
                            right_rail.open_incidents === 0
                        "
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.hub.rail.none') }}
                    </p>
                </article>

                <article
                    class="flex flex-col gap-2.5 rounded-lg border border-border bg-card p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.hub.rail.quickTitle') }}
                    </h2>
                    <Link
                        :href="
                            tasksCreate.url(household.id, {
                                query: { kind: 'maintenance' },
                            })
                        "
                        class="flex items-center justify-between gap-2 rounded-md bg-secondary/50 p-2.5 font-body text-body-sm text-foreground hover:bg-secondary"
                    >
                        <span class="flex items-center gap-2">
                            <Sparkles
                                class="size-4 text-primary"
                                aria-hidden="true"
                            />
                            {{ t('tasks.hub.rail.quickCreate') }}
                        </span>
                        <ChevronRight
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                    <Link
                        :href="templatesIndex.url(household.id)"
                        class="flex items-center justify-between gap-2 rounded-md bg-secondary/50 p-2.5 font-body text-body-sm text-foreground hover:bg-secondary"
                    >
                        <span class="flex items-center gap-2">
                            <ListChecks
                                class="size-4 text-primary"
                                aria-hidden="true"
                            />
                            {{ t('tasks.hub.rail.quickTemplate') }}
                        </span>
                        <ChevronRight
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                    <Button
                        v-if="can.write"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link
                            :href="
                                tasksCreate.url(household.id, {
                                    query: { kind: 'task' },
                                })
                            "
                        >
                            <Plus aria-hidden="true" />
                            {{ t('tasks.header.newTask') }}
                        </Link>
                    </Button>
                </article>
            </aside>
        </div>

        <CompleteTaskModal
            v-if="completeTarget"
            v-model:open="completeOpen"
            :household-id="household.id"
            :task-id="completeTarget.task_id"
            :occurrence-id="completeTarget.occurrence_id"
            :task-title="completeTarget.title"
            :default-date="today"
        />
    </TasksShell>
</template>
