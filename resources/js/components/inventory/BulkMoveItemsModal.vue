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
import { inventoryUrl } from '@/lib/inventory';
import type { InventoryItem, InventoryLocation } from '@/types';

const props = defineProps<{
    open: boolean;
    householdId: string;
    items: InventoryItem[];
    locations: InventoryLocation[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    moved: [];
}>();

const { t } = useI18n();

const form = useForm({
    location_id: '',
    notes: '',
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const moveUrl = computed(() => inventoryUrl(props.householdId, 'move'));

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
            form.location_id = '';
            form.notes = '';
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    if (form.location_id === '' || props.items.length === 0) {
        form.setError(
            'location_id',
            t('inventory.bulkMove.destinationRequired'),
        );

        return;
    }

    form.clearErrors();
    form.transform(() => ({
        location_id: form.location_id,
        items: props.items.map((item) => ({ item_id: item.id })),
        notes: form.notes.trim() || null,
    })).post(moveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('moved');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.bulkMove.title') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('inventory.bulkMove.description', {
                            count: items.length,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div
                    class="max-h-32 overflow-y-auto rounded-md border border-border bg-secondary/30 px-3 py-2"
                >
                    <p
                        v-for="item in items"
                        :key="item.id"
                        class="truncate font-body text-body-sm text-foreground"
                    >
                        {{ item.name }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="bulk-move-location">
                        {{ t('inventory.bulkMove.destination') }}
                    </Label>
                    <Select
                        :model-value="form.location_id"
                        @update:model-value="
                            (value) => {
                                form.location_id = String(value);
                                form.clearErrors('location_id');
                            }
                        "
                    >
                        <SelectTrigger id="bulk-move-location">
                            <SelectValue
                                :placeholder="
                                    t(
                                        'inventory.bulkMove.destinationPlaceholder',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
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
                    <InputError :message="errors.items" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="bulk-move-notes">
                        {{ t('inventory.bulkMove.notes') }}
                    </Label>
                    <Textarea
                        id="bulk-move-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                        :placeholder="t('inventory.bulkMove.notesPlaceholder')"
                    />
                    <InputError :message="form.errors.notes" />
                    <InputError :message="errors.form" />
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('inventory.bulkMove.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.bulkMove.processing')
                            : t('inventory.bulkMove.confirm')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
