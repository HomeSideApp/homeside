<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarDays,
    CheckCircle2,
    Clock,
    Plus,
    TriangleAlert,
    Wallet,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TaskKpiCard from '@/components/tasks/TaskKpiCard.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    formatTaskDate,
    formatTaskMoney,
    incidentSeverityLabel,
    maintenanceTypeLabel,
    operationalStatusLabel,
    parseIsoDate,
} from '@/lib/tasks';
import {
    create as tasksCreate,
    show as taskShow,
} from '@/routes/households/tasks';
import { start as executionStart } from '@/routes/households/tasks/executions';
import { show as finalizeRoute } from '@/routes/households/tasks/executions/finalize';
import {
    create as incidentCreate,
    show as incidentShow,
} from '@/routes/households/tasks/incidents';
import type {
    TaskBreadcrumb,
    TaskMaintenanceKpis,
    TaskMaintenanceRow,
    TaskIncidentSummary,
    TaskPrefill,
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
    year: number;
    today: string;
    kpis: TaskMaintenanceKpis;
    rows: TaskMaintenanceRow[];
    open_incidents: TaskIncidentSummary[];
    prefill: TaskPrefill;
}>();

const { t, locale } = useI18n();
const processingId = ref<string | null>(null);

const prefillQuery = computed<Record<string, string>>(() => {
    const query: Record<string, string> = {};

    if (props.prefill.inventory_item_id) {
        query.inventory_item_id = props.prefill.inventory_item_id;
    }

    return query;
});

const registerBreakdownHref = computed(() =>
    incidentCreate.url(props.household.id, {
        query: prefillQuery.value,
    }),
);

const scheduleMaintenanceHref = computed(() =>
    tasksCreate.url(props.household.id, {
        query: {
            kind: 'maintenance',
            ...prefillQuery.value,
        },
    }),
);

const kpiCards = computed(() => [
    {
        key: 'upcoming',
        label: t('tasks.maintenance.kpis.upcoming'),
        value: props.kpis.upcoming,
        icon: CalendarDays,
    },
    {
        key: 'overdue',
        label: t('tasks.maintenance.kpis.overdue'),
        value: props.kpis.overdue,
        icon: Clock,
        tone:
            props.kpis.overdue > 0 ? ('danger' as const) : ('default' as const),
    },
    {
        key: 'incidents',
        label: t('tasks.maintenance.kpis.openIncidents'),
        value: props.kpis.open_incidents,
        icon: TriangleAlert,
        tone:
            props.kpis.open_incidents > 0
                ? ('warning' as const)
                : ('default' as const),
    },
    {
        key: 'out_of_service',
        label: t('tasks.maintenance.kpis.outOfService'),
        value: props.kpis.out_of_service,
        icon: Wrench,
        tone:
            props.kpis.out_of_service > 0
                ? ('danger' as const)
                : ('default' as const),
    },
    {
        key: 'completed',
        label: t('tasks.maintenance.kpis.completed'),
        value: props.kpis.completed,
        icon: CheckCircle2,
        tone: 'success' as const,
    },
    {
        key: 'annual_cost',
        label: t('tasks.maintenance.kpis.annualCost'),
        value: formatTaskMoney(
            props.kpis.annual_cost_minor,
            'EUR',
            locale.value,
        ),
        icon: Wallet,
    },
]);

function rowDueLabel(row: TaskMaintenanceRow): string {
    if (row.badge === 'overdue') {
        const diff = Math.max(
            1,
            Math.round(
                (parseIsoDate(props.today).getTime() -
                    parseIsoDate(row.due_date).getTime()) /
                    86400000,
            ),
        );

        return t('tasks.maintenance.overdueDays', { count: diff });
    }

    if (row.due_date === props.today) {
        return t('tasks.common.today');
    }

    return formatTaskDate(row.due_date, locale.value, {
        day: 'numeric',
        month: 'short',
        year: undefined,
    });
}

function rowProfessional(row: TaskMaintenanceRow): string {
    if (row.professional_contact_name) {
        return `${row.professional_contact_name} (${t('tasks.maintenance.professional')})`;
    }

    return row.assigned_member_name ?? '';
}

function rowMeta(row: TaskMaintenanceRow): string {
    const parts: string[] = [];

    if (row.maintenance_type) {
        parts.push(maintenanceTypeLabel(t, row.maintenance_type));
    }

    parts.push(rowDueLabel(row));

    if (rowProfessional(row)) {
        parts.push(rowProfessional(row));
    }

    if (row.estimated_minor !== null && row.estimated_minor !== undefined) {
        parts.push(
            t('tasks.maintenance.estimatedCost', {
                amount: formatTaskMoney(
                    row.estimated_minor,
                    row.currency ?? 'EUR',
                    locale.value,
                ),
            }),
        );
    }

    return parts.join(' · ');
}

function rowBadgeLabel(row: TaskMaintenanceRow): string {
    if (row.badge === 'in_progress') {
        return t('tasks.maintenance.badges.inProgress');
    }

    if (row.badge === 'overdue') {
        return t('tasks.maintenance.badges.overdue');
    }

    return t('tasks.maintenance.badges.upcoming');
}

