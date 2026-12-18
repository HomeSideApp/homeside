<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';

const props = defineProps<{
    list: {
        id: string;
        name: string;
    };
    householdId: string | null;
    householdName: string | null;
    pendingCount: number;
}>();

const { t } = useI18n();
const listRoutes = useShoppingListRoutes(computed(() => props.householdId));

const subtitle = computed(() => {
    const context = props.householdName ?? t('lists.private');

    return `${props.pendingCount} ${t('lists.pending').toLowerCase()} · ${context}`;
});
</script>

<template>
    <header
        class="flex flex-col gap-4 border-b border-border pb-5 sm:flex-row sm:items-center sm:justify-between"
    >
        <div
            class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-baseline sm:gap-3"
        >
            <h1
                class="min-w-0 truncate font-headline text-headline-lg text-foreground"
            >
                {{ list.name }}
            </h1>
            <span
                class="shrink-0 font-body text-body-sm text-muted-foreground tabular-nums"
            >
                {{ subtitle }}
            </span>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <Button variant="outline" size="sm" as-child>
                <Link :href="listRoutes.edit(list.id)">
                    <Pencil aria-hidden="true" />
                    {{ t('lists.show.edit') }}
                </Link>
            </Button>
            <Button variant="outline" size="sm" as-child>
                <Link :href="listRoutes.index()">
                    <ArrowLeft aria-hidden="true" />
                    {{ t('lists.show.back') }}
                </Link>
            </Button>
        </div>
    </header>
</template>
