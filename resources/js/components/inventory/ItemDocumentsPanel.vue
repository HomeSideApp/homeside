<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { FileText, Link2, Trash2, Upload } from '@lucide/vue';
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
import {
    INVENTORY_DOCUMENT_KINDS,
    formatBytes,
    inventoryItemUrl,
    inventoryUrl,
} from '@/lib/inventory';
import type { InventoryDocument } from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        itemId: string;
        documents: InventoryDocument[];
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

const uploadUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'documents'),
);
const linkUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'documents/link'),
);

const fileInput = ref<HTMLInputElement | null>(null);
const selectedFile = ref<File | null>(null);
const uploading = ref(false);
const uploadError = ref<string | null>(null);
const linkOpen = ref(false);
const pendingDelete = ref<InventoryDocument | null>(null);
const deleting = ref(false);

const uploadForm = useForm({
    kind: 'invoice',
    title: '',
});

const uploadErrors = computed(
    () => uploadForm.errors as unknown as Record<string, string | undefined>,
);

const linkForm = useForm({
    linked_document_type: 'economic_document',
    linked_document_id: '',
    kind: 'other',
    title: '',
});

watch(
    () => linkOpen.value,
    (open) => {
        if (open) {
            linkForm.reset();
            linkForm.clearErrors();
        }
    },
);

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    selectedFile.value = target.files?.[0] ?? null;
    uploadError.value = null;
}

function submitUpload(): void {
    if (!selectedFile.value) {
        uploadError.value = t('inventory.documents.fileRequired');

        return;
    }

    uploading.value = true;
    uploadError.value = null;

    const data = new FormData();
    data.append('file', selectedFile.value);
    data.append('kind', uploadForm.kind);

    if (uploadForm.title.trim() !== '') {
        data.append('title', uploadForm.title.trim());
    }

    router.post(uploadUrl.value, data, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            selectedFile.value = null;
            uploadForm.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }

            emit('saved');
        },
        onError: (errors) => {
            uploadError.value =
                (errors.file as string | undefined) ??
                (errors.kind as string | undefined) ??
                t('inventory.documents.uploadError');
        },
        onFinish: () => {
            uploading.value = false;
        },
    });
}

function submitLink(): void {
    linkForm.clearErrors();
    linkForm
        .transform(() => ({
            linked_document_type: linkForm.linked_document_type,
            linked_document_id: linkForm.linked_document_id.trim(),
            kind: linkForm.kind,
            title: linkForm.title.trim() || null,
        }))
        .post(linkUrl.value, {
            preserveScroll: true,
            onSuccess: () => {
                linkOpen.value = false;
                emit('saved');
            },
        });
}

