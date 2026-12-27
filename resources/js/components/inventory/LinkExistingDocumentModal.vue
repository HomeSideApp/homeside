<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, FileText, Search } from '@lucide/vue';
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
import { formatBytes, formatDate, inventoryItemUrl } from '@/lib/inventory';
import type {
    InventoryDocument,
    InventoryLinkableDocument,
    InventoryLinkableDocumentType,
    InventoryLinkedDocumentDraft,
} from '@/types';

const LINK_DOCUMENT_KINDS = [
    'invoice',
    'manual',
    'certificate',
    'warranty',
    'other',
] as const;

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId?: string | null;
        candidates: InventoryLinkableDocument[];
        existingDocuments?: InventoryDocument[];
        existingKeys?: string[];
        draft?: boolean;
    }>(),
    {
        itemId: null,
        existingDocuments: () => [],
        existingKeys: () => [],
        draft: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    linked: [];
    draftSelected: [payload: InventoryLinkedDocumentDraft];
}>();

const { t, locale } = useI18n();

const linkUrl = computed(() =>
    props.itemId
        ? inventoryItemUrl(props.householdId, props.itemId, 'documents/link')
        : '',
);

const search = ref('');
const selectedKey = ref('');

const linkForm = useForm('post', linkUrl.value, {
    linked_document_type: 'economic_document',
    linked_document_id: '',
    kind: 'other',
    title: '',
});

function candidateKey(candidate: InventoryLinkableDocument): string {
    return `${candidate.linked_document_type}:${candidate.linked_document_id}`;
}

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

const linkedKeys = computed(() => {
    const keys = new Set<string>(props.existingKeys);

    for (const document of props.existingDocuments) {
        if (!document.linked_document_id) {
            continue;
        }

        const type = normalizeLinkedType(document.linked_document_type);
        keys.add(`${type}:${document.linked_document_id}`);
    }

    return keys;
});

const availableCandidates = computed(() =>
    props.candidates.filter(
        (candidate) => !linkedKeys.value.has(candidateKey(candidate)),
    ),
);

const filteredCandidates = computed(() => {
    const needle = search.value.trim().toLowerCase();

    if (needle === '') {
        return availableCandidates.value;
    }

    return availableCandidates.value.filter((candidate) => {
        const haystack = `${candidate.title} ${candidate.subtitle ?? ''}`;

        return haystack.toLowerCase().includes(needle);
    });
});

const selectedCandidate = computed(
    () =>
        availableCandidates.value.find(
            (candidate) => candidateKey(candidate) === selectedKey.value,
        ) ?? null,
);

function typeLabel(type: InventoryLinkableDocumentType): string {
    return type === 'economic_document'
        ? t('inventory.documents.linkTypeEconomicDocument')
        : t('inventory.documents.linkTypeAttachment');
}

function defaultKindFor(
    candidate: InventoryLinkableDocument,
): (typeof LINK_DOCUMENT_KINDS)[number] {
    const mime = (candidate.mime ?? '').toLowerCase();
    const title = candidate.title.toLowerCase();

    if (
        mime.includes('pdf') ||
        title.includes('factura') ||
        title.includes('invoice')
    ) {
        return 'invoice';
    }

    if (title.includes('manual')) {
        return 'manual';
    }

    if (title.includes('garant') || title.includes('warrant')) {
        return 'warranty';
    }

    if (title.includes('certificat')) {
        return 'certificate';
    }

    return 'other';
}

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        search.value = '';
        selectedKey.value = '';
        linkForm.reset();
        linkForm.clearErrors();
        linkForm.linked_document_type = 'economic_document';
        linkForm.linked_document_id = '';
        linkForm.kind = 'other';
        linkForm.title = '';
    },
);

function close(): void {
    emit('update:open', false);
}

function selectCandidate(candidate: InventoryLinkableDocument): void {
    selectedKey.value = candidateKey(candidate);
    linkForm.kind = defaultKindFor(candidate);
    linkForm.title = '';
    linkForm.clearErrors('linked_document_id');
    linkForm.clearErrors('kind');
    linkForm.clearErrors('title');
}

