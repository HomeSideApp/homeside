<script setup lang="ts">
import { Check, MapPin, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { locationIcon } from '@/lib/inventory';
import type { InventoryLocation } from '@/types';

const props = defineProps<{
    open: boolean;
    locations: InventoryLocation[];
    modelValue: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    'update:modelValue': [value: string | null];
}>();

const { t } = useI18n();

const query = ref('');
const selectedId = ref<string | null>(props.modelValue);
const filter = ref('all');

const filteredLocations = computed(() => {
    const term = query.value.trim().toLowerCase();

    return props.locations
        .filter((location) => {
            if (filter.value !== 'all') {
                return location.type === filter.value;
            }

            return true;
        })
        .filter((location) => {
            if (term === '') {
                return true;
            }

            return (
                location.name.toLowerCase().includes(term) ||
                location.breadcrumb_names
                    .join(' > ')
                    .toLowerCase()
                    .includes(term)
            );
        });
});

const selectedLocation = computed(
    () =>
        props.locations.find((location) => location.id === selectedId.value) ??
        null,
);

const selectedPath = computed(() =>
    selectedLocation.value
        ? selectedLocation.value.breadcrumb_names.join(' > ')
        : t('inventory.locationPicker.noSelection'),
);

const filterOptions = computed(() => [
    { value: 'all', label: t('inventory.locationPicker.filters.all') },
    { value: 'home', label: t('inventory.locationTypes.home') },
    { value: 'room', label: t('inventory.locationTypes.room') },
    { value: 'box', label: t('inventory.locationTypes.box') },
]);

watch(
    () => props.open,
    (open) => {
        if (open) {
            selectedId.value = props.modelValue;
            query.value = '';
            filter.value = 'all';
        }
    },
);

function select(location: InventoryLocation): void {
    selectedId.value = location.id;
}

function confirm(): void {
    emit('update:modelValue', selectedId.value);
    emit('update:open', false);
}

function clearSelection(): void {
    selectedId.value = null;
    emit('update:modelValue', null);
    emit('update:open', false);
}

function close(): void {
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>
                    {{ t('inventory.locationPicker.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.locationPicker.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-3">
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="query"
                        class="pl-9"
                        :placeholder="
                            t('inventory.locationPicker.searchPlaceholder')
                        "
                    />
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="option in filterOptions"
                        :key="option.value"
                        type="button"
                        class="rounded-full border px-3 py-1 font-caption text-caption transition-colors"
                        :class="
                            filter === option.value
                                ? 'border-primary bg-primary/10 text-primary'
                                : 'border-border text-muted-foreground hover:bg-secondary'
                        "
                        @click="filter = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <div
                    class="max-h-64 overflow-y-auto rounded-md border border-border"
                >
                    <p
                        v-if="filteredLocations.length === 0"
                        class="px-3 py-6 text-center font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.locationPicker.empty') }}
                    </p>
                    <ul v-else class="divide-y divide-border">
                        <li
                            v-for="location in filteredLocations"
                            :key="location.id"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 px-3 py-2.5 text-left transition-colors hover:bg-secondary/50"
                                :class="
                                    selectedId === location.id
                                        ? 'bg-secondary/60'
                                        : undefined
                                "
                                @click="select(location)"
                            >
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                                >
                                    <component
                                        :is="locationIcon(location.type)"
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate font-label text-label-md text-foreground"
                                    >
                                        {{ location.name }}
                                    </span>
                                    <span
                                        class="block truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            location.breadcrumb_names.join(
                                                ' > ',
                                            )
                                        }}
                                        ·
                                        {{
                                            t(
                                                'inventory.locationPicker.objectsCount',
                                                {
                                                    count: location.items_count,
                                                },
                                            )
                                        }}
                                    </span>
                                </span>
                                <Check
                                    v-if="selectedId === location.id"
                                    class="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                            </button>
                        </li>
                    </ul>
                </div>

                <div
                    class="flex items-center gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
                >
                    <MapPin
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.locationPicker.selected') }}
                        </p>
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{ selectedPath }}
                        </p>
                    </div>
                </div>
            </div>

            <DialogFooter class="sm:justify-between">
                <Button
                    v-if="modelValue"
                    type="button"
                    variant="ghost"
                    @click="clearSelection"
                >
                    {{ t('inventory.locationPicker.clear') }}
                </Button>
                <div class="flex gap-2 sm:ml-auto">
                    <Button type="button" variant="outline" @click="close">
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="button" @click="confirm">
                        {{ t('inventory.locationPicker.confirm') }}
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
