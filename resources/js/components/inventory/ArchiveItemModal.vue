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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { INVENTORY_ARCHIVE_REASONS, inventoryItemUrl } from '@/lib/inventory';
import type { InventoryItem } from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        item: InventoryItem | null;
        candidates?: InventoryItem[];
    }>(),
    {
        candidates: () => [],
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    archived: [];
}>();

const { t } = useI18n();

const form = useForm({
    reason: '',
    replaced_by_item_id: '',
    notes: '',
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const archiveUrl = computed(() =>
    props.item
        ? inventoryItemUrl(props.householdId, props.item.id, 'archive')
        : '',
);

const replacementOptions = computed(() =>
    props.candidates.filter(
        (candidate) =>
            candidate.id !== props.item?.id &&
            candidate.lifecycle_status === 'active',
    ),
);

watch(
    () => [props.open, props.item?.id] as const,
    ([open]) => {
        if (open) {
            form.reset();
            form.clearErrors();
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    if (!props.item) {
        return;
    }

    form.clearErrors();
    form.transform(() => ({
        reason: form.reason || null,
        replaced_by_item_id: form.replaced_by_item_id || null,
        notes: form.notes.trim() || null,
    })).post(archiveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('archived');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.archive.title') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.archive.description', {
                            name: item?.name ?? '',
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="archive-reason">
                        {{ t('inventory.archive.reason') }}
                    </Label>
                    <Select
                        :model-value="form.reason || NONE_VALUE"
                        @update:model-value="
                            (value) =>
                                (form.reason =
                                    String(value) === NONE_VALUE
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="archive-reason">
                            <SelectValue
                                :placeholder="
                                    t('inventory.archive.reasonPlaceholder')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE_VALUE">
                                {{ t('inventory.archive.reasonPlaceholder') }}
                            </SelectItem>
                            <SelectItem
                                v-for="reason in INVENTORY_ARCHIVE_REASONS"
                                :key="reason"
                                :value="reason"
                            >
                                {{ t(`inventory.archive.reasons.${reason}`) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.reason" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="archive-replacement">
                        {{ t('inventory.archive.replacement') }}
                    </Label>
                    <Select
                        :model-value="form.replaced_by_item_id || NONE_VALUE"
                        @update:model-value="
                            (value) =>
                                (form.replaced_by_item_id =
                                    String(value) === NONE_VALUE
                                        ? ''
                                        : String(value))
                        "
                    >
                        <SelectTrigger id="archive-replacement">
                            <SelectValue
                                :placeholder="
                                    t(
                                        'inventory.archive.replacementPlaceholder',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE_VALUE">
                                {{
                                    t(
                                        'inventory.archive.replacementPlaceholder',
                                    )
                                }}
                            </SelectItem>
                            <SelectItem
                                v-for="candidate in replacementOptions"
                                :key="candidate.id"
                                :value="candidate.id"
                            >
                                {{ candidate.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.replaced_by_item_id" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="archive-notes">
                        {{ t('inventory.archive.notes') }}
                    </Label>
                    <Textarea
                        id="archive-notes"
                        v-model="form.notes"
                        rows="3"
                        maxlength="1000"
                        :placeholder="t('inventory.archive.notesPlaceholder')"
                    />
                    <InputError :message="form.errors.notes" />
                </div>

                <InputError :message="errors.item" />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('inventory.archive.cancel') }}
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.archive.processing')
                            : t('inventory.archive.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
