<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, Info, Lock, Repeat, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import ContactPicker from '@/components/contacts/ContactPicker.vue';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DatePicker } from '@/components/ui/date-picker';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import {
    destroy as personalDestroy,
    store as personalStore,
    update as personalUpdate,
} from '@/routes/economy/me';
import {
    destroy as personalAttachmentDestroy,
    file as personalAttachmentFile,
    store as personalAttachmentStore,
} from '@/routes/economy/me/attachments';
import {
    destroy as householdDestroy,
    store as householdStore,
    update as householdUpdate,
} from '@/routes/households/economy';
import {
    destroy as householdAttachmentDestroy,
    file as householdAttachmentFile,
    store as householdAttachmentStore,
} from '@/routes/households/economy/attachments';
import AttachmentGallery from './AttachmentGallery.vue';
import ItemEditor from './ItemEditor.vue';
import ParticipantSelector from './ParticipantSelector.vue';
import TaxEditor from './TaxEditor.vue';
import type {
    EconomicAccount,
    EconomyAttachment,
    EconomyCategory,
    EconomyDestinationOption,
    EconomyItem,
    EconomyMember,
    EconomyParticipant,
    EconomyTax,
    EconomyTransaction,
    RecurrenceFrequency,
    SplitType,
} from './types';

interface TransactionFormData {
    type: 'expense' | 'income';
    scope: 'personal' | 'shared';
    title: string;
    amount: string;
    currency: string;
    account_id: string;
    category_id: string;
    payment_method_id: string;
    place: string;
    occurred_at: string;
    recurrence_frequency: RecurrenceFrequency | null;
    recurrence_interval: string;
    recurrence_weekdays: number[];
    recurrence_ends_at: string;
    notes: string;
    contact_id: string | null;
    contact_relation: 'shared' | 'invitation' | null;
    reimbursable_amount: string;
    payment_status: 'paid' | 'pending';
    items: EconomyItem[];
    taxes: EconomyTax[];
    participants: EconomyParticipant[];
}

function isoWeekdayFromDate(date: string | null | undefined): number {
    if (!date) {
        const today = new Date();
        const weekday = today.getDay();

        return weekday === 0 ? 7 : weekday;
    }

    const [year, month, day] = date.slice(0, 10).split('-').map(Number);
    const weekday = new Date(year, month - 1, day).getDay();

    return weekday === 0 ? 7 : weekday;
}

