<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { FileStack, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import TaskConfirmDialog from '@/components/tasks/TaskConfirmDialog.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatRecurrence, taskCategoryLabel } from '@/lib/tasks';
import { create as tasksCreate } from '@/routes/households/tasks';
import {
    create as templateCreate,
    destroy as templateDestroy,
    edit as templateEdit,
    index as templatesIndex,
    show as templateShow,
} from '@/routes/households/tasks/templates';
import type {
    TaskBreadcrumb,
    TaskCategory,
    TaskPaginator,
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
    templates: TaskPaginator<TaskTemplate>;
    filters: {
        search: string;
        category: string | null;
        per_page: number;
    };
    categories: TaskCategory[];
}>();

const { t, locale } = useI18n();
const search = ref(props.filters.search);
const deleteOpen = ref(false);
const deleteTarget = ref<TaskTemplate | null>(null);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let suppressSearchWatch = false;

const newTaskHref = computed(() =>
    tasksCreate.url(props.household.id, { query: { kind: 'task' } }),
);
const newTemplateHref = computed(() => templateCreate.url(props.household.id));

function applyFilters(
    overrides: Partial<{
        search: string;
        category: string | null;
        page: number;
    }> = {},
): void {
    const merged = {
        search: overrides.search ?? props.filters.search,
        category:
            overrides.category !== undefined
                ? overrides.category
                : props.filters.category,
    };
    const query: Record<string, string> = {};

    if (merged.search) {
        query.search = merged.search;
    }

    if (merged.category) {
        query.category = merged.category;
    }

    if (props.filters.per_page && props.filters.per_page !== 20) {
        query.per_page = String(props.filters.per_page);
    }

    if (overrides.page && overrides.page > 1) {
        query.page = String(overrides.page);
    }

    router.get(templatesIndex.url(props.household.id), query, {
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
        applyFilters({ search: value.trim(), page: 1 });
    }, 300);
});

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});

function setCategory(category: string | null): void {
    applyFilters({ category, page: 1 });
}

function frequencyLabel(template: TaskTemplate): string {
    if (template.recurrence_frequency) {
        return formatRecurrence(
            t,
            locale.value,
            template.recurrence_frequency,
            template.recurrence_interval,
        );
    }

    const suggested = template.suggested_frequency;

    if (!suggested) {
        return '';
    }

    if (['daily', 'weekly', 'monthly', 'yearly'].includes(suggested)) {
        return formatRecurrence(
            t,
            locale.value,
            suggested,
            template.recurrence_interval ?? 1,
        );
    }

    return suggested;
}

function templateMeta(template: TaskTemplate): string {
    const steps = t('tasks.templates.stepsCount', {
        count: template.items_count,
    });
    const frequency = frequencyLabel(template);

    return frequency ? `${steps} · ${frequency}` : steps;
}

function showUrl(template: TaskTemplate): string {
    return templateShow.url({
        household: props.household.id,
        template: template.id,
    });
}

function editUrl(template: TaskTemplate): string {
    return templateEdit.url({
        household: props.household.id,
        template: template.id,
    });
}

function openDelete(template: TaskTemplate): void {
    deleteTarget.value = template;
    deleteOpen.value = true;
}

const deleteUrl = computed(() =>
    deleteTarget.value
        ? templateDestroy.url({
              household: props.household.id,
              template: deleteTarget.value.id,
          })
        : '',
);

function goToPage(page: number): void {
    if (
        page < 1 ||
        page > props.templates.meta.last_page ||
        page === props.templates.meta.current_page
    ) {
        return;
    }

    applyFilters({ page });
}
</script>

