<script setup lang="ts">
import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
} from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Loader2,
    PlusCircle,
    Receipt,
    Sliders,
} from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ContactPicker from '@/components/contacts/ContactPicker.vue';
import EditableExtractedData from '@/components/economy/EditableExtractedData.vue';
import { formatCurrencyAmount } from '@/components/economy/format';
import ImageProcessingDialog from '@/components/economy/ImageProcessingDialog.vue';
import ImportStatusPoller from '@/components/economy/ImportStatusPoller.vue';
import ParticipantSelector from '@/components/economy/ParticipantSelector.vue';
import ReceiptViewer from '@/components/economy/ReceiptViewer.vue';
import type {
    EconomicAccount,
    EconomyCategory,
    EconomyDestinationOption,
    EconomyDocument,
    EconomyItem,
    EconomyMember,
    EconomyParticipant,
    EconomyTax,
    ImageProcessingPayload,
} from '@/components/economy/types';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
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
import { Textarea } from '@/components/ui/textarea';

interface ExtractedData {
    title?: string | null;
    amount?: string | null;
    currency?: string | null;
    place?: string | null;
    occurred_at?: string | null;
    confidence?: number | null;
    items?: Array<Partial<EconomyItem> & { name: string; total: string }>;
    taxes?: Array<
        Partial<EconomyTax> & {
            name: string;
            rate: string;
            taxable_base: string;
            tax_amount?: string;
        }
    >;
}

interface ImportData {
    id: string;
    status: string;
    document: EconomyDocument | null;
    extracted: ExtractedData | null;
    review_payload?: Record<string, unknown> | null;
    requested_sections?: string[] | null;
    error: { code: string; message: string } | null;
    ai_run: {
        id: string;
        provider_name: string;
        model_name: string;
        duration_ms: number;
    } | null;
}

const { t, locale } = useI18n();

/**
 * Reka UI forbids an empty `SelectItem` value, so "no account" / "no category" travel as sentinels.
 */
const NO_ACCOUNT = '__none__';
const NO_CATEGORY = '__none__';

/**
 * Terminal import states that wait for a human retry instead of progressing on their own.
 */
const RETRYABLE_FAILURE_STATUSES = [
    'failed',
    'ocr_empty',
    'ai_unavailable',
    'consent_required',
];

const props = defineProps<{
    household: { id: string; name: string } | null;
    importData: ImportData;
    members: EconomyMember[];
    accounts: EconomicAccount[];
    categories?: EconomyCategory[];
    destinations?: EconomyDestinationOption[];
    default_destination_id?: string;
    suggested_category_id?: string | null;
}>();

const economyUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/economy`
        : '/economy/me',
);
const importBaseUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/economy/imports/${props.importData.id}`
        : `/economy/me/imports/${props.importData.id}`,
);
const confirmUrl = computed(() => `${importBaseUrl.value}/confirm`);

const extracted = props.importData.extracted ?? {};
const destinationLabel = computed(() => {
    const destinationId = props.default_destination_id ?? 'personal';
    const destination = (props.destinations ?? []).find(
        (item) => item.id === destinationId,
    );

    if (destination) {
        return destination.type === 'personal'
            ? t('economy.import.destinationPersonal')
            : t('economy.import.destinationHousehold', {
                  name: destination.name,
              });
    }

    return props.household
        ? t('economy.import.destinationHousehold', {
              name: props.household.name,
          })
        : t('economy.import.destinationPersonal');
});

const form = useForm('post', confirmUrl.value, {
    type: 'expense' as 'expense' | 'income',
    scope: 'personal' as 'personal' | 'shared',
    account_id: '',
    category_id: (props.suggested_category_id ?? null) as string | null,
    title: extracted.title ?? '',
    amount: extracted.amount ?? '',
    currency: extracted.currency ?? 'EUR',
    place: extracted.place ?? '',
    occurred_at: extracted.occurred_at?.slice(0, 10) ?? '',
    notes: '',
    contact_id: null as string | null,
    items: (extracted.items ?? []).map((item) => ({
        ...item,
        quantity: item.quantity ?? 1,
        unit_amount: item.unit_amount ?? item.total,
        subtotal: item.subtotal ?? item.total,
        tax_amount: item.tax_amount ?? null,
    })),
    taxes: (extracted.taxes ?? []).map((tax) => ({
        ...tax,
        amount: tax.amount ?? tax.tax_amount ?? '',
    })),
    participants: [] as EconomyParticipant[],
});

