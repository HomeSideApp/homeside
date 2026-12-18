<script setup lang="ts">
import { Camera, Image as ImageIcon, X } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    modelValue: File | null;
    currentUrl?: string | null;
    error?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: File | null];
}>();

const { t } = useI18n();

const previewUrl = ref<string | null>(props.currentUrl ?? null);
const fileInputRef = ref<HTMLInputElement | null>(null);

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (file) {
        emit('update:modelValue', file);
        previewUrl.value = URL.createObjectURL(file);
    }
}

function removeImage() {
    emit('update:modelValue', null);
    previewUrl.value = null;

    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
}

function triggerUpload() {
    fileInputRef.value?.click();
}
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-border bg-card">
        <input
            ref="fileInputRef"
            type="file"
            accept="image/*"
            class="sr-only"
            @change="handleFileChange"
        />

        <div v-if="previewUrl" class="relative">
            <img
                :src="previewUrl"
                :alt="t('recipes.form.imageCover')"
                class="h-44 w-full object-cover"
            />
            <Button
                type="button"
                variant="destructive"
                size="icon-sm"
                class="absolute top-2 right-2 rounded-full"
                :aria-label="t('recipes.form.removePhoto')"
                @click="removeImage"
            >
                <X aria-hidden="true" />
            </Button>
        </div>
        <div
            v-else
            class="flex h-44 w-full items-center justify-center bg-secondary text-muted-foreground"
        >
            <ImageIcon class="size-8" aria-hidden="true" />
        </div>

        <div
            class="flex items-center justify-between gap-2 border-t border-border p-3"
        >
            <div class="min-w-0">
                <p class="truncate font-caption text-caption text-foreground">
                    {{ t('recipes.form.imageCover') }}
                </p>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('recipes.form.imageCoverHint') }}
                </p>
            </div>
            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="shrink-0"
                @click="triggerUpload"
            >
                <Camera aria-hidden="true" />
                {{
                    previewUrl
                        ? t('recipes.form.changePhoto')
                        : t('recipes.form.choosePhoto')
                }}
            </Button>
        </div>

        <div v-if="error" class="px-3 pb-3">
            <InputError :message="error" />
        </div>
    </div>
</template>
