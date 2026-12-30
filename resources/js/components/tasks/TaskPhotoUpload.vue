<script setup lang="ts">
import { ImagePlus, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { formatDocumentSize } from '@/lib/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: File[];
        max?: number;
        maxBytes?: number;
        accept?: string;
        dropLabel?: string | null;
        hintLabel?: string | null;
        error?: string | null;
    }>(),
    {
        max: 10,
        maxBytes: 10 * 1024 * 1024,
        accept: 'image/jpeg,image/png,image/webp',
        dropLabel: null,
        hintLabel: null,
        error: null,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: File[]];
}>();

const { t } = useI18n();
const inputRef = ref<HTMLInputElement | null>(null);
const localError = ref<string | null>(null);
const previews = ref<Array<{ file: File; url: string }>>([]);
const dragging = ref(false);

const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

function revokePreviews(): void {
    for (const preview of previews.value) {
        URL.revokeObjectURL(preview.url);
    }
}

function syncPreviews(files: File[]): void {
    revokePreviews();
    previews.value = files.map((file) => ({
        file,
        url: URL.createObjectURL(file),
    }));
}

watch(
    () => props.modelValue,
    (files) => {
        syncPreviews(files);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    revokePreviews();
});

const files = computed(() => props.modelValue);

function addFiles(fileList: FileList | null): void {
    if (!fileList || fileList.length === 0) {
        return;
    }

    localError.value = null;
    const next = [...props.modelValue];

    for (const file of Array.from(fileList)) {
        if (!allowedTypes.includes(file.type)) {
            localError.value = t('tasks.incidents.photosHint');

            continue;
        }

        if (file.size > props.maxBytes) {
            localError.value = t('tasks.form.documents.tooLarge', {
                name: file.name,
            });

            continue;
        }

        if (next.length >= props.max) {
            localError.value = t('tasks.form.documents.limit');

            break;
        }

        next.push(file);
    }

    emit('update:modelValue', next);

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

function removeFile(index: number): void {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, current) => current !== index),
    );
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <button
            type="button"
            class="flex w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border bg-background px-4 py-5 text-center transition-colors hover:bg-secondary/40"
            :class="dragging ? 'border-primary bg-secondary/40' : undefined"
            @click="inputRef?.click()"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <ImagePlus
                class="size-5 text-muted-foreground"
                aria-hidden="true"
            />
            <span class="font-label text-label-md text-foreground">
                {{ dropLabel ?? t('tasks.incidents.photosDrop') }}
            </span>
            <span class="font-caption text-caption text-muted-foreground">
                {{ hintLabel ?? t('tasks.incidents.photosHint') }}
            </span>
        </button>

        <input
            ref="inputRef"
            type="file"
            class="sr-only"
            :accept="accept"
            multiple
            @change="onInputChange"
        />

        <p
            v-if="localError || error"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ localError ?? error }}
        </p>

        <div v-if="files.length > 0" class="flex flex-col gap-2">
            <p class="font-caption text-caption text-muted-foreground">
                {{ t('tasks.incidents.photosCount', { count: files.length }) }}
            </p>
            <div
                v-for="(preview, index) in previews"
                :key="`${preview.file.name}-${index}`"
                class="flex items-center gap-3 rounded-md border border-border bg-card p-2"
            >
                <img
                    :src="preview.url"
                    :alt="preview.file.name"
                    class="size-12 shrink-0 rounded object-cover"
                />
                <div class="min-w-0 flex-1">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ preview.file.name }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ formatDocumentSize(preview.file.size) }}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('tasks.form.documents.remove')"
                    @click="removeFile(index)"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </div>
        </div>
    </div>
</template>