function localTodayDate(): string {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function minorToInput(minor: number | null | undefined): string {
    if (minor === null || minor === undefined) {
        return '';
    }

    return (minor / 100).toFixed(2);
}

const { t } = useI18n();
const props = defineProps<{
    household: { id: string; name: string } | null;
    transaction?: EconomyTransaction | null;
    members: EconomyMember[];
    splitTypesByHousehold?: Record<string, SplitType>;
    accounts?: EconomicAccount[];
    destinations?: EconomyDestinationOption[];
    defaultDestinationId?: string | number | null;
    categories?: EconomyCategory[];
    splitTypes?: SplitType[];
    defaultSplitType?: SplitType;
}>();

const isEditing = Boolean(props.transaction?.id);
const isGeneratedOccurrence = Boolean(props.transaction?.recurrence_parent_id);
const recurrenceEnabled = ref(Boolean(props.transaction?.recurrence_frequency));

function isCommonAccount(account: EconomicAccount | null | undefined): boolean {
    if (!account) {
        return false;
    }

    return (
        Boolean(account.is_household_common) ||
        account.scope === 'household' ||
        account.scope === 'common' ||
        (account.household_id ?? null) !== null
    );
}

const normalizedDestinations = computed<EconomyDestinationOption[]>(() => {
    if (props.destinations && props.destinations.length > 0) {
        return props.destinations.map((destination) => ({
            id: destination.id === null ? 'personal' : String(destination.id),
            name: destination.name,
            type: destination.type,
            locked: Boolean(destination.locked),
        }));
    }

    if (props.household) {
        return [
            {
                id: props.household.id,
                name: props.household.name,
                type: 'household',
                locked: isEditing,
            },
        ];
    }

    return [
        {
            id: 'personal',
            name: t('economy.transaction.personal'),
            type: 'personal',
            locked: isEditing,
        },
    ];
});

function initialDestinationId(): string {
    if (isEditing && props.transaction) {
        return props.transaction.household_id ?? 'personal';
    }

    if (
        props.defaultDestinationId !== undefined &&
        props.defaultDestinationId !== null
    ) {
        return String(props.defaultDestinationId);
    }

    const first = normalizedDestinations.value[0];

    return first?.id ?? 'personal';
}

const initialDestination = initialDestinationId();
const destinationId = ref<string>(initialDestination);
const initialIsPersonalDestination =
    normalizedDestinations.value.find(
        (destination) => destination.id === initialDestination,
    )?.type === 'personal' || initialDestination === 'personal';

const destinationLocked = computed(
    () =>
        isEditing ||
        normalizedDestinations.value.length <= 1 ||
        Boolean(
            normalizedDestinations.value.find(
                (destination) => destination.id === destinationId.value,
            )?.locked,
        ),
);

const showDestinationField = computed(
    () =>
        isEditing ||
        normalizedDestinations.value.length > 1 ||
        Boolean(props.household),
);

const selectedDestination = computed<EconomyDestinationOption>(() => {
    const found = normalizedDestinations.value.find(
        (destination) => destination.id === destinationId.value,
    );

    return (
        found ??
        normalizedDestinations.value[0] ?? {
            id: 'personal',
            name: t('economy.transaction.personal'),
            type: 'personal',
            locked: true,
        }
    );
});

const isPersonalDestination = computed<boolean>(
    () =>
        selectedDestination.value.type === 'personal' ||
        selectedDestination.value.id === 'personal',
);

const currentHouseholdId = computed<string | null>(() =>
    isPersonalDestination.value ? null : selectedDestination.value.id,
);

const submitUrl = computed<string>(() =>
    isEditing
        ? currentHouseholdId.value
            ? householdUpdate.url({
                  household: currentHouseholdId.value,
                  transaction: props.transaction!.id,
              })
            : personalUpdate.url(props.transaction!.id)
        : currentHouseholdId.value
          ? householdStore.url(currentHouseholdId.value)
          : personalStore.url(),
);

const destroyUrl = computed<string>(() =>
    currentHouseholdId.value
        ? householdDestroy.url({
              household: currentHouseholdId.value,
              transaction: props.transaction!.id,
          })
        : personalDestroy.url(props.transaction!.id),
);

const attachmentStoreUrl = computed(() =>
    currentHouseholdId.value
        ? householdAttachmentStore.url({
              household: currentHouseholdId.value,
              transaction: props.transaction!.id,
          })
        : personalAttachmentStore.url(props.transaction!.id),
);

function attachmentFileUrl(attachment: EconomyAttachment): string {
    return currentHouseholdId.value
        ? householdAttachmentFile.url({
              household: currentHouseholdId.value,
              transaction: props.transaction!.id,
              attachment: attachment.id,
          })
        : personalAttachmentFile.url({
              transaction: props.transaction!.id,
              attachment: attachment.id,
          });
}

function attachmentDestroyUrl(attachment: EconomyAttachment): string {
    return currentHouseholdId.value
        ? householdAttachmentDestroy.url({
              household: currentHouseholdId.value,
              transaction: props.transaction!.id,
              attachment: attachment.id,
          })
        : personalAttachmentDestroy.url({
              transaction: props.transaction!.id,
              attachment: attachment.id,
          });
}

const destinationMembers = computed<EconomyMember[]>(() =>
    currentHouseholdId.value ? props.members : [],
);

const destinationSplitType = computed<SplitType>(() => {
    const configured = currentHouseholdId.value
        ? props.splitTypesByHousehold?.[currentHouseholdId.value]
        : undefined;

    if (configured) {
        return configured;
    }

    return props.defaultSplitType ?? props.splitTypes?.[0] ?? 'equal';
});

const availableAccounts = computed<EconomicAccount[]>(
    () => props.accounts ?? [],
);

const personalAccounts = computed(() =>
    availableAccounts.value.filter((account) => !isCommonAccount(account)),
);

const householdAccounts = computed(() =>
    availableAccounts.value.filter((account) => {
        if (!isCommonAccount(account)) {
            return false;
        }

        if (
            account.household_id &&
            currentHouseholdId.value &&
            account.household_id !== currentHouseholdId.value
        ) {
            return false;
        }

        return true;
    }),
);

const items: EconomyItem[] = (props.transaction?.items ?? []).map((item) => ({
    ...item,
}));
const taxes: EconomyTax[] = (props.transaction?.taxes ?? []).map((tax) => ({
    ...tax,
    amount: tax.tax_amount,
}));
const participants: EconomyParticipant[] = (
    props.transaction?.participants ?? []
).map((participant) => ({
    household_member_id: participant.household_member?.id ?? null,
    contact_id: participant.contact_id ?? null,
    display_name: participant.display_name ?? null,
    share_count: participant.share_count ?? 1,
    split_type: participant.split_type,
    amount: participant.is_variable ? '' : participant.amount,
    percentage: participant.percentage,
    is_variable: Boolean(participant.is_variable),
}));

const initialForm: TransactionFormData = {
    type: props.transaction?.type ?? 'expense',
    scope: initialIsPersonalDestination
        ? 'personal'
        : (props.transaction?.scope ?? 'personal'),
    title: props.transaction?.title ?? '',
    amount: props.transaction?.amount ?? '',
    currency: props.transaction?.currency ?? 'EUR',
    account_id: props.transaction?.account?.id ?? '',
    category_id: props.transaction?.category?.id ?? '',
    payment_method_id: props.transaction?.payment_method?.id ?? '',
    place: props.transaction?.place ?? '',
    occurred_at:
        props.transaction?.occurred_at?.slice(0, 10) ??
        (isEditing ? '' : localTodayDate()),
    recurrence_frequency:
        props.transaction?.recurrence_frequency ??
        (null as RecurrenceFrequency | null),
    recurrence_interval: String(props.transaction?.recurrence_interval ?? 1),
    recurrence_weekdays: props.transaction?.recurrence_weekdays?.length
        ? props.transaction.recurrence_weekdays
        : props.transaction?.recurrence_frequency === 'weekly'
          ? [isoWeekdayFromDate(props.transaction.occurred_at)]
          : [],
    recurrence_ends_at: props.transaction?.recurrence_ends_at ?? '',
    notes: props.transaction?.notes ?? '',
    contact_id: props.transaction?.contact?.id ?? null,
    contact_relation: props.transaction?.contact_relation ?? 'shared',
    reimbursable_amount:
        props.transaction?.reimbursable_amount ??
        minorToInput(props.transaction?.reimbursable_amount_minor),
    payment_status: props.transaction?.payment_status ?? 'paid',
    items,
    taxes,
    participants,
};

const form = useForm<TransactionFormData>(
    isEditing ? 'put' : 'post',
    () => submitUrl.value,
    initialForm,
);

const deleteForm = useForm({});
const confirmDeleteOpen = ref(false);

const isHouseholdShared = computed<boolean>(
    () => !isPersonalDestination.value && form.scope === 'shared',
);

const selectedAccount = computed(() =>
    availableAccounts.value.find((account) => account.id === form.account_id),
);
const amountStep = computed(() => {
    const decimalPlaces = selectedAccount.value?.decimal_places ?? 2;

    if (decimalPlaces === 0) {
        return '1';
    }

    return String(1 / 10 ** decimalPlaces);
});

const allowedPaymentMethods = computed(
    () => selectedAccount.value?.payment_methods ?? [],
);

/**
 * Reka UI forbids an empty `SelectItem` value, so "no account" travels as a sentinel.
 */
const NO_ACCOUNT = '__none__';
const NO_CATEGORY = '__none__';
/**
 * The form keeps no account as an empty string, so an untouched transaction never submits one.
 */
const accountSelectValue = computed<string>({
    get: () => form.account_id || NO_ACCOUNT,
    set: (value) => {
        form.account_id = value === NO_ACCOUNT ? '' : value;
        form.payment_method_id = '';
        form.validate('account_id');
    },
});

const categorySelectValue = computed<string>({
    get: () => form.category_id || NO_CATEGORY,
    set: (value) => {
        form.category_id = value === NO_CATEGORY ? '' : value;
        form.validate('category_id');
    },
});

const paymentMethodSelectValue = computed<string>({
    get: () =>
        form.payment_method_id || allowedPaymentMethods.value[0]?.id || '',
    set: (value) => {
        form.payment_method_id = value;
        form.validate('payment_method_id');
    },
});

const scopeSelectValue = computed<'personal' | 'shared'>({
    get: () => (isPersonalDestination.value ? 'personal' : form.scope),
    set: (value) => {
        form.scope = value;

        if (value === 'personal') {
            form.participants = [];
        }

        form.validate('scope');
    },
});

const destinationSelectValue = computed<string>({
    get: () => destinationId.value,
    set: (value) => {
        destinationId.value = value;

        if (isPersonalDestination.value) {
            form.scope = 'personal';
            form.participants = [];
        }
    },
});

const sharedEnabled = computed<boolean>({
    get: () => form.scope === 'shared',
    set: (enabled: boolean) => {
        form.scope = enabled ? 'shared' : 'personal';

        if (!enabled) {
            form.participants = [];
        }

        form.validate('scope');
    },
});

function toggleShared(enabled: boolean): void {
    sharedEnabled.value = enabled;
}

function validateField(field?: string): void {
    if (field) {
        form.validate(field as never);

        return;
    }

    form.validate();
}

function setOccurredAt(value: string): void {
    form.occurred_at = value;
    form.validate('occurred_at');
}

function toggleRecurrence(enabled: boolean): void {
    recurrenceEnabled.value = enabled;

    if (enabled) {
        form.recurrence_frequency ??= 'monthly';

        if (!form.occurred_at) {
            setOccurredAt(localTodayDate());
        }

        return;
    }

    form.recurrence_frequency = null;
    form.recurrence_interval = '1';
    form.recurrence_weekdays = [];
    form.recurrence_ends_at = '';
    form.clearErrors(
        'recurrence_frequency',
        'recurrence_interval',
        'recurrence_weekdays',
        'recurrence_ends_at',
    );
}

const weekdayKeys = [
    'monday',
    'tuesday',
    'wednesday',
    'thursday',
    'friday',
    'saturday',
    'sunday',
] as const;

function toggleWeekday(day: number): void {
    if (form.recurrence_weekdays.includes(day)) {
        form.recurrence_weekdays = form.recurrence_weekdays.filter(
            (item) => item !== day,
        );
    } else {
        form.recurrence_weekdays = [...form.recurrence_weekdays, day].sort(
            (left, right) => left - right,
        );
    }

    form.validate('recurrence_weekdays');
}

function setReimbursablePreset(mode: 'half' | 'total'): void {
    const total = Number(form.amount) || 0;

    form.reimbursable_amount = (mode === 'half' ? total / 2 : total).toFixed(2);
    form.validate('reimbursable_amount');
}

const reimbursementError = computed<string | undefined>(() => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors.reimbursable_amount_minor ?? form.errors.reimbursable_amount;
});

