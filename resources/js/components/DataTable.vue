<script setup lang="ts" generic="TData extends RowData">
import { router } from '@inertiajs/vue3';
import type { ColumnDef, RowData } from '@tanstack/vue-table';
import {
    columnVisibilityFeature,
    FlexRender,
    rowSortingFeature,
    sortFn_alphanumeric,
    sortFn_text,
    tableFeatures,
    useTable,
} from '@tanstack/vue-table';
import { computed, ref, useSlots, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import SearchInput from '@/components/SearchInput.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { PaginationMeta } from '@/types';

function debounce(
    fn: (...args: any[]) => void,
    delay: number,
): (...args: any[]) => void {
    let timeoutId: ReturnType<typeof setTimeout>;

    return (...args: any[]) => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fn(...args), delay);
    };
}

interface Filters {
    search?: string;
    perPage?: number;
}

const props = withDefaults(
    defineProps<{
        columns: ColumnDef<any, TData, any>[];
        data: TData[];
        pagination: PaginationMeta;
        filters: Filters;
        searchPlaceholder?: string;
        routeUrl?: string;
        rowClass?: (row: TData) => string;
        showPageSize?: boolean;
        compact?: boolean;
    }>(),
    {
        searchPlaceholder: '',
        showPageSize: true,
        compact: false,
    },
);

const { t } = useI18n();
const slots = useSlots();
const hasFilters = Boolean(slots.filters);

const perPageUnit = computed(() => t('common.pagination.rowsPerPageShort'));

const currentUrl = computed(() => new URL(window.location.href));

function visit(url: URL): void {
    router.get(
        props.routeUrl ?? url.pathname,
        Object.fromEntries(url.searchParams.entries()),
        {
            preserveState: true,
            replace: true,
        },
    );
}

const features = tableFeatures({
    columnVisibilityFeature,
    rowSortingFeature,
    sortFns: { alphanumeric: sortFn_alphanumeric, text: sortFn_text },
});

const sorting = ref<any[]>([]);

const table = useTable({
    features,
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    state: {
        get sorting() {
            return sorting.value;
        },
    },
    onSortingChange: (updater) => {
        sorting.value =
            typeof updater === 'function' ? updater(sorting.value) : updater;
    },
});

const searchValue = ref(props.filters.search ?? '');

const updateSearch = debounce((value: string) => {
    const url = currentUrl.value;

    if (value) {
        url.searchParams.set('search', value);
    } else {
        url.searchParams.delete('search');
    }

    url.searchParams.delete('page');
    visit(url);
}, 300);

watch(searchValue, (val) => {
    updateSearch(val);
});

function goToPage(targetPage: number) {
    const url = currentUrl.value;
    url.searchParams.set('page', String(targetPage));
    visit(url);
}

function updatePerPage(value: unknown) {
    if (typeof value !== 'string' && typeof value !== 'number') {
        return;
    }

    const perPage = String(value);

    if (!perPage) {
        return;
    }

    const url = currentUrl.value;
    url.searchParams.set('perPage', perPage);
    url.searchParams.delete('page');
    visit(url);
}

