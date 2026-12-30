<script setup lang="ts">
import { Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { createInventoryItemFromWeb, inventoryUrl } from '@/lib/inventory';
import { numberInputValue, parseOptionalNumber } from '@/lib/tasks';
import type { TaskFormOptions, TaskMaterialDraft } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: TaskMaterialDraft[];
        items: TaskFormOptions['inventory_items'];
        locations: TaskFormOptions['locations'];
        householdId: string;
        errors?: Record<string, string | undefined>;
    }>(),
    {
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: TaskMaterialDraft[]];
}>();

const { t } = useI18n();
const query = ref('');
const createdItems = ref<TaskFormOptions['inventory_items']>([]);
const createOpen = ref(false);
const createProcessing = ref(false);
const createError = ref<string | null>(null);
const createName = ref('');
const createLocation = ref('__none__');
const createQuantity = ref('1');

const allItems = computed(() => [...props.items, ...createdItems.value]);

const filteredItems = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return allItems.value;
    }

    return allItems.value.filter((item) => {
        const path = item.location_names.join(' > ');

        return (
            item.name.toLowerCase().includes(term) ||
            path.toLowerCase().includes(term)
        );
    });
});

function addItem(item: TaskFormOptions['inventory_items'][number]): void {
    const existingIndex = props.modelValue.findIndex(
        (material) => material.inventory_item_id === item.id,
    );

    if (existingIndex >= 0) {
        emit(
            'update:modelValue',
            props.modelValue.map((material, index) =>
                index === existingIndex
                    ? {
                          ...material,
                          quantity: String(Number(material.quantity || 0) + 1),
                      }
                    : material,
            ),
        );

        return;
    }

    emit('update:modelValue', [
        ...props.modelValue,
        {
            inventory_item_id: item.id,
            name: item.name,
            quantity: '1',
            unit: item.unit,
            stock: item.stock,
            available: item.available,
            stock_status: item.stock_status,
        },
    ]);
}

function updateQuantity(index: number, value: string | number): void {
    const quantity = numberInputValue(value);

    emit(
        'update:modelValue',
        props.modelValue.map((material, current) =>
            current === index ? { ...material, quantity } : material,
        ),
    );
}

function removeMaterial(index: number): void {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, current) => current !== index),
    );
}

function stockLabel(material: TaskMaterialDraft): string {
    if (material.inventory_item_id === null) {
        return t('tasks.form.materials.custom');
    }

    const available = material.available !== false;
    const stock = Number(material.stock ?? 0);
    const unit = material.unit || 'ud.';

    return available
        ? `${t('tasks.form.materials.available')} (${stock} ${unit})`
        : `${t('tasks.form.materials.missing')} (${stock} ${unit})`;
}

function openCreate(): void {
    createName.value = '';
    createLocation.value = '__none__';
    createQuantity.value = '1';
    createError.value = null;
    createOpen.value = true;
}

