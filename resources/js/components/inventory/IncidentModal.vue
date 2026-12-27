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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    INVENTORY_INCIDENT_IMPACTS,
    inventoryItemUrl,
    todayIso,
} from '@/lib/inventory';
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
        incident?: InventoryIncident | null;
        transactions?: InventoryEconomicTransaction[];
        currency?: string;
    }>(),
    {
        incident: null,
        transactions: () => [],
        currency: 'EUR',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const { t } = useI18n();

const link = ref<InventoryEconomicLinkDraft>({
    transaction_id: '',
    new_expense: null,
});

const storeUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'incidents'),
);
const updateUrl = computed(() =>
    props.incident ? `${storeUrl.value}/${props.incident.id}` : storeUrl.value,
);
const editing = computed(() => props.incident !== null);

const form = useForm({
    title: '',
    occurred_at: '',
    impact: 'limited',
    description: '',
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
        form.occurred_at = todayIso();
        form.impact = 'limited';
        form.currency = props.currency || 'EUR';
        link.value = { transaction_id: '', new_expense: null };

        if (props.incident) {
            form.title = props.incident.title;
            form.occurred_at = props.incident.occurred_at.slice(0, 10);
            form.impact = props.incident.impact;
            form.description = props.incident.description ?? '';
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
    form.clearErrors();
    const effectiveCurrency =
        linkedTransaction.value?.currency ?? (form.currency || 'EUR');

    form.transform(() => ({
        title: form.title.trim(),
        occurred_at: form.occurred_at || null,
        impact: form.impact,
        description: form.description.trim() || null,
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
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            close();
        },
    };

    if (editing.value) {
        form.put(updateUrl.value, options);

        return;
    }

    form.post(storeUrl.value, options);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editing
                            ? t('inventory.incidentModal.editTitle')
                            : t('inventory.incidentModal.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.incidentModal.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="incident-title">
                        {{ t('inventory.incidentModal.titleField') }} *
                    </Label>
                    <Input
                        id="incident-title"
                        v-model="form.title"
                        maxlength="255"
                        :placeholder="
                            t('inventory.incidentModal.titlePlaceholder')
                        "
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="incident-date">
                            {{ t('inventory.incidentModal.date') }}
                        </Label>
                        <DatePicker
                            id="incident-date"
                            v-model="form.occurred_at"
                            :aria-invalid="
                                Boolean(form.errors.occurred_at) || undefined
                            "
                        />
                        <InputError :message="errors.occurred_at" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="incident-impact">
                            {{ t('inventory.incidentModal.impact') }} *
                        </Label>
                        <Select
                            :model-value="form.impact"
                            @update:model-value="
                                (value) => (form.impact = String(value))
                            "
                        >
                            <SelectTrigger id="incident-impact">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="impact in INVENTORY_INCIDENT_IMPACTS"
                                    :key="impact"
                                    :value="impact"
                                >
                                    {{
                                        t(`inventory.incidentImpacts.${impact}`)
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.impact" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="incident-description">
                        {{ t('inventory.incidentModal.descriptionField') }}
                    </Label>
                    <Textarea
                        id="incident-description"
                        v-model="form.description"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('inventory.incidentModal.descriptionPlaceholder')
                        "
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="incident-cost">
                            {{ t('inventory.incidentModal.cost') }}
                        </Label>
                        <Input
                            id="incident-cost"
                            v-model="form.cost"
                            type="number"
                            min="0"
                            step="0.01"
                            :placeholder="
                                t('inventory.incidentModal.costPlaceholder')
                            "
                        />
                        <InputError :message="errors.cost_minor" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="incident-currency">
                            {{ t('inventory.incidentModal.currency') }}
                        </Label>
                        <Input
                            id="incident-currency"
                            v-model="form.currency"
                            maxlength="3"
                            class="uppercase"
                        />
                        <InputError :message="errors.currency" />
                    </div>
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
                            ? t('inventory.incidentModal.saving')
                            : t('inventory.incidentModal.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
