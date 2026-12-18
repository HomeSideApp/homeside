<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3';
import { LayoutGrid, List as ListIcon } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import CategoryGrid from '@/components/lists/CategoryGrid.vue';
import ListHeader from '@/components/lists/ListHeader.vue';
import ListItems from '@/components/lists/ListItems.vue';
import ProductDetailModal from '@/components/lists/ProductDetailModal.vue';
import ProductSearch from '@/components/lists/ProductSearch.vue';
import RecentProducts from '@/components/lists/RecentProducts.vue';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import type {
    IconOption,
    ListCategory,
    ListItem,
    ListProduct,
    StoreSummary,
} from '@/types';

const props = defineProps<{
    list: {
        id: string;
        name: string;
        items: ListItem[];
    };
    categories: ListCategory[];
    recentProducts: ListProduct[];
    stores: StoreSummary[];
    searchResults?: ListProduct[];
    icons?: IconOption[];
    household: { id: string; name: string } | null;
}>();

const { t } = useI18n();

const listRoutes = useShoppingListRoutes(
    computed(() => props.household?.id ?? null),
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'nav.lists', href: listRoutes.index() },
            { title: props.list.name, href: '#' },
        ],
    });
});

const selectedItem = ref<ListItem | null>(null);
const loadingIcons = ref(false);
const viewMode = ref<'grid' | 'list'>('grid');

const pendingItems = computed(() =>
    props.list.items.filter((item) => !item.is_checked),
);

const pendingProductIds = computed(
    () =>
        new Set(
            pendingItems.value
                .map((item) => item.product?.id)
                .filter((id): id is string => Boolean(id)),
        ),
);

function openDetailModal(item: ListItem) {
    selectedItem.value = item;

    if (props.icons !== undefined) {
        return;
    }

    loadingIcons.value = true;
    router.reload({
        only: ['icons'],
        onFinish: () => {
            loadingIcons.value = false;
        },
    });
}

function closeDetailModal() {
    selectedItem.value = null;
}

function handleProductAdded() {
    // Refresh the page data
    router.reload({ only: ['list', 'recentProducts'] });
}
</script>

<template>
    <Head :title="list.name" />

    <div
        class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
    >
        <ListHeader
            :list="list"
            :household-id="household?.id ?? null"
            :household-name="household?.name ?? null"
            :pending-count="pendingItems.length"
        />

        <div class="grid grid-cols-12 items-start gap-6">
            <section
                class="col-span-12 flex min-w-0 flex-col gap-5 lg:col-span-8"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4"
                >
                    <ProductSearch
                        class="min-w-0 flex-1"
                        :list-id="list.id"
                        :household-id="household?.id ?? null"
                        :initial-results="searchResults"
                        @product-added="handleProductAdded"
                    />

                    <div
                        class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                        role="group"
                        :aria-label="t('lists.view.toggle')"
                    >
                        <button
                            type="button"
                            :aria-pressed="viewMode === 'grid'"
                            class="inline-flex h-8 items-center gap-1.5 rounded-sm px-3 font-caption text-caption transition-colors"
                            :class="
                                viewMode === 'grid'
                                    ? 'border border-border bg-card text-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="viewMode = 'grid'"
                        >
                            <LayoutGrid class="size-3.5" aria-hidden="true" />
                            <span>{{ t('lists.view.grid') }}</span>
                        </button>
                        <button
                            type="button"
                            :aria-pressed="viewMode === 'list'"
                            class="inline-flex h-8 items-center gap-1.5 rounded-sm px-3 font-caption text-caption transition-colors"
                            :class="
                                viewMode === 'list'
                                    ? 'border border-border bg-card text-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="viewMode = 'list'"
                        >
                            <ListIcon class="size-3.5" aria-hidden="true" />
                            <span>{{ t('lists.view.list') }}</span>
                        </button>
                    </div>
                </div>

                <ListItems
                    :items="list.items"
                    :list-id="list.id"
                    :household-id="household?.id ?? null"
                    :view-mode="viewMode"
                    @open-detail="openDetailModal"
                />
            </section>

            <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                <RecentProducts
                    :products="recentProducts"
                    :list-id="list.id"
                    :household-id="household?.id ?? null"
                    @product-added="handleProductAdded"
                />

                <CategoryGrid
                    :categories="categories"
                    :list-id="list.id"
                    :household-id="household?.id ?? null"
                    :pending-product-ids="pendingProductIds"
                    @product-added="handleProductAdded"
                />
            </aside>
        </div>
    </div>

    <!-- Detail modal -->
    <ProductDetailModal
        v-if="selectedItem"
        :item="selectedItem"
        :list-id="list.id"
        :household-id="household?.id ?? null"
        :stores="stores"
        :categories="categories"
        :icons="icons ?? []"
        :loading-icons="loadingIcons"
        @close="closeDetailModal"
        @saved="handleProductAdded"
    />
</template>