const pageNumbers = computed(() => {
    const total = props.pagination.last_page;
    const current = props.pagination.current_page;
    const pages: (number | string)[] = [];

    if (total <= 7) {
        for (let i = 1; i <= total; i++) {
            pages.push(i);
        }
    } else {
        pages.push(1);

        if (current > 3) {
            pages.push('...');
        }

        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);

        for (let i = start; i <= end; i++) {
            pages.push(i);
        }

        if (current < total - 2) {
            pages.push('...');
        }

        pages.push(total);
    }

    return pages;
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <div v-if="hasFilters" class="flex items-center justify-between gap-4">
            <slot name="filters" />
            <div class="flex items-center gap-3">
                <SearchInput
                    v-model="searchValue"
                    input-class="w-full sm:w-80 bg-card"
                    :always-open="Boolean(searchPlaceholder)"
                    :placeholder="searchPlaceholder"
                />
                <slot name="filters-end" />
            </div>
        </div>
        <div v-else class="flex items-center gap-2">
            <SearchInput
                v-model="searchValue"
                class="mr-auto"
                input-class="w-full sm:w-80 bg-card"
                :always-open="Boolean(searchPlaceholder)"
                :placeholder="searchPlaceholder"
            />
            <slot name="filters-end" />
        </div>

        <div class="overflow-hidden rounded-lg border bg-card">
            <div
                v-if="showPageSize"
                class="flex items-center justify-between gap-3 border-b border-border px-4 py-3"
            >
                <div class="ml-auto flex items-center gap-2">
                    <Select
                        :model-value="`${pagination.per_page}`"
                        @update:model-value="updatePerPage"
                    >
                        <SelectTrigger
                            size="sm"
                            class="h-8 w-32 px-2.5 font-caption text-caption"
                            :aria-label="t('common.pagination.rowsPerPage')"
                        >
                            <SelectValue
                                :placeholder="`${pagination.per_page} / ${perPageUnit}`"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="pageSize in [10, 20, 30, 50]"
                                :key="pageSize"
                                :value="`${pageSize}`"
                            >
                                {{ pageSize }} / {{ perPageUnit }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <Table>
                <TableHeader>
                    <TableRow
                        v-for="headerGroup in table.getHeaderGroups()"
                        :key="headerGroup.id"
                    >
                        <TableHead
                            v-for="header in headerGroup.headers"
                            :key="header.id"
                            :class="compact ? 'px-3' : undefined"
                        >
                            <FlexRender
                                v-if="!header.isPlaceholder"
                                :render="header.column.columnDef.header"
                                :props="header.getContext()"
                            />
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="table.getRowModel().rows?.length">
                        <TableRow
                            v-for="row in table.getRowModel().rows"
                            :key="row.id"
                            :class="rowClass?.(row.original)"
                        >
                            <TableCell
                                v-for="cell in row.getVisibleCells()"
                                :key="cell.id"
                                :class="compact ? 'px-3' : undefined"
                            >
                                <FlexRender
                                    :render="cell.column.columnDef.cell"
                                    :props="cell.getContext()"
                                />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow>
                            <TableCell
                                :colspan="columns.length"
                                class="h-24 text-center"
                                :class="
                                    compact ? 'px-3 text-center' : undefined
                                "
                            >
                                {{ $t('common.states.noResults') }}
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>

            <div
                class="flex items-center justify-between border-t border-border bg-background px-4 py-2.5 font-caption text-caption text-muted-foreground"
            >
                <div>
                    {{
                        $t('common.pagination.showing', {
                            from: pagination.from,
                            to: pagination.to,
                            total: pagination.total,
                        })
                    }}
                </div>
                <div class="flex items-center gap-3">
                    <span class="tabular-nums">
                        {{ $t('common.pagination.rowsPerPage') }}:
                        {{ pagination.per_page }}
                    </span>
                    <span class="tabular-nums">
                        {{
                            $t('common.pagination.page', {
                                current: pagination.current_page,
                                last: pagination.last_page,
                            })
                        }}
                    </span>
                    <div class="flex items-center gap-1">
                        <Button
                            variant="outline"
                            size="xs"
                            class="h-7 rounded-md border border-border bg-card px-2.5 text-foreground hover:bg-secondary dark:bg-card"
                            :disabled="pagination.current_page <= 1"
                            @click="goToPage(pagination.current_page - 1)"
                        >
                            {{ $t('common.pagination.previous') }}
                        </Button>
                        <template
                            v-for="(pageNum, index) in pageNumbers"
                            :key="index"
                        >
                            <span
                                v-if="pageNum === '...'"
                                class="px-1.5 text-muted-foreground"
                                >...</span
                            >
                            <Button
                                v-else
                                :variant="
                                    pageNum === pagination.current_page
                                        ? 'default'
                                        : 'outline'
                                "
                                size="xs"
                                :class="
                                    pageNum === pagination.current_page
                                        ? 'h-7 rounded-md px-2.5'
                                        : 'h-7 rounded-md border border-border bg-card px-2.5 text-foreground hover:bg-secondary dark:bg-card'
                                "
                                @click="goToPage(pageNum as number)"
                            >
                                {{ pageNum }}
                            </Button>
                        </template>
                        <Button
                            variant="outline"
                            size="xs"
                            class="h-7 rounded-md border border-border bg-card px-2.5 text-foreground hover:bg-secondary dark:bg-card"
                            :disabled="
                                pagination.current_page >= pagination.last_page
                            "
                            @click="goToPage(pagination.current_page + 1)"
                        >
                            {{ $t('common.pagination.next') }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
