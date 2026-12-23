<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    Camera,
    Image as ImageIcon,
    Search,
    ShoppingBasket,
    SlidersHorizontal,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { QuantityStepper } from '@/components/ui/quantity-stepper';
import { ScrollArea } from '@/components/ui/scroll-area';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { productIconUrl } from '@/lib/product-icons';
import type {
    IconOption,
    ListCategorySummary,
    ListItem,
    StoreSummary,
} from '@/types';

const props = defineProps<{
    item: ListItem;
    listId: string;
    stores: StoreSummary[];
    categories: ListCategorySummary[];
    icons: IconOption[];
    loadingIcons: boolean;
    householdId: string | null;
}>();

const { t } = useI18n();
const listRoutes = useShoppingListRoutes(computed(() => props.householdId));

const emit = defineEmits<{
    close: [];
    saved: [];
}>();

const form = useForm(
    'post',
    listRoutes.updateItem(props.listId, props.item.id),
    {
        quantity: props.item.quantity || 1,
        unit: props.item.unit || '',
        notes: props.item.notes || '',
        icon: props.item.icon || props.item.product?.icon || '',
        category_id:
            props.item.category?.id ||
            props.item.product?.category?.id ||
            '__none__',
    },
);

// The image is uploaded on its own form so the field submission and the file
// submission keep their separate payloads, and so `validateFiles()` has a file
// field to send a precognitive request for.
const imageForm = useForm(
    'post',
    listRoutes.updateItem(props.listId, props.item.id),
    { image_url: null as File | null },
);

// `validate()` validates the transformed payload, so the transform is set once
// here instead of per submission: otherwise a pending transform from the other
// form would make every field validation look at the wrong data.
form.transform((data) => ({
    quantity: data.quantity,
    unit: data.unit.trim() || null,
    notes: data.notes,
    icon: data.icon || null,
    category_id: data.category_id === '__none__' ? null : data.category_id,
}));

const activeTab = ref('general');
const showDeleteDialog = ref(false);
const showLightbox = ref(false);
const isDeleting = ref(false);
const iconSearch = ref('');
const isUploading = ref(false);
const uploadProgress = ref(0);
const previewUrl = ref('');

const itemName = computed(
    () =>
        props.item.product?.name || props.item.custom_name || t('lists.noName'),
);

const imageUrl = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    if (props.item.image_url) {
        return listRoutes.itemImage(props.listId, props.item.id);
    }

    return '';
});

const selectedIconUrl = computed(() => productIconUrl(form.icon));

const selectedCategoryColor = computed(() => {
    if (form.category_id === '__none__') {
        return '#94A3B8';
    }

    return (
        props.categories.find((category) => category.id === form.category_id)
            ?.color ?? '#94A3B8'
    );
});

const filteredIcons = computed(() => {
    if (!iconSearch.value) {
        return props.icons;
    }

    const q = iconSearch.value.toLowerCase();

    return props.icons.filter((icon) => icon.name.toLowerCase().includes(q));
});

function save() {
    form.submit({
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            emit('close');
        },
    });
}

function confirmDelete() {
    if (isDeleting.value) {
        return;
    }

    isDeleting.value = true;

    router.delete(listRoutes.destroyItem(props.listId, props.item.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            emit('close');
        },
        onFinish: () => {
            isDeleting.value = false;
            showDeleteDialog.value = false;
        },
    });
}

function setQuantity(value: number): void {
    form.quantity = Math.round(value * 100) / 100;
    form.validate('quantity');
}

function setIcon(icon: string): void {
    form.icon = icon;
    form.validate('icon');
}

function handleImageDrop(e: DragEvent) {
    e.preventDefault();
    const file = e.dataTransfer?.files[0];

    if (file) {
        uploadImage(file);
    }
}

function handleImageSelect(e: Event) {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0];

    if (file) {
        uploadImage(file);
    }
}

