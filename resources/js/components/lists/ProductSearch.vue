<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Plus, ShoppingBasket, X } from '@lucide/vue';
import { computed, ref, watch, onUnmounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { productIconUrl } from '@/lib/product-icons';
import type { ListProduct } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    listId: string;
    householdId: string | null;
    initialResults?: ListProduct[];
}>();

const emit = defineEmits<{
    productAdded: [];
}>();

const searchQuery = ref('');
const searchResults = ref<ListProduct[]>(props.initialResults ?? []);
const isSearching = ref(false);
const searchComplete = ref(false);
const addingProductIds = ref(new Set<string>());
const isCreatingProduct = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let searchVersion = 0;

const listRoutes = useShoppingListRoutes(computed(() => props.householdId));

watch(searchQuery, search);

function search(query: string) {
    const version = ++searchVersion;

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    searchResults.value = [];
    searchComplete.value = false;

    if (query.length < 1) {
        isSearching.value = false;

        return;
    }

    isSearching.value = true;

    debounceTimer = setTimeout(() => {
        // Use Inertia partial reload — renders the same lists/Show component
        // and requests only the searchResults prop back.
        router.visit(listRoutes.searchProducts(props.listId, query), {
            only: ['searchResults'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onSuccess: (page) => {
                if (version !== searchVersion || query !== searchQuery.value) {
                    return;
                }

                searchResults.value =
                    (page.props.searchResults as ListProduct[] | undefined) ??
                    [];
                searchComplete.value = true;
            },
        });
    }, 200);
}

function selectProduct(product: ListProduct) {
    if (product.in_list || addingProductIds.value.has(product.id)) {
        return;
    }

    addingProductIds.value.add(product.id);

    router.post(
        listRoutes.storeItem(props.listId),
        { product_id: product.id, quantity: 1 },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                emit('productAdded');
                clearSearch();
            },
            onFinish: () => addingProductIds.value.delete(product.id),
        },
    );
}

function createAndAddProduct() {
    if (searchQuery.value.length < 1 || isCreatingProduct.value) {
        return;
    }

    isCreatingProduct.value = true;

    // Single Inertia POST: creates the product and adds it to the list.
    // The server handles product selection in one Inertia visit.
    router.post(
        listRoutes.quickCreateProduct(props.listId),
        { name: searchQuery.value },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                emit('productAdded');
                clearSearch();
            },
            onFinish: () => {
                isCreatingProduct.value = false;
            },
        },
    );
}

function clearSearch() {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    searchVersion++;
    searchQuery.value = '';
    searchResults.value = [];
    isSearching.value = false;
    searchComplete.value = false;
}

function formatProductQuantity(product: ListProduct): string {
    const quantity = Number(product.existing_quantity ?? 1);
    const formatted = Number.isInteger(quantity)
        ? String(quantity)
        : String(Math.round(quantity * 100) / 100);

    return product.existing_unit
        ? `${formatted} ${product.existing_unit}`
        : formatted;
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Enter' && searchQuery.value.length > 0) {
        if (searchResults.value.length > 0) {
            const selectable = searchResults.value.find(
                (product) => !product.in_list,
            );

            if (selectable) {
                selectProduct(selectable);
            }
        } else {
            createAndAddProduct();
        }
    }

    if (e.key === 'Escape') {
        clearSearch();
    }
}

onUnmounted(() => {
    searchVersion++;

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
});
</script>

<template>
    <div class="relative">
        <div class="relative flex items-center">
            <Plus
                class="pointer-events-none absolute left-3 size-4 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="searchQuery"
                type="search"
                class="bg-card pr-10 pl-10"
                :placeholder="t('lists.searchPlaceholder')"
                @keydown="handleKeydown"
            />
            <Button
                v-if="searchQuery"
                type="button"
                variant="ghost"
                size="icon-sm"
                class="absolute top-1/2 right-1 -translate-y-1/2"
                :aria-label="t('common.actions.close')"
                @click="clearSearch"
            >
                <X class="size-4" aria-hidden="true" />
            </Button>
        </div>

        <div
            v-if="searchQuery.length > 0"
            class="absolute inset-x-0 top-full z-20 mt-2 flex flex-col gap-2 rounded-lg border border-border bg-card p-3 shadow-lg"
        >
            <p
                v-if="!searchComplete && isSearching"
                class="px-1 font-caption text-caption text-muted-foreground"
            >
                {{ t('common.states.loading') }}
            </p>

            <div
                v-else-if="searchResults.length > 0"
                class="flex max-h-72 flex-col gap-1 overflow-y-auto"
            >
                <button
                    v-for="product in searchResults"
                    :key="product.id"
                    type="button"
                    :disabled="
                        product.in_list || addingProductIds.has(product.id)
                    "
                    :aria-busy="addingProductIds.has(product.id)"
                    class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary px-3 py-2 text-left transition-colors hover:bg-muted disabled:cursor-not-allowed disabled:opacity-60"
                    @click="selectProduct(product)"
                >
                    <span class="flex min-w-0 items-center gap-2">
                        <img
                            v-if="productIconUrl(product.icon)"
                            :src="productIconUrl(product.icon) || undefined"
                            :alt="product.name"
                            class="size-4 shrink-0 object-contain"
                            loading="lazy"
                        />
                        <ShoppingBasket
                            v-else
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="truncate font-label text-label-md">
                            {{ product.name }}
                        </span>
                    </span>
                    <span
                        v-if="product.in_list"
                        class="shrink-0 font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('lists.searchInList', {
                                quantity: formatProductQuantity(product),
                            })
                        }}
                    </span>
                    <Plus v-else class="size-4 shrink-0" aria-hidden="true" />
                </button>
            </div>

            <button
                v-else-if="searchComplete"
                type="button"
                :disabled="isCreatingProduct"
                class="flex items-center justify-between gap-3 rounded-md border border-primary bg-accent px-3 py-2.5 text-left text-accent-foreground transition-colors hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
                @click="createAndAddProduct"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <Plus class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate font-label text-label-md">
                        {{ searchQuery }}
                    </span>
                </span>
                <span class="shrink-0 font-caption text-caption">
                    {{ t('lists.add') }}
                </span>
            </button>
        </div>
    </div>
</template>
