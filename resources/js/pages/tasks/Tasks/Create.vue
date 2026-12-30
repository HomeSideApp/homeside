<script setup lang="ts">
import TaskForm from '@/components/tasks/TaskForm.vue';
import type {
    TaskBreadcrumb,
    TaskFormOptions,
    TaskPrefill,
    TaskRecord,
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
    task: TaskRecord | null;
    prefill: TaskPrefill;
    options: TaskFormOptions;
}>();
</script>

<template>
    <TaskForm
        :household="{ id: household.id, name: household.name }"
        :breadcrumbs="breadcrumbs"
        :task="task"
        :prefill="prefill"
        :options="options"
    />
</template>
