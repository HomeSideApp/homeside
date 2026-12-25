<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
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
import { Switch } from '@/components/ui/switch';
import { formatQuantity, inventoryItemUrl, numberOf } from '@/lib/inventory';
import type { InventoryLocation } from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        locations: InventoryLocation[];
        availableBulk?: number | string;
        currentUnits?: number;
        defaultLocationId?: string | null;
    }>(),
    {
        availableBulk: 0,
        currentUnits: 0,
        defaultLocationId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    individualised: [];
}>();

const { t } = useI18n();

const url = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'individualize'),
);

const form = useForm({
    count: '1',
    serial_prefix: '',
    location_id: '',
    copy_documents: false,
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        form.count = '1';
        form.location_id = props.defaultLocationId ?? '';
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    form.clearErrors();
    form.transform(() => ({
        count: Number(form.count || 0),
        serial_prefix: form.serial_prefix.trim() || null,
        location_id: form.location_id || null,
        copy_documents: form.copy_documents,
    })).post(url.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('individualised');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ t('inventory.individualize.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.individualize.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div
                    class="grid grid-cols-2 gap-3 rounded-md border border-border bg-secondary/30 p-3"
                >
                    <div>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.individualize.currentUnits') }}
                        </p>
                        <p class="font-label text-label-md text-foreground">
                            {{ currentUnits }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.individualize.availableBulk') }}
                        </p>
                        <p class="font-label text-label-md text-foreground">
                            {{ formatQuantity(numberOf(availableBulk)) }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="individualize-count">
                            {{ t('inventory.individualize.count') }} *
                        </Label>
                        <Input
                            id="individualize-count"
                            v-model="form.count"
                            type="number"
                            min="1"
                            max="1000"
                        />
                        <InputError :message="errors.count" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="individualize-prefix">
                            {{ t('inventory.individualize.serialPrefix') }}
                        </Label>
                        <Input
                            id="individualize-prefix"
                            v-model="form.serial_prefix"
                            maxlength="60"
                            :placeholder="
                                t(
                                    'inventory.individualize.serialPrefixPlaceholder',
                                )
                            "
                        />
                        <InputError :message="errors.serial_prefix" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="individualize-location">
                        {{ t('inventory.individualize.location') }}
                    </Label>
                    <Select
                        :model-value="form.location_id || NONE_VALUE"
                        @update:model-value="
                            (value) =>
                                (form.location_id =
                                    String(value) === NONE_VALUE
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="individualize-location">
                            <SelectValue
                                :placeholder="
                                    t('inventory.individualize.keepLotLocation')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE_VALUE">
                                {{
                                    t('inventory.individualize.keepLotLocation')
                                }}
                            </SelectItem>
                            <SelectItem
                                v-for="location in locations"
                                :key="location.id"
                                :value="location.id"
                            >
                                {{ location.breadcrumb_names.join(' > ') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.location_id" />
                </div>

                <label
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2.5"
                >
                    <span class="font-label text-label-md text-foreground">
                        {{ t('inventory.individualize.copyDocuments') }}
                    </span>
                    <Switch
                        :checked="form.copy_documents"
                        @update:checked="form.copy_documents = $event"
                    />
                </label>

                <InputError :message="errors.item ?? ''" />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.individualize.processing')
                            : t('inventory.individualize.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