function submit(): void {
    if (!selectedCandidate.value) {
        linkForm.setError(
            'linked_document_id',
            t('inventory.documents.pickerSelect'),
        );

        return;
    }

    linkForm.clearErrors();
    const candidate = selectedCandidate.value;
    const payload: InventoryLinkedDocumentDraft = {
        linked_document_type: candidate.linked_document_type,
        linked_document_id: candidate.linked_document_id,
        kind: linkForm.kind,
        title: linkForm.title.trim() || null,
    };

    if (props.draft) {
        emit('draftSelected', payload);
        close();

        return;
    }

    linkForm
        .transform(() => payload)
        .post(linkUrl.value, {
            preserveScroll: true,
            onSuccess: () => {
                emit('linked');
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
                    {{ t('inventory.documents.linkTitle') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.documents.linkDescription') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-10"
                        :placeholder="
                            t('inventory.documents.pickerSearchPlaceholder')
                        "
                    />
                </div>

                <p
                    v-if="availableCandidates.length === 0"
                    class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('inventory.documents.pickerEmpty') }}
                    <span class="mt-1 block font-caption text-caption">
                        {{ t('inventory.documents.pickerEmptyHint') }}
                    </span>
                </p>

                <p
                    v-else-if="filteredCandidates.length === 0"
                    class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('inventory.documents.pickerNoResults') }}
                </p>

                <div
                    v-else
                    class="flex max-h-64 flex-col gap-2 overflow-y-auto pr-1"
                    role="listbox"
                    :aria-label="t('inventory.documents.pickerSelect')"
                >
                    <button
                        v-for="candidate in filteredCandidates"
                        :key="candidateKey(candidate)"
                        type="button"
                        role="option"
                        :aria-selected="selectedKey === candidateKey(candidate)"
                        class="flex w-full items-start gap-3 rounded-md border p-3 text-left transition-colors"
                        :class="
                            selectedKey === candidateKey(candidate)
                                ? 'border-primary bg-primary/5'
                                : 'border-border hover:bg-secondary/40'
                        "
                        @click="selectCandidate(candidate)"
                    >
                        <span
                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                        >
                            <FileText class="size-4" aria-hidden="true" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate font-label text-label-md text-foreground"
                            >
                                {{ candidate.title }}
                            </span>
                            <span
                                v-if="candidate.subtitle"
                                class="block truncate font-caption text-caption text-muted-foreground"
                            >
                                {{ candidate.subtitle }}
                            </span>
                            <span
                                class="mt-1 flex flex-wrap items-center gap-1.5 font-caption text-caption text-muted-foreground"
                            >
                                <span>{{
                                    typeLabel(candidate.linked_document_type)
                                }}</span>
                                <template v-if="candidate.date">
                                    <span aria-hidden="true">·</span>
                                    <span>{{
                                        formatDate(candidate.date, locale)
                                    }}</span>
                                </template>
                                <template v-if="candidate.size">
                                    <span aria-hidden="true">·</span>
                                    <span>{{
                                        formatBytes(candidate.size)
                                    }}</span>
                                </template>
                            </span>
                        </span>
                        <Check
                            v-if="selectedKey === candidateKey(candidate)"
                            class="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                    </button>
                </div>

                <InputError :message="linkForm.errors.linked_document_id" />

                <div
                    v-if="selectedCandidate"
                    class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.documents.pickerSelected') }}
                    </span>
                    <span
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ selectedCandidate.title }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="link-doc-kind">
                            {{ t('inventory.documents.pickerKind') }}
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
                                    v-for="kind in LINK_DOCUMENT_KINDS"
                                    :key="kind"
                                    :value="kind"
                                >
                                    {{ t(`inventory.documentKinds.${kind}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="linkForm.errors.kind" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="link-doc-title">
                            {{ t('inventory.documents.pickerTitle') }}
                        </Label>
                        <Input
                            id="link-doc-title"
                            v-model="linkForm.title"
                            maxlength="255"
                            :placeholder="
                                t('inventory.documents.pickerTitlePlaceholder')
                            "
                        />
                        <InputError :message="linkForm.errors.title" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="linkForm.processing"
                    @click="close"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="linkForm.processing || !selectedCandidate"
                    @click="submit"
                >
                    {{ t('inventory.documents.linkSubmit') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