const categoryTouched = ref(false);

watch(
    () => props.suggested_category_id,
    (suggested) => {
        if (!categoryTouched.value && suggested) {
            form.category_id = suggested;
        }
    },
);

/**
 * The form keeps no account as an empty string, so an untouched import never submits one.
 */
const accountSelectValue = computed<string>({
    get: () => form.account_id || NO_ACCOUNT,
    set: (value) => {
        form.account_id = value === NO_ACCOUNT ? '' : value;
    },
});

const categorySelectValue = computed<string>({
    get: () => form.category_id || NO_CATEGORY,
    set: (value) => {
        categoryTouched.value = true;
        form.category_id = value === NO_CATEGORY ? null : value;
    },
});

let hasHydratedExtractedData = Boolean(props.importData.extracted);

function validateField(field?: string): void {
    if (field) {
        form.validate(field as never);

        return;
    }

    form.validate();
}

watch(
    () => props.importData.extracted,
    (payload) => {
        if (!payload || hasHydratedExtractedData) {
            return;
        }

        Object.assign(form, {
            title: payload.title ?? '',
            amount: payload.amount ?? '',
            currency: payload.currency ?? 'EUR',
            place: payload.place ?? '',
            occurred_at: payload.occurred_at?.slice(0, 10) ?? '',
            items: (payload.items ?? []).map((item) => ({
                ...item,
                quantity: item.quantity ?? 1,
                unit_amount: item.unit_amount ?? item.total,
                subtotal: item.subtotal ?? item.total,
                tax_amount: item.tax_amount ?? null,
            })),
            taxes: (payload.taxes ?? []).map((tax) => ({
                ...tax,
                amount: tax.amount ?? tax.tax_amount ?? '',
            })),
        });

        if (!categoryTouched.value && props.suggested_category_id) {
            form.category_id = props.suggested_category_id;
        }

        form.defaults();
        hasHydratedExtractedData = true;
    },
);

const documentUrl = computed(() =>
    !props.importData.document
        ? ''
        : props.household
          ? `/households/${props.household.id}/economy/documents/${props.importData.document.id}/file`
          : `/economy/me/documents/${props.importData.document.id}/file`,
);

const importErrorMessage = computed(() => {
    if (!props.importData.error) {
        return props.importData.status === 'consent_required'
            ? t('economy.import.errors.ai_consent_required')
            : '';
    }

    const key = `economy.import.errors.${props.importData.error.code}`;
    const translated = t(key);

    return translated === key ? props.importData.error.message : translated;
});

/**
 * An unreadable ticket also records why the AI could not cover for the offline pass.
 */
const blockedAiCause = computed(() =>
    props.importData.status === 'ocr_empty' && props.importData.error
        ? props.importData.error.message
        : '',
);

const showsImportError = computed(
    () =>
        Boolean(props.importData.error) ||
        props.importData.status === 'consent_required',
);

const showsProviderSetup = computed(
    () => props.importData.error?.code === 'no_provider',
);

const showsConsentAllowance = computed(
    () =>
        props.importData.status === 'consent_required' ||
        props.importData.error?.code === 'ai_consent_required',
);

const isRetryableFailure = computed(() =>
    RETRYABLE_FAILURE_STATUSES.includes(props.importData.status),
);

const providerSettingsUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/settings/ai-providers`
        : '/settings/profile',
);

const documentImageUrl = computed(() =>
    props.importData.document &&
    props.importData.document.mime_type.startsWith('image/')
        ? documentUrl.value
        : null,
);

const canReprocess = computed(
    () =>
        Boolean(documentImageUrl.value) &&
        ['ready_for_review', 'failed'].includes(props.importData.status),
);

const reprocessPermission = computed(() =>
    props.household
        ? 'households.economy.imports.reprocess'
        : 'economy.me.imports.reprocess',
);

const processingOpen = ref(false);

const confidence = computed<number | null>(() => {
    const raw =
        props.importData.extracted?.confidence ??
        (props.importData.review_payload?.confidence as number | undefined) ??
        null;

    if (typeof raw !== 'number' || Number.isNaN(raw)) {
        return null;
    }

    return raw <= 1 ? Math.round(raw * 100) : Math.round(raw);
});

const isProcessingState = computed(() =>
    ['pending', 'processing'].includes(props.importData.status),
);

const formattedTotal = computed(() =>
    formatCurrencyAmount(
        Math.round((Number(form.amount) || 0) * 100),
        form.currency || 'EUR',
        String(locale.value),
    ),
);

const taxBaseTotal = computed(() =>
    form.taxes.reduce((sum, tax) => sum + (Number(tax.taxable_base) || 0), 0),
);

const taxAmountTotal = computed(() =>
    form.taxes.reduce(
        (sum, tax) => sum + (Number(tax.amount ?? tax.tax_amount) || 0),
        0,
    ),
);

const taxRatesLabel = computed(() => {
    const labels = form.taxes
        .map((tax) => tax.name)
        .filter((name) => name.trim() !== '');

    return labels.length > 0
        ? labels.join(' / ')
        : t('economy.transaction.taxes');
});

const formattedTaxBase = computed(() =>
    formatCurrencyAmount(
        Math.round(taxBaseTotal.value * 100),
        form.currency || 'EUR',
        String(locale.value),
    ),
);

const formattedTaxAmount = computed(() =>
    formatCurrencyAmount(
        Math.round(taxAmountTotal.value * 100),
        form.currency || 'EUR',
        String(locale.value),
    ),
);

function reprocess(payload: ImageProcessingPayload): void {
    router.post(`${importBaseUrl.value}/reprocess`, {
        image_processing: {
            crop: payload.crop,
            rotate: payload.rotate,
            brightness: payload.brightness,
            contrast: payload.contrast,
            greyscale: payload.greyscale,
            sharpen: payload.sharpen,
        },
    });
}

function retry(): void {
    router.post(`${importBaseUrl.value}/retry`);
}

function discard(): void {
    router.post(`${importBaseUrl.value}/discard`);
}

function allowAiUrl(): string {
    return props.household
        ? `/households/${props.household.id}/economy/imports/${props.importData.id}/allow-ai`
        : `/economy/me/imports/${props.importData.id}/allow-ai`;
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: props.household ? 'economy.title' : 'economy.myEconomy',
                href: economyUrl.value,
            },
            { title: 'economy.import.reviewTitle' },
        ],
    });
});
</script>

<template>
    <Head :title="t('economy.import.reviewTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b border-border bg-background px-4 py-4 sm:px-8"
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
                            {{ t('economy.import.reviewTitle') }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('economy.import.reviewTitle') }}
                    </h1>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{ t('economy.import.reviewDescription') }}
                    </p>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <Alert v-if="showsImportError" variant="destructive">
                <AlertTitle>{{ t('economy.ui.error') }}</AlertTitle>
                <AlertDescription class="flex flex-col items-start gap-2">
                    <span>{{ importErrorMessage }}</span>
                    <span
                        v-if="blockedAiCause"
                        class="text-xs text-muted-foreground"
                    >
                        {{ blockedAiCause }}
                    </span>
                    <Button
                        v-if="showsProviderSetup"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link :href="providerSettingsUrl">
                            {{ t('economy.ui.configureProvider') }}
                        </Link>
                    </Button>
                    <Form
                        v-else-if="showsConsentAllowance"
                        :action="allowAiUrl()"
                        method="post"
                        class="flex items-center gap-2"
                    >
                        <Button type="submit" variant="outline" size="sm">
                            {{ t('economy.ui.allowCloudAi') }}
                        </Button>
                    </Form>
                </AlertDescription>
            </Alert>

            <section
                v-if="isProcessingState"
                class="mx-auto flex w-full max-w-3xl flex-col items-center justify-center gap-3 rounded-lg border border-border bg-card p-8 text-center"
            >
                <div
                    class="flex size-10 animate-spin items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <Loader2 class="size-5" aria-hidden="true" />
                </div>
                <p class="font-label text-label-md text-foreground">
                    {{ t('economy.import.processingStateTitle') }}
                </p>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('economy.import.processingStateDescription') }}
                </p>
                <ImportStatusPoller :status="importData.status" />
            </section>

            <section
                v-else-if="isRetryableFailure"
                class="mx-auto flex w-full max-w-3xl flex-col items-center gap-4 rounded-lg border border-border bg-card p-8 text-center"
            >
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <ImportStatusPoller :status="importData.status" />
                    <Badge v-if="importData.ai_run" variant="outline">
                        {{ importData.ai_run.provider_name }} ·
                        {{ importData.ai_run.model_name }} ·
                        {{
                            t('economy.ui.durationMilliseconds', {
                                duration: importData.ai_run.duration_ms,
                            })
                        }}
                    </Badge>
                </div>
                <div class="flex flex-wrap justify-center gap-2">
                    <Button variant="outline" @click="retry">
                        {{ t('economy.ui.retry') }}
                    </Button>
                    <Button
                        variant="outline"
                        :disabled="
                            ['confirmed', 'discarded'].includes(
                                importData.status,
                            )
                        "
                        @click="discard"
                    >
                        {{ t('economy.import.discard') }}
                    </Button>
                </div>
            </section>

            <div
                v-else-if="importData.status === 'ready_for_review'"
                class="mx-auto grid w-full max-w-6xl items-start gap-6 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)]"
            >
                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('economy.ui.document') }}
                        </h2>
                        <Button
                            v-if="canReprocess"
                            v-can="reprocessPermission"
                            variant="outline"
                            size="sm"
                            @click="processingOpen = true"
                        >
                            <Sliders aria-hidden="true" />
                            {{ t('economy.import.processing.adjust') }}
                        </Button>
                    </div>
                    <ReceiptViewer
                        v-if="importData.document"
                        :url="documentUrl"
                        :mime-type="importData.document.mime_type"
                        :filename="importData.document.original_filename"
                    />
                </section>

                <article
                    class="flex flex-col overflow-hidden rounded-lg border border-border bg-card"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-4 border-b border-border p-6"
                    >
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge variant="accent" class="gap-1.5">
                                    <CheckCircle2
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {{ t('economy.import.extractedWithAi') }}
                                </Badge>
                                <span
                                    class="font-caption text-caption text-muted-foreground tabular-nums"
                                >
                                    {{
                                        confidence !== null
                                            ? t('economy.import.confidence', {
                                                  confidence,
                                              })
                                            : t('economy.import.ocrAndAi')
                                    }}
                                </span>
                                <Badge
                                    v-if="importData.ai_run"
                                    variant="outline"
                                >
                                    {{ importData.ai_run.provider_name }}
                                </Badge>
                            </div>
                            <h2
                                class="font-headline text-headline-sm text-foreground"
                            >
                                {{
                                    form.title ||
                                    t('economy.import.extractedData')
                                }}
                            </h2>
                            <p
                                v-if="form.place"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ form.place }}
                            </p>
                        </div>
                        <div
                            class="flex shrink-0 flex-col items-end gap-0.5 text-right"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.import.detectedTotal') }}
                            </span>
                            <span
                                class="font-headline text-headline-md text-primary tabular-nums"
                            >
                                {{ formattedTotal }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-6 p-6">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div
                                class="flex min-w-0 flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.ui.place') }}
                                </span>
                                <span
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ form.place || '—' }}
                                </span>
                            </div>
                            <div
                                class="flex min-w-0 flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.ui.date') }}
                                </span>
                                <span
                                    class="truncate font-label text-label-md text-foreground tabular-nums"
                                >
                                    {{ form.occurred_at || '—' }}
                                </span>
                            </div>
                            <div
                                class="flex min-w-0 flex-col gap-1.5 rounded-md border border-border bg-background p-3"
                            >
                                <Field
                                    :data-invalid="
                                        Boolean(form.errors.category_id)
                                    "
                                >
                                    <FieldLabel
                                        for="review-category"
                                        class="font-caption text-caption font-normal text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'economy.import.suggestedCategory',
                                            )
                                        }}
                                    </FieldLabel>
                                    <Select v-model="categorySelectValue">
                                        <SelectTrigger
                                            id="review-category"
                                            size="sm"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectGroup>
                                                <SelectItem
                                                    :value="NO_CATEGORY"
                                                >
                                                    {{
                                                        t(
                                                            'economy.transaction.categoryNone',
                                                        )
                                                    }}
                                                </SelectItem>
                                                <SelectItem
                                                    v-for="category in categories ??
                                                    []"
                                                    :key="category.id"
                                                    :value="category.id"
                                                >
                                                    {{ category.name }}
                                                </SelectItem>
                                            </SelectGroup>
                                        </SelectContent>
                                    </Select>
                                    <FieldError v-if="form.errors.category_id">
                                        {{ form.errors.category_id }}
                                    </FieldError>
                                </Field>
                            </div>
                            <div
                                class="flex min-w-0 flex-col gap-1 rounded-md border border-border bg-background p-3"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.transaction.destination') }}
                                </span>
                                <span
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ destinationLabel }}
                                </span>
                            </div>
                        </div>

                        <EditableExtractedData
                            :model-value="form"
                            :household="Boolean(household)"
                            :errors="form.errors"
                            :validate="validateField"
                            @update:model-value="Object.assign(form, $event)"
                        />

                        <div
                            class="flex flex-wrap items-center justify-between gap-4 rounded-md border border-border bg-background p-4"
                        >
                            <div class="flex items-center gap-2.5">
                                <Receipt
                                    class="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('economy.import.taxBreakdownTitle') }}
                                </span>
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-5 font-body text-body-sm text-muted-foreground tabular-nums"
                            >
                                <span>
                                    {{ t('economy.detail.taxBase') }}:
                                    <strong class="font-medium text-foreground">
                                        {{ formattedTaxBase }}
                                    </strong>
                                </span>
                                <span>
                                    {{ taxRatesLabel }}:
                                    <strong class="font-medium text-foreground">
                                        {{ formattedTaxAmount }}
                                    </strong>
                                </span>
                            </div>
                        </div>

                        <Field v-if="accounts.length">
                            <FieldLabel for="account_id">
                                {{ t('economy.account.label') }}
                            </FieldLabel>
                            <Select
                                v-model="accountSelectValue"
                                @update:model-value="
                                    validateField('account_id')
                                "
                            >
                                <SelectTrigger id="account_id">
                                    <SelectValue
                                        :placeholder="t('economy.account.none')"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem :value="NO_ACCOUNT">
                                            {{ t('economy.account.none') }}
                                        </SelectItem>
                                        <SelectItem
                                            v-for="account in accounts"
                                            :key="account.id"
                                            :value="account.id"
                                        >
                                            {{ account.name }} ({{
                                                account.currency
                                            }})
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <FieldDescription>
                                {{ t('economy.account.help') }}
                            </FieldDescription>
                            <FieldError v-if="form.errors.account_id">
                                {{ form.errors.account_id }}
                            </FieldError>
                        </Field>

                        <Field>
                            <FieldLabel for="notes">
                                {{ t('economy.ui.notes') }}
                            </FieldLabel>
                            <Textarea
                                id="notes"
                                v-model="form.notes"
                                @blur="form.validate('notes')"
                                @input="form.validate('notes')"
                            />
                        </Field>

                        <div
                            v-if="!household || form.scope === 'personal'"
                            class="max-w-80"
                        >
                            <ContactPicker
                                v-model="form.contact_id"
                                :label="t('economy.ui.linkedContact')"
                                :placeholder="
                                    t('economy.ui.linkedContactPlaceholder')
                                "
                                :scope="household?.id ?? null"
                                :error="form.errors.contact_id"
                            />
                        </div>

                        <ParticipantSelector
                            v-if="household && form.scope === 'shared'"
                            v-model="form.participants"
                            :members="members"
                            :amount="form.amount"
                            :currency="form.currency"
                            :error="form.errors.participants"
                            :validate="validateField"
                        />
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-4 border-t border-border p-6 pt-4"
                    >
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="
                                ['confirmed', 'discarded'].includes(
                                    importData.status,
                                ) || form.processing
                            "
                            @click="discard"
                        >
                            {{ t('economy.import.discard') }}
                        </Button>
                        <Button
                            type="button"
                            :disabled="form.processing"
                            @click="form.submit()"
                        >
                            <Spinner
                                v-if="form.processing"
                                aria-hidden="true"
                            />
                            <PlusCircle v-else aria-hidden="true" />
                            {{ t('economy.import.createExpense') }}
                        </Button>
                    </div>
                </article>
            </div>

            <section
                v-else
                class="mx-auto flex w-full max-w-3xl flex-col items-center gap-4 rounded-lg border border-border bg-card p-8 text-center"
            >
                <ImportStatusPoller :status="importData.status" />
                <Button
                    variant="secondary"
                    :disabled="
                        ['confirmed', 'discarded'].includes(importData.status)
                    "
                    @click="discard"
                >
                    {{ t('economy.import.discard') }}
                </Button>
            </section>
        </main>
    </div>

    <ImageProcessingDialog
        v-if="documentImageUrl"
        v-model:open="processingOpen"
        :image-url="documentImageUrl"
        :initial="importData.document?.processing"
        @apply="reprocess"
    />
</template>
