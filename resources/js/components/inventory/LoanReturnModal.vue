<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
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
import { Textarea } from '@/components/ui/textarea';
import { formatQuantity, inventoryUrl, numberOf } from '@/lib/inventory';
import type { InventoryLoan } from '@/types';

const props = defineProps<{
    open: boolean;
    householdId: string;
    loan: InventoryLoan | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    returned: [];
}>();

const { t } = useI18n();

const localError = ref<string | null>(null);

const form = useForm({
    return_quantity: '',
    notes: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const remaining = computed(() =>
    props.loan ? numberOf(props.loan.remaining_quantity) : 0,
);

watch(
    () => [props.open, props.loan?.id] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        localError.value = null;
        form.return_quantity = formatQuantity(remaining.value);
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    if (!props.loan) {
        return;
    }

    const quantity = Number(form.return_quantity || 0);
    localError.value = null;

    if (quantity <= 0) {
        localError.value = t('inventory.loans.return.quantityRequired');

        return;
    }

    if (quantity > remaining.value + 0.0001) {
        localError.value = t('inventory.loans.return.quantityExceeds', {
            remaining: formatQuantity(remaining.value),
        });

        return;
    }

    form.clearErrors();
    form.transform(() => ({
        return_quantity: quantity,
        notes: form.notes.trim() || null,
    })).post(inventoryUrl(props.householdId, `loans/${props.loan.id}/return`), {
        preserveScroll: true,
        onSuccess: () => {
            emit('returned');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ t('inventory.loans.return.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.loans.return.description', {
                            item: loan?.item?.name ?? '',
                            borrower: loan?.borrower_name ?? '',
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="loan" class="grid gap-4">
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
                >
                    <p class="font-label text-label-md text-foreground">
                        {{ loan.item?.name }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.loans.return.pending', {
                                remaining: formatQuantity(remaining),
                                unit: loan.item?.unit_label ?? '',
                            })
                        }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="return-quantity">
                        {{ t('inventory.loans.return.quantity') }}
                    </Label>
                    <Input
                        id="return-quantity"
                        v-model="form.return_quantity"
                        type="number"
                        min="0.01"
                        step="0.01"
                        :max="remaining"
                    />
                    <InputError :message="errors.return_quantity" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="return-notes">
                        {{ t('inventory.loans.return.notes') }}
                    </Label>
                    <Textarea
                        id="return-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <InputError
                    :message="localError ?? errors.loan ?? errors.item ?? ''"
                />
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
                    data-test="loan-return-submit"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.loans.return.saving')
                            : t('inventory.loans.return.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
