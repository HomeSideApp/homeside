<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { PackageSearch, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { formatQuantity, inventoryUrl, numberOf } from '@/lib/inventory';
import type { InventoryItem } from '@/types';

const props = defineProps<{
    open: boolean;
    householdId: string;
    locationId: string;
    locationName: string;
    items: InventoryItem[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    assigned: [];
}>();

const { t } = useI18n();

type Tab = 'all' | 'unassigned' | 'other';

const tab = ref<Tab>('all');
const search = ref('');
const selectedIds = ref<string[]>([]);

const form = useForm({
    notes: '',
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const moveUrl = computed(() => inventoryUrl(props.householdId, 'move'));

watch(
    () => props.open,
    (open) => {
        if (open) {
            tab.value = 'all';
            search.value = '';
            selectedIds.value = [];
            form.clearErrors();
            form.reset();
        }
    },
    { immediate: true },
);

function isUnassigned(item: InventoryItem): boolean {
    return item.primary_location === null;
}

function isOtherLocation(item: InventoryItem): boolean {
    return (
        item.primary_location !== null &&
        item.primary_location.id !== props.locationId
    );
}

const tabCounts = computed(() => ({
    all: props.items.length,
    unassigned: props.items.filter(isUnassigned).length,
    other: props.items.filter(isOtherLocation).length,
}));

const filteredItems = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.items.filter((item) => {
        if (tab.value === 'unassigned' && !isUnassigned(item)) {
            return false;
        }

        if (tab.value === 'other' && !isOtherLocation(item)) {
            return false;
        }

        if (term === '') {
            return true;
        }

        const haystack = [
            item.name,
            item.code,
            item.category?.name ?? '',
            item.location_breadcrumb.join(' '),
        ]
            .join(' ')
            .toLowerCase();

        return haystack.includes(term);
    });
});

const selectedCount = computed(() => selectedIds.value.length);

function toggleItem(itemId: string, checked: boolean): void {
    if (checked) {
        if (!selectedIds.value.includes(itemId)) {
            selectedIds.value = [...selectedIds.value, itemId];
        }

        return;
    }

    selectedIds.value = selectedIds.value.filter((id) => id !== itemId);
}

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    if (selectedIds.value.length === 0) {
        return;
    }

    form.clearErrors();
    form.transform(() => ({
        location_id: props.locationId,
        items: selectedIds.value.map((itemId) => ({ item_id: itemId })),
        notes: form.notes.trim() || null,
    })).post(moveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = [];
            emit('assigned');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.assign.title') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.assign.description', {
                            name: locationName,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    v-model="search"
                    type="search"
                    class="pl-10"
                    :placeholder="t('inventory.assign.searchPlaceholder')"
                />
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="option in ['all', 'unassigned', 'other'] as Tab[]"
                    :key="option"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-caption text-caption transition-colors"
                    :class="
                        tab === option
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-secondary text-secondary-foreground hover:bg-muted'
                    "
                    @click="tab = option"
                >
                    {{ t(`inventory.assign.tabs.${option}`) }}
                    <span class="tabular-nums opacity-80">
                        ({{ tabCounts[option] }})
                    </span>
                </button>
                <span
                    class="ml-auto font-caption text-caption text-muted-foreground"
                >
                    {{
                        t('inventory.assign.resultCount', {
                            count: filteredItems.length,
                        })
                    }}
                </span>
            </div>

            <div
                class="max-h-72 overflow-y-auto rounded-md border border-border"
            >
                <template v-if="filteredItems.length > 0">
                    <label
                        v-for="item in filteredItems"
                        :key="item.id"
                        class="flex cursor-pointer items-start gap-3 border-b border-border px-3 py-2.5 last:border-b-0 hover:bg-secondary/40"
                    >
                        <Checkbox
                            class="mt-0.5"
                            :model-value="selectedIds.includes(item.id)"
                            @update:model-value="
                                (value) => toggleItem(item.id, value === true)
                            "
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate font-label text-label-md text-foreground"
                            >
                                {{ item.name }}
                            </span>
                            <span
                                class="block truncate font-caption text-caption text-muted-foreground"
                            >
                                {{ item.category?.name ?? '—' }} ·
                                {{
                                    formatQuantity(
                                        item.total_stock ||
                                            numberOf(item.quantity),
                                    )
                                }}
                                {{ item.unit_label }} ·
                                <template v-if="item.primary_location">
                                    {{
                                        t('inventory.assign.inLocation', {
                                            path: item.location_breadcrumb.join(
                                                ' > ',
                                            ),
                                        })
                                    }}
                                </template>
                                <template v-else>
                                    {{ t('inventory.assign.noLocation') }}
                                </template>
                            </span>
                        </span>
                    </label>
                </template>
                <Empty v-else variant="dashed" class="border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <PackageSearch class="size-4" />
                        </EmptyMedia>
                        <EmptyTitle>
                            {{ t('inventory.assign.empty') }}
                        </EmptyTitle>
                    </EmptyHeader>
                    <EmptyDescription>
                        {{ t('inventory.assign.empty') }}
                    </EmptyDescription>
                </Empty>
            </div>

            <InputError :message="errors.items" />
            <InputError :message="errors.location_id" />
            <InputError :message="errors.form" />

            <DialogFooter class="items-center sm:justify-between">
                <span class="font-caption text-caption text-muted-foreground">
                    {{
                        t('inventory.assign.selectedCount', {
                            count: selectedCount,
                        })
                    }}
                </span>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="close"
                    >
                        {{ t('inventory.assign.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="selectedCount === 0 || form.processing"
                        @click="submit"
                    >
                        {{
                            t('inventory.assign.submit', {
                                count: selectedCount,
                            })
                        }}
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
