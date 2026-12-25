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
import { INVENTORY_LOCATION_TYPES, inventoryUrl } from '@/lib/inventory';
import type { InventoryLocation } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        locations: InventoryLocation[];
        location?: InventoryLocation | null;
        parentId?: string | null;
    }>(),
    {
        location: null,
        parentId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
}>();

const { t } = useI18n();

const editing = computed(() => props.location !== null);
const rootLocation = computed(
    () =>
        props.locations.find((location) => location.parent_id === null) ?? null,
);

const storeUrl = computed(() => inventoryUrl(props.householdId, 'locations'));
const updateUrl = computed(() =>
    props.location
        ? inventoryUrl(props.householdId, `locations/${props.location.id}`)
        : '',
);

const form = useForm('post', storeUrl.value, {
    parent_id: '',
    name: '',
    type: 'box',
    custom_type: '',
    description: '',
    capacity_slots: '',
});

function syncValidationEndpoint(): void {
    if (editing.value && updateUrl.value) {
        form.withPrecognition('put', updateUrl.value);

        return;
    }

    form.withPrecognition('post', storeUrl.value);
}

function configureTransform(): void {
    if (props.location) {
        form.transform(() => ({
            name: form.name.trim(),
            type: form.type,
            custom_type:
                form.type === 'custom' ? form.custom_type.trim() || null : null,
            description: form.description.trim() || null,
            capacity_slots:
                form.capacity_slots === '' ? null : Number(form.capacity_slots),
        }));

        return;
    }

    form.transform(() => ({
        parent_id: form.parent_id,
        name: form.name.trim(),
        type: form.type,
        custom_type:
            form.type === 'custom' ? form.custom_type.trim() || null : null,
        description: form.description.trim() || null,
        capacity_slots:
            form.capacity_slots === '' ? null : Number(form.capacity_slots),
    }));
}

function resetForm(): void {
    form.clearErrors();
    syncValidationEndpoint();

    if (props.location) {
        form.parent_id =
            props.location.parent_id ?? rootLocation.value?.id ?? '';
        form.name = props.location.name;
        form.type = props.location.type;
        form.custom_type = props.location.custom_type ?? '';
        form.description = props.location.description ?? '';
        form.capacity_slots =
            props.location.capacity_slots === null
                ? ''
                : String(props.location.capacity_slots);
    } else {
        form.parent_id =
            props.parentId ??
            rootLocation.value?.id ??
            props.locations[0]?.id ??
            '';
        form.name = '';
        form.type = 'box';
        form.custom_type = '';
        form.description = '';
        form.capacity_slots = '';
    }

    configureTransform();
}

watch(
    () => [props.open, props.location] as const,
    ([open]) => {
        if (open) {
            resetForm();
        }
    },
    { immediate: true },
);

const parentOptions = computed(() =>
    props.locations.filter((location) => location.id !== props.location?.id),
);

const selectedParent = computed(
    () =>
        props.locations.find((location) => location.id === form.parent_id) ??
        null,
);

const previewPath = computed(() => {
    const name =
        form.name.trim() || t('inventory.locationForm.previewEmptyName');

    if (editing.value && props.location) {
        const names = [...props.location.breadcrumb_names];
        names[names.length - 1] = name;

        return names.join(' > ');
    }

    const parentNames = selectedParent.value?.breadcrumb_names ?? [];
    const rootName = rootLocation.value?.name ?? '';

    if (form.parent_id === rootLocation.value?.id || parentNames.length === 0) {
        return [rootName, name].filter(Boolean).join(' > ');
    }

    return [...parentNames, name].join(' > ');
});