function submit(): void {
    form.transform((data) => buildPayload(data)).submit();
}

function buildPayload(data: TransactionFormData): Record<string, unknown> {
    const scope: 'personal' | 'shared' = isPersonalDestination.value
        ? 'personal'
        : data.scope;
    const householdShared = !isPersonalDestination.value && scope === 'shared';
    const scopeIsPrivate = !householdShared;

    const payload: Record<string, unknown> = {
        type: data.type,
        scope,
        title: data.title,
        amount: data.amount,
        currency: data.currency,
        account_id: data.account_id || null,
        category_id:
            data.category_id && data.category_id !== NO_CATEGORY
                ? data.category_id
                : null,
        payment_method_id: data.account_id
            ? data.payment_method_id || null
            : null,
        place: data.place || null,
        occurred_at: data.occurred_at || null,
        notes: data.notes || null,
        recurrence_frequency: data.recurrence_frequency,
        recurrence_interval: data.recurrence_interval,
        recurrence_weekdays: data.recurrence_weekdays,
        recurrence_ends_at: data.recurrence_ends_at || null,
        payment_status: data.payment_status,
        items: data.items,
        taxes: data.taxes,
    };

    const contactId = scopeIsPrivate ? data.contact_id : null;
    const contactRelation =
        contactId !== null ? (data.contact_relation ?? 'shared') : null;

    payload.contact_id = contactId;
    payload.contact_relation = contactRelation;

    const reimbursableMinor =
        contactId !== null &&
        contactRelation === 'shared' &&
        data.reimbursable_amount !== ''
            ? Math.round((Number(data.reimbursable_amount) || 0) * 100)
            : null;

    payload.reimbursable_amount_minor = reimbursableMinor;

    payload.participants = householdShared
        ? data.participants.map((participant) => ({
              household_member_id: participant.household_member_id,
              contact_id: participant.contact_id ?? null,
              display_name: participant.display_name ?? null,
              share_count: participant.share_count ?? 1,
              split_type: participant.split_type,
              percentage: participant.percentage,
              is_variable:
                  participant.split_type === 'mixed'
                      ? Boolean(participant.is_variable)
                      : false,
              amount:
                  participant.split_type === 'mixed' && participant.is_variable
                      ? null
                      : participant.amount === ''
                        ? null
                        : participant.amount,
          }))
        : [];

    return payload;
}