function confirmDelete(): void {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryUrl(props.householdId, `documents/${pendingDelete.value.id}`),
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
    <div class="flex flex-col gap-4">
        <div
            v-if="canManage"
            class="grid gap-3 rounded-md border border-dashed border-border p-3"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="document-file">
                        {{ t('inventory.documents.file') }}
                    </Label>
                    <input
                        id="document-file"
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        class="block w-full cursor-pointer rounded-md border border-border bg-background px-3 py-2 font-body text-body-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:font-label file:text-label-md file:text-secondary-foreground"
                        @change="onFileChange"
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.documents.uploadHint') }}
                    </p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="document-kind">
                            {{ t('inventory.documents.kind') }}
                        </Label>
                        <Select
                            :model-value="uploadForm.kind"
                            @update:model-value="
                                (value) => (uploadForm.kind = String(value))
                            "
                        >
                            <SelectTrigger id="document-kind">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="kind in INVENTORY_DOCUMENT_KINDS"
                                    :key="kind"
                                    :value="kind"
                                >
                                    {{ t(`inventory.documentKinds.${kind}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="document-title">
                            {{ t('inventory.documents.title') }}
                        </Label>
                        <Input
                            id="document-title"
                            v-model="uploadForm.title"
                            maxlength="255"
                            :placeholder="
                                t('inventory.documents.titlePlaceholder')
                            "
                        />
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    size="sm"
                    :disabled="uploading || !selectedFile"
                    @click="submitUpload"
                >
                    <Upload aria-hidden="true" />
                    {{
                        uploading
                            ? t('inventory.documents.uploading')
                            : t('inventory.documents.upload')
                    }}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="linkOpen = true"
                >
                    <Link2 aria-hidden="true" />
                    {{ t('inventory.documents.linkExisting') }}
                </Button>
                <InputError
                    :message="
                        uploadError ??
                        uploadErrors.file ??
                        uploadErrors.kind ??
                        uploadErrors.title
                    "
                />
            </div>
        </div>

        <p
            v-if="documents.length === 0"
            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('inventory.documents.empty') }}
        </p>

        <ul v-else class="grid gap-2">
            <li
                v-for="document in documents"
                :key="document.id"
                class="flex items-center gap-3 rounded-md border border-border px-3 py-2.5"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                >
                    <FileText class="size-4" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ document.title ?? document.kind_label }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ document.kind_label }} ·
                        {{ formatBytes(document.size) }}
                        <template v-if="document.is_linked">
                            · {{ t('inventory.documents.linkedBadge') }}
                        </template>
                    </p>
                </div>
                <a
                    v-if="document.file_url"
                    :href="document.file_url"
                    target="_blank"
                    rel="noopener"
                    class="shrink-0 font-caption text-caption text-primary hover:underline"
                >
                    {{ t('inventory.documents.open') }}
                </a>
                <Button
                    v-if="canManage"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('inventory.documents.delete')"
                    @click="pendingDelete = document"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </li>
        </ul>

        <Dialog v-model:open="linkOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.documents.linkTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('inventory.documents.linkDescription') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4">
                    <div class="grid gap-1.5">
                        <Label for="link-doc-type">
                            {{ t('inventory.documents.linkType') }}
                        </Label>
                        <Select
                            :model-value="linkForm.linked_document_type"
                            @update:model-value="
                                (value) =>
                                    (linkForm.linked_document_type =
                                        String(value))
                            "
                        >
                            <SelectTrigger id="link-doc-type">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="economic_document">
                                    {{
                                        t(
                                            'inventory.documents.linkTypeEconomicDocument',
                                        )
                                    }}
                                </SelectItem>
                                <SelectItem
                                    value="economic_transaction_attachment"
                                >
                                    {{
                                        t(
                                            'inventory.documents.linkTypeAttachment',
                                        )
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="linkForm.errors.linked_document_type"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="link-doc-id">
                            {{ t('inventory.documents.linkId') }}
                        </Label>
                        <Input
                            id="link-doc-id"
                            v-model="linkForm.linked_document_id"
                            :placeholder="
                                t('inventory.documents.linkIdPlaceholder')
                            "
                        />
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.documents.linkIdHint') }}
                        </p>
                        <InputError
                            :message="linkForm.errors.linked_document_id"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="link-doc-kind">
                                {{ t('inventory.documents.kind') }}
                            </Label>
                            <Select
                                :model-value="linkForm.kind"
                                @update:model-value="
                                    (value) => (linkForm.kind = String(value))
                                "
                            >
                                <SelectTrigger id="link-doc-kind">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="kind in INVENTORY_DOCUMENT_KINDS"
                                        :key="kind"
                                        :value="kind"
                                    >
                                        {{
                                            t(`inventory.documentKinds.${kind}`)
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="link-doc-title">
                                {{ t('inventory.documents.title') }}
                            </Label>
                            <Input
                                id="link-doc-title"
                                v-model="linkForm.title"
                                maxlength="255"
                            />
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="linkOpen = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="
                            linkForm.processing ||
                            linkForm.linked_document_id.trim() === ''
                        "
                        @click="submitLink"
                    >
                        {{ t('inventory.documents.linkSubmit') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="pendingDelete !== null"
            @update:open="(open) => !open && (pendingDelete = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.documents.deleteTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            t('inventory.documents.deleteDescription', {
                                title:
                                    pendingDelete?.title ??
                                    pendingDelete?.kind_label ??
                                    '',
                            })
                        }}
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
                        {{ t('inventory.documents.deleteConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
