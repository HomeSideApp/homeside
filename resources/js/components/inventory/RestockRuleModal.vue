<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { formatQuantity, inventoryItemUrl, numberOf } from '@/lib/inventory';
import type {
    InventoryRestockRule,
    InventoryRestockRuleDraft,
    InventoryShoppingList,
} from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId?: string | null;
        rule?: InventoryRestockRule | null;
        shoppingLists?: InventoryShoppingList[];
        currentStock?: number | string;
        unitLabel?: string;
        draft?: boolean;
        draftValue?: InventoryRestockRuleDraft | null;
    }>(),
    {
        itemId: null,
        rule: null,
        shoppingLists: () => [],
        currentStock: 0,
        unitLabel: '',
        draft: false,
        draftValue: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
    deleted: [];
    draftSaved: [payload: InventoryRestockRuleDraft];
    draftDeleted: [];
}>();

const { t } = useI18n();

const confirmingDelete = ref(false);

const ruleUrl = computed(() =>
    props.itemId
        ? inventoryItemUrl(props.householdId, props.itemId, 'restock-rule')
        : '',
);

const form = useForm({
    min_quantity: '1',
    target_quantity: '',
    warning_threshold: '',
    default_shopping_list_id: '',
    alerts_enabled: true,
    auto_add_to_shopping_list: true,
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const hasRule = computed(() =>
    props.draft ? props.draftValue !== null : props.rule !== null,
);

watch(
    () => [props.open, props.rule?.id, props.draftValue] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        confirmingDelete.value = false;
        form.reset();
        form.clearErrors();

        const source = props.draft ? props.draftValue : props.rule;

        if (source) {
            form.min_quantity = String(numberOf(source.min_quantity));
            form.target_quantity =
                source.target_quantity !== null
                    ? String(numberOf(source.target_quantity))
                    : '';
            form.warning_threshold =
                source.warning_threshold !== null
                    ? String(numberOf(source.warning_threshold))
                    : '';
            form.default_shopping_list_id =
                source.default_shopping_list_id ?? '';
            form.alerts_enabled = source.alerts_enabled;
            form.auto_add_to_shopping_list = source.auto_add_to_shopping_list;
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function buildPayload(): InventoryRestockRuleDraft {
    return {
        min_quantity: Number(form.min_quantity || 0),
        target_quantity:
            form.target_quantity === '' ? null : Number(form.target_quantity),
        warning_threshold:
            form.warning_threshold === ''
                ? null
                : Number(form.warning_threshold),
        default_shopping_list_id: form.default_shopping_list_id || null,
        alerts_enabled: form.alerts_enabled,
        auto_add_to_shopping_list: form.auto_add_to_shopping_list,
    };
}

function submit(): void {
    form.clearErrors();

    if (
        form.min_quantity === '' ||
        Number.isNaN(Number(form.min_quantity)) ||
        Number(form.min_quantity) < 0
    ) {
        form.setError(
            'min_quantity',
            t('inventory.restockModal.minQuantityRequired'),
        );

        return;
    }

    const payload = buildPayload();

    if (props.draft) {
        emit('draftSaved', payload);
        close();

        return;
    }

    form.transform(() => payload).put(ruleUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            close();
        },
    });
}

function deleteRule(): void {
    if (!confirmingDelete.value) {
        confirmingDelete.value = true;

        return;
    }

    if (props.draft) {
        emit('draftDeleted');
        close();

        return;
    }

    router.delete(ruleUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('deleted');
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
                    {{ t('inventory.restockModal.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.restockModal.description', {
                            stock: formatQuantity(currentStock),
                            unit: unitLabel,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="grid gap-1.5">
                        <Label for="restock-min">
                            {{ t('inventory.restockModal.minQuantity') }} *
                        </Label>
                        <Input
                            id="restock-min"
                            v-model="form.min_quantity"
                            type="number"
                            min="0"
                            step="0.01"
                        />
                        <InputError :message="errors.min_quantity" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="restock-target">
                            {{ t('inventory.restockModal.targetQuantity') }}
                        </Label>
                        <Input
                            id="restock-target"
                            v-model="form.target_quantity"
                            type="number"
                            min="0"
                            step="0.01"
                        />
                        <InputError :message="errors.target_quantity" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="restock-warning">
                            {{ t('inventory.restockModal.warningThreshold') }}
                        </Label>
                        <Input
                            id="restock-warning"
                            v-model="form.warning_threshold"
                            type="number"
                            min="0"
                            step="0.01"
                        />
                        <InputError :message="errors.warning_threshold" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="restock-list">
                        {{ t('inventory.restockModal.shoppingList') }}
                    </Label>
                    <Select
                        :model-value="
                            form.default_shopping_list_id || NONE_VALUE
                        "
                        @update:model-value="
                            (value) =>
                                (form.default_shopping_list_id =
                                    String(value) === NONE_VALUE
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="restock-list">
                            <SelectValue
                                :placeholder="
                                    t('inventory.restockModal.noList')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE_VALUE">
                                {{ t('inventory.restockModal.noList') }}
                            </SelectItem>
                            <SelectItem
                                v-for="list in shoppingLists"
                                :key="list.id"
                                :value="list.id"
                            >
                                {{ list.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.default_shopping_list_id" />
                </div>

                <label
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2.5"
                >
                    <span class="font-label text-label-md text-foreground">
                        {{ t('inventory.restockModal.alertsEnabled') }}
                    </span>
                    <Switch
                        :checked="form.alerts_enabled"
                        @update:checked="form.alerts_enabled = $event"
                    />
                </label>

                <label
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2.5"
                >
                    <span class="flex flex-col">
                        <span class="font-label text-label-md text-foreground">
                            {{
                                t(
                                    'inventory.restockModal.autoAddToShoppingList',
                                )
                            }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                t(
                                    'inventory.restockModal.autoAddToShoppingListHint',
                                )
                            }}
                        </span>
                    </span>
                    <Switch
                        :checked="form.auto_add_to_shopping_list"
                        @update:checked="
                            form.auto_add_to_shopping_list = $event
                        "
                    />
                </label>

                <InputError :message="errors.restock ?? errors.item" />
            </div>

            <DialogFooter class="sm:justify-between">
                <Button
                    v-if="hasRule"
                    type="button"
                    variant="ghost"
                    class="text-destructive"
                    :disabled="form.processing"
                    @click="deleteRule"
                >
                    {{
                        confirmingDelete
                            ? t('inventory.restockModal.confirmDelete')
                            : t('inventory.restockModal.deleteRule')
                    }}
                </Button>
                <div class="flex gap-2 sm:ml-auto">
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
                                ? t('inventory.restockModal.saving')
                                : t('inventory.restockModal.save')
                        }}
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