function uploadImage(file: File) {
    isUploading.value = true;
    uploadProgress.value = 0;
    previewUrl.value = URL.createObjectURL(file);

    imageForm.image_url = file;
    // A plain `validate('image_url')` never sends the file, so the file has to
    // be opted into the precognitive request first.
    imageForm.validateFiles().validate('image_url');
    imageForm.submit({
        forceFormData: true,
        preserveState: true,
        preserveScroll: true,
        onProgress: (progress) => {
            uploadProgress.value = progress?.percentage ?? 0;
        },
        onSuccess: () => {
            emit('saved');
        },
        onFinish: () => {
            isUploading.value = false;
            uploadProgress.value = 0;
            imageForm.image_url = null;
        },
    });
}

function removeImage() {
    if (!imageUrl.value || isUploading.value) {
        return;
    }

    imageForm.image_url = null;
    imageForm.submit({
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = '';
            emit('saved');
        },
    });
}
</script>

<template>
    <Dialog
        :open="true"
        @update:open="
            (open) => {
                if (!open) emit('close');
            }
        "
    >
        <DialogContent
            class="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
            :show-close-button="false"
        >
            <div
                class="flex shrink-0 items-center justify-between gap-3 border-b border-border px-6 py-4"
            >
                <div class="min-w-0">
                    <DialogTitle
                        class="truncate font-title text-title-md text-foreground"
                    >
                        {{ t('lists.productDetail.title') }}
                    </DialogTitle>
                    <DialogDescription class="sr-only">
                        {{ itemName }}
                    </DialogDescription>
                </div>
                <DialogClose as-child>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        class="shrink-0"
                        :aria-label="t('common.actions.close')"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </Button>
                </DialogClose>
            </div>

            <!-- Prominent product image visible across all tabs -->
            <div
                class="relative flex h-40 w-full shrink-0 items-center justify-center gap-4 overflow-hidden border-b border-border bg-secondary"
                @dragover.prevent
                @drop="handleImageDrop"
            >
                <button
                    v-if="imageUrl"
                    type="button"
                    class="block size-full cursor-zoom-in"
                    :aria-label="t('lists.productDetail.photo')"
                    @click="showLightbox = true"
                >
                    <img
                        :src="imageUrl"
                        :alt="itemName"
                        class="size-full object-cover"
                    />
                </button>
                <div
                    v-else
                    class="flex flex-col items-center justify-center gap-2 text-muted-foreground"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-full border border-border bg-card text-primary"
                    >
                        <ImageIcon class="size-6" aria-hidden="true" />
                    </div>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('lists.productDetail.noPhoto') }}
                    </span>
                </div>

                <div
                    v-if="isUploading"
                    class="absolute right-0 bottom-0 left-0 h-1 bg-muted"
                >
                    <div
                        class="h-full bg-primary transition-all duration-300 ease-out"
                        :style="{ width: uploadProgress + '%' }"
                    />
                </div>

                <div class="absolute right-3 bottom-3 flex items-center gap-2">
                    <label
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-border bg-card px-3 font-caption text-caption text-foreground shadow-sm hover:bg-muted"
                    >
                        <Camera
                            class="size-3.5 text-primary"
                            aria-hidden="true"
                        />
                        <span>{{ t('lists.productDetail.uploadPhoto') }}</span>
                        <input
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="handleImageSelect"
                        />
                    </label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-9 px-3 font-caption text-caption text-muted-foreground shadow-sm hover:bg-muted hover:text-foreground"
                        :disabled="!imageUrl || isUploading"
                        @click="removeImage"
                    >
                        {{ t('lists.productDetail.removePhoto') }}
                    </Button>
                </div>
            </div>

            <ScrollArea class="min-h-0 flex-1 overflow-y-auto">
                <div class="flex flex-col gap-5 p-6">
                    <Tabs v-model="activeTab" default-value="general">
                        <TabsList class="w-full">
                            <TabsTrigger value="general" class="flex-1">
                                <ShoppingBasket aria-hidden="true" />
                                {{ t('lists.productDetail.general') }}
                            </TabsTrigger>
                            <TabsTrigger value="settings" class="flex-1">
                                <SlidersHorizontal aria-hidden="true" />
                                {{ t('lists.productDetail.settings') }}
                            </TabsTrigger>
                        </TabsList>

                        <!-- Purchase information tab -->
                        <TabsContent
                            value="general"
                            class="mt-4 flex flex-col gap-4"
                        >
                            <FieldGroup>
                                <div class="grid grid-cols-5 gap-3">
                                    <Field class="col-span-5">
                                        <FieldLabel>
                                            {{
                                                t('lists.productDetail.product')
                                            }}
                                        </FieldLabel>
                                        <Input
                                            :model-value="itemName"
                                            readonly
                                            class="bg-background"
                                        />
                                    </Field>
                                    <Field class="col-span-2">
                                        <FieldLabel>
                                            {{
                                                t(
                                                    'lists.productDetail.quantity',
                                                )
                                            }}
                                        </FieldLabel>
                                        <QuantityStepper
                                            :model-value="form.quantity"
                                            :min="0.01"
                                            :step="0.01"
                                            editable
                                            @update:model-value="setQuantity"
                                        />
                                    </Field>
                                    <Field class="col-span-3">
                                        <FieldLabel>
                                            {{ t('lists.productDetail.unit') }}
                                        </FieldLabel>
                                        <Input
                                            v-model="form.unit"
                                            maxlength="50"
                                            :placeholder="
                                                t(
                                                    'lists.productDetail.unitPlaceholder',
                                                )
                                            "
                                            @blur="form.validate('unit')"
                                        />
                                        <InputError
                                            v-if="form.errors.unit"
                                            :message="form.errors.unit"
                                        />
                                    </Field>
                                </div>

                                <Field>
                                    <FieldLabel>
                                        {{ t('lists.productDetail.notes') }}
                                    </FieldLabel>
                                    <Textarea
                                        v-model="form.notes"
                                        rows="3"
                                        :placeholder="
                                            t(
                                                'lists.productDetail.notesPlaceholder',
                                            )
                                        "
                                        @blur="form.validate('notes')"
                                    />
                                </Field>
                            </FieldGroup>
                        </TabsContent>

                        <!-- Configuration tab -->
                        <TabsContent
                            value="settings"
                            class="mt-4 flex flex-col gap-4"
                        >
                            <FieldGroup>
                                <Field>
                                    <FieldLabel>
                                        {{
                                            t(
                                                'lists.productDetail.changeCategory',
                                            )
                                        }}
                                    </FieldLabel>
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="size-4 shrink-0 rounded-full border border-border"
                                            :style="{
                                                backgroundColor:
                                                    selectedCategoryColor,
                                            }"
                                            aria-hidden="true"
                                        />
                                        <Select
                                            v-model="form.category_id"
                                            @update:model-value="
                                                form.validate('category_id')
                                            "
                                        >
                                            <SelectTrigger class="w-full">
                                                <SelectValue
                                                    :placeholder="
                                                        t(
                                                            'lists.productDetail.noCategory',
                                                        )
                                                    "
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="__none__">
                                                    {{
                                                        t(
                                                            'lists.productDetail.noCategory',
                                                        )
                                                    }}
                                                </SelectItem>
                                                <SelectItem
                                                    v-for="cat in categories"
                                                    :key="cat.id"
                                                    :value="cat.id"
                                                >
                                                    {{ cat.name }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </Field>

                                <Field>
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <FieldLabel>
                                            {{
                                                t(
                                                    'lists.productDetail.changeIcon',
                                                )
                                            }}
                                        </FieldLabel>
                                        <span
                                            class="font-caption text-caption text-muted-foreground tabular-nums"
                                        >
                                            {{
                                                t(
                                                    'lists.productDetail.iconCount',
                                                    {
                                                        count: filteredIcons.length,
                                                    },
                                                )
                                            }}
                                        </span>
                                    </div>

                                    <div
                                        v-if="form.icon"
                                        class="flex items-center gap-2 rounded-md border border-border bg-background p-2"
                                    >
                                        <img
                                            v-if="selectedIconUrl"
                                            :src="selectedIconUrl"
                                            :alt="form.icon"
                                            class="size-6 object-contain"
                                        />
                                        <span
                                            class="min-w-0 flex-1 truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ form.icon }}
                                        </span>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="xs"
                                            @click="setIcon('')"
                                        >
                                            {{
                                                t('lists.productDetail.remove')
                                            }}
                                        </Button>
                                    </div>

                                    <div class="relative flex items-center">
                                        <Search
                                            class="pointer-events-none absolute left-3 size-4 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            v-model="iconSearch"
                                            type="search"
                                            class="bg-background pl-10"
                                            :placeholder="
                                                t(
                                                    'lists.productDetail.searchIcon',
                                                )
                                            "
                                        />
                                    </div>

                                    <div
                                        v-if="loadingIcons"
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'lists.productDetail.loadingIcons',
                                            )
                                        }}
                                    </div>
                                    <div
                                        v-else-if="filteredIcons.length === 0"
                                        class="py-2 text-center font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('lists.productDetail.noIcons') }}
                                    </div>
                                    <div
                                        v-else
                                        class="grid max-h-48 grid-cols-6 gap-2 overflow-y-auto rounded-md border border-border bg-background p-2"
                                    >
                                        <button
                                            v-for="icon in filteredIcons"
                                            :key="icon.name"
                                            type="button"
                                            class="flex h-10 items-center justify-center rounded-md border transition-colors"
                                            :class="
                                                form.icon === icon.name
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'border-border bg-secondary text-secondary-foreground hover:bg-muted'
                                            "
                                            :aria-pressed="
                                                form.icon === icon.name
                                            "
                                            :aria-label="icon.name"
                                            @click="setIcon(icon.name)"
                                        >
                                            <img
                                                :src="icon.url"
                                                :alt="icon.name"
                                                class="size-5 object-contain"
                                                loading="lazy"
                                            />
                                        </button>
                                    </div>
                                </Field>
                            </FieldGroup>
                        </TabsContent>
                    </Tabs>
                </div>
            </ScrollArea>

            <div
                class="flex shrink-0 items-center justify-between gap-2 border-t border-border px-6 py-4"
            >
                <Button
                    type="button"
                    variant="ghost"
                    class="text-destructive hover:bg-secondary hover:text-destructive"
                    :disabled="isDeleting"
                    @click="showDeleteDialog = true"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    {{ t('common.actions.delete') }}
                </Button>

                <div class="flex items-center gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">
                            {{ t('common.actions.cancel') }}
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        :disabled="form.processing || isUploading"
                        @click="save"
                    >
                        {{ t('common.actions.save') }}
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <Dialog :open="showLightbox" @update:open="showLightbox = $event">
        <DialogContent
            class="w-auto max-w-[90vw] border-border bg-card p-3 shadow-xl sm:max-w-3xl"
            :show-close-button="false"
        >
            <DialogTitle class="sr-only">{{ itemName }}</DialogTitle>
            <DialogDescription class="sr-only">
                {{ t('lists.productDetail.photo') }}
            </DialogDescription>
            <img
                v-if="imageUrl"
                :src="imageUrl"
                :alt="itemName"
                class="mx-auto max-h-[75vh] w-auto max-w-full rounded-md object-contain"
            />
            <DialogClose as-child>
                <Button
                    type="button"
                    variant="secondary"
                    size="icon-sm"
                    class="absolute top-5 right-5 shadow-sm"
                    :aria-label="t('common.actions.close')"
                >
                    <X class="size-4" aria-hidden="true" />
                </Button>
            </DialogClose>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('lists.productDetail.deleteTitle')"
        :description="
            t('lists.productDetail.deleteDescription', { name: itemName })
        "
        :processing="isDeleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
