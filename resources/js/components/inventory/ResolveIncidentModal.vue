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
    InventoryIncident,
} from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        incident: InventoryIncident | null;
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
    resolved: [];
}>();

const { t } = useI18n();

const link = ref<InventoryEconomicLinkDraft>({
    transaction_id: '',
    new_expense: null,
});

const resolveUrl = computed(() =>
    props.incident
        ? inventoryItemUrl(
              props.householdId,
              props.itemId,
              `incidents/${props.incident.id}/resolve`,
          )
        : '',
);

const form = useForm({
    resolved_at: '',
    resolution_notes: '',
    cost: '',
    currency: props.currency || 'EUR',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

watch(
    () => [props.open, props.incident?.id] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        form.resolved_at = todayIso();
        form.resolution_notes = '';
        form.cost = '';
        form.currency = props.currency || 'EUR';
        link.value = { transaction_id: '', new_expense: null };

        if (props.incident) {
            form.cost =
                props.incident.cost_minor !== null
                    ? (props.incident.cost_minor / 100).toFixed(2)
                    : '';
            form.currency = props.incident.currency ?? form.currency;
            link.value = {
                transaction_id: props.incident.economic_transaction_id ?? '',
                new_expense: null,
            };
        }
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
    if (!props.incident) {
        return;
    }

    form.clearErrors();
    const effectiveCurrency =
        linkedTransaction.value?.currency ?? (form.currency || 'EUR');

    form.transform(() => ({
        resolved_at: form.resolved_at || null,
        resolution_notes: form.resolution_notes.trim() || null,
        cost_minor:
            form.cost === '' || form.cost === null
                ? null
                : Math.round(Number(form.cost) * 100),
        currency: effectiveCurrency,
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
    })).post(resolveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('resolved');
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
                    {{ t('inventory.resolveIncident.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.resolveIncident.description', {
                            title: incident?.title ?? '',
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="resolve-incident-date">
                            {{ t('inventory.resolveIncident.date') }}
                        </Label>
                        <DatePicker
                            id="resolve-incident-date"
                            v-model="form.resolved_at"
                            :aria-invalid="
                                Boolean(form.errors.resolved_at) || undefined
                            "
                        />
                        <InputError :message="errors.resolved_at" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="resolve-incident-cost">
                            {{ t('inventory.resolveIncident.cost') }}
                        </Label>
                        <Input
                            id="resolve-incident-cost"
                            v-model="form.cost"
                            type="number"
                            min="0"
                            step="0.01"
                        />
                        <InputError :message="errors.cost_minor" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="resolve-incident-notes">
                        {{ t('inventory.resolveIncident.notes') }}
                    </Label>
                    <Textarea
                        id="resolve-incident-notes"
                        v-model="form.resolution_notes"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('inventory.resolveIncident.notesPlaceholder')
                        "
                    />
                    <InputError :message="errors.resolution_notes" />
                </div>

                <EconomicLinkPicker
                    v-model="link"
                    :transactions="transactions"
                    :currency="form.currency"
                    :errors="errors"
                />

                <InputError :message="errors.incident ?? errors.item" />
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
                            ? t('inventory.resolveIncident.saving')
                            : t('inventory.resolveIncident.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
