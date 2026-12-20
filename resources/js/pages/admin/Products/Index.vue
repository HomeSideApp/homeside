<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowUpDown, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAuthorization } from '@/composables/useAuthorization';
import { productIconUrl } from '@/lib/product-icons';
import {
    categories as categoriesIndex,
    products as productsIndex,
} from '@/routes/admin';
import {
    destroy as destroyProduct,
    store as storeProduct,
    update as updateProduct,
} from '@/routes/admin/products';
import type { IconOption, Paginated } from '@/types';

interface Product {
    id: string;
    name: string;
    icon: string | null;
    is_active: boolean;
    category?: { id: string; name: string; color?: string } | null;
}

interface Category {
    id: string;
    name: string;
}

const props = defineProps<{
    products: Paginated<Product>;
    categories: Category[];
    icons?: IconOption[];
    filters: {
        search?: string;
        perPage?: number;
        category?: string;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Productos', href: '/admin/products' }] },
});

const { t } = useI18n();
const { can } = useAuthorization();

const ALL_CATEGORIES = 'all';

const selectedCategory = computed(
    () => props.filters.category ?? ALL_CATEGORIES,
);

const selectedCategoryLabel = computed(
    () =>
        props.categories.find(
            (category) => category.id === props.filters.category,
        )?.name ?? t('admin.products.allCategories'),
);

function updateCategoryFilter(value: unknown): void {
    if (typeof value !== 'string' || value === selectedCategory.value) {
        return;
    }

    const query: Record<string, string> = {};

    if (props.filters.search) {
        query.search = props.filters.search;
    }

    if (props.filters.perPage) {
        query.perPage = String(props.filters.perPage);
    }

    if (value !== ALL_CATEGORIES) {
        query.category = value;
    }

    router.get(productsIndex.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const allIcons = computed(() => props.icons ?? []);
const loadingIcons = ref(props.icons === undefined);
const iconSearch = ref('');

const filteredIcons = computed(() => {
    if (!iconSearch.value.trim()) {
        return allIcons.value;
    }

    const query = iconSearch.value.toLowerCase();

    return allIcons.value.filter((icon) =>
        icon.name.toLowerCase().includes(query),
    );
});

onMounted(() => {
    if (props.icons !== undefined) {
        return;
    }

    router.reload({
        only: ['icons'],
        onFinish: () => {
            loadingIcons.value = false;
        },
    });
});

const showFormDialog = ref(false);
const editingProduct = ref<Product | null>(null);
const form = useForm('post', storeProduct.url(), {
    name: '',
    category_id: null as string | null,
    icon: null as string | null,
    is_active: true,
});

const selectedIconUrl = computed(() => productIconUrl(form.icon));

function openCreateDialog(): void {
    editingProduct.value = null;
    form.reset();
    form.clearErrors();
    form.name = '';
    form.category_id = null;
    form.icon = null;
    form.is_active = true;
    iconSearch.value = '';
    showFormDialog.value = true;
}

function openEditDialog(product: Product): void {
    editingProduct.value = product;
    form.clearErrors();
    form.name = product.name;
    form.category_id = product.category?.id ?? null;
    form.icon = product.icon;
    form.is_active = product.is_active;
    iconSearch.value = '';
    showFormDialog.value = true;
}

function selectIcon(iconName: string): void {
    form.icon = iconName;
    form.clearErrors('icon');
}

function clearIcon(): void {
    form.icon = null;
    form.clearErrors('icon');
}

function submitForm(): void {
    if (editingProduct.value) {
        form.put(updateProduct(editingProduct.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                showFormDialog.value = false;
                editingProduct.value = null;
                form.reset();
            },
        });

        return;
    }

    form.post(storeProduct.url(), {
        preserveScroll: true,
        onSuccess: () => {
            showFormDialog.value = false;
            form.reset();
        },
    });
}

const showDeleteDialog = ref(false);
const deleting = ref(false);
const productToDelete = ref<Product | null>(null);

function openDeleteDialog(product: Product): void {
    productToDelete.value = product;
    showDeleteDialog.value = true;
}

function confirmDelete(): void {
    if (!productToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(destroyProduct(productToDelete.value.id).url, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
            productToDelete.value = null;
        },
    });
}

