<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatDate, formatMoney } from '@/lib/inventory';
import type {
    InventoryEconomicLinkDraft,
    InventoryEconomicTransaction,
} from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        modelValue: InventoryEconomicLinkDraft;
        transactions: InventoryEconomicTransaction[];
        currency?: string;
        errors?: Record<string, string | undefined>;
        fieldName?: string;
        newExpensePrefix?: string;
        label?: string;
    }>(),
    {
        currency: 'EUR',
        errors: () => ({}),
        fieldName: 'economic_transaction_id',
        newExpensePrefix: 'new_expense',
        label: undefined,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: InventoryEconomicLinkDraft];
}>();

const { t, locale } = useI18n();

const selectedTransaction = computed(
    () =>
        props.transactions.find(
            (transaction) => transaction.id === props.modelValue.transaction_id,
        ) ?? null,
);

const usingNewExpense = computed(() => props.modelValue.new_expense !== null);

function selectTransaction(value: string): void {
    emit('update:modelValue', {
        transaction_id: value === NONE_VALUE ? '' : value,
        new_expense: null,
    });
}

function clearLink(): void {
    emit('update:modelValue', {
        transaction_id: '',
        new_expense: null,
    });
}

function startNewExpense(): void {
    emit('update:modelValue', {
        transaction_id: '',
        new_expense: {
            title: '',
            amount: '',
            currency: props.currency || 'EUR',
            occurred_at: '',
        },
    });
}

function cancelNewExpense(): void {
    emit('update:modelValue', {
        transaction_id: '',
        new_expense: null,
    });
}

function updateNewExpense(
    field: 'title' | 'amount' | 'occurred_at',
    value: string,
): void {
    if (!props.modelValue.new_expense) {
        return;
    }

    emit('update:modelValue', {
        transaction_id: '',
        new_expense: {
            ...props.modelValue.new_expense,
            [field]: value,
        },
    });
}

function transactionLabel(transaction: InventoryEconomicTransaction): string {
    const amount = formatMoney(
        transaction.amount_minor,
        transaction.currency,
        locale.value,
    );
    const date = formatDate(transaction.date, locale.value);

    return [transaction.title, amount, date].filter(Boolean).join(' · ');
}
</script>

<template>
    <div class="grid gap-2">
        <Label v-if="label">{{ label }}</Label>

        <div
            v-if="usingNewExpense && modelValue.new_expense"
            class="grid gap-3 rounded-md border border-border bg-secondary/30 p-3"
        >
            <div class="flex items-center justify-between gap-2">
                <p class="font-label text-label-md text-foreground">
                    {{ t('inventory.economyLink.newExpenseTitle') }}
                </p>
                <Button
                    type="button"
                    variant="ghost"
                    size="xs"
                    @click="cancelNewExpense"
                >
                    <X aria-hidden="true" />
                    {{ t('inventory.economyLink.cancelNew') }}
                </Button>
            </div>
            <div class="grid gap-1.5">
                <Label :for="`${newExpensePrefix}-title`">
                    {{ t('inventory.economyLink.expenseTitle') }}
                </Label>
                <Input
                    :id="`${newExpensePrefix}-title`"
                    :model-value="modelValue.new_expense.title"
                    maxlength="255"
                    :placeholder="
                        t('inventory.economyLink.expenseTitlePlaceholder')
                    "
                    @update:model-value="
                        (value) => updateNewExpense('title', String(value))
                    "
                />
                <InputError :message="errors[`${newExpensePrefix}.title`]" />
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label :for="`${newExpensePrefix}-amount`">
                        {{ t('inventory.economyLink.expenseAmount') }}
                    </Label>
                    <Input
                        :id="`${newExpensePrefix}-amount`"
                        :model-value="modelValue.new_expense.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        :placeholder="
                            t('inventory.economyLink.expenseAmountPlaceholder')
                        "
                        @update:model-value="
                            (value) => updateNewExpense('amount', String(value))
                        "
                    />
                    <InputError
                        :message="errors[`${newExpensePrefix}.amount`]"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label :for="`${newExpensePrefix}-date`">
                        {{ t('inventory.economyLink.expenseDate') }}
                    </Label>
                    <DatePicker
                        :id="`${newExpensePrefix}-date`"
                        :model-value="modelValue.new_expense.occurred_at"
                        :aria-invalid="
                            Boolean(
                                errors[`${newExpensePrefix}.occurred_at`],
                            ) || undefined
                        "
                        @update:model-value="
                            (value) => updateNewExpense('occurred_at', value)
                        "
                    />
                    <InputError
                        :message="errors[`${newExpensePrefix}.occurred_at`]"
                    />
                </div>
            </div>
        </div>

        <template v-else>
            <div
                v-if="selectedTransaction"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
            >
                <div class="min-w-0">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ selectedTransaction.title }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            formatMoney(
                                selectedTransaction.amount_minor,
                                selectedTransaction.currency,
                                locale,
                            )
                        }}
                        ·
                        {{ formatDate(selectedTransaction.date, locale) }}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="xs"
                    @click="clearLink"
                >
                    <X aria-hidden="true" />
                    {{ t('inventory.economyLink.clear') }}
                </Button>
            </div>

            <div v-else class="flex flex-col gap-2 sm:flex-row">
                <Select
                    :model-value="modelValue.transaction_id || NONE_VALUE"
                    @update:model-value="
                        (value) => selectTransaction(String(value))
                    "
                >
                    <SelectTrigger class="flex-1">
                        <SelectValue
                            :placeholder="
                                t('inventory.economyLink.selectPlaceholder')
                            "
                        />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem :value="NONE_VALUE">
                            {{ t('inventory.economyLink.none') }}
                        </SelectItem>
                        <SelectItem
                            v-for="transaction in transactions"
                            :key="transaction.id"
                            :value="transaction.id"
                        >
                            {{ transactionLabel(transaction) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Button
                    type="button"
                    variant="outline"
                    class="shrink-0"
                    @click="startNewExpense"
                >
                    <Plus aria-hidden="true" />
                    {{ t('inventory.economyLink.newExpense') }}
                </Button>
            </div>
        </template>

        <InputError :message="errors[fieldName]" />
        <InputError :message="errors[newExpensePrefix] ?? errors.currency" />
    </div>
</template>