const isCustomType = computed(() => form.type === 'custom');

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    form.clearErrors();
    configureTransform();

    if (editing.value) {
        form.put(updateUrl.value, {
            preserveScroll: true,
            onSuccess: () => {
                emit('saved');
                close();
            },
        });

        return;
    }

    form.post(storeUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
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
                    {{
                        editing
                            ? t('inventory.locationForm.editTitle')
                            : t('inventory.locationForm.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        editing
                            ? t('inventory.locationForm.editDescription')
                            : t('inventory.locationForm.createDescription')
                    }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="rounded-md border border-border bg-secondary/40 px-3 py-2.5"
            >
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('inventory.locationForm.previewTitle') }}
                </p>
                <p class="font-label text-label-md text-foreground">
                    {{ previewPath }}
                </p>
            </div>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="location-name">
                        {{ t('inventory.locationForm.name') }} *
                    </Label>
                    <Input
                        id="location-name"
                        v-model="form.name"
                        maxlength="120"
                        :placeholder="
                            t('inventory.locationForm.namePlaceholder')
                        "
                        :aria-invalid="Boolean(form.errors.name) || undefined"
                        @blur="form.validate('name')"
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.locationForm.nameHint') }}
                    </p>
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="location-type">
                        {{ t('inventory.locationForm.type') }} *
                    </Label>
                    <Select
                        :model-value="form.type"
                        @update:model-value="
                            (value) => {
                                form.type = String(value);
                                form.validate('type');
                                form.validate('custom_type');
                            }
                        "
                    >
                        <SelectTrigger
                            id="location-type"
                            :aria-invalid="
                                Boolean(form.errors.type) || undefined
                            "
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-if="editing && location?.type === 'home'"
                                value="home"
                            >
                                {{ t('inventory.locationTypes.home') }}
                            </SelectItem>
                            <SelectItem
                                v-for="option in INVENTORY_LOCATION_TYPES"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{
                                    t(`inventory.locationTypes.${option.value}`)
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.type" />
                </div>

                <div v-if="isCustomType" class="grid gap-1.5">
                    <Label for="location-custom-type">
                        {{ t('inventory.locationForm.customType') }} *
                    </Label>
                    <Input
                        id="location-custom-type"
                        v-model="form.custom_type"
                        maxlength="80"
                        :placeholder="
                            t('inventory.locationForm.customTypePlaceholder')
                        "
                        :aria-invalid="
                            Boolean(form.errors.custom_type) || undefined
                        "
                        @blur="form.validate('custom_type')"
                    />
                    <InputError :message="form.errors.custom_type" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="location-parent">
                        {{ t('inventory.locationForm.parent') }}
                    </Label>
                    <Select
                        :model-value="form.parent_id"
                        :disabled="editing"
                        @update:model-value="
                            (value) => {
                                form.parent_id = String(value);
                            }
                        "
                    >
                        <SelectTrigger
                            id="location-parent"
                            :aria-invalid="
                                Boolean(form.errors.parent_id) || undefined
                            "
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in parentOptions"
                                :key="option.id"
                                :value="option.id"
                            >
                                {{
                                    option.parent_id === null
                                        ? `${option.name} (${t('inventory.locationForm.rootLevel')})`
                                        : option.breadcrumb_names.join(' > ')
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            editing
                                ? t('inventory.locationForm.parentEditHint')
                                : t('inventory.locationForm.parentHint')
                        }}
                    </p>
                    <InputError :message="form.errors.parent_id" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="location-description">
                        {{ t('inventory.locationForm.description') }}
                    </Label>
                    <Textarea
                        id="location-description"
                        v-model="form.description"
                        rows="3"
                        maxlength="2000"
                        :placeholder="
                            t('inventory.locationForm.descriptionPlaceholder')
                        "
                        :aria-invalid="
                            Boolean(form.errors.description) || undefined
                        "
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="location-capacity">
                        {{ t('inventory.locationForm.capacity') }}
                    </Label>
                    <Input
                        id="location-capacity"
                        v-model="form.capacity_slots"
                        type="number"
                        min="1"
                        max="100000"
                        :placeholder="
                            t('inventory.locationForm.capacityPlaceholder')
                        "
                        :aria-invalid="
                            Boolean(form.errors.capacity_slots) || undefined
                        "
                    />
                    <InputError :message="form.errors.capacity_slots" />
                </div>

                <div
                    class="flex gap-2.5 rounded-md border border-border bg-secondary/30 p-3"
                >
                    <span
                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                    >
                        <svg
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <rect x="3" y="3" width="7" height="7" />
                            <rect x="14" y="3" width="7" height="7" />
                            <rect x="3" y="14" width="7" height="7" />
                            <path d="M14 14h3v3h-3zM18 18h3v3h-3z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="font-label text-label-md text-foreground">
                            {{ t('inventory.locationForm.qrNoteTitle') }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.locationForm.qrNote') }}
                        </p>
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('inventory.locationForm.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.locationForm.saving')
                            : t('inventory.locationForm.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
