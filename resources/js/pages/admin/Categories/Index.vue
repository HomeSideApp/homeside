<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowUpDown, Check, Pencil, Plus, Tag, Trash2 } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAuthorization } from '@/composables/useAuthorization';
import {
    categories as categoriesIndex,
    products as productsIndex,
} from '@/routes/admin';
import {
    destroy as destroyCategory,
    store as storeCategory,
    update as updateCategory,
} from '@/routes/admin/categories';
import type { Paginated } from '@/types';

interface Category {
    id: string;
    name: string;
    color: string;
    is_active: boolean;
    products_count: number;
}

const DEFAULT_COLOR = '#26A69A';

const COLOR_SWATCHES = [
    { value: '#26A69A', key: 'teal' },
    { value: '#42A5F5', key: 'blue' },
    { value: '#EF5350', key: 'red' },
    { value: '#FFA726', key: 'orange' },
    { value: '#AB47BC', key: 'purple' },
    { value: '#26C6DA', key: 'cyan' },
    { value: '#66BB6A', key: 'green' },
    { value: '#EC407A', key: 'pink' },
    { value: '#5C6BC0', key: 'indigo' },
    { value: '#FF7043', key: 'coral' },
    { value: '#8D6E63', key: 'brown' },
    { value: '#FBC02D', key: 'amber' },
] as const;

const props = defineProps<{
    categories: Paginated<Category>;
    filters: {
        search?: string;
        perPage?: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Categorías', href: '/admin/categories' }],
    },
});

const { t } = useI18n();
const { can } = useAuthorization();

const showFormDialog = ref(false);
const editingCategory = ref<Category | null>(null);
const form = useForm('post', storeCategory.url(), {
    name: '',
    color: DEFAULT_COLOR,
    is_active: true,
});

function openCreateDialog(): void {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
    form.name = '';
    form.color = DEFAULT_COLOR;
    form.is_active = true;
    showFormDialog.value = true;
}

function openEditDialog(category: Category): void {
    editingCategory.value = category;
    form.clearErrors();
    form.name = category.name;
    form.color = category.color.toUpperCase();
    form.is_active = category.is_active;
    showFormDialog.value = true;
}

function selectColor(color: string): void {
    form.color = color;
    form.clearErrors('color');
}

function isColorSelected(color: string): boolean {
    return form.color.toUpperCase() === color;
}

function submitForm(): void {
    if (editingCategory.value) {
        form.put(updateCategory(editingCategory.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                showFormDialog.value = false;
                editingCategory.value = null;
                form.reset();
            },
        });

        return;
    }

    form.post(storeCategory().url, {
        preserveScroll: true,
        onSuccess: () => {
            showFormDialog.value = false;
            form.reset();
        },
    });
}

const showDeleteDialog = ref(false);
const deleting = ref(false);
const categoryToDelete = ref<Category | null>(null);

function openDeleteDialog(category: Category): void {
    categoryToDelete.value = category;
    showDeleteDialog.value = true;
}

function confirmDelete(): void {
    if (!categoryToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(destroyCategory(categoryToDelete.value.id).url, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
            categoryToDelete.value = null;
        },
    });
}

const columnHelper = createColumnHelper<any, Category>();

const columns: ColumnDef<any, Category, any>[] = [
    columnHelper.accessor('name', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.categories.name'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'div',
                { class: 'font-label text-label-md text-foreground' },
                row.getValue('name'),
            ),
    }),
    columnHelper.accessor('color', {
        header: () => t('admin.categories.color'),
        cell: ({ row }) => {
            const color = row.getValue('color') as string;

            return h('div', { class: 'inline-flex items-center gap-2' }, [
                h('span', {
                    class: 'size-3.5 shrink-0 rounded-full',
                    style: { backgroundColor: color },
                }),
                h(
                    'span',
                    { class: 'font-code text-code text-muted-foreground' },
                    color,
                ),
            ]);
        },
    }),
    columnHelper.accessor('products_count', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.categories.products'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-body text-body-sm tabular-nums' },
                String(row.getValue('products_count')),
            ),
    }),
    columnHelper.accessor('is_active', {
        header: () => t('admin.categories.status'),
        cell: ({ row }) => {
            const isActive = row.getValue('is_active') as boolean;

            return h(
                Badge,
                {
                    variant: 'secondary',
                    class: isActive
                        ? 'bg-accent text-accent-foreground'
                        : 'bg-muted text-muted-foreground',
                },
                () =>
                    isActive
                        ? t('admin.categories.active')
                        : t('admin.categories.inactive'),
            );
        },
    }),
    columnHelper.display({
        id: 'actions',
        enableHiding: false,
        header: () =>
            h('div', { class: 'text-right' }, t('common.actions.title')),
        cell: ({ row }) => {
            const category = row.original;

            return h('div', { class: 'flex items-center justify-end gap-1' }, [
                h(
                    IconAction,
                    {
                        href: productsIndex.url({
                            query: { category: category.id },
                        }),
                        label: t('admin.categories.viewProducts', {
                            name: category.name,
                        }),
                    },
                    { default: () => h(Tag, { 'aria-hidden': 'true' }) },
                ),
                h(
                    IconAction,
                    {
                        label: `${t('common.actions.edit')}: ${category.name}`,
                        onClick: () => openEditDialog(category),
                    },
                    { default: () => h(Pencil, { 'aria-hidden': 'true' }) },
                ),
                h(
                    IconAction,
                    {
                        label: `${t('common.actions.delete')}: ${category.name}`,
                        variant: 'destructive',
                        onClick: () => openDeleteDialog(category),
                    },
                    { default: () => h(Trash2, { 'aria-hidden': 'true' }) },
                ),
            ]);
        },
    }),
];
</script>

