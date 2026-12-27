<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import EconomicLinkPicker from '@/components/inventory/EconomicLinkPicker.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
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
import { inventoryItemUrl, todayIso } from '@/lib/inventory';
import type {
    InventoryEconomicLinkDraft,
    InventoryEconomicTransaction,
    InventoryMaintenanceTask,
} from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        task: InventoryMaintenanceTask | null;
        transactions?: InventoryEconomicTransaction[];
        currency?: string;
    }>(),
    {
        transactions: () => [],
        currency: 'EUR',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    completed: [];
}>();

const { t } = useI18n();

const link = ref<InventoryEconomicLinkDraft>({
    transaction_id: '',
    new_expense: null,
});

const completeUrl = computed(() =>
    props.task
        ? inventoryItemUrl(
              props.householdId,
              props.itemId,
              `maintenance-tasks/${props.task.id}/complete`,
          )
        : '',
);

const form = useForm({
    completed_at: '',
    cost: '',
    currency: props.currency || 'EUR',
    notes: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

watch(
    () => [props.open, props.task?.id] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        form.completed_at = todayIso();
        form.cost = '';
        form.currency = props.currency || 'EUR';
        form.notes = '';
        link.value = { transaction_id: '', new_expense: null };
    },
    { immediate: true },
);

const linkedTransaction = computed(() =>
    props.transactions.find(
        (transaction) => transaction.id === link.value.transaction_id,
    ),
);

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    if (!props.task) {
        return;
    }

    form.clearErrors();
    const effectiveCurrency =
        linkedTransaction.value?.currency ?? (form.currency || 'EUR');

    form.transform(() => ({
        completed_at: form.completed_at || null,
        cost_minor:
            form.cost === '' || form.cost === null
                ? null
                : Math.round(Number(form.cost) * 100),
        currency: effectiveCurrency,
        notes: form.notes.trim() || null,
        economic_transaction_id: link.value.transaction_id || null,
        new_expense: link.value.new_expense
            ? {
                  title: link.value.new_expense.title.trim(),
                  amount:
                      link.value.new_expense.amount === ''
                          ? null
                          : Number(link.value.new_expense.amount),
                  currency: effectiveCurrency,
                  occurred_at: link.value.new_expense.occurred_at || null,
              }
            : null,
    })).post(completeUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('completed');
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
                    {{ t('inventory.completeMaintenance.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.completeMaintenance.description', {
                            name: task?.name ?? '',
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="complete-maintenance-date">
                            {{ t('inventory.completeMaintenance.date') }}
                        </Label>
                        <DatePicker
                            id="complete-maintenance-date"
                            v-model="form.completed_at"
                            :aria-invalid="
                                Boolean(form.errors.completed_at) || undefined
                            "
                        />
                        <InputError :message="errors.completed_at" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="complete-maintenance-cost">
                            {{ t('inventory.completeMaintenance.cost') }}
                        </Label>
                        <Input
                            id="complete-maintenance-cost"
                            v-model="form.cost"
                            type="number"
                            min="0"
                            step="0.01"
                            :placeholder="
                                t(
                                    'inventory.completeMaintenance.costPlaceholder',
                                )
                            "
                        />
                        <InputError :message="errors.cost_minor" />
                    </div>
                </div>

                <EconomicLinkPicker
                    v-model="link"
                    :transactions="transactions"
                    :currency="form.currency"
                    :errors="errors"
                />
                <InputError :message="errors.economic_transaction_id" />

                <div class="grid gap-1.5">
                    <Label for="complete-maintenance-notes">
                        {{ t('inventory.completeMaintenance.notes') }}
                    </Label>
                    <Textarea
                        id="complete-maintenance-notes"
                        v-model="form.notes"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('inventory.completeMaintenance.notesPlaceholder')
                        "
                    />
                    <InputError :message="errors.notes" />
                </div>

                <InputError :message="errors.task ?? errors.item" />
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
                            ? t('inventory.completeMaintenance.saving')
                            : t('inventory.completeMaintenance.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
