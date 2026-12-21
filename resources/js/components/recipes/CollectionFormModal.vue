<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Camera, Image, X } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { COLLECTION_ICON_OPTIONS } from '@/components/recipes/collectionIcons';
import type { CollectionOption } from '@/components/recipes/collectionTypes';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store, update } from '@/routes/recipes/collections';

const ROOT_PARENT = '__root__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        collection?: CollectionOption | null;
        presetParentId?: string | null;
        collections?: CollectionOption[];
    }>(),
    {
        collection: null,
        presetParentId: null,
        collections: () => [],
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();

const fileInput = ref<HTMLInputElement | null>(null);
const coverPreview = ref<string | null>(null);

const form = useForm('post', store.url(), {
    name: '',
    parent_id: null as string | null,
    icon: 'folder',
    cover_image: null as File | null,
    remove_cover: false,
});

const isEditing = computed(() => props.collection !== null);

const title = computed(() => {
    if (isEditing.value) {
        return t('recipes.collections.editTitle');
    }

    if (props.presetParentId) {
        return t('recipes.collections.newSubcollection');
    }

    return t('recipes.collections.newCollection');
});

const parentValue = computed(() => form.parent_id ?? ROOT_PARENT);

function isEditedCollectionOrDescendant(
    option: CollectionOption,
    edited: CollectionOption,
): boolean {
    if (option.id === edited.id) {
        return true;
    }

    if (
        edited.path &&
        option.path &&
        option.path.startsWith(`${edited.path}/`)
    ) {
        return true;
    }

    const byId = new Map(
        props.collections.map((collection) => [collection.id, collection]),
    );
    const seen = new Set<string>();
    let parentId = option.parent_id;

    while (parentId && !seen.has(parentId)) {
        if (parentId === edited.id) {
            return true;
        }

        seen.add(parentId);
        parentId = byId.get(parentId)?.parent_id ?? null;
    }

    return false;
}

const parentOptions = computed(() => {
    const edited = props.collection;

    return props.collections.filter(
        (option) =>
            edited === null || !isEditedCollectionOrDescendant(option, edited),
    );
});

function setCoverPreview(url: string | null): void {
    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    coverPreview.value = url;
}

function initialize(): void {
    form.clearErrors();
    form.name = props.collection?.name ?? '';
    form.parent_id = props.collection
        ? (props.collection.parent_id ?? null)
        : (props.presetParentId ?? null);
    form.icon = props.collection?.icon ?? 'folder';
    form.cover_image = null;
    form.remove_cover = false;

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    setCoverPreview(props.collection?.cover_image_url ?? null);
}

watch(
    () => [props.open, props.collection, props.presetParentId],
    ([open]) => {
        if (open) {
            initialize();
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function onOpenChange(open: boolean): void {
    if (!open) {
        close();
    }
}

function onCoverChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        return;
    }

    form.cover_image = file;
    form.remove_cover = false;
    setCoverPreview(URL.createObjectURL(file));
}

function clearCover(): void {
    form.cover_image = null;
    form.remove_cover = Boolean(props.collection?.cover_image_url);

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    setCoverPreview(null);
}

function onParentChange(value: AcceptableValue): void {
    const selected = String(value);
    form.parent_id = selected === ROOT_PARENT ? null : selected;
}

function submit(): void {
    form.clearErrors();

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            close();
        },
    };

    if (props.collection) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            update.url(props.collection.id),
            options,
        );

        return;
    }

    form.transform((data) => data).post(store.url(), options);
}

onBeforeUnmount(() => setCoverPreview(null));
</script>

<template>
    <Dialog :open="open" @update:open="onOpenChange">
        <DialogContent
            class="gap-0 overflow-hidden p-0 sm:max-w-md"
            :show-close-button="false"
        >
            <div
                class="flex items-center justify-between gap-3 border-b border-border px-6 py-4"
            >
                <DialogTitle class="font-title text-title-md text-foreground">
                    {{ title }}
                </DialogTitle>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-background text-muted-foreground hover:text-foreground"
                    :aria-label="t('common.actions.close')"
                    @click="close"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <div
                class="relative h-32 w-full overflow-hidden border-b border-border bg-secondary"
            >
                <img
                    v-if="coverPreview"
                    :src="coverPreview"
                    :alt="t('recipes.collections.coverPhotoAlt')"
                    class="h-full w-full object-cover"
                />
                <div
                    v-else
                    class="flex h-full w-full flex-col items-center justify-center gap-1.5 pb-6 text-muted-foreground"
                >
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-border bg-card text-primary"
                    >
                        <Image class="h-4 w-4" aria-hidden="true" />
                    </div>
                    <span class="font-caption text-caption">{{
                        t('recipes.collections.photoOptional')
                    }}</span>
                </div>
                <div
                    class="absolute right-3 bottom-2.5 flex items-center gap-2"
                >
                    <label
                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border border-border bg-card px-3 font-caption text-caption text-foreground shadow-sm hover:bg-muted"
                    >
                        <Camera
                            class="h-3.5 w-3.5 text-primary"
                            aria-hidden="true"
                        />
                        <span>{{ t('recipes.collections.uploadPhoto') }}</span>
                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="onCoverChange"
                        />
                    </label>
                    <button
                        type="button"
                        class="inline-flex h-8 items-center rounded-md border border-border bg-card px-3 font-caption text-caption text-muted-foreground shadow-sm hover:bg-muted hover:text-foreground"
                        @click="clearCover"
                    >
                        {{ t('recipes.collections.removePhoto') }}
                    </button>
                </div>
            </div>

            <form class="flex flex-col gap-4 p-6" @submit.prevent="submit">
                <InputError :message="form.errors.cover_image" />
                <div class="flex flex-col gap-1.5">
                    <Label for="collection-name">{{
                        t('recipes.collections.name')
                    }}</Label>
                    <Input
                        id="collection-name"
                        v-model="form.name"
                        :placeholder="t('recipes.collections.namePlaceholder')"
                        @blur="form.validate('name')"
                        @input="form.validate('name')"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-foreground">{{
                        t('recipes.collections.iconLabel')
                    }}</span>
                    <div
                        class="grid grid-cols-6 gap-2 rounded-md border border-border bg-background p-2"
                    >
                        <button
                            v-for="icon in COLLECTION_ICON_OPTIONS"
                            :key="icon.key"
                            type="button"
                            class="flex h-10 items-center justify-center rounded-md border transition-colors"
                            :class="
                                form.icon === icon.key
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-secondary text-secondary-foreground'
                            "
                            :aria-label="t(icon.labelKey)"
                            :aria-pressed="form.icon === icon.key"
                            @click="form.icon = icon.key"
                        >
                            <component
                                :is="icon.component"
                                class="h-4 w-4"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                    <InputError :message="form.errors.icon" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="collection-parent">{{
                        t('recipes.collections.parentCollection')
                    }}</Label>
                    <Select
                        :model-value="parentValue"
                        @update:model-value="onParentChange"
                    >
                        <SelectTrigger id="collection-parent" class="w-full">
                            <SelectValue
                                :placeholder="
                                    t('recipes.collections.parentNone')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="ROOT_PARENT">{{
                                    t('recipes.collections.parentNone')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="option in parentOptions"
                                    :key="option.id"
                                    :value="option.id"
                                >
                                    {{ option.name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.parent_id" />
                </div>

                <div
                    class="flex items-center justify-end gap-2 border-t border-border pt-3"
                >
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="close"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('common.actions.save') }}
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
