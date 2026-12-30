<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, Plus, Search } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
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
    formatTaskDate,
    incidentSeverityLabel,
    operationalStatusLabel,
} from '@/lib/tasks';
import { index as tasksIndex } from '@/routes/households/tasks';
import {
    create as incidentCreate,
    edit as incidentEdit,
    index as incidentsIndex,
    show as incidentShow,
} from '@/routes/households/tasks/incidents';
import type {
    IncidentRecord,
    TaskBreadcrumb,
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
    incidents: TaskPaginator<IncidentRecord>;
    filters: {
        search: string;
        status: string | null;
        severity: string | null;
        operational_status: string | null;
        inventory_item_id: string | null;
        location_id: string | null;
        per_page: number;
    };
}>();

const { t, locale } = useI18n();
const search = ref(props.filters.search);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let suppressWatch = false;

const statusOptions = computed(() => [
    { value: 'all', label: t('tasks.incidents.filters.allStatuses') },
    { value: 'open', label: t('tasks.incidentStatuses.open') },
    { value: 'resolved', label: t('tasks.incidentStatuses.resolved') },
]);

const severityOptions = computed(() => [
    { value: 'all', label: t('tasks.incidents.filters.allSeverities') },
    ...(['low', 'medium', 'high', 'critical'] as const).map((severity) => ({
        value: severity,
        label: incidentSeverityLabel(t, severity),
    })),
]);

const operationalOptions = computed(() => [
    { value: 'all', label: t('tasks.incidents.filters.allOperational') },
    ...(['working', 'partial', 'out_of_service'] as const).map((status) => ({
        value: status,
        label: operationalStatusLabel(t, status),
    })),
]);

const statusValue = computed(() => props.filters.status ?? 'all');
const severityValue = computed(() => props.filters.severity ?? 'all');
const operationalValue = computed(
    () => props.filters.operational_status ?? 'all',
);

function applyFilters(
    overrides: Partial<{
        search: string;
        status: string | null;
        severity: string | null;
        operational_status: string | null;
        page: number;
    }> = {},
): void {
    const merged = {
        search: overrides.search ?? props.filters.search,
        status:
            overrides.status !== undefined
                ? overrides.status
                : props.filters.status,
        severity:
            overrides.severity !== undefined
                ? overrides.severity
                : props.filters.severity,
        operational_status:
            overrides.operational_status !== undefined
                ? overrides.operational_status
                : props.filters.operational_status,
    };
    const query: Record<string, string> = {};

    if (merged.search) {
        query.search = merged.search;
    }

    if (merged.status) {
        query.status = merged.status;
    }

    if (merged.severity) {
        query.severity = merged.severity;
    }

    if (merged.operational_status) {
        query.operational_status = merged.operational_status;
    }

    if (props.filters.inventory_item_id) {
        query.inventory_item_id = props.filters.inventory_item_id;
    }

    if (props.filters.location_id) {
        query.location_id = props.filters.location_id;
    }

    if (props.filters.per_page && props.filters.per_page !== 15) {
        query.per_page = String(props.filters.per_page);
    }

    if (overrides.page && overrides.page > 1) {
        query.page = String(overrides.page);
    }

    router.get(incidentsIndex.url(props.household.id), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(
    () => props.filters.search,
    (value) => {
        if (value !== search.value) {
            suppressWatch = true;
            search.value = value;
        }
    },
);

watch(search, (value) => {
    if (suppressWatch) {
        suppressWatch = false;

        return;
    }

    if (value === props.filters.search) {
        return;
    }

    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters({ search: value.trim(), page: 1 });
    }, 300);
});

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});

function setFilter(
    key: 'status' | 'severity' | 'operational_status',
    value: unknown,
): void {
    const selected = String(value);

    applyFilters({
        [key]: selected === 'all' ? null : selected,
        page: 1,
    });
}

function clearFilters(): void {
    search.value = '';
    applyFilters({
        search: '',
        status: null,
        severity: null,
        operational_status: null,
        page: 1,
    });
}

function detectedLabel(incident: IncidentRecord): string {
    return t('tasks.incidents.row.detected', {
        date: formatTaskDate(incident.detected_on, locale.value),
    });
}

function taskCountLabel(incident: IncidentRecord): string {
    return t('tasks.incidents.row.openTaskCount', {
        count: incident.tasks?.length ?? 0,
    });
}

function statusLabel(incident: IncidentRecord): string {
    return incident.is_open
        ? t('tasks.incidentStatuses.open')
        : t('tasks.incidentStatuses.resolved');
}

function operationalClass(status: string): string {
    if (status === 'out_of_service') {
        return 'text-destructive';
    }

    if (status === 'partial') {
        return 'text-warning-foreground';
    }

    return 'bg-accent text-accent-foreground';
}

function severityClass(severity: string): string {
    if (severity === 'critical' || severity === 'high') {
        return 'text-destructive';
    }

    if (severity === 'medium') {
        return 'text-warning-foreground';
    }

    return 'bg-secondary text-secondary-foreground';
}

function showUrl(incident: IncidentRecord): string {
    return incidentShow.url({
        household: props.household.id,
        incident: incident.id,
    });
}

function editUrl(incident: IncidentRecord): string {
    return incidentEdit.url({
        household: props.household.id,
        incident: incident.id,
    });
}

const registerUrl = computed(() => incidentCreate.url(props.household.id));
const hasFilters = computed(
    () =>
        Boolean(props.filters.search) ||
        Boolean(props.filters.status) ||
        Boolean(props.filters.severity) ||
        Boolean(props.filters.operational_status),
);
</script>

