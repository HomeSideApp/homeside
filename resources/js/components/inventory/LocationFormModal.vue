<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ImagePlus, Tag, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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

interface LocationFormData {
    parent_id: string;
    name: string;
    type: string;
    custom_type: string;
    description: string;
    capacity_slots: string;
    tags: string[];
    photo: File | null;
    remove_photo: boolean;
}

const form = useForm<LocationFormData>('post', storeUrl.value, {
    parent_id: '',
    name: '',
    type: 'box',
    custom_type: '',
    description: '',
    capacity_slots: '',
    tags: [],
    photo: null,
    remove_photo: false,
});

const photoInput = ref<HTMLInputElement | null>(null);
const photoPreview = ref<string | null>(null);
const tagInput = ref('');

const existingPhotoUrl = computed(() => props.location?.photo_url ?? null);
const shownPhotoUrl = computed(
    () =>
        photoPreview.value ??
        (form.remove_photo ? null : existingPhotoUrl.value),
);

function clearPhotoPreview(): void {
    if (photoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(photoPreview.value);
    }

    photoPreview.value = null;
}

function onPhotoChange(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (!file) {
        return;
    }

    clearPhotoPreview();
    form.photo = file;
    form.remove_photo = false;
    photoPreview.value = URL.createObjectURL(file);
    form.validateFiles().validate('photo');
}

function removePhoto(): void {
    clearPhotoPreview();
    form.photo = null;
    form.remove_photo = Boolean(
        props.location?.has_photo || props.location?.photo_url,
    );

    if (photoInput.value) {
        photoInput.value.value = '';
    }

    form.clearErrors('photo');
    form.validate('remove_photo');
}

function addTag(): void {
    const raw = tagInput.value.trim();

    if (raw === '') {
        return;
    }

    const parts = raw
        .split(',')
        .map((part) => part.trim())
        .filter((part) => part !== '');

    for (const tag of parts) {
        if (
            tag.length <= 40 &&
            !form.tags.includes(tag) &&
            form.tags.length < 30
        ) {
            form.tags = [...form.tags, tag];
        }
    }

    tagInput.value = '';
    form.clearErrors('tags');
}

function removeTag(tag: string): void {
    form.tags = form.tags.filter((existing) => existing !== tag);
    form.clearErrors('tags');
}

function syncValidationEndpoint(): void {
    if (editing.value && updateUrl.value) {
        form.withPrecognition('put', updateUrl.value);

        return;
    }

    form.withPrecognition('post', storeUrl.value);
}

function configureTransform(): void {
    form.transform((data) => {
        const common = {
            name: data.name.trim(),
            type: data.type,
            custom_type:
                data.type === 'custom' ? data.custom_type.trim() || null : null,
            description: data.description.trim() || null,
            capacity_slots:
                data.capacity_slots === '' ? null : Number(data.capacity_slots),
            tags: data.tags,
            photo: data.photo,
            remove_photo: data.remove_photo,
        };

        if (props.location) {
            return { ...common, _method: 'put' };
        }

        return { ...common, parent_id: data.parent_id };
    });
}

function resetForm(): void {
    clearPhotoPreview();
    form.clearErrors();
    syncValidationEndpoint();
    form.photo = null;
    form.remove_photo = false;

    if (photoInput.value) {
        photoInput.value.value = '';
    }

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
        form.tags = [...(props.location.tags ?? [])];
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
        form.tags = [];
    }

    tagInput.value = '';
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

onBeforeUnmount(clearPhotoPreview);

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

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            close();
        },
    };

    if (editing.value) {
        form.post(updateUrl.value, options);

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

                <div class="grid gap-1.5">
                    <Label for="location-tags">
                        {{ t('inventory.locationForm.tags') }}
                    </Label>
                    <div
                        class="flex min-h-10 flex-wrap items-center gap-1.5 rounded-md border border-border bg-background px-2 py-1.5"
                    >
                        <Badge
                            v-for="tag in form.tags"
                            :key="tag"
                            variant="secondary"
                            class="gap-1"
                        >
                            <Tag class="size-3" aria-hidden="true" />
                            {{ tag }}
                            <button
                                type="button"
                                class="rounded-full hover:text-destructive"
                                :aria-label="
                                    t('inventory.locationForm.removeTag', {
                                        tag,
                                    })
                                "
                                @click="removeTag(tag)"
                            >
                                <X class="size-3" aria-hidden="true" />
                            </button>
                        </Badge>
                        <input
                            id="location-tags"
                            v-model="tagInput"
                            class="min-w-24 flex-1 bg-transparent px-1 py-1 font-body text-body-sm text-foreground outline-none"
                            :placeholder="
                                t('inventory.locationForm.tagsPlaceholder')
                            "
                            @keydown.enter.prevent="addTag"
                            @blur="addTag"
                        />
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.locationForm.tagsHint') }}
                    </p>
                    <InputError :message="form.errors.tags" />
                </div>

                <div class="grid gap-1.5">
                    <Label>{{ t('inventory.locationForm.photo') }}</Label>
                    <input
                        ref="photoInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="onPhotoChange"
                    />
                    <div class="flex flex-wrap items-start gap-3">
                        <img
                            v-if="shownPhotoUrl"
                            :src="shownPhotoUrl"
                            :alt="t('inventory.locationForm.photoAlt')"
                            class="h-28 w-40 rounded-md border border-border object-cover"
                        />
                        <div
                            v-else
                            class="flex h-28 w-40 items-center justify-center rounded-md border border-dashed border-border bg-secondary/30 text-muted-foreground"
                        >
                            <ImagePlus class="size-6" aria-hidden="true" />
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="photoInput?.click()"
                            >
                                <ImagePlus aria-hidden="true" />
                                {{
                                    shownPhotoUrl
                                        ? t(
                                              'inventory.locationForm.changePhoto',
                                          )
                                        : t(
                                              'inventory.locationForm.choosePhoto',
                                          )
                                }}
                            </Button>
                            <Button
                                v-if="shownPhotoUrl"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removePhoto"
                            >
                                <X aria-hidden="true" />
                                {{ t('inventory.locationForm.removePhoto') }}
                            </Button>
                        </div>
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.locationForm.photoHint') }}
                    </p>
                    <InputError
                        :message="form.errors.photo ?? form.errors.remove_photo"
                    />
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