function confirmDelete(): void {
    deleteForm.delete(destroyUrl.value, {
        onFinish: () => {
            confirmDeleteOpen.value = false;
        },
    });
}

watch(
    () => form.recurrence_frequency,
    (frequency) => {
        if (frequency === 'weekly' && form.recurrence_weekdays.length === 0) {
            form.recurrence_weekdays = [isoWeekdayFromDate(form.occurred_at)];
        }

        form.validate('recurrence_frequency');
    },
);

watch(
    () => form.occurred_at,
    (occurredAt) => {
        if (!isEditing && form.recurrence_frequency === 'weekly') {
            form.recurrence_weekdays = [isoWeekdayFromDate(occurredAt)];
        }
    },
);

watch(destinationId, () => {
    if (isPersonalDestination.value) {
        form.scope = 'personal';
        form.participants = [];
    }

    if (
        selectedAccount.value &&
        isCommonAccount(selectedAccount.value) &&
        !isHouseholdShared.value
    ) {
        form.account_id = '';
        form.payment_method_id = '';
    }
});

watch(isHouseholdShared, (householdShared) => {
    if (
        !householdShared &&
        selectedAccount.value &&
        isCommonAccount(selectedAccount.value)
    ) {
        form.account_id = '';
        form.payment_method_id = '';
    }
});

watch(selectedAccount, (account) => {
    const methods = account?.payment_methods ?? [];

    if (!account || methods.length === 0) {
        form.payment_method_id = '';

        return;
    }

    if (!methods.some((method) => method.id === form.payment_method_id)) {
        form.payment_method_id = methods[0]?.id ?? '';
    }
});

watch(
    () => form.contact_id,
    (contactId, previous) => {
        if (contactId && !previous) {
            form.contact_relation ??= 'shared';

            if (!form.reimbursable_amount) {
                setReimbursablePreset('half');
            }
        }

        if (!contactId) {
            form.reimbursable_amount = '';
        }
    },
);
</script>