const columnHelper = createColumnHelper<any, Product>();

const columns: ColumnDef<any, Product, any>[] = [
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
                    t('admin.products.name'),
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
    columnHelper.accessor('category', {
        header: () => t('admin.products.category'),
        cell: ({ row }) => {
            const category = row.getValue('category') as Product['category'];

            if (!category) {
                return h(
                    'div',
                    { class: 'text-body-sm text-muted-foreground' },
                    '-',
                );
            }

            return h(
                'span',
                {
                    class: 'inline-flex items-center gap-1.5 rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground',
                },
                [
                    category.color
                        ? h('span', {
                              class: 'size-2 shrink-0 rounded-full',
                              style: { backgroundColor: category.color },
                          })
                        : null,
                    h('span', {}, category.name),
                ],
            );
        },
    }),
    columnHelper.accessor('icon', {
        header: () => t('admin.products.icon'),
        cell: ({ row }) => {
            const icon = row.getValue('icon') as string | null;
            const url = productIconUrl(icon);

            if (!url) {
                return h(
                    'div',
                    { class: 'text-body-sm text-muted-foreground' },
                    '-',
                );
            }

            return h(
                'span',
                {
                    class: 'inline-flex size-8 items-center justify-center rounded-md bg-secondary text-foreground',
                },
                [
                    h('img', {
                        src: url,
                        alt: icon ?? '',
                        class: 'size-4 object-contain',
                        onerror: ($event: Event) => {
                            ($event.target as HTMLImageElement).style.display =
                                'none';
                        },
                    }),
                ],
            );
        },
    }),
    columnHelper.accessor('is_active', {
        header: () => t('admin.products.status'),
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
                        ? t('admin.products.active')
                        : t('admin.products.inactive'),
            );
        },
    }),
    columnHelper.display({
        id: 'actions',
        enableHiding: false,
        header: () =>
            h('div', { class: 'text-right' }, t('common.actions.title')),
        cell: ({ row }) => {
            const product = row.original;

            return h('div', { class: 'flex items-center justify-end gap-1' }, [
                h(
                    IconAction,
                    {
                        label: `${t('common.actions.edit')}: ${product.name}`,
                        onClick: () => openEditDialog(product),
                    },
                    { default: () => h(Pencil, { 'aria-hidden': 'true' }) },
                ),
                h(
                    IconAction,
                    {
                        label: `${t('common.actions.delete')}: ${product.name}`,
                        variant: 'destructive',
                        onClick: () => openDeleteDialog(product),
                    },
                    { default: () => h(Trash2, { 'aria-hidden': 'true' }) },
                ),
            ]);
        },
    }),
];
</script>

