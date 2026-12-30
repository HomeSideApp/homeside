<script setup lang="ts">
import { Link, setLayoutProps } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarClock,
    Plus,
    Repeat,
    Wrench,
} from '@lucide/vue';
import { computed, useSlots, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    calendar as tasksCalendar,
    create as tasksCreate,
    index as tasksIndex,
} from '@/routes/households/tasks';
import { index as familyIndex } from '@/routes/households/tasks/family';
import { index as historyIndex } from '@/routes/households/tasks/history';
import { create as incidentCreate } from '@/routes/households/tasks/incidents';
import { index as maintenanceIndex } from '@/routes/households/tasks/maintenance';
import { index as routinesIndex } from '@/routes/households/tasks/routines';
import { index as templatesIndex } from '@/routes/households/tasks/templates';
import type {
    TaskBreadcrumb,
    TasksCan,
    TasksHousehold,
    TasksTabKey,
} from '@/types/tasks';

const props = defineProps<{
    household: TasksHousehold;
    can: TasksCan;
    breadcrumbs: TaskBreadcrumb[];
    activeTab: TasksTabKey;
}>();

const { t } = useI18n();
const slots = useSlots();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: props.breadcrumbs.map((crumb) => ({
            title: crumb.title,
            href: crumb.href ?? '#',
        })),
    });
});

const tabs = computed<Array<{ key: TasksTabKey; label: string; href: string }>>(
    () => [
        {
            key: 'hub',
            label: t('tasks.tabs.hub'),
            href: tasksIndex.url(props.household.id),
        },
        {
            key: 'calendar',
            label: t('tasks.tabs.calendar'),
            href: tasksCalendar.url(props.household.id),
        },
        {
            key: 'routines',
            label: t('tasks.tabs.routines'),
            href: routinesIndex.url(props.household.id),
        },
        {
            key: 'maintenance',
            label: t('tasks.tabs.maintenance'),
            href: maintenanceIndex.url(props.household.id),
        },
        {
            key: 'family',
            label: t('tasks.tabs.family'),
            href: familyIndex.url(props.household.id),
        },
        {
            key: 'history',
            label: t('tasks.tabs.history'),
            href: historyIndex.url(props.household.id),
        },
        {
            key: 'templates',
            label: t('tasks.tabs.templates'),
            href: templatesIndex.url(props.household.id),
        },
    ],
);

const newTaskHref = computed(
    () => tasksCreate(props.household.id, { query: { kind: 'task' } }).url,
);
const newRoutineHref = computed(
    () => tasksCreate(props.household.id, { query: { kind: 'routine' } }).url,
);
const scheduleMaintenanceHref = computed(
    () =>
        tasksCreate(props.household.id, {
            query: { kind: 'maintenance' },
        }).url,
);
const registerIncidentHref = computed(() =>
    incidentCreate.url(props.household.id),
);
const technicalHistoryHref = computed(
    () =>
        historyIndex(props.household.id, { query: { kind: 'maintenance' } })
            .url,
);

const showDefaultActions = computed(() => !slots.actions && props.can.write);
const showHubActions = computed(() =>
    ['hub', 'calendar', 'routines'].includes(props.activeTab),
);
const showDefaultIncidentAction = computed(() =>
    ['hub', 'routines'].includes(props.activeTab),
);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 flex-col gap-0.5">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('tasks.header.title') }}
                </h1>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ t('tasks.header.description') }}
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <slot name="actions">
                    <template v-if="showDefaultActions">
                        <template v-if="showHubActions">
                            <Button as-child variant="secondary">
                                <Link :href="newRoutineHref">
                                    <Repeat aria-hidden="true" />
                                    {{ t('tasks.header.newRoutine') }}
                                </Link>
                            </Button>
                            <Button as-child>
                                <Link :href="newTaskHref">
                                    <Plus aria-hidden="true" />
                                    {{ t('tasks.header.newTask') }}
                                </Link>
                            </Button>
                        </template>
                        <template v-else-if="activeTab === 'maintenance'">
                            <Button as-child variant="outline">
                                <Link :href="registerIncidentHref">
                                    <AlertTriangle aria-hidden="true" />
                                    {{ t('tasks.header.registerBreakdown') }}
                                </Link>
                            </Button>
                            <Button as-child>
                                <Link :href="scheduleMaintenanceHref">
                                    <Wrench aria-hidden="true" />
                                    {{ t('tasks.header.scheduleMaintenance') }}
                                </Link>
                            </Button>
                        </template>
                        <template v-else>
                            <Button as-child>
                                <Link :href="newTaskHref">
                                    <Plus aria-hidden="true" />
                                    {{ t('tasks.header.newTask') }}
                                </Link>
                            </Button>
                        </template>
                    </template>
                </slot>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-1 flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <nav
                class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3"
                :aria-label="t('tasks.tabs.aria')"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <Link
                        v-for="tab in tabs"
                        :key="tab.key"
                        :href="tab.href"
                        :aria-current="
                            activeTab === tab.key ? 'page' : undefined
                        "
                        class="inline-flex h-9 items-center gap-2 rounded-md px-3 font-label text-label-md transition-colors"
                        :class="
                            activeTab === tab.key
                                ? 'bg-secondary text-primary'
                                : 'text-muted-foreground hover:bg-secondary hover:text-foreground'
                        "
                    >
                        {{ tab.label }}
                    </Link>
                </div>

                <Link
                    v-if="
                        showDefaultIncidentAction &&
                        can.write &&
                        activeTab !== 'maintenance'
                    "
                    :href="registerIncidentHref"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-card px-3 font-caption text-caption text-foreground hover:bg-secondary"
                >
                    <AlertTriangle
                        class="size-3.5 text-warning-foreground"
                        aria-hidden="true"
                    />
                    <span>{{ t('tasks.header.registerIncident') }}</span>
                </Link>
                <Link
                    v-else-if="activeTab === 'maintenance'"
                    :href="technicalHistoryHref"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-card px-3 font-caption text-caption text-foreground hover:bg-secondary"
                >
                    <CalendarClock class="size-3.5" aria-hidden="true" />
                    <span>{{ t('tasks.header.technicalHistory') }}</span>
                </Link>
            </nav>

            <slot />
        </main>
    </div>
</template>
