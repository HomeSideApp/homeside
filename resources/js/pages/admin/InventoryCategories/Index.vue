<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ColorSwatchPicker } from '@/components/ui/color-swatch-picker';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MultiSelect } from '@/components/ui/multi-select';
import type { MultiSelectOption } from '@/components/ui/multi-select';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    BLOCK_KEYS,
    INVENTORY_CATEGORY_COLORS,
    INVENTORY_CATEGORY_ICONS,
    INVENTORY_CATEGORY_KINDS,
    inventoryIcon,
} from '@/lib/inventory';
import type {
    InventoryCategoriesPayload,
    InventoryCategory,
    InventoryCategoryFilters,
} from '@/types';

const NONE_VALUE = '__none__';
const ADMIN_CATEGORIES_URL = '/admin/inventory-categories';

interface CategoryFormData {
    name: string;
    kind: string;
    icon: string;
    color: string;
    sort_order: string;
    suggested_blocks: string[];
}

const props = defineProps<{
    categories: InventoryCategoriesPayload;
    filters: InventoryCategoryFilters;
    can_manage: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'sidebar.admin', href: '/admin/users' },
            {
                title: 'sidebar.inventoryCategories',
                href: '/admin/inventory-categories',
            },
        ],
    },
});

const { t } = useI18n();

const formOpen = ref(false);
const editingCategory = ref<InventoryCategory | null>(null);
const deleteOpen = ref(false);
const deletingCategory = ref<InventoryCategory | null>(null);
const deleting = ref(false);
const deleteError = ref<string | null>(null);

const form = useForm<CategoryFormData>('post', ADMIN_CATEGORIES_URL, {
    name: '',
    kind: 'object',
    icon: '',
    color: INVENTORY_CATEGORY_COLORS[0],
    sort_order: '0',
    suggested_blocks: [],
});

const editing = computed(() => editingCategory.value !== null);
const updateUrl = computed(() =>
    editingCategory.value
        ? `${ADMIN_CATEGORIES_URL}/${editingCategory.value.id}`
        : '',
);

const colorOptions = INVENTORY_CATEGORY_COLORS.map((color) => ({
    value: color,
    label: color,
}));

const blockOptions = computed<MultiSelectOption[]>(() =>
    BLOCK_KEYS.map((key) => ({
        value: key,
        label: t(`inventory.form.blocks.${key}.title`),
        description: t(`inventory.form.blocks.${key}.description`),
    })),
);

const pagination = computed(() => props.categories.meta);
const tableFilters = computed(() => ({ search: props.filters.search ?? '' }));
const perPageOptions = [10, 20, 30, 50] as const;
const loading = ref(false);
let removeStartListener: (() => void) | undefined;
let removeFinishListener: (() => void) | undefined;

onMounted(() => {
    removeStartListener = router.on('start', () => {
        loading.value = true;
    });
    removeFinishListener = router.on('finish', () => {
        loading.value = false;
    });
});

onBeforeUnmount(() => {
    removeStartListener?.();
    removeFinishListener?.();
});

