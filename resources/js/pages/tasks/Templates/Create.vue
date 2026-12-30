<script setup lang="ts">
import TaskTemplateForm from '@/components/tasks/TaskTemplateForm.vue';
import type {
    TaskBreadcrumb,
    TaskFormOptions,
    TaskTemplate,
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
    template: TaskTemplate | null;
    options: TaskFormOptions;
}>();
</script>

<template>
    <TaskTemplateForm
        :household="{ id: household.id, name: household.name }"
        :breadcrumbs="breadcrumbs"
        :template="props.template"
        :options="options"
        :can-write="can.write"
    />
</template>
