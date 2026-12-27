<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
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
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { dateInputValue, inventoryItemUrl } from '@/lib/inventory';
import type {
    InventoryDocument,
    InventoryWarranty,
    InventoryWarrantyDraft,
} from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        warranty?: InventoryWarranty | null;
        documents?: InventoryDocument[];
        draft?: boolean;
        draftValue?: InventoryWarrantyDraft | null;
    }>(),
    {
        warranty: null,
        documents: () => [],
        draft: false,
        draftValue: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
    draftSaved: [payload: InventoryWarrantyDraft];
}>();

const { t } = useI18n();

const storeUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'warranties'),
);
const updateUrl = computed(() =>
    props.warranty ? `${storeUrl.value}/${props.warranty.id}` : storeUrl.value,
);

const form = useForm({
    name: '',
    provider: '',
    starts_at: '',
    expires_at: '',
    coverage_terms: '',
    reminder_days_before: '30',
    is_active: true,
    document_id: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const editing = computed(() =>
    props.draft ? props.draftValue !== null : props.warranty !== null,
);

watch(
    () => [props.open, props.warranty?.id, props.draftValue] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();

        const source = props.draft ? props.draftValue : props.warranty;

        if (source) {
            form.name = source.name;
            form.provider = source.provider ?? '';
            form.starts_at = dateInputValue(source.starts_at);
            form.expires_at = dateInputValue(source.expires_at);
            form.coverage_terms = source.coverage_terms ?? '';
            form.reminder_days_before = String(
                source.reminder_days_before ?? 30,
            );
            form.is_active = source.is_active;
            form.document_id = source.document_id ?? '';
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function buildPayload(): InventoryWarrantyDraft {
    return {
        name: form.name.trim(),
        provider: form.provider.trim() || null,
        starts_at: form.starts_at || null,
        expires_at: form.expires_at || null,
        coverage_terms: form.coverage_terms.trim() || null,
        reminder_days_before: Number(form.reminder_days_before || 30),
        is_active: form.is_active,
        document_id: form.document_id || null,
    };
}

function submit(): void {
    form.clearErrors();

    if (form.name.trim() === '') {
        form.setError('name', t('inventory.warrantyModal.nameRequired'));

        return;
    }

    if (
        form.starts_at !== '' &&
        form.expires_at !== '' &&
        form.expires_at < form.starts_at
    ) {
        form.setError(
            'expires_at',
            t('inventory.warrantyModal.expiresBeforeStart'),
        );

        return;
    }

    const payload = buildPayload();

    if (props.draft) {
        emit('draftSaved', payload);
        close();

        return;
    }

    form.transform(() => ({
        ...payload,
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
                            ? t('inventory.warrantyModal.editTitle')
                            : t('inventory.warrantyModal.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.warrantyModal.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="warranty-name">
                        {{ t('inventory.warrantyModal.name') }} *
                    </Label>
                    <Input
                        id="warranty-name"
                        v-model="form.name"
                        maxlength="255"
                        :placeholder="
                            t('inventory.warrantyModal.namePlaceholder')
                        "
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="warranty-provider">
                        {{ t('inventory.warrantyModal.provider') }}
                    </Label>
                    <Input
                        id="warranty-provider"
                        v-model="form.provider"
                        maxlength="255"
                        :placeholder="
                            t('inventory.warrantyModal.providerPlaceholder')
                        "
                    />
                    <InputError :message="errors.provider" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="warranty-starts-at">
                            {{ t('inventory.warrantyModal.startsAt') }}
                        </Label>
                        <DatePicker
                            id="warranty-starts-at"
                            v-model="form.starts_at"
                            :max="form.expires_at || undefined"
                            :aria-invalid="
                                Boolean(errors.starts_at) || undefined
                            "
                        />
                        <InputError :message="errors.starts_at" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="warranty-expires-at">
                            {{ t('inventory.warrantyModal.expiresAt') }}
                        </Label>
                        <DatePicker
                            id="warranty-expires-at"
                            v-model="form.expires_at"
                            :min="form.starts_at || undefined"
                            :aria-invalid="
                                Boolean(errors.expires_at) || undefined
                            "
                        />
                        <InputError :message="errors.expires_at" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="warranty-coverage">
                        {{ t('inventory.warrantyModal.coverageTerms') }}
                    </Label>
                    <Textarea
                        id="warranty-coverage"
                        v-model="form.coverage_terms"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t(
                                'inventory.warrantyModal.coverageTermsPlaceholder',
                            )
                        "
                    />
                    <InputError :message="errors.coverage_terms" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="warranty-reminder">
                        {{ t('inventory.warrantyModal.reminderDays') }}
                    </Label>
                    <Input
                        id="warranty-reminder"
                        v-model="form.reminder_days_before"
                        type="number"
                        min="0"
                        max="3650"
                        step="1"
                    />
                    <InputError :message="errors.reminder_days_before" />
                </div>

                <div v-if="documents.length > 0" class="grid gap-1.5">
                    <Label for="warranty-document">
                        {{ t('inventory.warrantyModal.document') }}
                    </Label>
                    <Select
                        :model-value="form.document_id || NONE_VALUE"
                        @update:model-value="
                            (value) =>
                                (form.document_id =
                                    String(value) === NONE_VALUE
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="warranty-document">
                            <SelectValue
                                :placeholder="
                                    t('inventory.warrantyModal.noDocument')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE_VALUE">
                                {{ t('inventory.warrantyModal.noDocument') }}
                            </SelectItem>
                            <SelectItem
                                v-for="document in documents"
                                :key="document.id"
                                :value="document.id"
                            >
                                {{ document.title ?? document.kind_label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.document_id" />
                </div>

                <label
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2.5"
                >
                    <span class="flex flex-col">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('inventory.warrantyModal.active') }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.warrantyModal.activeHint') }}
                        </span>
                    </span>
                    <Switch
                        :checked="form.is_active"
                        @update:checked="form.is_active = $event"
                    />
                </label>

                <InputError :message="errors.warranty ?? errors.item" />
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
                            ? t('inventory.warrantyModal.saving')
                            : t('inventory.warrantyModal.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
