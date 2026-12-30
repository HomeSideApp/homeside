<script setup lang="ts">
import IncidentForm from '@/components/tasks/IncidentForm.vue';
import type {
    IncidentRecord,
    TaskBreadcrumb,
    TaskFormOptions,
    TaskPrefill,
    TasksCan,
    TasksHousehold,
    TasksPermissions,
} from '@/types/tasks';

defineProps<{
    household: TasksHousehold;
    enabled_modules: string[];
    breadcrumbs: TaskBreadcrumb[];
    permissions: TasksPermissions;
    can: TasksCan;
    incident: IncidentRecord | null;
    prefill: TaskPrefill;
    options: TaskFormOptions;
}>();
</script>

<template>
    <IncidentForm
        :household="{ id: household.id, name: household.name }"
        :breadcrumbs="breadcrumbs"
        :incident="incident"
        :prefill="prefill"
        :options="options"
        :can-write="can.write"
    />
</template>
