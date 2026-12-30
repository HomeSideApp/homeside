<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Clock,
    Plus,
    UserCheck,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CompleteTaskModal from '@/components/tasks/CompleteTaskModal.vue';
import RescheduleModal from '@/components/tasks/RescheduleModal.vue';
import TaskBadges from '@/components/tasks/TaskBadges.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    addDaysIso,
    addMonthsIso,
    formatRelativeDate,
    formatTaskDate,
    formatTaskTime,
    localTodayIso,
    parseIsoDate,
    startOfWeekIso,
    taskKindLabel,
    toIsoDate,
} from '@/lib/tasks';
import {
    calendar as tasksCalendar,
    create as tasksCreate,
    show as taskShow,
} from '@/routes/households/tasks';
import { show as executionShow } from '@/routes/households/tasks/executions';
import { show as finalizeShow } from '@/routes/households/tasks/executions/finalize';
import { show as routineShow } from '@/routes/households/tasks/routines';
import type {
    TaskBreadcrumb,
    TaskCalendarData,
    TaskCalendarFilters,
    TaskCalendarItem,
    TaskCategory,
    TaskMember,
    TaskRescheduleScope,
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
    calendar: TaskCalendarData;
    view: 'month' | 'week' | 'day' | 'agenda';
    date: string;
    filters: TaskCalendarFilters;
    members: TaskMember[];
    categories: TaskCategory[];
}>();

const { t, locale } = useI18n();
const selectedItem = ref<TaskCalendarItem | null>(null);
const rescheduleTarget = ref<TaskCalendarItem | null>(null);
const rescheduleOpen = ref(false);
const rescheduleScope = ref<TaskRescheduleScope>('single');
const completeTarget = ref<TaskCalendarItem | null>(null);
const completeOpen = ref(false);

const today = computed(() => localTodayIso());

const viewOptions = computed<
    Array<{ key: 'month' | 'week' | 'day' | 'agenda'; label: string }>
>(() => [
    { key: 'month', label: t('tasks.calendar.views.month') },
    { key: 'week', label: t('tasks.calendar.views.week') },
    { key: 'day', label: t('tasks.calendar.views.day') },
    { key: 'agenda', label: t('tasks.calendar.views.agenda') },
]);

const typeOptions = computed<Array<{ key: string; label: string }>>(() => [
    { key: 'all', label: t('tasks.calendar.filters.all') },
    { key: 'task', label: t('tasks.calendar.filters.task') },
    { key: 'routine', label: t('tasks.calendar.filters.routine') },
    { key: 'maintenance', label: t('tasks.calendar.filters.maintenance') },
    { key: 'appointment', label: t('tasks.calendar.filters.appointment') },
]);

const viewWeekdays = computed(() => [
    t('tasks.weekdays.mon'),
    t('tasks.weekdays.tue'),
    t('tasks.weekdays.wed'),
    t('tasks.weekdays.thu'),
    t('tasks.weekdays.fri'),
    t('tasks.weekdays.sat'),
    t('tasks.weekdays.sun'),
]);

const monthTitle = computed(() => {
    const date = parseIsoDate(props.date);

    try {
        const label = new Intl.DateTimeFormat(locale.value, {
            month: 'long',
            year: 'numeric',
        }).format(date);

        return label.charAt(0).toUpperCase() + label.slice(1);
    } catch {
        return props.date;
    }
});

const weekRangeTitle = computed(() => {
    const start = parseIsoDate(props.calendar.start);
    const end = parseIsoDate(props.calendar.end);

    try {
        const startDay = new Intl.DateTimeFormat(locale.value, {
            day: 'numeric',
            month: start.getMonth() === end.getMonth() ? undefined : 'long',
        }).format(start);
        const endLabel = new Intl.DateTimeFormat(locale.value, {
            day: 'numeric',
            month: 'long',
        }).format(end);

        return t('tasks.calendar.weekRange', {
            start: startDay,
            end: endLabel,
        });
    } catch {
        return `${props.calendar.start} – ${props.calendar.end}`;
    }
});