<template>
    <Head :title="t('admin.products.indexTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('admin.products.heading') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('admin.products.count', {
                                count: props.products.total,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('admin.products.description') }}
                </p>
            </div>

            <Button
                v-if="can('admin.products')"
                type="button"
                class="shrink-0"
                @click="openCreateDialog"
            >
                <Plus aria-hidden="true" />
                {{ t('admin.products.newProduct') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <DataTable
                :columns="columns"
                :data="products.data"
                :pagination="{
                    current_page: products.current_page,
                    last_page: products.last_page,
                    per_page: products.per_page,
                    total: products.total,
                    from: products.from,
                    to: products.to,
                }"
                :filters="filters"
                :search-placeholder="t('admin.products.searchPlaceholder')"
            >
                <template #filters>
                    <nav
                        class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                        :aria-label="t('admin.products.catalogSections')"
                    >
                        <Link
                            :href="productsIndex.url()"
                            aria-current="page"
                            class="rounded-sm bg-card px-3.5 py-1.5 font-caption text-caption text-foreground tabular-nums shadow-sm"
                        >
                            {{
                                t('admin.products.productsTab', {
                                    count: props.products.total,
                                })
                            }}
                        </Link>
                        <Link
                            :href="categoriesIndex.url()"
                            class="rounded-sm px-3.5 py-1.5 font-caption text-caption text-muted-foreground tabular-nums hover:text-foreground"
                        >
                            {{
                                t('admin.categories.categoriesTab', {
                                    count: props.categories.length,
                                })
                            }}
                        </Link>
                    </nav>
                </template>

                <template #filters-end>
                    <Select
                        :model-value="selectedCategory"
                        @update:model-value="updateCategoryFilter"
                    >
                        <SelectTrigger
                            class="h-10 w-auto bg-card"
                            :aria-label="t('admin.products.category')"
                        >
                            <SelectValue :placeholder="selectedCategoryLabel" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL_CATEGORIES">
                                {{ t('admin.products.allCategories') }}
                            </SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </template>
            </DataTable>
        </main>
    </div>

    <Dialog v-model:open="showFormDialog">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingProduct
                            ? t('admin.products.editTitle')
                            : t('admin.products.createTitle')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submitForm">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <Label for="product-name">
                            {{ t('admin.products.name') }}
                        </Label>
                        <Input
                            id="product-name"
                            v-model="form.name"
                            required
                            :placeholder="t('admin.products.namePlaceholder')"
                            @blur="form.validate('name')"
                            @input="form.validate('name')"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="product-category">
                            {{ t('admin.products.category') }}
                        </Label>
                        <Select
                            v-model="form.category_id"
                            @update:model-value="form.validate('category_id')"
                        >
                            <SelectTrigger id="product-category" class="w-full">
                                <SelectValue
                                    :placeholder="
                                        t('admin.products.categoryPlaceholder')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="null">
                                    {{ t('admin.products.noCategory') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="category.id"
                                >
                                    {{ category.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.category_id" />
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <Label>{{ t('admin.products.icon') }}</Label>
                        <div
                            v-if="form.icon"
                            class="flex min-w-0 items-center gap-2"
                        >
                            <img
                                v-if="selectedIconUrl"
                                :src="selectedIconUrl"
                                :alt="form.icon"
                                class="size-6 shrink-0 object-contain"
                            />
                            <span
                                class="truncate font-code text-code text-muted-foreground"
                            >
                                {{ form.icon }}
                            </span>
                            <IconAction
                                :label="t('admin.products.remove')"
                                @click="clearIcon"
                            >
                                <X aria-hidden="true" />
                            </IconAction>
                        </div>
                    </div>

                    <Input
                        v-model="iconSearch"
                        type="search"
                        :placeholder="t('admin.products.searchIcon')"
                    />

                    <div
                        v-if="loadingIcons"
                        class="text-body-sm text-muted-foreground"
                    >
                        {{ t('admin.products.loadingIcons') }}
                    </div>
                    <div
                        v-else-if="filteredIcons.length === 0"
                        class="text-body-sm text-muted-foreground"
                    >
                        {{ t('admin.products.noIcons') }}
                    </div>
                    <div
                        v-else
                        class="grid max-h-56 grid-cols-6 gap-2 overflow-y-auto rounded-md border border-border bg-background p-2"
                    >
                        <button
                            v-for="icon in filteredIcons"
                            :key="icon.name"
                            type="button"
                            :aria-label="icon.name"
                            :title="icon.name"
                            :aria-pressed="form.icon === icon.name"
                            class="flex h-10 items-center justify-center rounded-md border transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                form.icon === icon.name
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-secondary text-foreground hover:bg-accent'
                            "
                            @click="selectIcon(icon.name)"
                        >
                            <img
                                :src="icon.url"
                                alt=""
                                class="size-4 object-contain"
                                loading="lazy"
                            />
                        </button>
                    </div>
                    <InputError :message="form.errors.icon" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label class="cursor-pointer pt-1">
                        <Checkbox v-model="form.is_active" />
                        {{ t('admin.products.activeProduct') }}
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
                            editingProduct
                                ? t('admin.products.saveChanges')
                                : t('admin.products.create')
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('admin.products.deleteTitle')"
        :description="
            t('admin.products.deleteDescription', {
                name: productToDelete?.name,
            })
        "
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