<template>
    <Head :title="t('admin.categories.indexTitle')" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="small"
                    :title="t('admin.categories.heading')"
                    :description="t('admin.categories.description')"
                />
                <Badge variant="secondary" class="mt-0.5 shrink-0 tabular-nums">
                    {{
                        t('admin.categories.count', { count: categories.total })
                    }}
                </Badge>
            </div>

            <Button
                v-if="can('admin.categories')"
                type="button"
                class="shrink-0"
                @click="openCreateDialog"
            >
                <Plus aria-hidden="true" />
                {{ t('admin.categories.create') }}
            </Button>
        </div>

        <DataTable
            :columns="columns"
            :data="categories.data"
            :pagination="{
                current_page: categories.current_page,
                last_page: categories.last_page,
                per_page: categories.per_page,
                total: categories.total,
                from: categories.from,
                to: categories.to,
            }"
            :filters="filters"
            :search-placeholder="t('admin.categories.searchPlaceholder')"
        >
            <template #filters>
                <nav
                    class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                    :aria-label="t('admin.categories.catalogSections')"
                >
                    <Link
                        :href="productsIndex.url()"
                        class="rounded-sm px-3.5 py-1.5 font-caption text-caption text-muted-foreground hover:text-foreground"
                    >
                        {{ t('sidebar.products') }}
                    </Link>
                    <Link
                        :href="categoriesIndex.url()"
                        aria-current="page"
                        class="rounded-sm bg-card px-3.5 py-1.5 font-caption text-caption text-foreground shadow-sm"
                    >
                        {{
                            t('admin.categories.count', {
                                count: props.categories.total,
                            })
                        }}
                    </Link>
                </nav>
            </template>
        </DataTable>
    </div>

    <Dialog v-model:open="showFormDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingCategory
                            ? t('admin.categories.editTitle')
                            : t('admin.categories.createTitle')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submitForm">
                <div class="flex flex-col gap-1.5">
                    <Label for="category-name">
                        {{ t('admin.categories.name') }}
                    </Label>
                    <Input
                        id="category-name"
                        v-model="form.name"
                        required
                        :placeholder="t('admin.categories.namePlaceholder')"
                        @blur="form.validate('name')"
                        @input="form.validate('name')"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <Label>{{ t('admin.categories.color') }}</Label>
                        <div
                            class="inline-flex items-center gap-1.5 rounded-full bg-secondary px-2 py-0.5"
                        >
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{ backgroundColor: form.color }"
                            />
                            <span
                                class="font-code text-code text-muted-foreground"
                            >
                                {{ form.color }}
                            </span>
                        </div>
                    </div>

                    <div
                        role="radiogroup"
                        :aria-label="t('admin.categories.colorAria')"
                        class="grid grid-cols-6 gap-2.5 pt-0.5"
                    >
                        <button
                            v-for="swatch in COLOR_SWATCHES"
                            :key="swatch.value"
                            type="button"
                            role="radio"
                            :aria-label="
                                t(`admin.categories.colors.${swatch.key}`)
                            "
                            :aria-checked="isColorSelected(swatch.value)"
                            :style="{ backgroundColor: swatch.value }"
                            class="flex h-9 w-full items-center justify-center rounded-md transition-transform hover:scale-105"
                            :class="
                                isColorSelected(swatch.value)
                                    ? 'ring-2 ring-foreground ring-offset-2'
                                    : ''
                            "
                            @click="selectColor(swatch.value)"
                        >
                            <Check
                                v-if="isColorSelected(swatch.value)"
                                class="size-4 text-white drop-shadow-sm"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                    <InputError :message="form.errors.color" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label class="cursor-pointer pt-1">
                        <Checkbox v-model="form.is_active" />
                        {{ t('admin.categories.activeCategory') }}
                    </Label>
                    <InputError :message="form.errors.is_active" />
                </div>

                <DialogFooter class="gap-2 border-t border-border pt-3">
                    <Button
                        type="button"
                        variant="outline"
                        @click="showFormDialog = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{
                            editingCategory
                                ? t('admin.categories.saveChanges')
                                : t('admin.categories.createSubmit')
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('admin.categories.deleteTitle')"
        :description="
            t('admin.categories.deleteDescription', {
                name: categoryToDelete?.name,
            })
        "
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