function rowBadgeClass(row: TaskMaintenanceRow): string {
    if (row.badge === 'in_progress') {
        return 'bg-accent text-accent-foreground';
    }

    if (row.badge === 'overdue') {
        return 'bg-secondary text-destructive';
    }

    return 'bg-secondary text-secondary-foreground';
}

function startMaintenance(row: TaskMaintenanceRow): void {
    processingId.value = row.task_id;
    router.post(
        executionStart.url({
            household: props.household.id,
            task: row.task_id,
        }),
        { occurrence_id: row.occurrence_id },
        {
            preserveScroll: true,
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
}

function openIncidentUrl(incident: TaskIncidentSummary): string {
    return incidentShow.url({
        household: props.household.id,
        incident: incident.id,
    });
}
</script>

<template>
    <Head :title="t('tasks.tabs.maintenance')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="maintenance"
    >
        <template #actions>
            <template v-if="can.write">
                <Button as-child variant="outline">
                    <Link :href="registerBreakdownHref">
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
        </template>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
            <TaskKpiCard
                v-for="kpi in kpiCards"
                :key="kpi.key"
                :label="kpi.label"
                :value="kpi.value"
                :icon="kpi.icon"
                :tone="kpi.tone"
            />
        </section>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <section class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.maintenance.scheduledTitle') }}
                    </h2>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ year }}
                    </span>
                </div>

                <TaskEmptyState
                    v-if="rows.length === 0"
                    :title="t('tasks.maintenance.empty.title')"
                    :description="t('tasks.maintenance.empty.description')"
                    :icon="Wrench"
                >
                    <Button v-if="can.write" as-child variant="outline">
                        <Link :href="scheduleMaintenanceHref">
                            <Plus aria-hidden="true" />
                            {{ t('tasks.header.scheduleMaintenance') }}
                        </Link>
                    </Button>
                </TaskEmptyState>

                <div
                    v-else
                    class="divide-y divide-border overflow-hidden rounded-lg border border-border bg-card"
                >
                    <article
                        v-for="row in rows"
                        :key="row.occurrence_id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="
                                    taskShow.url({
                                        household: household.id,
                                        task: row.task_id,
                                    })
                                "
                                class="font-label text-label-md text-foreground hover:underline"
                            >
                                {{ row.title }}
                            </Link>
                            <p
                                class="mt-1 font-caption text-caption text-muted-foreground"
                            >
                                {{ rowMeta(row) }}
                            </p>
                            <p
                                v-if="row.inventory_item_name"
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ row.inventory_item_name }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <Badge
                                variant="secondary"
                                :class="rowBadgeClass(row)"
                            >
                                {{ rowBadgeLabel(row) }}
                            </Badge>
                            <Button
                                v-if="can.write && row.badge === 'in_progress'"
                                as-child
                                variant="outline"
                                size="sm"
                            >
                                <Link
                                    :href="
                                        finalizeRoute.url(
                                            {
                                                household: household.id,
                                                task: row.task_id,
                                            },
                                            {
                                                query: {
                                                    occurrence_id:
                                                        row.occurrence_id,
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
                                variant="outline"
                                size="sm"
                                :disabled="processingId === row.task_id"
                                @click="startMaintenance(row)"
                            >
                                {{ t('tasks.hub.row.start') }}
                            </Button>
                        </div>
                    </article>
                </div>
            </section>

            <aside
                class="flex h-fit flex-col gap-3 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.maintenance.openIncidentsTitle') }}
                    </h2>
                    <Link
                        v-if="can.write"
                        :href="registerBreakdownHref"
                        class="font-caption text-caption text-primary hover:underline"
                    >
                        {{ t('tasks.maintenance.newIncident') }}
                    </Link>
                </div>

                <p
                    v-if="open_incidents.length === 0"
                    class="font-body text-body-sm text-muted-foreground"
                >
                    {{ t('tasks.maintenance.incidentsEmpty') }}
                </p>

                <Link
                    v-for="incident in open_incidents"
                    :key="incident.id"
                    :href="openIncidentUrl(incident)"
                    class="flex flex-col gap-1.5 rounded-md border border-border bg-background p-3.5 hover:bg-secondary/40"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-label text-label-md text-foreground">
                            #{{ incident.number }} · {{ incident.title }}
                        </span>
                        <Badge
                            variant="secondary"
                            class="shrink-0"
                            :class="
                                incident.severity === 'critical' ||
                                incident.severity === 'high'
                                    ? 'text-destructive'
                                    : incident.severity === 'medium'
                                      ? 'text-warning-foreground'
                                      : 'text-secondary-foreground'
                            "
                        >
                            {{ incidentSeverityLabel(t, incident.severity) }}
                        </Badge>
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            operationalStatusLabel(
                                t,
                                incident.operational_status,
                            )
                        }}
                        <template v-if="incident.location_name">
                            · {{ incident.location_name }}
                        </template>
                        <template v-else-if="incident.inventory_item_name">
                            · {{ incident.inventory_item_name }}
                        </template>
                    </p>
                </Link>
            </aside>
        </div>
    </TasksShell>
</template>
