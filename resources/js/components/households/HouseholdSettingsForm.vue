<script setup lang="ts">
import { Check, ImagePlus, Trash2 } from '@lucide/vue';
import { computed, toRef } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    HOUSEHOLD_COLORS,
    householdColorKey,
    householdColorValue,
} from '@/components/households/householdColors';
import {
    DEFAULT_HOUSEHOLD_ICON,
    HOUSEHOLD_ICON_OPTIONS,
    householdIconComponent,
} from '@/components/households/householdIcons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { HouseholdIconKey } from '@/types';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        form: {
            name: string;
            description: string;
            color: string;
            icon: string;
            image: File | null;
            errors: Record<string, string>;
        };
        imagePreview: string | null;
        imageRemoved: boolean;
        showName?: boolean;
        showActiveBadge?: boolean;
        cardTitle?: string;
        readonly?: boolean;
        /** Precognition hook owned by the page that submits the form. */
        validate?: (field?: string) => void;
        /** Opts the uploaded image into precognition: a plain `validate` cannot send it. */
        validateFiles?: () => void;
    }>(),
    {
        showName: true,
        showActiveBadge: true,
        cardTitle: undefined,
        readonly: false,
        validate: () => {},
        validateFiles: () => {},
    },
);

const form = toRef(props, 'form');

const emit = defineEmits<{
    (e: 'update:imagePreview', value: string | null): void;
    (e: 'update:imageRemoved', value: boolean): void;
}>();

const selectedColorValue = computed(() =>
    householdColorValue(form.value.color),
);

const selectedColorName = computed(() =>
    t(`households.form.colors.${householdColorKey(form.value.color)}`),
);

const selectedIcon = computed<HouseholdIconKey>(() => {
    const icon = form.value.icon as HouseholdIconKey;

    return HOUSEHOLD_ICON_OPTIONS.some((option) => option.value === icon)
        ? icon
        : DEFAULT_HOUSEHOLD_ICON;
});

const selectedIconOption = computed(
    () =>
        HOUSEHOLD_ICON_OPTIONS.find(
            (option) => option.value === selectedIcon.value,
        ) ?? HOUSEHOLD_ICON_OPTIONS[0],
);

const selectedIconComponent = computed(() =>
    householdIconComponent(selectedIcon.value),
);

function onImageChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        form.value.image = file;
        emit('update:imageRemoved', false);
        emit('update:imagePreview', URL.createObjectURL(file));
    }

    props.validateFiles?.();
    props.validate?.('image');
}

function removeImage() {
    form.value.image = null;
    emit('update:imageRemoved', true);
    emit('update:imagePreview', null);
    props.validate?.('remove_image');
}

function setColor(color: string): void {
    form.value.color = color;
    props.validate?.('color');
}

function setIcon(icon: HouseholdIconKey): void {
    form.value.icon = icon;
    props.validate?.('icon');
}
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between gap-2">
                <CardTitle>{{
                    cardTitle ?? t('households.form.basicInfo')
                }}</CardTitle>
                <Badge
                    v-if="showActiveBadge && showName !== false"
                    variant="accent"
                    class="shrink-0"
                >
                    {{ t('households.form.activeHousehold') }}
                </Badge>
            </div>
        </CardHeader>
        <CardContent v-if="readonly" class="grid gap-5">
            <div v-if="showName !== false" class="flex flex-col gap-1">
                <span class="font-label text-label-md text-foreground">
                    {{ t('households.form.name') }}
                </span>
                <p class="font-body text-body-sm text-foreground">
                    {{ form.name || '—' }}
                </p>
            </div>

            <div class="flex flex-col gap-1">
                <span class="font-label text-label-md text-foreground">
                    {{ t('households.form.description') }}
                </span>
                <p
                    class="font-body text-body-sm"
                    :class="
                        form.description
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    {{ form.description || '—' }}
                </p>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-foreground">
                    {{ t('households.form.color') }}
                </span>
                <div class="flex items-center gap-2">
                    <span
                        class="size-4 shrink-0 rounded-full"
                        :style="{ backgroundColor: selectedColorValue }"
                        aria-hidden="true"
                    />
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ selectedColorName }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-foreground">
                    {{ t('households.form.icon') }}
                </span>
                <div class="flex items-center gap-2 text-foreground">
                    <component
                        :is="selectedIconComponent"
                        class="size-5"
                        aria-hidden="true"
                    />
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t(`households.form.icons.${selectedIconOption.key}`)
                        }}
                    </span>
                </div>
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
                        class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-muted-foreground"
                    >
                        <component
                            :is="selectedIconComponent"
                            class="size-7"
                            :style="{ color: selectedColorValue }"
                            aria-hidden="true"
                        />
                        <span class="font-caption text-caption">
                            {{ t('households.form.noImageHint') }}
                        </span>
                    </div>
                </div>
            </div>
        </CardContent>
        <CardContent v-else class="grid gap-5">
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
                        :aria-checked="
                            selectedColorValue === color.value.toUpperCase()
                        "
                        class="flex size-8 items-center justify-center rounded-full text-white transition-transform hover:scale-105"
                        :class="
                            selectedColorValue === color.value.toUpperCase()
                                ? 'ring-2 ring-foreground ring-offset-2'
                                : ''
                        "
                        :style="{ backgroundColor: color.value }"
                        @click="setColor(color.value)"
                    >
                        <Check
                            v-if="
                                selectedColorValue === color.value.toUpperCase()
                            "
                            class="size-4"
                            aria-hidden="true"
                        />
                    </button>
                </div>
                <p v-if="form.errors.color" class="text-sm text-destructive">
                    {{ form.errors.color }}
                </p>
            </div>

            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('households.form.icon') }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t(`households.form.icons.${selectedIconOption.key}`)
                        }}
                    </span>
                </div>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('households.form.iconHint') }}
                </p>
                <div
                    role="radiogroup"
                    :aria-label="t('households.form.icon')"
                    class="grid grid-cols-6 gap-2 pt-1"
                >
                    <button
                        v-for="option in HOUSEHOLD_ICON_OPTIONS"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-label="t(`households.form.icons.${option.key}`)"
                        :title="t(`households.form.icons.${option.key}`)"
                        :aria-checked="selectedIcon === option.value"
                        class="flex h-11 items-center justify-center rounded-md transition-colors"
                        :class="
                            selectedIcon === option.value
                                ? 'border-2 border-primary bg-accent text-accent-foreground'
                                : 'border border-border bg-card text-muted-foreground hover:bg-secondary hover:text-foreground'
                        "
                        @click="setIcon(option.value)"
                    >
                        <component
                            :is="option.component"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </button>
                </div>
                <p v-if="form.errors.icon" class="text-sm text-destructive">
                    {{ form.errors.icon }}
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
                        class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-muted-foreground"
                    >
                        <component
                            :is="selectedIconComponent"
                            class="size-7"
                            :style="{ color: selectedColorValue }"
                            aria-hidden="true"
                        />
                        <span class="font-caption text-caption">
                            {{ t('households.form.noImageHint') }}
                        </span>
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