function changePerPage(value: unknown): void {
    const perPage = Number(value);

    if (!Number.isFinite(perPage) || perPage <= 0) {
        return;
    }

    const query: Record<string, string> = { per_page: String(perPage) };

    if (props.filters.search) {
        query.search = props.filters.search;
    }

    router.get(ADMIN_CATEGORIES_URL, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const columnHelper = createColumnHelper<any, InventoryCategory>();

const columns = computed<ColumnDef<any, InventoryCategory, any>[]>(() => {
    const base: ColumnDef<any, InventoryCategory, any>[] = [
        columnHelper.accessor('name', {
            header: () => t('admin.inventoryCategories.columns.name'),
            cell: ({ row }) => {
                const category = row.original;
                const color = category.color || 'var(--primary)';

                return h('div', { class: 'flex items-center gap-2.5' }, [
                    h(
                        'span',
                        {
                            class: 'flex size-8 shrink-0 items-center justify-center rounded-md',
                            style: {
                                backgroundColor: `${color}1a`,
                                color,
                            },
                        },
                        [
                            h(inventoryIcon(category.icon), {
                                class: 'size-4',
                                'aria-hidden': 'true',
                            }),
                        ],
                    ),
                    h('div', { class: 'flex min-w-0 flex-col gap-0.5' }, [
                        h(
                            'div',
                            {
                                class: 'flex flex-wrap items-center gap-1.5',
                            },
                            [
                                h(
                                    'span',
                                    {
                                        class: 'max-w-[220px] truncate font-label text-label-md text-foreground',
                                    },
                                    category.name,
                                ),
                                ...(category.translation_key
                                    ? [
                                          h(
                                              Badge,
                                              {
                                                  variant: 'secondary',
                                                  class: 'text-xs',
                                              },
                                              () =>
                                                  t(
                                                      'admin.inventoryCategories.defaultBadge',
                                                  ),
                                          ),
                                      ]
                                    : []),
                            ],
                        ),
                        h(
                            'span',
                            {
                                class: 'truncate font-caption text-caption text-muted-foreground',
                            },
                            category.slug,
                        ),
                    ]),
                ]);
            },
        }),
        columnHelper.accessor('kind_label', {
            header: () => t('admin.inventoryCategories.columns.kind'),
            cell: ({ row }) =>
                h(
                    Badge,
                    { variant: 'secondary' },
                    () => row.original.kind_label,
                ),
        }),
        columnHelper.accessor('suggested_blocks', {
            header: () =>
                t('admin.inventoryCategories.columns.suggestedBlocks'),
            cell: ({ row }) => {
                const configured = row.original.suggested_blocks ?? [];
                const blocks = BLOCK_KEYS.filter((key) =>
                    configured.includes(key),
                );

                if (blocks.length === 0) {
                    return h(
                        'span',
                        {
                            class: 'font-caption text-caption text-muted-foreground',
                        },
                        t('admin.inventoryCategories.noSuggestedBlocks'),
                    );
                }

                return h(
                    'div',
                    { class: 'flex flex-wrap gap-1' },
                    blocks.map((key) =>
                        h(
                            Badge,
                            { variant: 'secondary', class: 'text-xs' },
                            () => t(`inventory.form.blocks.${key}.title`),
                        ),
                    ),
                );
            },
        }),
        columnHelper.accessor('items_count', {
            header: () => t('admin.inventoryCategories.columns.usage'),
            cell: ({ row }) =>
                h(
                    'span',
                    {
                        class: 'font-caption text-caption text-muted-foreground tabular-nums',
                    },
                    t('admin.inventoryCategories.usage', {
                        count: row.original.items_count ?? 0,
                    }),
                ),
        }),
    ];

    if (!props.can_manage) {
        return base;
    }

    base.push(
        columnHelper.display({
            id: 'actions',
            enableHiding: false,
            header: () =>
                h(
                    'div',
                    { class: 'text-right' },
                    t('admin.inventoryCategories.columns.actions'),
                ),
            cell: ({ row }) =>
                h('div', { class: 'flex items-center justify-end gap-0.5' }, [
                    h(
                        IconAction,
                        {
                            label: `${t('common.actions.edit')}: ${row.original.name}`,
                            onClick: () => openEdit(row.original),
                        },
                        {
                            default: () => h(Pencil, { 'aria-hidden': 'true' }),
                        },
                    ),
                    h(
                        IconAction,
                        {
                            label: `${t('common.actions.delete')}: ${row.original.name}`,
                            variant: 'destructive',
                            onClick: () => openDelete(row.original),
                        },
                        {
                            default: () => h(Trash2, { 'aria-hidden': 'true' }),
                        },
                    ),
                ]),
        }),
    );

    return base;
});

function syncValidation(): void {
    if (editing.value && updateUrl.value) {
        form.withPrecognition('put', updateUrl.value);

        return;
    }

    form.withPrecognition('post', ADMIN_CATEGORIES_URL);
}

function configureTransform(): void {
    form.transform(() => ({
        name: form.name.trim(),
        kind: form.kind,
        icon: form.icon === NONE_VALUE || form.icon === '' ? null : form.icon,
        color: form.color.trim() || null,
        sort_order: Number(form.sort_order || 0),
        suggested_blocks: BLOCK_KEYS.filter((key) =>
            form.suggested_blocks.includes(key),
        ),
    }));
}

function resetForm(): void {
    form.clearErrors();
    syncValidation();

    if (editingCategory.value) {
        form.name = editingCategory.value.name;
        form.kind = editingCategory.value.kind;
        form.icon = editingCategory.value.icon ?? '';
        form.color =
            editingCategory.value.color ?? INVENTORY_CATEGORY_COLORS[0];
        form.sort_order = String(editingCategory.value.sort_order);
        form.suggested_blocks = [
            ...(editingCategory.value.suggested_blocks ?? []),
        ];
    } else {
        form.name = '';
        form.kind = 'object';
        form.icon = '';
        form.color = INVENTORY_CATEGORY_COLORS[0];
        form.sort_order = '0';
        form.suggested_blocks = [];
    }

    configureTransform();
}

watch(
    () => [formOpen.value, editingCategory.value] as const,
    ([open]) => {
        if (open) {
            resetForm();
        }
    },
    { immediate: true },
);

function openCreate(): void {
    editingCategory.value = null;
    formOpen.value = true;
}

function openEdit(category: InventoryCategory): void {
    editingCategory.value = category;
    formOpen.value = true;
}

function closeForm(): void {
    formOpen.value = false;
    editingCategory.value = null;
}

function openDelete(category: InventoryCategory): void {
    deletingCategory.value = category;
    deleteError.value = null;
    deleteOpen.value = true;
}

function closeDelete(): void {
    deleteOpen.value = false;
    deletingCategory.value = null;
    deleteError.value = null;
}

function submit(): void {
    form.clearErrors();
    configureTransform();

    if (editing.value) {
        form.put(updateUrl.value, {
            preserveScroll: true,
            onSuccess: () => cancelClose(),
        });

        return;
    }

    form.post(ADMIN_CATEGORIES_URL, {
        preserveScroll: true,
        onSuccess: () => cancelClose(),
    });
}

function cancelClose(): void {
    formOpen.value = false;
    editingCategory.value = null;
}

function confirmDelete(): void {
    if (!deletingCategory.value) {
        return;
    }

    deleting.value = true;
    deleteError.value = null;

    router.delete(`${ADMIN_CATEGORIES_URL}/${deletingCategory.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = false;
            closeDelete();
        },
        onError: (errors) => {
            deleting.value = false;
            deleteError.value =
                errors.category ??
                errors.form ??
                t('admin.inventoryCategories.delete.errorFallback');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.inventoryCategories.indexTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('admin.inventoryCategories.heading') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('admin.inventoryCategories.count', {
                                count: categories.meta.total,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('admin.inventoryCategories.description') }}
                </p>
            </div>

            <Button
                v-if="can_manage"
                type="button"
                class="shrink-0"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                {{ t('admin.inventoryCategories.create') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <div class="relative">
                <DataTable
                    :columns="columns"
                    :data="categories.data"
                    :pagination="pagination"
                    :filters="tableFilters"
                    :route-url="ADMIN_CATEGORIES_URL"
                    compact
                    :show-page-size="false"
                    :search-placeholder="
                        t('admin.inventoryCategories.searchPlaceholder')
                    "
                >
                    <template #filters-end>
                        <Select
                            :model-value="`${filters.per_page}`"
                            @update:model-value="changePerPage"
                        >
                            <SelectTrigger
                                size="sm"
                                class="h-8 w-32 px-2.5 font-caption text-caption"
                                :aria-label="t('common.pagination.rowsPerPage')"
                            >
                                <SelectValue
                                    :placeholder="`${filters.per_page} / ${t('common.pagination.rowsPerPageShort')}`"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="size in perPageOptions"
                                    :key="size"
                                    :value="`${size}`"
                                >
                                    {{ size }} /
                                    {{
                                        t('common.pagination.rowsPerPageShort')
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </template>
                </DataTable>
                <div
                    v-if="loading"
                    class="pointer-events-none absolute inset-0 flex items-start justify-center rounded-lg bg-background/40 pt-24"
                >
                    <Spinner size="md" />
                </div>
            </div>
        </main>
    </div>

    <Dialog
        :open="formOpen"
        @update:open="
            (open) => {
                if (!open) {
                    closeForm();
                }
            }
        "
    >
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editing
                            ? t('admin.inventoryCategories.form.editTitle')
                            : t('admin.inventoryCategories.form.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('admin.inventoryCategories.form.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="inventory-category-name">
                        {{ t('admin.inventoryCategories.form.name') }} *
                    </Label>
                    <Input
                        id="inventory-category-name"
                        v-model="form.name"
                        maxlength="80"
                        :placeholder="
                            t('admin.inventoryCategories.form.namePlaceholder')
                        "
                        :aria-invalid="Boolean(form.errors.name) || undefined"
                        @blur="form.validate('name')"
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('admin.inventoryCategories.form.nameDefaultHint')
                        }}
                    </p>
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="inventory-category-kind">
                        {{ t('admin.inventoryCategories.form.kind') }}
                    </Label>
                    <Select
                        :model-value="form.kind"
                        @update:model-value="
                            (value) => {
                                form.kind = String(value);
                                form.validate('kind');
                            }
                        "
                    >
                        <SelectTrigger id="inventory-category-kind">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="kind in INVENTORY_CATEGORY_KINDS"
                                :key="kind"
                                :value="kind"
                            >
                                {{
                                    t(`admin.inventoryCategories.kinds.${kind}`)
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.kind" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="inventory-category-icon">
                        {{ t('admin.inventoryCategories.form.icon') }}
                    </Label>
                    <div class="flex items-center gap-2">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-md"
                            :style="{
                                backgroundColor: `${form.color}1a`,
                                color: form.color,
                            }"
                        >
                            <component
                                :is="
                                    inventoryIcon(
                                        form.icon === NONE_VALUE
                                            ? null
                                            : form.icon,
                                    )
                                "
                                class="size-4"
                                aria-hidden="true"
                            />
                        </span>
                        <Select
                            :model-value="form.icon || NONE_VALUE"
                            @update:model-value="
                                (value) => {
                                    form.icon =
                                        String(value) === NONE_VALUE
                                            ? ''
                                            : String(value);
                                    form.validate('icon');
                                }
                            "
                        >
                            <SelectTrigger
                                id="inventory-category-icon"
                                class="flex-1"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE_VALUE">
                                    {{
                                        t(
                                            'admin.inventoryCategories.form.iconNone',
                                        )
                                    }}
                                </SelectItem>
                                <SelectItem
                                    v-for="icon in INVENTORY_CATEGORY_ICONS"
                                    :key="icon"
                                    :value="icon"
                                >
                                    {{ icon }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <InputError :message="form.errors.icon" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="inventory-category-color">
                        {{ t('admin.inventoryCategories.form.color') }}
                    </Label>
                    <div class="flex flex-wrap items-center gap-3">
                        <ColorSwatchPicker
                            :model-value="form.color"
                            :options="colorOptions"
                            @update:model-value="
                                (value) => {
                                    form.color = value;
                                    form.validate('color');
                                }
                            "
                        />
                        <Input
                            id="inventory-category-color"
                            v-model="form.color"
                            class="h-9 w-28"
                            maxlength="20"
                            placeholder="#F97316"
                        />
                    </div>
                    <InputError :message="form.errors.color" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="inventory-category-sort-order">
                        {{ t('admin.inventoryCategories.form.sortOrder') }}
                    </Label>
                    <Input
                        id="inventory-category-sort-order"
                        v-model="form.sort_order"
                        type="number"
                        min="0"
                        :placeholder="
                            t(
                                'admin.inventoryCategories.form.sortOrderPlaceholder',
                            )
                        "
                    />
                    <InputError :message="form.errors.sort_order" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="inventory-category-suggested-blocks">
                        {{
                            t('admin.inventoryCategories.form.suggestedBlocks')
                        }}
                    </Label>
                    <MultiSelect
                        id="inventory-category-suggested-blocks"
                        :model-value="form.suggested_blocks"
                        :options="blockOptions"
                        :placeholder="
                            t(
                                'admin.inventoryCategories.form.suggestedBlocksPlaceholder',
                            )
                        "
                        :invalid="Boolean(form.errors.suggested_blocks)"
                        @update:model-value="
                            (value) => {
                                form.suggested_blocks = value;
                                form.validate('suggested_blocks');
                            }
                        "
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t(
                                'admin.inventoryCategories.form.suggestedBlocksHint',
                            )
                        }}
                    </p>
                    <InputError :message="form.errors.suggested_blocks" />
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="closeForm"
                >
                    {{ t('admin.inventoryCategories.form.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('admin.inventoryCategories.form.saving')
                            : t('admin.inventoryCategories.form.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="deleteOpen"
        :title="t('admin.inventoryCategories.delete.title')"
        :description="
            t('admin.inventoryCategories.delete.description', {
                name: deletingCategory?.name ?? '',
            })
        "
        :confirm-label="t('admin.inventoryCategories.delete.confirm')"
        :cancel-label="t('admin.inventoryCategories.delete.cancel')"
        :processing="deleting"
        :error="deleteError"
        @update:open="
            (open) => {
                if (!open) {
                    closeDelete();
                }
            }
        "
        @confirm="confirmDelete"
    />
</template>
