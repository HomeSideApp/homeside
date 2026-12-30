<script setup lang="ts">
import { FileText, Link2, Trash2, UploadCloud } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import LinkExistingDocumentModal from '@/components/inventory/LinkExistingDocumentModal.vue';
import { Button } from '@/components/ui/button';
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
    formatDocumentSize,
    taskDocumentKindLabel,
    taskDocumentKindOptions,
} from '@/lib/tasks';
import type { InventoryLinkableDocument } from '@/types/inventory';
import type {
    TaskDocumentRow,
    TaskLinkedDocumentDraft,
    TaskPendingDocument,
} from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        householdId: string;
        uploads: TaskPendingDocument[];
        linked: TaskLinkedDocumentDraft[];
        existing?: TaskDocumentRow[];
        candidates?: InventoryLinkableDocument[];
        errors?: Record<string, string | undefined>;
        max?: number;
        maxBytes?: number;
    }>(),
    {
        existing: () => [],
        candidates: () => [],
        errors: () => ({}),
        max: 20,
        maxBytes: 10 * 1024 * 1024,
    },
);

const emit = defineEmits<{
    'update:uploads': [value: TaskPendingDocument[]];
    'update:linked': [value: TaskLinkedDocumentDraft[]];
    'remove-existing': [id: string];
}>();

const { t } = useI18n();
const inputRef = ref<HTMLInputElement | null>(null);
const linkModalOpen = ref(false);
const localError = ref<string | null>(null);
const dragging = ref(false);

const kindOptions = computed(() => taskDocumentKindOptions(t));
const allowedTypes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp',
];

const totalCount = computed(
    () => props.existing.length + props.uploads.length + props.linked.length,
);

function normalizeLinkedType(value: string | null | undefined): string | null {
    if (!value) {
        return null;
    }

    if (value === 'economic_document' || value.endsWith('\\EconomicDocument')) {
        return 'economic_document';
    }

    if (
        value === 'economic_transaction_attachment' ||
        value.endsWith('\\EconomicTransactionAttachment')
    ) {
        return 'economic_transaction_attachment';
    }

    return value;
}

const existingKeys = computed(() => {
    const keys = new Set<string>();

    for (const document of props.existing) {
        if (!document.linked_document_id) {
            continue;
        }

        const type = normalizeLinkedType(document.linked_document_type);

        if (type) {
            keys.add(`${type}:${document.linked_document_id}`);
        }
    }

    for (const document of props.linked) {
        keys.add(
            `${document.linked_document_type}:${document.linked_document_id}`,
        );
    }

    return [...keys];
});

function addFiles(fileList: FileList | null): void {
    if (!fileList || fileList.length === 0) {
        return;
    }

    localError.value = null;
    const next = [...props.uploads];

    for (const file of Array.from(fileList)) {
        if (
            !allowedTypes.includes(file.type) &&
            !/\.(pdf|jpe?g|png|webp)$/i.test(file.name)
        ) {
            localError.value = t('tasks.form.documents.maxHint');

            continue;
        }

        if (file.size > props.maxBytes) {
            localError.value = t('tasks.form.documents.tooLarge', {
                name: file.name,
            });

            continue;
        }

        if (
            totalCount.value + (next.length - props.uploads.length) >=
            props.max
        ) {
            localError.value = t('tasks.form.documents.limit');

            break;
        }

        next.push({
            file,
            kind: file.type.startsWith('image/') ? 'photo' : 'other',
            title: '',
        });
    }

    emit('update:uploads', next);

    if (inputRef.value) {
        inputRef.value.value = '';
    }
}

function onInputChange(event: Event): void {
    addFiles((event.target as HTMLInputElement).files);
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    addFiles(event.dataTransfer?.files ?? null);
}

function updateUpload(
    index: number,
    field: 'kind' | 'title',
    value: string,
): void {
    emit(
        'update:uploads',
        props.uploads.map((upload, current) =>
            current === index ? { ...upload, [field]: value } : upload,
        ),
    );
}

function removeUpload(index: number): void {
    emit(
        'update:uploads',
        props.uploads.filter((_, current) => current !== index),
    );
}

function onDraftSelected(payload: TaskLinkedDocumentDraft): void {
    emit('update:linked', [...props.linked, payload]);
}

function removeLinked(index: number): void {
    emit(
        'update:linked',
        props.linked.filter((_, current) => current !== index),
    );
}