async function submitCreate(): Promise<void> {
    const name = createName.value.trim();

    if (name === '') {
        createError.value = t('tasks.form.materials.nameRequired');

        return;
    }

    createProcessing.value = true;
    createError.value = null;

    try {
        const quantity = parseOptionalNumber(createQuantity.value);
        const created = await createInventoryItemFromWeb(
            inventoryUrl(props.householdId, 'items'),
            {
                name,
                location_id:
                    createLocation.value === '__none__'
                        ? null
                        : createLocation.value || null,
                quantity: quantity === null ? 1 : quantity,
                unit: 'unit',
            },
        );

        if (!created.ok || created.itemId === null) {
            createError.value = t('tasks.form.materials.createError');

            return;
        }

        const location =
            createLocation.value === '__none__'
                ? undefined
                : props.locations.find(
                      (entry) => entry.id === createLocation.value,
                  );
        const stock = quantity ?? 0;
        const newItem = {
            id: created.itemId,
            name,
            unit: 'unit',
            stock,
            available: stock > 0,
            stock_status: stock > 0 ? 'available' : 'missing',
            location_names: location
                ? [...(location.breadcrumb_names ?? [location.name])]
                : [],
        };

        createdItems.value = [...createdItems.value, newItem];
        emit('update:modelValue', [
            ...props.modelValue,
            {
                inventory_item_id: created.itemId,
                name,
                quantity: numberInputValue(createQuantity.value) || '1',
                unit: 'unit',
                stock: newItem.stock,
                available: newItem.available,
                stock_status: newItem.stock_status,
            },
        ]);
        createOpen.value = false;
    } catch {
        createError.value = t('tasks.form.materials.createError');
    } finally {
        createProcessing.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="relative">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="query"
                type="search"
                class="pl-9"
                :placeholder="t('tasks.form.materials.searchPlaceholder')"
            />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="font-caption text-caption text-muted-foreground">
                {{ t('tasks.form.blocks.mat.description') }}
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                {{ t('tasks.form.materials.createNew') }}
            </Button>
        </div>

        <div class="max-h-56 overflow-y-auto rounded-md border border-border">
            <p
                v-if="filteredItems.length === 0"
                class="px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.form.materials.empty') }}
            </p>
            <div v-else class="divide-y divide-border">
                <button
                    v-for="item in filteredItems"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-secondary/50"
                    @click="addItem(item)"
                >
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-label text-label-md text-foreground"
                        >
                            {{ item.name }}
                        </span>
                        <span
                            class="block truncate font-caption text-caption text-muted-foreground"
                        >
                            {{
                                item.location_names.length > 0
                                    ? item.location_names.join(' > ')
                                    : t('tasks.form.equipment.noLocation')
                            }}
                        </span>
                    </span>
                    <Badge
                        variant="secondary"
                        :class="
                            item.available
                                ? 'bg-accent text-accent-foreground'
                                : 'text-destructive'
                        "
                    >
                        {{
                            item.available
                                ? t('tasks.form.materials.available')
                                : t('tasks.form.materials.noStock')
                        }}
                    </Badge>
                    <span class="shrink-0">
                        <Plus
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </span>
                </button>
            </div>
        </div>

        <div v-if="modelValue.length > 0" class="flex flex-col gap-2">
            <div
                v-for="(material, index) in modelValue"
                :key="
                    material.id ??
                    material.inventory_item_id ??
                    `material-${index}`
                "
                class="flex flex-col gap-3 rounded-md border border-border bg-background p-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0 flex-1">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ material.name }}
                    </p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <Badge
                            variant="secondary"
                            :class="
                                material.inventory_item_id === null ||
                                material.available !== false
                                    ? 'bg-accent text-accent-foreground'
                                    : 'text-destructive'
                            "
                        >
                            {{ stockLabel(material) }}
                        </Badge>
                        <span
                            v-if="errors[`materials.${index}.quantity`]"
                            class="font-caption text-caption text-destructive"
                        >
                            {{ errors[`materials.${index}.quantity`] }}
                        </span>
                        <span
                            v-if="errors[`materials.${index}.name`]"
                            class="font-caption text-caption text-destructive"
                        >
                            {{ errors[`materials.${index}.name`] }}
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Input
                        :model-value="numberInputValue(material.quantity)"
                        type="number"
                        min="0.01"
                        step="0.01"
                        class="w-24"
                        :aria-label="t('tasks.form.materials.quantity')"
                        @update:model-value="
                            (value) => updateQuantity(index, value)
                        "
                    />
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ material.unit }}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.materials.remove')"
                        @click="removeMaterial(index)"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </div>

        <p
            v-if="errors.materials"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ errors.materials }}
        </p>

        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('tasks.form.materials.createTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('tasks.form.materials.createDescription') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-3">
                    <div class="grid gap-1.5">
                        <Label for="material-create-name">
                            {{ t('tasks.form.materials.createName') }} *
                        </Label>
                        <Input
                            id="material-create-name"
                            v-model="createName"
                            maxlength="255"
                            :placeholder="
                                t('tasks.form.materials.createNamePlaceholder')
                            "
                        />
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="material-create-location">
                                {{ t('tasks.form.materials.createLocation') }}
                            </Label>
                            <Select v-model="createLocation">
                                <SelectTrigger id="material-create-location">
                                    <SelectValue
                                        :placeholder="
                                            t('tasks.form.equipment.noLocation')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t('tasks.form.equipment.noLocation')
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="location in locations"
                                        :key="location.id"
                                        :value="location.id"
                                    >
                                        {{
                                            location.breadcrumb_names &&
                                            location.breadcrumb_names.length > 0
                                                ? location.breadcrumb_names.join(
                                                      ' > ',
                                                  )
                                                : location.name
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="material-create-quantity">
                                {{ t('tasks.form.materials.createQuantity') }}
                            </Label>
                            <Input
                                id="material-create-quantity"
                                :model-value="numberInputValue(createQuantity)"
                                type="number"
                                min="0"
                                step="1"
                                @update:model-value="
                                    (value) =>
                                        (createQuantity =
                                            numberInputValue(value))
                                "
                            />
                        </div>
                    </div>
                    <p
                        v-if="createError"
                        class="font-body text-body-sm text-destructive"
                        role="alert"
                    >
                        {{ createError }}
                    </p>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="createProcessing"
                        @click="createOpen = false"
                    >
                        {{ t('tasks.form.professional.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="createProcessing"
                        @click="submitCreate"
                    >
                        {{
                            createProcessing
                                ? t('tasks.form.materials.createSaving')
                                : t('tasks.form.materials.createSubmit')
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