<template>
    <form
        class="mx-auto flex w-full max-w-content-max flex-col gap-5"
        @submit.prevent="submit"
    >
        <div class="flex flex-wrap items-center justify-end gap-3">
            <Button
                v-if="isEditing"
                type="button"
                variant="destructive"
                @click="confirmDeleteOpen = true"
            >
                <Trash2 aria-hidden="true" />
                {{ t('economy.ui.delete') }}
            </Button>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" data-icon="inline-start" />
                {{
                    isEditing
                        ? t('economy.transaction.saveChanges')
                        : t('economy.transaction.saveMovement')
                }}
            </Button>
        </div>

        <Alert
            v-if="form.hasErrors"
            variant="destructive"
            class="border-destructive bg-card"
        >
            <AlertCircle aria-hidden="true" />
            <AlertTitle class="font-label text-label-md text-destructive">
                {{ t('economy.ui.validationErrors') }}
            </AlertTitle>
            <AlertDescription
                class="font-caption text-caption text-destructive"
            >
                <ul class="list-disc pl-4">
                    <li v-for="(message, field) in form.errors" :key="field">
                        {{ message }}
                    </li>
                </ul>
            </AlertDescription>
        </Alert>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <section class="flex flex-col gap-5 lg:col-span-5">
                <Card class="gap-4 p-5">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.transaction.formTitle') }}
                    </h2>

                    <div class="flex flex-col gap-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <Field>
                                <FieldLabel for="type">
                                    {{ t('economy.ui.type') }}
                                </FieldLabel>
                                <Select
                                    v-model="form.type"
                                    @update:model-value="form.validate('type')"
                                >
                                    <SelectTrigger id="type" class="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem value="expense">
                                                {{
                                                    t(
                                                        'economy.transaction.typeExpense',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="income">
                                                {{
                                                    t(
                                                        'economy.transaction.typeIncome',
                                                    )
                                                }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <FieldError v-if="form.errors.type">
                                    {{ form.errors.type }}
                                </FieldError>
                            </Field>

                            <Field v-if="showDestinationField">
                                <FieldLabel for="destination_id">
                                    {{ t('economy.transaction.destination') }}
                                </FieldLabel>
                                <Select
                                    v-if="!destinationLocked"
                                    v-model="destinationSelectValue"
                                >
                                    <SelectTrigger
                                        id="destination_id"
                                        class="w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem
                                                v-for="destination in normalizedDestinations"
                                                :key="destination.id"
                                                :value="destination.id"
                                            >
                                                {{ destination.name }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <div
                                    v-else
                                    class="flex h-10 items-center justify-between gap-2 rounded-md border border-input bg-secondary/50 px-3 font-body text-body-sm text-foreground"
                                >
                                    <span class="truncate">{{
                                        selectedDestination.name
                                    }}</span>
                                    <Lock
                                        class="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </div>
                            </Field>
                        </div>

                        <p
                            v-if="destinationLocked && showDestinationField"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                isPersonalDestination
                                    ? t(
                                          'economy.transaction.destinationLockedEdit',
                                      )
                                    : t('economy.transaction.destinationLocked')
                            }}
                        </p>

                        <Field :data-invalid="Boolean(form.errors.scope)">
                            <FieldLabel for="scope">
                                {{ t('economy.ui.scope') }}
                            </FieldLabel>
                            <Select
                                v-model="scopeSelectValue"
                                :disabled="isPersonalDestination"
                            >
                                <SelectTrigger id="scope" class="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="shared">
                                            {{
                                                t(
                                                    'economy.transaction.scopeShared',
                                                )
                                            }}
                                        </SelectItem>
                                        <SelectItem value="personal">
                                            {{
                                                t(
                                                    'economy.transaction.scopePrivate',
                                                )
                                            }}
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="isPersonalDestination"
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'economy.transaction.scopePersonalLockedHint',
                                    )
                                }}
                            </p>
                            <FieldError v-if="form.errors.scope">
                                {{ form.errors.scope }}
                            </FieldError>
                        </Field>

                        <Field :data-invalid="Boolean(form.errors.title)">
                            <FieldLabel for="title">
                                {{ t('economy.transaction.title') }}
                            </FieldLabel>
                            <Input
                                id="title"
                                v-model="form.title"
                                maxlength="255"
                                required
                                :aria-invalid="Boolean(form.errors.title)"
                                @blur="form.validate('title')"
                                @input="form.validate('title')"
                            />
                            <FieldError v-if="form.errors.title">
                                {{ form.errors.title }}
                            </FieldError>
                        </Field>

                        <div class="grid grid-cols-3 gap-3">
                            <Field
                                class="col-span-2"
                                :data-invalid="Boolean(form.errors.amount)"
                            >
                                <FieldLabel for="amount">
                                    {{ t('economy.transaction.amount') }}
                                </FieldLabel>
                                <Input
                                    id="amount"
                                    v-model="form.amount"
                                    class="tabular-nums"
                                    type="number"
                                    :step="amountStep"
                                    :min="amountStep"
                                    :aria-invalid="Boolean(form.errors.amount)"
                                    @blur="form.validate('amount')"
                                    @input="form.validate('amount')"
                                />
                                <FieldError v-if="form.errors.amount">
                                    {{ form.errors.amount }}
                                </FieldError>
                            </Field>

                            <Field>
                                <FieldLabel for="currency">
                                    {{ t('economy.transaction.currency') }}
                                </FieldLabel>
                                <Input
                                    id="currency"
                                    v-model="form.currency"
                                    class="uppercase"
                                    maxlength="10"
                                    :aria-invalid="
                                        Boolean(form.errors.currency)
                                    "
                                    @blur="form.validate('currency')"
                                    @input="form.validate('currency')"
                                />
                                <FieldError v-if="form.errors.currency">
                                    {{ form.errors.currency }}
                                </FieldError>
                            </Field>
                        </div>

                        <Field :data-invalid="Boolean(form.errors.account_id)">
                            <FieldLabel for="account_id">
                                {{ t('economy.account.label') }}
                            </FieldLabel>
                            <Select v-model="accountSelectValue">
                                <SelectTrigger id="account_id" class="w-full">
                                    <SelectValue
                                        :placeholder="t('economy.account.none')"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="NO_ACCOUNT">
                                        {{ t('economy.account.none') }}
                                    </SelectItem>
                                    <SelectGroup v-if="personalAccounts.length">
                                        <SelectLabel>
                                            {{
                                                t(
                                                    'economy.transaction.accountsMine',
                                                )
                                            }}
                                        </SelectLabel>
                                        <SelectItem
                                            v-for="account in personalAccounts"
                                            :key="account.id"
                                            :value="account.id"
                                        >
                                            {{ account.name }}
                                            ({{ account.currency }})
                                        </SelectItem>
                                    </SelectGroup>
                                    <SelectGroup
                                        v-if="
                                            isHouseholdShared &&
                                            householdAccounts.length
                                        "
                                    >
                                        <SelectLabel>
                                            {{
                                                t(
                                                    'economy.transaction.accountsHousehold',
                                                )
                                            }}
                                        </SelectLabel>
                                        <SelectItem
                                            v-for="account in householdAccounts"
                                            :key="account.id"
                                            :value="account.id"
                                        >
                                            {{ account.name }}
                                            ({{ account.currency }})
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <FieldError v-if="form.errors.account_id">
                                {{ form.errors.account_id }}
                            </FieldError>
                        </Field>

                        <div
                            v-if="isHouseholdShared"
                            class="flex items-center gap-2 rounded-md border px-3 py-2"
                            :class="
                                selectedAccount &&
                                isCommonAccount(selectedAccount)
                                    ? 'border-border bg-secondary/60'
                                    : 'border-primary/30 bg-accent/60'
                            "
                        >
                            <Info
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span
                                class="font-caption text-caption"
                                :class="
                                    selectedAccount &&
                                    isCommonAccount(selectedAccount)
                                        ? 'text-muted-foreground'
                                        : 'text-primary'
                                "
                            >
                                {{
                                    selectedAccount &&
                                    isCommonAccount(selectedAccount)
                                        ? t(
                                              'economy.transaction.accountNoticeCommon',
                                          )
                                        : t(
                                              'economy.transaction.accountNoticeLiquidable',
                                          )
                                }}
                            </span>
                        </div>

                        <Field
                            v-if="allowedPaymentMethods.length"
                            :data-invalid="
                                Boolean(form.errors.payment_method_id)
                            "
                        >
                            <FieldLabel for="payment_method_id">
                                {{ t('economy.transaction.paymentMethod') }}
                            </FieldLabel>
                            <Select v-model="paymentMethodSelectValue">
                                <SelectTrigger
                                    id="payment_method_id"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem
                                            v-for="method in allowedPaymentMethods"
                                            :key="method.id"
                                            :value="method.id"
                                        >
                                            {{ method.name }}
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <FieldError v-if="form.errors.payment_method_id">
                                {{ form.errors.payment_method_id }}
                            </FieldError>
                        </Field>

                        <Field
                            v-if="(props.categories ?? []).length"
                            :data-invalid="Boolean(form.errors.category_id)"
                        >
                            <FieldLabel for="category_id">
                                {{ t('economy.transaction.category') }}
                            </FieldLabel>
                            <Select v-model="categorySelectValue">
                                <SelectTrigger id="category_id" class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'economy.transaction.categoryNone',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem :value="NO_CATEGORY">
                                            {{
                                                t(
                                                    'economy.transaction.categoryNone',
                                                )
                                            }}
                                        </SelectItem>
                                        <SelectItem
                                            v-for="category in props.categories"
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

                        <div class="grid gap-3 sm:grid-cols-2">
                            <Field>
                                <FieldLabel for="place">
                                    {{ t('economy.transaction.place') }}
                                </FieldLabel>
                                <Input
                                    id="place"
                                    v-model="form.place"
                                    maxlength="255"
                                    @blur="form.validate('place')"
                                    @input="form.validate('place')"
                                />
                                <FieldError v-if="form.errors.place">
                                    {{ form.errors.place }}
                                </FieldError>
                            </Field>

                            <Field
                                :data-invalid="Boolean(form.errors.occurred_at)"
                            >
                                <FieldLabel for="occurred_at">
                                    {{ t('economy.transaction.date') }}
                                </FieldLabel>
                                <DatePicker
                                    id="occurred_at"
                                    :model-value="form.occurred_at"
                                    class="tabular-nums"
                                    :aria-invalid="
                                        Boolean(form.errors.occurred_at)
                                    "
                                    @update:model-value="setOccurredAt"
                                />
                                <FieldError v-if="form.errors.occurred_at">
                                    {{ form.errors.occurred_at }}
                                </FieldError>
                            </Field>
                        </div>

                        <Field :data-invalid="Boolean(form.errors.notes)">
                            <FieldLabel for="notes">
                                {{ t('economy.ui.notes') }}
                            </FieldLabel>
                            <Textarea
                                id="notes"
                                v-model="form.notes"
                                rows="2"
                                maxlength="1000"
                                :aria-invalid="Boolean(form.errors.notes)"
                                @blur="form.validate('notes')"
                                @input="form.validate('notes')"
                            />
                            <FieldError v-if="form.errors.notes">
                                {{ form.errors.notes }}
                            </FieldError>
                        </Field>
                    </div>
                </Card>

                <Card v-if="isEditing && transaction" class="gap-3 p-5">
                    <div
                        class="[&>div>p:first-child]:font-title [&>div>p:first-child]:text-title-md [&>div>p:first-child]:text-foreground"
                    >
                        <AttachmentGallery
                            :attachments="transaction.attachments ?? []"
                            :store-url="attachmentStoreUrl"
                            :file-url-for="attachmentFileUrl"
                            :destroy-url-for="attachmentDestroyUrl"
                        />
                    </div>
                </Card>

                <Card v-if="!isHouseholdShared" class="gap-3 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('economy.ui.linkedContact') }}
                        </h2>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.transaction.contactOptional') }}
                        </span>
                    </div>
                    <ContactPicker
                        :model-value="form.contact_id ?? null"
                        :placeholder="
                            t('economy.transaction.contactSearchPlaceholder')
                        "
                        :scope="currentHouseholdId"
                        :selected-name="
                            transaction?.contact?.display_name ?? null
                        "
                        :error="form.errors.contact_id"
                        @update:model-value="form.contact_id = $event"
                    />
                    <div
                        class="flex flex-col gap-2 border-t border-border pt-3"
                    >
                        <span class="font-label text-label-md text-foreground">
                            {{ t('economy.transaction.contactRelation') }}
                        </span>
                        <div
                            class="grid grid-cols-2 gap-2"
                            role="radiogroup"
                            :aria-label="
                                t('economy.transaction.contactRelation')
                            "
                        >
                            <Button
                                type="button"
                                class="w-full"
                                :variant="
                                    form.contact_relation === 'shared'
                                        ? 'default'
                                        : 'outline'
                                "
                                role="radio"
                                :aria-checked="
                                    form.contact_relation === 'shared'
                                "
                                @click="form.contact_relation = 'shared'"
                            >
                                {{
                                    t(
                                        'economy.transaction.contactRelationShared',
                                    )
                                }}
                            </Button>
                            <Button
                                type="button"
                                class="w-full"
                                :variant="
                                    form.contact_relation === 'invitation'
                                        ? 'default'
                                        : 'outline'
                                "
                                role="radio"
                                :aria-checked="
                                    form.contact_relation === 'invitation'
                                "
                                @click="form.contact_relation = 'invitation'"
                            >
                                {{
                                    t(
                                        'economy.transaction.contactRelationInvitation',
                                    )
                                }}
                            </Button>
                        </div>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                form.contact_relation === 'invitation'
                                    ? t(
                                          'economy.transaction.contactRelationInvitationHelp',
                                      )
                                    : t(
                                          'economy.transaction.contactRelationSharedHelp',
                                      )
                            }}
                        </p>
                    </div>
                    <div
                        v-if="form.contact_relation === 'shared'"
                        class="flex flex-col gap-1.5 border-t border-border pt-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{
                                    t('economy.transaction.reimbursableAmount')
                                }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="xs"
                                    @click="setReimbursablePreset('half')"
                                >
                                    {{
                                        t(
                                            'economy.transaction.reimbursableHalf',
                                        )
                                    }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="xs"
                                    @click="setReimbursablePreset('total')"
                                >
                                    {{
                                        t(
                                            'economy.transaction.reimbursableTotal',
                                        )
                                    }}
                                </Button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Input
                                id="reimbursable_amount"
                                v-model="form.reimbursable_amount"
                                class="flex-1 font-code tabular-nums"
                                type="number"
                                min="0.01"
                                step="0.01"
                                :aria-invalid="Boolean(reimbursementError)"
                                @blur="form.validate('reimbursable_amount')"
                            />
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ form.currency }}
                            </span>
                        </div>
                        <FieldError v-if="reimbursementError">
                            {{ reimbursementError }}
                        </FieldError>
                    </div>
                </Card>
            </section>

            <section class="flex flex-col gap-5 lg:col-span-7">
                <Alert
                    v-if="isGeneratedOccurrence"
                    role="status"
                    class="border-border bg-secondary p-4"
                >
                    <Repeat class="text-primary" aria-hidden="true" />
                    <AlertTitle
                        class="font-label text-label-md text-foreground"
                    >
                        {{ t('economy.recurrence.generatedTitle') }}
                    </AlertTitle>
                    <AlertDescription
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('economy.recurrence.generatedDescription') }}
                    </AlertDescription>
                </Alert>

                <Card v-if="!isEditing" class="gap-4 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('economy.recurrence.title') }}
                            </h2>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.recurrence.description') }}
                            </p>
                        </div>
                        <Switch
                            id="recurrence-enabled"
                            :checked="recurrenceEnabled"
                            :aria-label="t('economy.recurrence.enabled')"
                            @update:checked="toggleRecurrence"
                        />
                    </div>

                    <div
                        v-if="recurrenceEnabled"
                        class="flex flex-col gap-3 border-t border-border pt-3"
                    >
                        <div class="grid gap-3 sm:grid-cols-3">
                            <Field
                                :data-invalid="
                                    Boolean(form.errors.recurrence_frequency)
                                "
                            >
                                <FieldLabel for="recurrence_frequency">
                                    {{ t('economy.recurrence.frequency') }}
                                </FieldLabel>
                                <Select v-model="form.recurrence_frequency">
                                    <SelectTrigger
                                        id="recurrence_frequency"
                                        class="w-full"
                                        :aria-invalid="
                                            Boolean(
                                                form.errors
                                                    .recurrence_frequency,
                                            )
                                        "
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem value="daily">
                                                {{
                                                    t(
                                                        'economy.recurrence.frequencies.daily',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="weekly">
                                                {{
                                                    t(
                                                        'economy.recurrence.frequencies.weekly',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="monthly">
                                                {{
                                                    t(
                                                        'economy.recurrence.frequencies.monthly',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="yearly">
                                                {{
                                                    t(
                                                        'economy.recurrence.frequencies.yearly',
                                                    )
                                                }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <FieldError
                                    v-if="form.errors.recurrence_frequency"
                                >
                                    {{ form.errors.recurrence_frequency }}
                                </FieldError>
                            </Field>

                            <Field
                                :data-invalid="
                                    Boolean(form.errors.recurrence_interval)
                                "
                            >
                                <FieldLabel for="recurrence_interval">
                                    {{ t('economy.recurrence.interval') }}
                                </FieldLabel>
                                <Input
                                    id="recurrence_interval"
                                    v-model="form.recurrence_interval"
                                    class="tabular-nums"
                                    type="number"
                                    min="1"
                                    max="365"
                                    :aria-invalid="
                                        Boolean(form.errors.recurrence_interval)
                                    "
                                    @blur="form.validate('recurrence_interval')"
                                    @input="
                                        form.validate('recurrence_interval')
                                    "
                                />
                                <FieldError
                                    v-if="form.errors.recurrence_interval"
                                >
                                    {{ form.errors.recurrence_interval }}
                                </FieldError>
                            </Field>

                            <Field
                                :data-invalid="
                                    Boolean(form.errors.recurrence_ends_at)
                                "
                            >
                                <FieldLabel for="recurrence_ends_at">
                                    {{
                                        t('economy.transaction.recurrenceEnds')
                                    }}
                                </FieldLabel>
                                <DatePicker
                                    id="recurrence_ends_at"
                                    :model-value="form.recurrence_ends_at"
                                    class="tabular-nums"
                                    @update:model-value="
                                        form.recurrence_ends_at = $event
                                    "
                                />
                                <FieldError
                                    v-if="form.errors.recurrence_ends_at"
                                >
                                    {{ form.errors.recurrence_ends_at }}
                                </FieldError>
                            </Field>
                        </div>

                        <div
                            v-if="form.recurrence_frequency === 'weekly'"
                            class="flex flex-col gap-2"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('economy.transaction.recurrenceWeekdays')
                                }}
                            </span>
                            <div
                                class="grid grid-cols-7 gap-2"
                                role="group"
                                :aria-label="
                                    t('economy.transaction.recurrenceWeekdays')
                                "
                            >
                                <Button
                                    v-for="(key, index) in weekdayKeys"
                                    :key="key"
                                    type="button"
                                    class="w-full px-0"
                                    size="sm"
                                    :variant="
                                        form.recurrence_weekdays.includes(
                                            index + 1,
                                        )
                                            ? 'default'
                                            : 'outline'
                                    "
                                    :aria-pressed="
                                        form.recurrence_weekdays.includes(
                                            index + 1,
                                        )
                                    "
                                    @click="toggleWeekday(index + 1)"
                                >
                                    {{
                                        t(
                                            `economy.recurrence.weekdaysShort.${key}`,
                                        )
                                    }}
                                </Button>
                            </div>
                            <FieldError v-if="form.errors.recurrence_weekdays">
                                {{ form.errors.recurrence_weekdays }}
                            </FieldError>
                        </div>
                    </div>
                </Card>

                <Card v-if="currentHouseholdId" class="gap-4 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('economy.transaction.participantsTitle') }}
                            </h2>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'economy.transaction.participantsDescription',
                                    )
                                }}
                            </p>
                        </div>
                        <Switch
                            id="shared-enabled"
                            :checked="sharedEnabled"
                            :aria-label="t('economy.transaction.sharedEnabled')"
                            @update:checked="toggleShared"
                        />
                    </div>

                    <div
                        v-if="isHouseholdShared"
                        class="flex flex-col gap-4 border-t border-border pt-3"
                    >
                        <ParticipantSelector
                            v-model="form.participants"
                            :members="destinationMembers"
                            :amount="form.amount"
                            :currency="form.currency"
                            :default-split-type="destinationSplitType"
                            :error="form.errors.participants"
                            :validate="validateField"
                        />

                        <div
                            class="flex flex-col gap-3 border-t border-border pt-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex flex-col gap-0.5">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        t(
                                            'economy.transaction.sharedPaymentStatus',
                                        )
                                    }}
                                </span>
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'economy.transaction.sharedPaymentStatusNote',
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                                role="radiogroup"
                                :aria-label="
                                    t('economy.transaction.sharedPaymentStatus')
                                "
                            >
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="
                                        form.payment_status === 'paid'
                                    "
                                    class="h-8 rounded-sm px-3 font-caption text-caption transition-colors"
                                    :class="
                                        form.payment_status === 'paid'
                                            ? 'border border-border bg-card text-foreground'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="form.payment_status = 'paid'"
                                >
                                    {{
                                        t(
                                            'economy.transaction.paymentStatusPaid',
                                        )
                                    }}
                                </button>
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="
                                        form.payment_status === 'pending'
                                    "
                                    class="h-8 rounded-sm px-3 font-caption text-caption transition-colors"
                                    :class="
                                        form.payment_status === 'pending'
                                            ? 'border border-border bg-card text-foreground'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="form.payment_status = 'pending'"
                                >
                                    {{
                                        t(
                                            'economy.transaction.paymentStatusPending',
                                        )
                                    }}
                                </button>
                            </div>
                        </div>
                    </div>
                </Card>

                <Accordion
                    type="multiple"
                    :default-value="['items', 'taxes']"
                    class="flex flex-col gap-5"
                >
                    <AccordionItem
                        value="items"
                        class="overflow-hidden rounded-lg border border-b-0 border-border bg-card"
                    >
                        <AccordionTrigger
                            class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                        >
                            {{ t('economy.transaction.items') }} ({{
                                form.items.length
                            }})
                        </AccordionTrigger>
                        <AccordionContent
                            class="border-t border-border px-5 pt-3 pb-5"
                        >
                            <ItemEditor
                                v-model="form.items"
                                :errors="form.errors"
                                :validate="validateField"
                            />
                        </AccordionContent>
                    </AccordionItem>

                    <AccordionItem
                        value="taxes"
                        class="overflow-hidden rounded-lg border border-b-0 border-border bg-card"
                    >
                        <AccordionTrigger
                            class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                        >
                            {{ t('economy.transaction.taxes') }} ({{
                                form.taxes.length
                            }})
                        </AccordionTrigger>
                        <AccordionContent
                            class="border-t border-border px-5 pt-3 pb-5"
                        >
                            <TaxEditor
                                v-model="form.taxes"
                                :errors="form.errors"
                                :validate="validateField"
                            />
                        </AccordionContent>
                    </AccordionItem>
                </Accordion>
            </section>
        </div>
    </form>

    <ConfirmDialog
        :open="confirmDeleteOpen"
        :title="t('economy.ui.deleteTransactionTitle')"
        :description="
            t('economy.ui.deleteTransactionDescription', {
                title: props.transaction?.title ?? '',
            })
        "
        :confirm-label="t('economy.ui.delete')"
        :processing="deleteForm.processing"
        @update:open="confirmDeleteOpen = $event"
        @confirm="confirmDelete"
    />
</template>
