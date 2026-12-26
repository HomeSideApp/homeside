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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    INVENTORY_CATEGORY_COLORS,
    INVENTORY_CATEGORY_ICONS,
    INVENTORY_CATEGORY_KINDS,
    inventoryIcon,
    inventoryUrl,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategoriesPayload,
    InventoryCategory,
    InventoryCategoryFilters,
    InventoryHousehold,
} from '@/types';

const NONE_VALUE = '__none__';

const props = defineProps<{
    household: InventoryHousehold;
    categories: InventoryCategoriesPayload;
    can_manage: boolean;
    can: InventoryCan;
    filters: InventoryCategoryFilters;
}>();

const { t } = useI18n();

const formOpen = ref(false);
const editingCategory = ref<InventoryCategory | null>(null);
const deleteOpen = ref(false);
const deletingCategory = ref<InventoryCategory | null>(null);
const deleting = ref(false);
const deleteError = ref<string | null>(null);

const storeUrl = inventoryUrl(props.household.id, 'categories');

const form = useForm('post', storeUrl, {
    name: '',
    kind: 'object',
    icon: '',
    color: INVENTORY_CATEGORY_COLORS[0],
    sort_order: '0',
});

const editing = computed(() => editingCategory.value !== null);
const updateUrl = computed(() =>
    editingCategory.value
        ? inventoryUrl(
              props.household.id,
              `categories/${editingCategory.value.id}`,
          )
        : '',
);

const colorOptions = INVENTORY_CATEGORY_COLORS.map((color) => ({
    value: color,
    label: color,
}));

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

    router.get(inventoryUrl(props.household.id, 'categories'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const columnHelper = createColumnHelper<any, InventoryCategory>();

const columns = computed<ColumnDef<any, InventoryCategory, any>[]>(() => {
    const base: ColumnDef<any, InventoryCategory, any>[] = [
        columnHelper.accessor('name', {
            header: () => t('inventory.categories.columns.name'),
            cell: ({ row }) => {
                const category = row.original;
                const color = category.color ?? 'var(--primary)';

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
                    h(
                        'span',
                        {
                            class: 'max-w-[220px] truncate font-label text-label-md text-foreground',
                        },
                        category.name,
                    ),
                ]);
            },
        }),
        columnHelper.accessor('kind_label', {
            header: () => t('inventory.categories.columns.kind'),
            cell: ({ row }) =>
                h(
                    Badge,
                    { variant: 'secondary' },
                    () => row.original.kind_label,
                ),
        }),
        columnHelper.accessor('items_count', {
            header: () => t('inventory.categories.columns.usage'),
            cell: ({ row }) =>
                h(
                    'span',
                    {
                        class: 'font-caption text-caption text-muted-foreground tabular-nums',
                    },
                    t('inventory.categories.usage', {
                        count: row.original.items_count,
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
                    t('inventory.categories.columns.actions'),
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

    form.withPrecognition('post', storeUrl);
}

function configureTransform(): void {
    form.transform(() => ({
        name: form.name.trim(),
        kind: form.kind,
        icon: form.icon === NONE_VALUE || form.icon === '' ? null : form.icon,
        color: form.color.trim() || null,
        sort_order: Number(form.sort_order || 0),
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
    } else {
        form.name = '';
        form.kind = 'object';
        form.icon = '';
        form.color = INVENTORY_CATEGORY_COLORS[0];
        form.sort_order = '0';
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

    form.post(storeUrl, {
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

    router.delete(
        inventoryUrl(
            props.household.id,
            `categories/${deletingCategory.value.id}`,
        ),
        {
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
                    t('inventory.categories.delete.errorFallback');
            },
            onFinish: () => {
                deleting.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('inventory.categories.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('inventory.categories.title') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('inventory.categories.count', {
                                count: categories.meta.total,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('inventory.categories.description') }}
                </p>
            </div>

            <Button
                v-if="can_manage"
                type="button"
                class="shrink-0"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                {{ t('inventory.categories.create') }}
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
                    compact
                    :show-page-size="false"
                    :search-placeholder="
                        t('inventory.categories.searchPlaceholder')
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
                            ? t('inventory.categories.form.editTitle')
                            : t('inventory.categories.form.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.categories.form.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="category-name">
                        {{ t('inventory.categories.form.name') }} *
                    </Label>
                    <Input
                        id="category-name"
                        v-model="form.name"
                        maxlength="80"
                        :placeholder="
                            t('inventory.categories.form.namePlaceholder')
                        "
                        :aria-invalid="Boolean(form.errors.name) || undefined"
                        @blur="form.validate('name')"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="category-kind">
                        {{ t('inventory.categories.form.kind') }}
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
                        <SelectTrigger id="category-kind">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="kind in INVENTORY_CATEGORY_KINDS"
                                :key="kind"
                                :value="kind"
                            >
                                {{ t(`inventory.categories.kinds.${kind}`) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.kind" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="category-icon">
                        {{ t('inventory.categories.form.icon') }}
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
                            <SelectTrigger id="category-icon" class="flex-1">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE_VALUE">
                                    {{
                                        t('inventory.categories.form.iconNone')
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
                    <Label for="category-color">
                        {{ t('inventory.categories.form.color') }}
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
                            id="category-color"
                            v-model="form.color"
                            class="h-9 w-28"
                            maxlength="20"
                            placeholder="#F97316"
                        />
                    </div>
                    <InputError :message="form.errors.color" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="category-sort-order">
                        {{ t('inventory.categories.form.sortOrder') }}
                    </Label>
                    <Input
                        id="category-sort-order"
                        v-model="form.sort_order"
                        type="number"
                        min="0"
                        :placeholder="
                            t('inventory.categories.form.sortOrderPlaceholder')
                        "
                    />
                    <InputError :message="form.errors.sort_order" />
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="closeForm"
                >
                    {{ t('inventory.categories.form.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.categories.form.saving')
                            : t('inventory.categories.form.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="deleteOpen"
        :title="t('inventory.categories.delete.title')"
        :description="
            t('inventory.categories.delete.description', {
                name: deletingCategory?.name ?? '',
            })
        "
        :confirm-label="t('inventory.categories.delete.confirm')"
        :cancel-label="t('inventory.categories.delete.cancel')"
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
