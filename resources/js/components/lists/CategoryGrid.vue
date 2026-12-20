<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, ChevronRight, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Card } from '@/components/ui/card';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import type { ListCategory, ListProduct } from '@/types';

const props = defineProps<{
    categories: ListCategory[];
    listId: string;
    householdId: string | null;
    pendingProductIds: Set<string>;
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
    <Card
        v-if="categories.length > 0"
        class="gap-0 overflow-hidden rounded-lg p-0"
    >
        <div
            class="flex items-center justify-between gap-2 border-b border-border px-5 py-4"
        >
            <h2 class="font-title text-title-md text-foreground">
                {{ t('lists.categories.title') }}
            </h2>
            <span class="font-caption text-caption text-muted-foreground">
                {{ t('lists.categories.tapToAdd') }}
            </span>
        </div>

        <Accordion
            type="multiple"
            class="divide-y divide-border"
            :default-value="categories.length > 0 ? [categories[0].id] : []"
        >
            <AccordionItem
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
                class="border-b-0"
            >
                <AccordionTrigger
                    class="items-center rounded-none px-5 py-3 text-left hover:bg-secondary hover:no-underline data-[state=open]:bg-secondary/60"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span
                            class="size-3 shrink-0 rounded-full"
                            :style="{ backgroundColor: category.color }"
                            aria-hidden="true"
                        />
                        <span
                            class="min-w-0 truncate font-label text-label-md text-foreground"
                        >
                            {{ category.name }}
                        </span>
                        <span
                            class="shrink-0 font-caption text-caption whitespace-nowrap text-muted-foreground"
                        >
                            {{
                                t('lists.categories.productCount', {
                                    count: category.products.length,
                                })
                            }}
                        </span>
                    </div>
                    <template #icon>
                        <ChevronRight
                            class="size-4 shrink-0 text-primary transition-transform [[data-state=open]>&]:rotate-90"
                            aria-hidden="true"
                        />
                    </template>
                </AccordionTrigger>
                <AccordionContent
                    class="grid grid-cols-2 gap-2 border-t border-border bg-background px-5 py-3"
                >
                    <button
                        v-for="product in category.products"
                        :key="product.id"
                        type="button"
                        :disabled="addingProductIds.has(product.id)"
                        :aria-busy="addingProductIds.has(product.id)"
                        class="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                        :class="
                            pendingProductIds.has(product.id)
                                ? 'border-primary bg-accent text-accent-foreground'
                                : 'border-border bg-card text-foreground hover:bg-secondary'
                        "
                        @click="addProduct(product)"
                    >
                        <span
                            class="truncate font-caption text-caption"
                            :class="
                                pendingProductIds.has(product.id)
                                    ? 'font-semibold'
                                    : ''
                            "
                        >
                            {{ product.name }}
                        </span>
                        <Check
                            v-if="pendingProductIds.has(product.id)"
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <Plus
                            v-else
                            class="size-3.5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </button>
                </AccordionContent>
            </AccordionItem>
        </Accordion>
    </Card>
</template>