<template>
    <Head :title="t('tasks.tabs.templates')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="templates"
    >
        <template #actions>
            <template v-if="can.write">
                <Button as-child variant="outline">
                    <Link :href="newTemplateHref">
                        <Plus aria-hidden="true" />
                        {{ t('tasks.header.newTemplate') }}
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="newTaskHref">
                        <Plus aria-hidden="true" />
                        {{ t('tasks.header.newTask') }}
                    </Link>
                </Button>
            </template>
        </template>

        <section class="flex flex-col gap-3">
            <div
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="rounded-full px-2.5 py-1 font-caption text-caption transition-colors"
                        :class="
                            filters.category === null
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-secondary-foreground hover:bg-muted'
                        "
                        :aria-pressed="filters.category === null"
                        @click="setCategory(null)"
                    >
                        {{ t('tasks.templates.allCategories') }}
                    </button>
                    <button
                        v-for="category in categories"
                        :key="category"
                        type="button"
                        class="rounded-full px-2.5 py-1 font-caption text-caption transition-colors"
                        :class="
                            filters.category === category
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-accent text-accent-foreground hover:opacity-80'
                        "
                        :aria-pressed="filters.category === category"
                        @click="setCategory(category)"
                    >
                        {{ taskCategoryLabel(t, category) }}
                    </button>
                </div>

                <div class="relative w-full lg:w-64">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-10"
                        :placeholder="t('tasks.templates.searchPlaceholder')"
                    />
                </div>
            </div>
        </section>

        <TaskEmptyState
            v-if="templates.data.length === 0"
            :title="t('tasks.templates.empty.title')"
            :description="t('tasks.templates.empty.description')"
            :icon="FileStack"
        >
            <Button
                v-if="can.write"
                as-child
                variant="outline"
                @click="setCategory(null)"
            >
                <Link :href="newTemplateHref">
                    <Plus aria-hidden="true" />
                    {{ t('tasks.header.newTemplate') }}
                </Link>
            </Button>
        </TaskEmptyState>

        <div
            v-else
            class="grid items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="template in templates.data"
                :key="template.id"
                class="flex flex-col justify-between gap-4 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex flex-col gap-2">
                    <Badge
                        v-if="template.category"
                        variant="secondary"
                        class="bg-accent text-accent-foreground"
                    >
                        {{ taskCategoryLabel(t, template.category) }}
                    </Badge>
                    <h2 class="font-title text-title-md text-foreground">
                        {{ template.name }}
                    </h2>
                    <p
                        v-if="template.description"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ template.description }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ templateMeta(template) }}
                    </p>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3"
                >
                    <Button as-child size="sm">
                        <Link :href="showUrl(template)">
                            {{ t('tasks.templates.previewAndUse') }}
                        </Link>
                    </Button>
                    <div v-if="can.write" class="flex items-center gap-0.5">
                        <Button
                            as-child
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.templates.edit')"
                            :title="t('tasks.templates.edit')"
                        >
                            <Link :href="editUrl(template)">
                                <Pencil aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.templates.delete')"
                            :title="t('tasks.templates.delete')"
                            @click="openDelete(template)"
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                </div>
            </article>
        </div>

        <div
            v-if="templates.meta.total > 0"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card px-4 py-2.5 font-caption text-caption text-muted-foreground"
        >
            <span>
                {{
                    t('tasks.common.showing', {
                        from: templates.meta.from ?? 0,
                        to: templates.meta.to ?? 0,
                        total: templates.meta.total,
                    })
                }}
            </span>
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="templates.meta.current_page <= 1"
                    @click="goToPage(templates.meta.current_page - 1)"
                >
                    {{ t('tasks.common.previous') }}
                </Button>
                <span class="px-1 tabular-nums">
                    {{
                        t('tasks.common.page', {
                            current: templates.meta.current_page,
                            last: templates.meta.last_page,
                        })
                    }}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    :disabled="
                        templates.meta.current_page >= templates.meta.last_page
                    "
                    @click="goToPage(templates.meta.current_page + 1)"
                >
                    {{ t('tasks.common.next') }}
                </Button>
            </div>
        </div>

        <TaskConfirmDialog
            v-model:open="deleteOpen"
            :title="t('tasks.templates.deleteConfirm.title')"
            :description="
                t('tasks.templates.deleteConfirm.description', {
                    name: deleteTarget?.name ?? '',
                })
            "
            :confirm-label="t('tasks.templates.delete')"
            :url="deleteUrl"
            method="delete"
            destructive
        />
    </TasksShell>
</template>
