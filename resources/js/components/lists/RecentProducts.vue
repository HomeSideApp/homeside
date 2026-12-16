<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ShoppingBasket } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Card } from '@/components/ui/card';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { productIconUrl } from '@/lib/product-icons';
import type { ListProduct } from '@/types';

const props = defineProps<{
    products: ListProduct[];
    listId: string;
    householdId: string | null;
}>();

const emit = defineEmits<{
    productAdded: [];
}>();

const { t } = useI18n();
const listRoutes = useShoppingListRoutes(computed(() => props.householdId));
const addingProductIds = ref(new Set<string>());

function addProduct(product: ListProduct) {
    if (addingProductIds.value.has(product.id)) {
        return;
    }

    addingProductIds.value.add(product.id);

    router.post(
        listRoutes.storeItem(props.listId),
        { product_id: product.id, quantity: 1 },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => emit('productAdded'),
            onFinish: () => addingProductIds.value.delete(product.id),
        },
    );
}
</script>

<template>
    <Card v-if="products.length > 0" class="gap-3 rounded-lg p-5">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-title text-title-md text-foreground">
                {{ t('lists.recent.title') }}
            </h2>
            <span class="font-caption text-caption text-muted-foreground">
                {{ t('lists.recent.hint') }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <button
                v-for="product in products"
                :key="product.id"
                type="button"
                :disabled="addingProductIds.has(product.id)"
                class="flex items-center gap-2 rounded-md border border-border bg-secondary px-3 py-2.5 text-left text-secondary-foreground transition-colors hover:bg-muted disabled:cursor-not-allowed disabled:opacity-60"
                :aria-busy="addingProductIds.has(product.id)"
                @click="addProduct(product)"
            >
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
                <span class="min-w-0 truncate font-label text-label-md">
                    {{ product.name }}
                </span>
            </button>
        </div>
    </Card>
</template>