const dayTitle = computed(() => {
    try {
        const label = new Intl.DateTimeFormat(locale.value, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(parseIsoDate(props.date));

        return label.charAt(0).toUpperCase() + label.slice(1);
    } catch {
        return props.date;
    }
});

const agendaTitle = computed(() =>
    t('tasks.calendar.agendaRange', {
        start: formatTaskDate(props.calendar.start, locale.value),
        end: formatTaskDate(props.calendar.end, locale.value),
    }),
);

const viewTitle = computed(() => {
    if (props.view === 'month') {
        return monthTitle.value;
    }

    if (props.view === 'week') {
        return weekRangeTitle.value;
    }

    if (props.view === 'day') {
        return dayTitle.value;
    }

    return agendaTitle.value;
});

function daysBetween(startIso: string, endIso: string): string[] {
    const dates: string[] = [];
    let current = startIso;

    while (current <= endIso && dates.length < 400) {
        dates.push(current);
        current = addDaysIso(current, 1);
    }

    return dates;
}

const monthCells = computed(() => {
    const gridStart = startOfWeekIso(props.calendar.start);
    const endDate = parseIsoDate(props.calendar.end);
    const weekDay = endDate.getDay();
    const trailing = weekDay === 0 ? 0 : 7 - weekDay;
    const gridEnd = addDaysIso(toIsoDate(endDate), trailing);
    const month = props.calendar.start.slice(0, 7);

    return daysBetween(gridStart, gridEnd).map((day) => ({
        date: day,
        inMonth: day.slice(0, 7) === month,
        isToday: day === today.value,
        items: props.calendar.days[day] ?? [],
    }));
});

const weekCells = computed(() =>
    daysBetween(props.calendar.start, props.calendar.end).map((day) => ({
        date: day,
        isToday: day === today.value,
        items: props.calendar.days[day] ?? [],
    })),
);

const dayItems = computed(() => props.calendar.days[props.date] ?? []);

const agendaItems = computed(() => props.calendar.items);

function calendarQuery(
    overrides: Partial<{
        view: typeof props.view;
        date: string;
        type: string;
    }> = {},
): Record<string, string> {
    const nextView = overrides.view ?? props.view;
    const nextDate = overrides.date ?? props.date;
    const nextType = overrides.type ?? props.filters.type;
    const query: Record<string, string> = {
        view: nextView,
        date: nextDate,
    };

    if (nextType && nextType !== 'all') {
        query.type = nextType;
    }

    if (props.filters.category) {
        query.category = props.filters.category;
    }

    if (props.filters.assigned_member_id) {
        query.assigned_member_id = props.filters.assigned_member_id;
    }

    return query;
}

function visitCalendar(
    overrides: Partial<{
        view: typeof props.view;
        date: string;
        type: string;
    }> = {},
): void {
    router.get(
        tasksCalendar.url(props.household.id),
        calendarQuery(overrides),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function setView(view: typeof props.view): void {
    visitCalendar({ view });
}

function setType(type: string): void {
    visitCalendar({ type });
}

function goToday(): void {
    visitCalendar({ date: today.value });
}

function navigate(delta: -1 | 1): void {
    if (props.view === 'month') {
        visitCalendar({ date: addMonthsIso(props.date, delta) });
    } else if (props.view === 'week') {
        visitCalendar({ date: addDaysIso(props.date, delta * 7) });
    } else if (props.view === 'agenda') {
        visitCalendar({ date: addDaysIso(props.date, delta * 30) });
    } else {
        visitCalendar({ date: addDaysIso(props.date, delta) });
    }
}

function openItem(item: TaskCalendarItem): void {
    selectedItem.value = item;
}

function closeItem(): void {
    selectedItem.value = null;
}

function displayKind(item: TaskCalendarItem): string {
    return item.appointment_at ? 'appointment' : item.kind;
}

function itemTime(item: TaskCalendarItem): string {
    return formatTaskTime(item.due_time);
}

function itemMeta(item: TaskCalendarItem): string {
    const parts: string[] = [];

    if (item.assigned_member_name) {
        parts.push(item.assigned_member_name);
    }

    if (item.professional_contact_name) {
        parts.push(item.professional_contact_name);
    }

    if (item.inventory_item_name) {
        parts.push(item.inventory_item_name);
    }

    return parts.join(' · ');
}

function itemDetailUrl(item: TaskCalendarItem): string {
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

function itemContinueUrl(item: TaskCalendarItem): string {
    if (item.kind === 'routine') {
        return routineShow.url({
            household: props.household.id,
            task: item.task_id,
        });
    }

    return executionShow.url(
        {
            household: props.household.id,
            task: item.task_id,
        },
        { query: { occurrence_id: item.occurrence_id } },
    );
}

function openReschedule(
    item: TaskCalendarItem,
    scope: TaskRescheduleScope,
): void {
    rescheduleTarget.value = item;
    rescheduleScope.value = scope;
    rescheduleOpen.value = true;
    closeItem();
}

function openComplete(item: TaskCalendarItem): void {
    completeTarget.value = item;
    completeOpen.value = true;
    closeItem();
}

function dayLabel(day: string): string {
    return formatTaskDate(day, locale.value, {
        weekday: 'short',
        day: 'numeric',
        year: undefined,
    });
}

function monthCellLabel(day: string): string {
    return formatTaskDate(day, locale.value, {
        day: 'numeric',
        year: undefined,
    });
}

function calendarDayTitle(day: string): string {
    const label = formatRelativeDate(t, day, today.value, locale.value);

    return `${label}, ${formatTaskDate(day, locale.value, { day: 'numeric', month: 'short', year: undefined })}`;
}

function kindBadgeClass(item: TaskCalendarItem): string {
    if (item.appointment_at) {
        return 'bg-muted text-info-foreground';
    }

    if (item.kind === 'maintenance') {
        return 'bg-secondary text-warning-foreground';
    }

    if (item.kind === 'routine') {
        return 'bg-secondary text-primary';
    }

    return 'bg-accent text-accent-foreground';
}

const rescheduleTitle = computed(() => rescheduleTarget.value?.title ?? '');

// Reference categories so the contract prop stays documented for T5 filters.
void props.categories;
</script>

<template>
    <Head :title="t('tasks.tabs.calendar')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="calendar"
    >
        <section class="flex flex-col gap-4">
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card p-4"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <Button
                        v-for="option in viewOptions"
                        :key="option.key"
                        type="button"
                        size="sm"
                        :variant="view === option.key ? 'secondary' : 'ghost'"
                        :class="view === option.key ? 'text-primary' : ''"
                        @click="setView(option.key)"
                    >
                        {{ option.label }}
                    </Button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon-sm"
                        :aria-label="t('tasks.calendar.previous')"
                        @click="navigate(-1)"
                    >
                        <ChevronLeft aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="goToday"
                    >
                        {{
                            t('tasks.calendar.todayButton', {
                                date: formatTaskDate(today, locale, {
                                    day: 'numeric',
                                    month: 'short',
                                    year: undefined,
                                }),
                            })
                        }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon-sm"
                        :aria-label="t('tasks.calendar.next')"
                        @click="navigate(1)"
                    >
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="option in typeOptions"
                    :key="option.key"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-caption text-caption transition-colors"
                    :class="
                        filters.type === option.key
                            ? 'bg-primary text-primary-foreground'
                            : option.key === 'task'
                              ? 'bg-accent text-accent-foreground'
                              : option.key === 'routine'
                                ? 'bg-secondary text-primary'
                                : option.key === 'maintenance'
                                  ? 'bg-secondary text-warning-foreground'
                                  : option.key === 'appointment'
                                    ? 'bg-muted text-info-foreground'
                                    : 'bg-secondary text-secondary-foreground'
                    "
                    :aria-pressed="filters.type === option.key"
                    @click="setType(option.key)"
                >
                    <Wrench
                        v-if="option.key === 'maintenance'"
                        class="size-3"
                        aria-hidden="true"
                    />
                    <UserCheck
                        v-else-if="option.key === 'appointment'"
                        class="size-3"
                        aria-hidden="true"
                    />
                    <Clock
                        v-else-if="option.key === 'routine'"
                        class="size-3"
                        aria-hidden="true"
                    />
                    {{ option.label }}
                </button>
            </div>

            <h2 class="font-title text-title-md text-foreground">
                {{ viewTitle }}
            </h2>

            <section
                v-if="view === 'month'"
                class="overflow-hidden rounded-lg border border-border bg-card"
            >
                <div
                    class="grid grid-cols-7 border-b border-border bg-secondary/40 py-2 text-center font-caption text-caption text-muted-foreground"
                >
                    <span v-for="weekday in viewWeekdays" :key="weekday">
                        {{ weekday }}
                    </span>
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-border">
                    <div
                        v-for="cell in monthCells"
                        :key="cell.date"
                        class="flex min-h-[118px] min-w-0 flex-col gap-1 p-2"
                        :class="
                            cell.isToday
                                ? 'bg-accent/30'
                                : cell.inMonth
                                  ? ''
                                  : 'bg-muted/30'
                        "
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span
                                class="font-caption text-caption"
                                :class="
                                    cell.isToday
                                        ? 'font-label text-primary'
                                        : cell.inMonth
                                          ? 'text-foreground'
                                          : 'text-muted-foreground'
                                "
                            >
                                {{ monthCellLabel(cell.date) }}
                            </span>
                            <Link
                                v-if="can.write"
                                :href="
                                    tasksCreate.url(household.id, {
                                        query: { due_date: cell.date },
                                    })
                                "
                                class="rounded p-0.5 text-muted-foreground hover:bg-secondary hover:text-foreground"
                                :aria-label="
                                    t('tasks.calendar.addOnDay', {
                                        date: cell.date,
                                    })
                                "
                            >
                                <Plus class="size-3" aria-hidden="true" />
                            </Link>
                        </div>
                        <button
                            v-for="item in cell.items.slice(0, 3)"
                            :key="item.occurrence_id"
                            type="button"
                            class="truncate rounded px-1.5 py-0.5 text-left font-caption text-caption hover:opacity-80"
                            :class="kindBadgeClass(item)"
                            @click="openItem(item)"
                        >
                            {{ item.title }}
                        </button>
                        <span
                            v-if="cell.items.length > 3"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            +{{ cell.items.length - 3 }}
                        </span>
                    </div>
                </div>
            </section>

            <section
                v-else-if="view === 'week'"
                class="overflow-x-auto rounded-lg border border-border bg-card p-5"
            >
                <div class="grid min-w-[900px] grid-cols-7 gap-3">
                    <div
                        v-for="cell in weekCells"
                        :key="cell.date"
                        class="flex min-w-0 flex-col gap-2"
                    >
                        <div
                            class="font-caption text-caption"
                            :class="
                                cell.isToday
                                    ? 'font-label text-primary'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ dayLabel(cell.date) }}
                            <template v-if="cell.isToday">
                                ({{ t('tasks.common.today') }})
                            </template>
                        </div>
                        <p
                            v-if="cell.items.length === 0"
                            class="rounded-md border border-dashed border-border px-2 py-3 text-center font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.calendar.noTasks') }}
                        </p>
                        <button
                            v-for="item in cell.items"
                            :key="item.occurrence_id"
                            type="button"
                            class="flex flex-col gap-1 rounded-md border border-border bg-background p-2 text-left hover:bg-secondary/40"
                            @click="openItem(item)"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ itemTime(item) || t('tasks.common.allDay') }}
                            </span>
                            <span
                                class="truncate font-label text-label-md text-foreground"
                            >
                                {{ item.title }}
                            </span>
                            <span
                                v-if="itemMeta(item)"
                                class="truncate font-caption text-caption text-muted-foreground"
                            >
                                {{ itemMeta(item) }}
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            <section
                v-else-if="view === 'day'"
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
            >
                <p
                    v-if="dayItems.length === 0"
                    class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.calendar.noTasks') }}
                </p>
                <div
                    v-for="item in dayItems"
                    :key="item.occurrence_id"
                    class="flex flex-col gap-2 rounded-md border border-border bg-background p-3.5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="font-label text-label-md text-foreground">
                            <template v-if="itemTime(item)">
                                {{ itemTime(item) }} ·
                            </template>
                            {{ item.title }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                item.appointment_at
                                    ? t('tasks.calendar.filters.appointment')
                                    : taskKindLabel(t, item.kind)
                            }}
                            <template v-if="itemMeta(item)">
                                · {{ itemMeta(item) }}
                            </template>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child size="sm">
                            <Link :href="itemContinueUrl(item)">
                                {{ t('tasks.hub.row.continue') }}
                            </Link>
                        </Button>
                        <Button as-child variant="secondary" size="sm">
                            <Link :href="itemDetailUrl(item)">
                                {{ t('tasks.common.viewDetail') }}
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>

            <section
                v-else
                class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
            >
                <p
                    v-if="agendaItems.length === 0"
                    class="px-4 py-6 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.calendar.noTasks') }}
                </p>
                <button
                    v-for="item in agendaItems"
                    :key="item.occurrence_id"
                    type="button"
                    class="flex w-full items-center justify-between gap-3 p-4 text-left hover:bg-secondary/40"
                    @click="openItem(item)"
                >
                    <div class="min-w-0">
                        <p class="font-label text-label-md text-foreground">
                            {{ calendarDayTitle(item.due_date) }} ·
                            {{ item.title }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            <template v-if="itemTime(item)">
                                {{ itemTime(item) }} ·
                            </template>
                            <template v-if="itemMeta(item)">
                                {{ itemMeta(item) }}
                            </template>
                        </p>
                    </div>
                    <span
                        class="shrink-0 rounded-full px-2 py-0.5 font-caption text-caption"
                        :class="kindBadgeClass(item)"
                    >
                        {{
                            item.appointment_at
                                ? t('tasks.calendar.filters.appointment')
                                : taskKindLabel(t, item.kind)
                        }}
                    </span>
                </button>
            </section>
        </section>

        <Dialog
            :open="selectedItem !== null"
            @update:open="(value) => !value && closeItem()"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader v-if="selectedItem">
                    <DialogTitle>{{ selectedItem.title }}</DialogTitle>
                    <DialogDescription>
                        {{
                            selectedItem.appointment_at
                                ? t('tasks.calendar.filters.appointment')
                                : taskKindLabel(t, selectedItem.kind)
                        }}
                        <template v-if="itemTime(selectedItem)">
                            · {{ formatTaskTime(selectedItem.due_time) }}
                        </template>
                        <template v-if="itemMeta(selectedItem)">
                            · {{ itemMeta(selectedItem) }}
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedItem" class="flex flex-col gap-4">
                    <TaskBadges
                        :category="selectedItem.category"
                        :priority="selectedItem.priority"
                        :show-priority="selectedItem.priority !== 'normal'"
                        :rotation="selectedItem.is_rotation"
                        :kind="displayKind(selectedItem)"
                        :show-kind="false"
                    />

                    <div
                        class="flex flex-col gap-2 rounded-lg border border-border bg-background p-3"
                    >
                        <p class="font-label text-label-md text-foreground">
                            {{ t('tasks.modals.reschedule.sectionTitle') }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="openReschedule(selectedItem, 'single')"
                            >
                                {{ t('tasks.modals.reschedule.scopeSingle') }}
                            </Button>
                            <Button
                                v-if="can.write"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="openReschedule(selectedItem, 'future')"
                            >
                                {{ t('tasks.modals.reschedule.scopeFuture') }}
                            </Button>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3"
                    >
                        <Button as-child variant="secondary" size="sm">
                            <Link :href="itemDetailUrl(selectedItem)">
                                {{ t('tasks.calendar.openFullSheet') }}
                            </Link>
                        </Button>
                        <Button
                            v-if="
                                selectedItem.kind === 'maintenance' && can.write
                            "
                            as-child
                            size="sm"
                        >
                            <Link
                                :href="
                                    finalizeShow.url(
                                        {
                                            household: household.id,
                                            task: selectedItem.task_id,
                                        },
                                        {
                                            query: {
                                                occurrence_id:
                                                    selectedItem.occurrence_id,
                                            },
                                        },
                                    )
                                "
                            >
                                {{ t('tasks.hub.row.finish') }}
                            </Link>
                        </Button>
                        <Button
                            v-else-if="can.write"
                            type="button"
                            size="sm"
                            @click="openComplete(selectedItem)"
                        >
                            {{ t('tasks.calendar.markCompleted') }}
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <RescheduleModal
            v-if="rescheduleTarget"
            v-model:open="rescheduleOpen"
            :household-id="household.id"
            :task-id="rescheduleTarget.task_id"
            :occurrence-id="rescheduleTarget.occurrence_id"
            :task-title="rescheduleTitle"
            :initial-date="rescheduleTarget.due_date"
            :initial-time="rescheduleTarget.due_time"
            :initial-scope="rescheduleScope"
        />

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