<template>
    <Head :title="t('tasks.incidents.indexTitle')" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="tasksIndex.url(household.id)"
        :back-label="t('tasks.common.back')"
        :title="t('tasks.incidents.indexTitle')"
        :subtitle="t('tasks.incidents.indexSubtitle')"
    >
        <template #actions>
            <Button v-if="can.write" as-child>
                <Link :href="registerUrl">
                    <AlertTriangle aria-hidden="true" />
                    {{ t('tasks.header.registerIncident') }}
                </Link>
            </Button>
        </template>

        <section
            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
        >
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="relative xl:col-span-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-9"
                        :placeholder="
                            t('tasks.incidents.filters.searchPlaceholder')
                        "
                    />
                </div>
                <Select
                    :model-value="statusValue"
                    @update:model-value="setFilter('status', $event)"
                >
                    <SelectTrigger
                        :aria-label="t('tasks.incidents.filters.statusAria')"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{
                                option.value === 'all'
                                    ? option.label
                                    : t(
                                          'tasks.incidents.filters.statusOption',
                                          {
                                              value: option.label,
                                          },
                                      )
                            }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Select
                    :model-value="severityValue"
                    @update:model-value="setFilter('severity', $event)"
                >
                    <SelectTrigger
                        :aria-label="t('tasks.incidents.filters.severityAria')"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in severityOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{
                                option.value === 'all'
                                    ? option.label
                                    : t(
                                          'tasks.incidents.filters.severityOption',
                                          { value: option.label },
                                      )
                            }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Select
                    :model-value="operationalValue"
                    @update:model-value="
                        setFilter('operational_status', $event)
                    "
                >
                    <SelectTrigger
                        :aria-label="
                            t('tasks.incidents.filters.operationalAria')
                        "
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in operationalOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{
                                option.value === 'all'
                                    ? option.label
                                    : t(
                                          'tasks.incidents.filters.operationalOption',
                                          { value: option.label },
                                      )
                            }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div v-if="hasFilters" class="flex justify-end">
                <Button
                    type="button"
                    variant="ghost"
                    size="xs"
                    @click="clearFilters"
                >
                    {{ t('tasks.incidents.filters.clear') }}
                </Button>
            </div>
        </section>

        <TaskEmptyState
            v-if="incidents.data.length === 0"
            :title="t('tasks.incidents.empty.title')"
            :description="t('tasks.incidents.empty.description')"
            :icon="AlertTriangle"
        >
            <Button v-if="can.write" as-child>
                <Link :href="registerUrl">
                    <Plus aria-hidden="true" />
                    {{ t('tasks.header.registerIncident') }}
                </Link>
            </Button>
        </TaskEmptyState>

        <div v-else class="flex flex-col gap-3">
            <article
                v-for="incident in incidents.data"
                :key="incident.id"
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ incident.display_number }}
                        </span>
                        <h2 class="font-title text-title-md text-foreground">
                            {{ incident.title }}
                        </h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <Badge
                            variant="secondary"
                            :class="severityClass(incident.severity)"
                        >
                            {{ incidentSeverityLabel(t, incident.severity) }}
                        </Badge>
                        <Badge
                            variant="secondary"
                            :class="
                                operationalClass(incident.operational_status)
                            "
                        >
                            {{
                                operationalStatusLabel(
                                    t,
                                    incident.operational_status,
                                )
                            }}
                        </Badge>
                        <Badge
                            variant="outline"
                            :class="
                                incident.is_open
                                    ? 'text-warning-foreground'
                                    : 'text-primary'
                            "
                        >
                            {{ statusLabel(incident) }}
                        </Badge>
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ detectedLabel(incident) }}
                        <template v-if="incident.inventory_item?.name">
                            · {{ incident.inventory_item.name }}
                        </template>
                        <template v-if="incident.location?.name">
                            · {{ incident.location.name }}
                        </template>
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ taskCountLabel(incident) }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Button as-child size="sm">
                        <Link :href="showUrl(incident)">
                            {{ t('tasks.incidents.row.view') }}
                        </Link>
                    </Button>
                    <Button
                        v-if="can.write"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="editUrl(incident)">
                            {{ t('tasks.incidents.row.edit') }}
                        </Link>
                    </Button>
                </div>
            </article>
        </div>

        <div
            v-if="incidents.meta.total > 0"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card px-4 py-2.5 font-caption text-caption text-muted-foreground"
        >
            <span>
                {{
                    t('tasks.common.showing', {
                        from: incidents.meta.from ?? 0,
                        to: incidents.meta.to ?? 0,
                        total: incidents.meta.total,
                    })
                }}
            </span>
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="incidents.meta.current_page <= 1"
                    @click="
                        applyFilters({
                            page: incidents.meta.current_page - 1,
                        })
                    "
                >
                    {{ t('tasks.common.previous') }}
                </Button>
                <span class="px-1 tabular-nums">
                    {{
                        t('tasks.common.page', {
                            current: incidents.meta.current_page,
                            last: incidents.meta.last_page,
                        })
                    }}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="
                        incidents.meta.current_page >= incidents.meta.last_page
                    "
                    @click="
                        applyFilters({
                            page: incidents.meta.current_page + 1,
                        })
                    "
                >
                    {{ t('tasks.common.next') }}
                </Button>
            </div>
        </div>
    </TasksSubpageHeader>
</template>
