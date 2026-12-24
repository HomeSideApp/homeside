<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Cpu, Sliders, Sparkles } from '@lucide/vue';
import { computed, onUnmounted, ref, watch, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import DocumentUpload from '@/components/economy/DocumentUpload.vue';
import ImageProcessingDialog from '@/components/economy/ImageProcessingDialog.vue';
import type {
    EconomyDestinationOption,
    ImageProcessingPayload,
} from '@/components/economy/types';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldLabel,
    FieldLegend,
    FieldSet,
} from '@/components/ui/field';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';

const { t } = useI18n();

const props = defineProps<{
    household: { id: string; name: string } | null;
    destinations: EconomyDestinationOption[];
    default_destination_id: string;
}>();

const sections = [
    { key: 'place', label: t('economy.ui.place') },
    { key: 'date', label: t('economy.ui.date') },
    { key: 'items', label: t('economy.transaction.items') },
    { key: 'taxes', label: t('economy.transaction.taxes') },
] as const;

const economyUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/economy`
        : '/economy/me',
);

const destinationLocked = computed(
    () => props.household !== null || props.destinations.length <= 1,
);

const selectedDestination = ref<string>(
    props.default_destination_id || props.destinations[0]?.id || 'personal',
);

const selectedDestinationOption = computed<EconomyDestinationOption | null>(
    () =>
        props.destinations.find(
            (destination) => destination.id === selectedDestination.value,
        ) ??
        props.destinations[0] ??
        null,
);

const submitUrl = computed(() => {
    if (props.household) {
        return `/households/${props.household.id}/economy/imports`;
    }

    if (selectedDestinationOption.value?.type === 'household') {
        return `/households/${selectedDestinationOption.value.id}/economy/imports`;
    }

    return '/economy/me/imports';
});

const pageTitle = computed(() =>
    props.household
        ? t('economy.import.householdTitle', { name: props.household.name })
        : t('economy.import.privateTitle'),
);

function destinationLabel(destination: EconomyDestinationOption): string {
    if (destination.type === 'personal') {
        return t('economy.import.destinationPersonal');
    }

    return t('economy.import.destinationHousehold', {
        name: destination.name,
    });
}

const form = useForm('post', submitUrl.value, {
    file: null as File | null,
    sections: { place: true, date: true, items: true, taxes: true },
    image_processing: null as ImageProcessingPayload | null,
});

const processingOpen = ref(false);
const previewUrl = ref<string | null>(null);

watch(
    () => form.file,
    (file) => {
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
            previewUrl.value = null;
        }

        form.image_processing = null;

        if (file && file.type.startsWith('image/')) {
            previewUrl.value = URL.createObjectURL(file);
        }
    },
);

onUnmounted(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});

function applyProcessing(payload: ImageProcessingPayload): void {
    form.image_processing = payload;
}

function clearProcessing(): void {
    form.image_processing = null;
}

function submit(): void {
    if (!form.file) {
        form.setError('file', t('economy.ui.selectDocument'));

        return;
    }

    form.post(submitUrl.value);
}

function validateDocument(): void {
    form.validateFiles().validate('file');
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: props.household ? 'economy.title' : 'economy.myEconomy',
                href: economyUrl.value,
            },
            { title: 'economy.importTicket' },
        ],
    });
});
</script>

<template>
    <Head :title="t('economy.importTicket')" />

    <div class="flex flex-col">
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b border-border bg-background px-4 py-5 sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child class="shrink-0">
                    <Link
                        :href="economyUrl"
                        :aria-label="t('economy.settle.backToExpenses')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <nav
                        class="flex items-center gap-1.5 text-muted-foreground"
                        :aria-label="t('economy.detail.breadcrumb')"
                    >
                        <Link
                            :href="economyUrl"
                            class="font-caption text-caption hover:text-foreground"
                        >
                            {{ t('economy.index.title') }}
                        </Link>
                        <span
                            class="font-caption text-caption"
                            aria-hidden="true"
                            >›</span
                        >
                        <span class="font-caption text-caption text-foreground">
                            {{ t('economy.importTicket') }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ pageTitle }}
                    </h1>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{ t('economy.import.pageDescription') }}
                    </p>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-8 px-4 py-8 sm:px-8"
        >
            <section
                class="mx-auto flex w-full max-w-3xl flex-col gap-6 rounded-lg border border-border bg-card p-6"
            >
                <div
                    class="flex items-center justify-between gap-4 border-b border-border pb-4"
                >
                    <div class="flex flex-col gap-0.5">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('economy.import.uploadTitle') }}
                        </h2>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.import.uploadSubtitle') }}
                        </p>
                    </div>
                </div>

                <Alert v-if="form.hasErrors" variant="destructive">
                    <AlertTitle>{{
                        t('economy.ui.validationErrors')
                    }}</AlertTitle>
                    <AlertDescription>
                        <ul class="list-disc pl-4">
                            <li
                                v-for="(message, field) in form.errors"
                                :key="field"
                            >
                                {{ message }}
                            </li>
                        </ul>
                    </AlertDescription>
                </Alert>

                <Field>
                    <FieldLabel for="import-destination">
                        {{ t('economy.destination.label') }}
                    </FieldLabel>
                    <Select
                        v-model="selectedDestination"
                        :disabled="destinationLocked"
                    >
                        <SelectTrigger id="import-destination">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="destination in destinations"
                                    :key="destination.id"
                                    :value="destination.id"
                                >
                                    {{ destinationLabel(destination) }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </Field>

                <DocumentUpload
                    v-model="form.file"
                    :error="form.errors.file"
                    :disabled="form.processing"
                    :preview-url="previewUrl"
                    :adjusted="Boolean(form.image_processing)"
                    :validate="validateDocument"
                >
                    <template #action>
                        <div
                            v-if="previewUrl"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <Button
                                type="button"
                                variant="outline"
                                size="default"
                                @click="processingOpen = true"
                            >
                                <Sliders aria-hidden="true" />
                                {{ t('economy.import.processing.adjust') }}
                            </Button>
                            <Button
                                v-if="form.image_processing"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="clearProcessing"
                            >
                                {{ t('economy.import.processing.clear') }}
                            </Button>
                        </div>
                    </template>
                </DocumentUpload>

                <FieldSet>
                    <FieldLegend>
                        {{ t('economy.ui.dataToExtract') }}
                    </FieldLegend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            v-for="section in sections"
                            :key="section.key"
                            orientation="horizontal"
                            class="cursor-pointer rounded-md border border-border bg-background px-3.5 py-2.5 transition-colors hover:bg-secondary/40"
                        >
                            <Checkbox v-model="form.sections[section.key]" />
                            <FieldContent>
                                <FieldLabel>{{ section.label }}</FieldLabel>
                            </FieldContent>
                        </Field>
                    </div>
                </FieldSet>

                <div class="flex flex-col gap-1.5">
                    <div
                        class="flex items-center gap-2.5 rounded-md border border-border bg-secondary/70 px-4 py-2.5 text-secondary-foreground"
                    >
                        <Cpu
                            class="size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <span class="font-label text-label-md text-foreground">
                            {{ t('economy.import.providerNote') }}
                        </span>
                    </div>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('economy.import.autoResolution') }}
                    </span>
                </div>

                <div class="flex items-center justify-end gap-3 pt-1">
                    <Button
                        type="button"
                        :disabled="form.processing"
                        @click="submit"
                    >
                        <Spinner v-if="form.processing" aria-hidden="true" />
                        <Sparkles v-else aria-hidden="true" />
                        {{ t('economy.ui.analyze') }}
                    </Button>
                </div>
            </section>
        </main>
    </div>

    <ImageProcessingDialog
        v-if="previewUrl"
        v-model:open="processingOpen"
        :image-url="previewUrl"
        :initial="form.image_processing"
        @apply="applyProcessing"
    />
</template>
