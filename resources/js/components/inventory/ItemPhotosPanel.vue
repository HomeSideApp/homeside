<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ImagePlus, Star, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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
import { inventoryItemUrl } from '@/lib/inventory';
import type { InventoryItemPhoto } from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        itemId: string;
        photos: InventoryItemPhoto[];
        canManage?: boolean;
    }>(),
    {
        canManage: true,
    },
);

const emit = defineEmits<{
    saved: [];
}>();

const { t } = useI18n();

const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref(false);
const uploadError = ref<string | null>(null);
const pendingDelete = ref<InventoryItemPhoto | null>(null);
const deleting = ref(false);
const makePrimary = ref(false);

const photosUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'photos'),
);

function onSelected(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) {
        return;
    }

    uploading.value = true;
    uploadError.value = null;

    const data = new FormData();
    data.append('photo', file);
    data.append('is_primary', makePrimary.value ? '1' : '0');

    router.post(photosUrl.value, data, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            makePrimary.value = false;
            emit('saved');
        },
        onError: (errors) => {
            uploadError.value =
                (errors.photo as string | undefined) ??
                t('inventory.photos.uploadError');
        },
        onFinish: () => {
            uploading.value = false;

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

function setPrimary(photo: InventoryItemPhoto): void {
    router.post(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `photos/${photo.id}/primary`,
        ),
        {},
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
        },
    );
}

function confirmDelete(): void {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `photos/${pendingDelete.value.id}`,
        ),
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
            onFinish: () => {
                deleting.value = false;
                pendingDelete.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div
            v-if="canManage"
            class="flex flex-wrap items-center gap-3 rounded-md border border-dashed border-border p-3"
        >
            <input
                ref="fileInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                :disabled="uploading"
                @change="onSelected"
            />
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="uploading"
                @click="fileInput?.click()"
            >
                <ImagePlus aria-hidden="true" />
                {{
                    uploading
                        ? t('inventory.photos.uploading')
                        : t('inventory.photos.upload')
                }}
            </Button>
            <label
                class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
            >
                <input
                    v-model="makePrimary"
                    type="checkbox"
                    class="size-4 rounded border-border accent-primary"
                />
                {{ t('inventory.photos.makePrimary') }}
            </label>
            <InputError :message="uploadError ?? ''" class="w-full" />
        </div>

        <p
            v-if="photos.length === 0"
            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('inventory.photos.empty') }}
        </p>

        <div
            v-else
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
        >
            <div
                v-for="photo in photos"
                :key="photo.id"
                class="group relative overflow-hidden rounded-lg border border-border bg-secondary/30"
            >
                <img
                    v-if="photo.url"
                    :src="photo.url"
                    :alt="t('inventory.photos.photoAlt')"
                    class="aspect-square w-full object-cover"
                    loading="lazy"
                />
                <div
                    v-else
                    class="flex aspect-square items-center justify-center text-muted-foreground"
                >
                    <ImagePlus class="size-6" aria-hidden="true" />
                </div>
                <Badge
                    v-if="photo.is_primary"
                    class="absolute top-2 left-2"
                    variant="secondary"
                >
                    {{ t('inventory.photos.primary') }}
                </Badge>
                <div
                    v-if="canManage"
                    class="absolute right-2 bottom-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                >
                    <Button
                        v-if="!photo.is_primary"
                        type="button"
                        variant="secondary"
                        size="icon-sm"
                        :aria-label="t('inventory.photos.setPrimary')"
                        @click="setPrimary(photo)"
                    >
                        <Star aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        size="icon-sm"
                        :aria-label="t('inventory.photos.delete')"
                        @click="pendingDelete = photo"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </div>

        <Dialog
            :open="pendingDelete !== null"
            @update:open="(open) => !open && (pendingDelete = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.photos.deleteTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('inventory.photos.deleteDescription') }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="deleting"
                        @click="pendingDelete = null"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDelete"
                    >
                        {{ t('inventory.photos.deleteConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
