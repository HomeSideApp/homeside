<script setup lang="ts">
import { Check, ImagePlus, Trash2 } from '@lucide/vue';
import { computed, toRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

const { t } = useI18n();

const HOUSEHOLD_COLORS = [
    { value: '#1E6B63', key: 'sage' },
    { value: '#B45339', key: 'terracotta' },
    { value: '#3B5B8C', key: 'indigo' },
    { value: '#9A6B26', key: 'amber' },
    { value: '#7A4972', key: 'plum' },
    { value: '#1F6E8C', key: 'ocean' },
] as const;

const props = defineProps<{
    form: {
        name: string;
        description: string;
        color: string;
        image: File | null;
        errors: Record<string, string>;
    };
    imagePreview: string | null;
    imageRemoved: boolean;
    showName?: boolean;
    /** Precognition hook owned by the page that submits the form. */
    validate: (field?: string) => void;
    /** Opts the uploaded image into precognition: a plain `validate` cannot send it. */
    validateFiles: () => void;
}>();

const form = toRef(props, 'form');

const emit = defineEmits<{
    (e: 'update:imagePreview', value: string | null): void;
    (e: 'update:imageRemoved', value: boolean): void;
}>();

const selectedColorName = computed(() => {
    const color = HOUSEHOLD_COLORS.find(
        (item) => item.value.toUpperCase() === form.value.color.toUpperCase(),
    );

    return color ? t(`households.form.colors.${color.key}`) : form.value.color;
});

function onImageChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        form.value.image = file;
        emit('update:imageRemoved', false);
        emit('update:imagePreview', URL.createObjectURL(file));
    }

    props.validateFiles();
    props.validate('image');
}

function removeImage() {
    form.value.image = null;
    emit('update:imageRemoved', true);
    emit('update:imagePreview', null);
    props.validate('remove_image');
}

function setColor(color: string): void {
    form.value.color = color;
    props.validate('color');
}
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between gap-2">
                <CardTitle>{{ t('households.form.basicInfo') }}</CardTitle>
                <Badge
                    v-if="showName !== false"
                    variant="secondary"
                    class="bg-accent text-accent-foreground"
                >
                    {{ t('households.form.activeHousehold') }}
                </Badge>
            </div>
            <CardDescription>
                {{ t('households.form.basicInfoDescription') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-5">
            <Field
                v-if="showName !== false"
                :label="t('households.form.name')"
                :error="form.errors.name"
            >
                <Input
                    v-model="form.name"
                    :placeholder="t('households.form.namePlaceholder')"
                    :class="{ 'border-destructive': form.errors.name }"
                    @blur="validate('name')"
                />
            </Field>

            <Field
                :label="t('households.form.description')"
                :error="form.errors.description"
            >
                <Textarea
                    v-model="form.description"
                    :placeholder="t('households.form.descriptionPlaceholder')"
                    :class="{ 'border-destructive': form.errors.description }"
                    rows="2"
                    @blur="validate('description')"
                />
            </Field>

            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('households.form.color') }}
                    </span>
                    <span
                        v-if="form.color"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ selectedColorName }}
                    </span>
                </div>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('households.form.colorHint') }}
                </p>
                <div
                    role="radiogroup"
                    :aria-label="t('households.form.color')"
                    class="flex items-center gap-2.5 pt-1"
                >
                    <button
                        v-for="color in HOUSEHOLD_COLORS"
                        :key="color.value"
                        type="button"
                        role="radio"
                        :aria-label="t(`households.form.colors.${color.key}`)"
                        :aria-checked="form.color.toUpperCase() === color.value"
                        class="flex size-8 items-center justify-center rounded-full text-white transition-transform hover:scale-105"
                        :class="
                            form.color.toUpperCase() === color.value
                                ? 'ring-2 ring-foreground ring-offset-2'
                                : ''
                        "
                        :style="{ backgroundColor: color.value }"
                        @click="setColor(color.value)"
                    >
                        <Check
                            v-if="form.color.toUpperCase() === color.value"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </button>
                </div>
                <p v-if="form.errors.color" class="text-sm text-destructive">
                    {{ form.errors.color }}
                </p>
            </div>

            <div class="flex flex-col gap-2.5">
                <span class="font-label text-label-md text-foreground">
                    {{ t('households.form.image') }}
                </span>
                <div
                    class="aspect-video overflow-hidden rounded-md border border-border bg-secondary"
                >
                    <img
                        v-if="imagePreview"
                        :src="imagePreview"
                        :alt="t('households.form.image')"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-muted-foreground"
                    >
                        <ImagePlus class="size-6" aria-hidden="true" />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        as-child
                        variant="secondary"
                        class="flex-1 cursor-pointer"
                    >
                        <label>
                            <ImagePlus aria-hidden="true" />
                            {{ t('households.form.changeImage') }}
                            <input
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                @change="onImageChange"
                            />
                        </label>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        :aria-label="t('households.form.removeImage')"
                        :title="t('households.form.removeImage')"
                        :disabled="!imagePreview"
                        @click="removeImage"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
                <p v-if="form.errors.image" class="text-sm text-destructive">
                    {{ form.errors.image }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