function existingTitle(document: TaskDocumentRow): string {
    if (document.title) {
        return document.title;
    }

    if (document.linked_document_id) {
        return t('tasks.form.documents.linkedBadge');
    }

    return t('tasks.form.documents.openFile');
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-if="existing.length > 0" class="flex flex-col gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('tasks.form.documents.existingTitle') }}
            </p>
            <div class="flex flex-col gap-2">
                <div
                    v-for="document in existing"
                    :key="document.id"
                    class="flex items-center gap-3 rounded-md border border-border bg-card px-3 py-2"
                >
                    <FileText
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{ existingTitle(document) }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ taskDocumentKindLabel(t, document.kind) }}
                            <template v-if="document.size">
                                · {{ formatDocumentSize(document.size) }}
                            </template>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            v-if="document.file_url"
                            as-child
                            variant="outline"
                            size="xs"
                        >
                            <a
                                :href="document.file_url"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {{ t('tasks.form.documents.openFile') }}
                            </a>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('tasks.form.documents.remove')"
                            @click="emit('remove-existing', document.id)"
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="flex flex-col gap-2"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <button
                type="button"
                class="flex w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border bg-background px-4 py-5 text-center transition-colors hover:bg-secondary/40"
                :class="dragging ? 'border-primary bg-secondary/40' : undefined"
                @click="inputRef?.click()"
            >
                <UploadCloud
                    class="size-5 text-muted-foreground"
                    aria-hidden="true"
                />
                <span class="font-label text-label-md text-foreground">
                    {{ t('tasks.form.documents.dropTitle') }}
                </span>
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.form.documents.dropHint') }}
                </span>
            </button>
            <input
                ref="inputRef"
                type="file"
                class="sr-only"
                accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                multiple
                @change="onInputChange"
            />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.form.documents.maxHint') }}
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="linkModalOpen = true"
                >
                    <Link2 aria-hidden="true" />
                    {{ t('tasks.form.documents.linkExisting') }}
                </Button>
            </div>
        </div>

        <p
            v-if="localError || errors.documents || errors.linked_documents"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ localError ?? errors.documents ?? errors.linked_documents }}
        </p>

        <div v-if="uploads.length > 0" class="flex flex-col gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('tasks.form.documents.pendingTitle') }}
            </p>
            <div
                v-for="(upload, index) in uploads"
                :key="`${upload.file.name}-${index}`"
                class="flex flex-col gap-3 rounded-md border border-border bg-card p-3"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{ upload.file.name }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ formatDocumentSize(upload.file.size) }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.documents.remove')"
                        @click="removeUpload(index)"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label :for="`task-doc-kind-${index}`">
                            {{ t('tasks.form.documents.kindLabel') }}
                        </Label>
                        <Select
                            :model-value="upload.kind"
                            @update:model-value="
                                (value) =>
                                    updateUpload(index, 'kind', String(value))
                            "
                        >
                            <SelectTrigger :id="`task-doc-kind-${index}`">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in kindOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label :for="`task-doc-title-${index}`">
                            {{ t('tasks.form.documents.titleLabel') }}
                        </Label>
                        <Input
                            :id="`task-doc-title-${index}`"
                            :model-value="upload.title"
                            maxlength="255"
                            :placeholder="
                                t('tasks.form.documents.titlePlaceholder')
                            "
                            @update:model-value="
                                (value) =>
                                    updateUpload(index, 'title', String(value))
                            "
                        />
                    </div>
                </div>
            </div>
        </div>

        <div v-if="linked.length > 0" class="flex flex-col gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('tasks.form.documents.linkedTitle') }}
            </p>
            <div
                v-for="(document, index) in linked"
                :key="`${document.linked_document_type}-${document.linked_document_id}`"
                class="flex items-center justify-between gap-2 rounded-md border border-border bg-card px-3 py-2"
            >
                <div class="min-w-0">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{
                            document.title ??
                            t('tasks.form.documents.linkedBadge')
                        }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ taskDocumentKindLabel(t, document.kind) }}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('tasks.form.documents.remove')"
                    @click="removeLinked(index)"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </div>
        </div>

        <InputError
            :message="errors['document_meta'] ?? errors['documents.0']"
        />

        <LinkExistingDocumentModal
            v-model:open="linkModalOpen"
            :household-id="householdId"
            :candidates="candidates"
            :existing-keys="existingKeys"
            draft
            @draft-selected="onDraftSelected"
        />
    </div>
</template>
