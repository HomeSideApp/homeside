<script setup lang="ts">
import { Check, Package, Search, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { TaskFormOptions } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        items: TaskFormOptions['inventory_items'];
        placeholder?: string | null;
        emptyLabel?: string | null;
        showStock?: boolean;
    }>(),
    {
        placeholder: null,
        emptyLabel: null,
        showStock: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
}>();

const { t } = useI18n();
const query = ref('');

const filteredItems = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return props.items;
    }

    return props.items.filter((item) => {
        const path = item.location_names.join(' > ');

        return (
            item.name.toLowerCase().includes(term) ||
            path.toLowerCase().includes(term)
        );
    });
});

const selectedItem = computed(
    () => props.items.find((item) => item.id === props.modelValue) ?? null,
);

function select(itemId: string): void {
    emit('update:modelValue', itemId);
}

function clear(): void {
    emit('update:modelValue', null);
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <div
            v-if="selectedItem"
            class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
        >
            <div class="min-w-0">
                <p class="truncate font-label text-label-md text-foreground">
                    {{ selectedItem.name }}
                </p>
                <p
                    v-if="selectedItem.location_names.length > 0"
                    class="truncate font-caption text-caption text-muted-foreground"
                >
                    {{ selectedItem.location_names.join(' > ') }}
                </p>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                :aria-label="t('tasks.form.equipment.removeItem')"
                @click="clear"
            >
                <X aria-hidden="true" />
            </Button>
        </div>

        <div class="relative">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="query"
                type="search"
                class="pl-9"
                :placeholder="
                    placeholder ??
                    t('tasks.form.equipment.itemSearchPlaceholder')
                "
            />
        </div>

        <div class="max-h-48 overflow-y-auto rounded-md border border-border">
            <p
                v-if="filteredItems.length === 0"
                class="px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ emptyLabel ?? t('tasks.form.equipment.itemEmpty') }}
            </p>
            <div v-else class="divide-y divide-border">
                <button
                    v-for="item in filteredItems"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-secondary/50"
                    :class="
                        modelValue === item.id ? 'bg-secondary/60' : undefined
                    "
                    @click="select(item.id)"
                >
                    <Package
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-label text-label-md text-foreground"
                        >
                            {{ item.name }}
                        </span>
                        <span
                            v-if="item.location_names.length > 0"
                            class="block truncate font-caption text-caption text-muted-foreground"
                        >
                            {{ item.location_names.join(' > ') }}
                        </span>
                    </span>
                    <span
                        v-if="showStock"
                        class="shrink-0 font-caption text-caption"
                        :class="
                            item.available ? 'text-primary' : 'text-destructive'
                        "
                    >
                        {{
                            item.available
                                ? t('tasks.form.materials.available')
                                : t('tasks.form.materials.noStock')
                        }}
                    </span>
                    <Check
                        v-if="modelValue === item.id"
                        class="size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </div>
    </div>
</template>
