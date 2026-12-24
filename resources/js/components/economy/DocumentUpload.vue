<script setup lang="ts">
import {
    FileCheck2,
    FileText,
    SlidersHorizontal,
    UploadCloud,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Field, FieldDescription, FieldError } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const file = defineModel<File | null>({ required: true });
const props = defineProps<{
    error?: string;
    disabled?: boolean;
    validate?: () => void;
    previewUrl?: string | null;
    adjusted?: boolean;
}>();
const { locale, t } = useI18n();
const localError = ref<string | null>(null);
const input = ref<HTMLInputElement | null>(null);

const isPdf = computed(() => file.value?.type === 'application/pdf');
const isImage = computed(
    () => Boolean(file.value) && Boolean(props.previewUrl),
);

function formatFileSize(sizeInBytes: number): string {
    return new Intl.NumberFormat(String(locale.value), {
        maximumFractionDigits: 1,
        minimumFractionDigits: 1,
    }).format(sizeInBytes / 1024 / 1024);
}

const fileTypeLabel = computed(() => {
    if (!file.value) {
        return '';
    }

    if (file.value.type === 'application/pdf') {
        return 'PDF';
    }

    const subtype = file.value.type.split('/')[1]?.toUpperCase() ?? '';

    return t('economy.import.fileTypeImage', {
        format: subtype === 'JPEG' ? 'JPEG' : subtype || 'IMG',
    });
});

const fileMeta = computed(() => {
    if (!file.value) {
        return '';
    }

    return t('economy.import.fileMeta', {
        type: fileTypeLabel.value,
        size: formatFileSize(file.value.size),
    });
});

function applyFile(selected: File | null): void {
    localError.value = null;

    if (selected && selected.size > 10 * 1024 * 1024) {
        localError.value = t('economy.ui.documentTooLarge');
        file.value = null;

        if (input.value) {
            input.value.value = '';
        }

        props.validate?.();

        return;
    }

    file.value = selected;
    props.validate?.();
}

function selectFile(event: Event): void {
    const target = event.target as HTMLInputElement;
    applyFile(target.files?.[0] ?? null);
}

function openPicker(): void {
    if (props.disabled) {
        return;
    }

    input.value?.click();
}

function clearFile(): void {
    applyFile(null);
}

function onDrop(event: DragEvent): void {
    event.preventDefault();

    if (props.disabled) {
        return;
    }

    applyFile(event.dataTransfer?.files?.[0] ?? null);
}
</script>

<template>
    <Field :data-invalid="Boolean(props.error || localError)">
        <Input
            ref="input"
            id="economy-document"
            class="sr-only"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/heic,application/pdf,.pdf"
            :disabled="props.disabled"
            @change="selectFile"
        />

        <div
            v-if="!file"
            role="button"
            tabindex="0"
            class="flex cursor-pointer flex-col items-center justify-center gap-3 rounded-lg border-2 border-dashed border-border bg-background/60 px-6 py-10 text-center transition-colors hover:border-ring hover:bg-secondary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="props.disabled ? 'pointer-events-none opacity-60' : ''"
            @click="openPicker"
            @keydown.enter.prevent="openPicker"
            @keydown.space.prevent="openPicker"
            @dragover.prevent
            @drop="onDrop"
        >
            <div
                class="flex size-12 items-center justify-center rounded-full bg-secondary text-primary"
            >
                <UploadCloud class="size-6" aria-hidden="true" />
            </div>
            <div class="flex flex-col gap-1">
                <span class="font-label text-label-md text-foreground">
                    {{ t('economy.ui.chooseDocument') }}
                </span>
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('economy.ui.documentHint') }}
                </span>
            </div>
        </div>

        <div
            v-else
            class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-background p-4"
        >
            <div class="flex min-w-0 items-center gap-4">
                <div
                    v-if="isImage"
                    class="flex h-20 w-16 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-card"
                >
                    <img
                        :src="previewUrl ?? ''"
                        :alt="file.name"
                        class="h-full w-full object-cover"
                    />
                </div>
                <div
                    v-else
                    class="flex h-20 w-16 shrink-0 flex-col items-center justify-center gap-1 rounded-md border border-border bg-secondary/70 text-primary"
                >
                    <FileText v-if="isPdf" class="size-6" aria-hidden="true" />
                    <FileCheck2 v-else class="size-6" aria-hidden="true" />
                    <span class="font-code text-caption font-semibold">
                        {{ isPdf ? 'PDF' : 'IMG' }}
                    </span>
                </div>
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{ file.name }}
                        </span>
                        <span
                            v-if="props.adjusted"
                            class="inline-flex items-center gap-1 rounded-full bg-accent px-2 py-0.5 font-caption text-caption text-accent-foreground"
                        >
                            <SlidersHorizontal
                                class="size-3"
                                aria-hidden="true"
                            />
                            {{ t('economy.import.processing.adjusted') }}
                        </span>
                    </div>
                    <span
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{ fileMeta }}
                    </span>
                    <div class="flex items-center gap-3 pt-0.5">
                        <button
                            type="button"
                            class="rounded-xs font-label text-caption text-primary hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            @click="openPicker"
                        >
                            {{ t('economy.import.changeFile') }}
                        </button>
                        <span class="text-border" aria-hidden="true">·</span>
                        <button
                            type="button"
                            class="rounded-xs font-label text-caption text-destructive hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            @click="clearFile"
                        >
                            {{ t('economy.import.removeFile') }}
                        </button>
                    </div>
                </div>
            </div>
            <slot name="action" />
        </div>

        <FieldError v-if="props.error || localError">
            {{ props.error ?? localError }}
        </FieldError>
        <FieldDescription v-if="!file" class="sr-only">
            {{ t('economy.ui.documentHint') }}
        </FieldDescription>
    </Field>
</template>
