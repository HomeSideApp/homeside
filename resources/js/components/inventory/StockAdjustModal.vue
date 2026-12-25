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
import { Textarea } from '@/components/ui/textarea';
import { formatQuantity, inventoryItemUrl, numberOf } from '@/lib/inventory';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        currentStock?: number | string;
        unitLabel?: string;
    }>(),
    {
        currentStock: 0,
        unitLabel: '',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    adjusted: [];
}>();

const { t } = useI18n();

const url = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'stock'),
);

const form = useForm({
    mode: 'delta',
    quantity: '',
    reason: '',
    notes: '',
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
        form.mode = 'delta';
        form.quantity = '';
    },
    { immediate: true },
);

const resultingStock = computed(() => {
    const current = numberOf(props.currentStock);
    const entered = numberOf(form.quantity);

    return form.mode === 'delta'
        ? Math.round((current + entered) * 100) / 100
        : entered;
});

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    form.clearErrors();
    form.transform(() => ({
        mode: form.mode,
        quantity: Number(form.quantity || 0),
        reason: form.reason.trim() || null,
        notes: form.notes.trim() || null,
    })).post(url.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('adjusted');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.stock.title') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.stock.description', {
                            stock: formatQuantity(numberOf(currentStock)),
                            unit: unitLabel,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="stock-mode">
                        {{ t('inventory.stock.mode') }}
                    </Label>
                    <Select
                        :model-value="form.mode"
                        @update:model-value="
                            (value) => (form.mode = String(value))
                        "
                    >
                        <SelectTrigger id="stock-mode">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="delta">
                                {{ t('inventory.stock.modeDelta') }}
                            </SelectItem>
                            <SelectItem value="set">
                                {{ t('inventory.stock.modeSet') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="stock-quantity">
                        {{
                            form.mode === 'delta'
                                ? t('inventory.stock.delta')
                                : t('inventory.stock.setQuantity')
                        }}
                    </Label>
                    <Input
                        id="stock-quantity"
                        v-model="form.quantity"
                        type="number"
                        step="0.01"
                        :min="form.mode === 'set' ? 0 : undefined"
                        :placeholder="
                            form.mode === 'delta'
                                ? t('inventory.stock.deltaPlaceholder')
                                : t('inventory.stock.setPlaceholder')
                        "
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.stock.resulting', {
                                quantity: formatQuantity(resultingStock),
                                unit: unitLabel,
                            })
                        }}
                    </p>
                    <InputError :message="errors.quantity" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="stock-reason">
                        {{ t('inventory.stock.reason') }}
                    </Label>
                    <Input
                        id="stock-reason"
                        v-model="form.reason"
                        maxlength="255"
                        :placeholder="t('inventory.stock.reasonPlaceholder')"
                    />
                    <InputError :message="errors.reason" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="stock-notes">
                        {{ t('inventory.stock.notes') }}
                    </Label>
                    <Textarea
                        id="stock-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                    />
                    <InputError :message="errors.notes" />
                </div>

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
                            ? t('inventory.stock.saving')
                            : t('inventory.stock.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
