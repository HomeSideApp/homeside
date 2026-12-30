<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, ClipboardList, Wrench } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/inventory';
import {
    incidentSeverityLabel,
    maintenanceTypeLabel,
    operationalStatusLabel,
    taskKindLabel,
    taskPriorityLabel,
    taskStateLabel,
} from '@/lib/tasks';
import type {
    InventoryLinkedIncident,
    InventoryLinkedTask,
    InventoryTasksLinks,
} from '@/types';

withDefaults(
    defineProps<{
        tasks: InventoryLinkedTask[];
        incidents: InventoryLinkedIncident[];
        links: InventoryTasksLinks;
        canViewTasks?: boolean;
        canCreateTasks?: boolean;
    }>(),
    {
        canViewTasks: false,
        canCreateTasks: false,
    },
);

const { t, locale } = useI18n();
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('inventory.show.linkedTasks.title') }}
                    </h2>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.show.linkedTasks.description') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="canCreateTasks"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="links.maintenance">
                            <Wrench aria-hidden="true" />
                            {{
                                t(
                                    'inventory.show.linkedTasks.scheduleMaintenance',
                                )
                            }}
                        </Link>
                    </Button>
                    <Button
                        v-if="canViewTasks"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="links.index">
                            <ClipboardList aria-hidden="true" />
                            {{ t('inventory.show.linkedTasks.openInTasks') }}
                        </Link>
                    </Button>
                </div>
            </div>

            <p
                v-if="tasks.length === 0"
                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('inventory.show.linkedTasks.empty') }}
            </p>

            <ul v-else class="grid gap-2">
                <li
                    v-for="task in tasks"
                    :key="task.id"
                    class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-label text-label-md text-foreground">
                                {{ task.title }}
                            </p>
                            <Badge variant="outline">
                                {{ taskKindLabel(t, task.kind) }}
                            </Badge>
                            <Badge variant="secondary">
                                {{ taskStateLabel(t, task.state) }}
                            </Badge>
                            <Badge
                                v-if="task.priority !== 'normal'"
                                variant="secondary"
                                :class="
                                    task.priority === 'high'
                                        ? 'text-destructive'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ taskPriorityLabel(t, task.priority) }}
                            </Badge>
                            <Badge
                                v-if="task.maintenance_type"
                                variant="outline"
                            >
                                {{
                                    maintenanceTypeLabel(
                                        t,
                                        task.maintenance_type,
                                    )
                                }}
                            </Badge>
                        </div>
                        <p
                            class="mt-1 font-caption text-caption text-muted-foreground"
                        >
                            <template v-if="task.due_date">
                                {{ formatDate(task.due_date, locale) }}
                            </template>
                            <template v-if="task.assigned_member_name">
                                · {{ task.assigned_member_name }}
                            </template>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child variant="outline" size="xs">
                            <Link :href="task.url">
                                {{ t('inventory.show.linkedTasks.openTask') }}
                                <ArrowUpRight aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button as-child variant="ghost" size="xs">
                            <Link :href="task.execution_url">
                                {{
                                    t(
                                        'inventory.show.linkedTasks.openExecution',
                                    )
                                }}
                            </Link>
                        </Button>
                    </div>
                </li>
            </ul>
        </div>

        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('inventory.show.linkedIncidents.title') }}
                    </h2>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.show.linkedIncidents.description') }}
                    </p>
                </div>
                <Button
                    v-if="canCreateTasks"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="links.incident">
                        {{
                            t('inventory.show.linkedIncidents.registerIncident')
                        }}
                    </Link>
                </Button>
            </div>

            <p
                v-if="incidents.length === 0"
                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('inventory.show.linkedIncidents.empty') }}
            </p>

            <ul v-else class="grid gap-2">
                <li
                    v-for="incident in incidents"
                    :key="incident.id"
                    class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-label text-label-md text-foreground">
                                {{ incident.display_number }} ·
                                {{ incident.title }}
                            </p>
                            <Badge
                                :variant="
                                    incident.status === 'open'
                                        ? 'destructive'
                                        : 'secondary'
                                "
                            >
                                {{
                                    t(
                                        `tasks.incidentStatuses.${incident.status}`,
                                    )
                                }}
                            </Badge>
                            <Badge variant="secondary">
                                {{
                                    incidentSeverityLabel(t, incident.severity)
                                }}
                            </Badge>
                            <Badge variant="outline">
                                {{
                                    operationalStatusLabel(
                                        t,
                                        incident.operational_status,
                                    )
                                }}
                            </Badge>
                        </div>
                        <p
                            class="mt-1 font-caption text-caption text-muted-foreground"
                        >
                            {{ formatDate(incident.detected_on, locale) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child variant="outline" size="xs">
                            <Link :href="incident.url">
                                {{
                                    t(
                                        'inventory.show.linkedIncidents.openIncident',
                                    )
                                }}
                                <ArrowUpRight aria-hidden="true" />
                            </Link>
                        </Button>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
