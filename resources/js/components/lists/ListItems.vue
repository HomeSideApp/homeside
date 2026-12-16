<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MoreVertical, ShoppingBasket } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { productIconUrl } from '@/lib/product-icons';
import type { ListItem } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    items: ListItem[];
    listId: string;
    householdId: string | null;
    viewMode: 'grid' | 'list';
}>();

const listRoutes = useShoppingListRoutes(computed(() => props.householdId));

const emit = defineEmits<{
    openDetail: [item: ListItem];
}>();

function toggleItem(item: ListItem) {
    router.post(
        listRoutes.updateItem(props.listId, item.id),
        { is_checked: !item.is_checked },
        { preserveState: true, preserveScroll: true },
    );
}

function getItemName(item: ListItem): string {
    return item.product?.name || item.custom_name || t('lists.noName');
}

function getItemIcon(item: ListItem): string | null {
    return item.icon || item.product?.icon || null;
}

function getItemQuantity(item: ListItem): string {
    const quantity = item.quantity ?? 1;

    return item.unit ? `${quantity} ${item.unit}` : `${quantity}`;
}

function getTileStyle(item: ListItem): Record<string, string> {
    const color =
        item.category?.color || item.product?.category?.color || '#2FA090';

    if (!/^#[0-9a-f]{6}$/i.test(color)) {
        return {};
    }

    return {
        backgroundColor: `${color}1f`,
        borderColor: `${color}59`,
    };
}

const pendingItems = computed(() =>
    props.items.filter((item) => !item.is_checked),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div
            v-if="pendingItems.length > 0"
            :class="
                viewMode === 'grid'
                    ? 'grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4'
                    : 'grid grid-cols-1 gap-2.5 sm:grid-cols-2'
            "
        >
            <div
                v-for="item in pendingItems"
                :key="item.id"
                class="group relative rounded-lg border text-foreground transition-opacity duration-150 hover:opacity-90"
                :class="viewMode === 'grid' ? 'min-h-[112px]' : ''"
                :style="getTileStyle(item)"
            >
                <button
                    type="button"
                    class="w-full rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        viewMode === 'grid'
                            ? 'flex h-full min-h-[110px] flex-col items-center justify-center gap-1.5 p-4 text-center'
                            : 'flex items-center gap-3 px-4 py-3 pr-10 text-left'
                    "
                    @click="toggleItem(item)"
                >
                    <span
                        class="flex shrink-0 items-center justify-center"
                        :class="viewMode === 'grid' ? 'size-10' : 'size-8'"
                    >
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="getItemName(item)"
                            class="size-full rounded-md object-cover"
                        />
                        <img
                            v-else-if="
                                getItemIcon(item) &&
                                productIconUrl(getItemIcon(item))
                            "
                            :src="
                                productIconUrl(getItemIcon(item)) || undefined
                            "
                            :alt="getItemName(item)"
                            class="size-6 object-contain"
                            loading="lazy"
                        />
                        <span
                            v-else
                            class="font-headline text-title-md leading-none text-foreground"
                            aria-hidden="true"
                        >
                            {{ getItemName(item).charAt(0).toUpperCase() }}
                        </span>
                    </span>

                    <span
                        class="font-label text-label-md text-foreground"
                        :class="
                            viewMode === 'grid'
                                ? 'line-clamp-2'
                                : 'min-w-0 flex-1 truncate text-left'
                        "
                    >
                        {{ getItemName(item) }}
                    </span>

                    <span
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{ getItemQuantity(item) }}
                    </span>
                </button>

                <button
                    type="button"
                    :aria-label="`${t('lists.show.edit')} ${getItemName(item)}`"
                    class="absolute right-2 flex size-7 items-center justify-center rounded-md border border-border bg-card text-foreground opacity-0 transition-opacity group-hover:opacity-100 hover:bg-secondary focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none max-sm:opacity-100"
                    :class="
                        viewMode === 'grid'
                            ? 'top-2'
                            : 'top-1/2 -translate-y-1/2'
                    "
                    @click.stop="emit('openDetail', item)"
                >
                    <MoreVertical class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>

        <!-- Empty state -->
        <Empty v-if="items.length === 0" variant="dashed" class="py-10">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <ShoppingBasket aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle>{{ t('lists.emptyTitle') }}</EmptyTitle>
                <EmptyDescription>
                    {{ t('lists.emptyDescription') }}
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    </div>
</template>
