<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, Repeat, Trash2 } from '@lucide/vue';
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
    EconomyItem,
    EconomyMember,
    EconomyParticipant,
    EconomyTax,
    EconomyTransaction,
    RecurrenceFrequency,
} from './types';

interface TransactionFormData {
    type: 'expense' | 'income';
    scope: 'personal' | 'shared';
    title: string;
    amount: string;
    currency: string;
    account_id: string;
    place: string;
    occurred_at: string;
    recurrence_frequency: RecurrenceFrequency | null;
    recurrence_interval: string;
    recurrence_weekdays: number[];
    recurrence_ends_at: string;
    notes: string;
    contact_id?: string | null;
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

const { t } = useI18n();
const props = defineProps<{
    household: { id: string; name: string } | null;
    transaction?: EconomyTransaction | null;
    members: EconomyMember[];
    splitTypesByHousehold?: Record<string, 'equal' | 'fixed' | 'percentage'>;
    accounts?: EconomicAccount[];
}>();

const isEditing = Boolean(props.transaction?.id);
const isGeneratedOccurrence = Boolean(props.transaction?.recurrence_parent_id);
const recurrenceEnabled = ref(Boolean(props.transaction?.recurrence_frequency));

const currentHouseholdId = computed<string | null>(
    () => props.household?.id ?? null,
);

const submitUrl = computed(() =>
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

const destroyUrl = computed(() =>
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

const destinationSplitType = computed<'equal' | 'fixed' | 'percentage'>(
    () =>
        (currentHouseholdId.value
            ? props.splitTypesByHousehold?.[currentHouseholdId.value]
            : undefined) ?? 'equal',
);

const availableAccounts = computed<EconomicAccount[]>(
    () => props.accounts ?? [],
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
    amount: participant.amount,
    percentage: participant.percentage,
}));

const initialForm: TransactionFormData = {
    type: props.transaction?.type ?? 'expense',
    scope: props.household
        ? (props.transaction?.scope ?? 'personal')
        : 'personal',
    title: props.transaction?.title ?? '',
    amount: props.transaction?.amount ?? '',
    currency: props.transaction?.currency ?? 'EUR',
    account_id: props.transaction?.account?.id ?? '',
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
    ...(isEditing
        ? {}
        : { contact_id: props.transaction?.contact?.id ?? null }),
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

const selectedAccount = computed(() =>
    availableAccounts.value.find((account) => account.id === form.account_id),
);
const amountStep = computed(() =>
    selectedAccount.value
        ? String(1 / 10 ** selectedAccount.value.decimal_places)
        : '0.01',
);

/**
 * Reka UI forbids an empty `SelectItem` value, so "no account" travels as a sentinel.
 */
const NO_ACCOUNT = '__none__';
/**
 * The form keeps no account as an empty string, so an untouched transaction never submits one.
 */
const accountSelectValue = computed<string>({
    get: () => form.account_id || NO_ACCOUNT,
    set: (value) => {
        form.account_id = value === NO_ACCOUNT ? '' : value;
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

function setOccurredAtToToday(): void {
    form.occurred_at = localTodayDate();
    form.validate('occurred_at');
}

function toggleRecurrence(enabled: boolean): void {
    recurrenceEnabled.value = enabled;

    if (enabled) {
        form.recurrence_frequency ??= 'monthly';

        if (!form.occurred_at) {
            setOccurredAtToToday();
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
</script>

<template>
    <form
        class="mx-auto flex w-full max-w-content-max flex-col gap-5"
        @submit.prevent="form.submit()"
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

                        <Field :data-invalid="Boolean(form.errors.amount)">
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

                        <Field
                            v-if="availableAccounts.length"
                            :data-invalid="Boolean(form.errors.account_id)"
                        >
                            <FieldLabel for="account_id">
                                {{ t('economy.account.label') }}
                            </FieldLabel>
                            <Select
                                v-model="accountSelectValue"
                                @update:model-value="
                                    form.validate('account_id')
                                "
                            >
                                <SelectTrigger id="account_id" class="w-full">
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
                                            v-for="account in availableAccounts"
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
                                <div class="flex items-center gap-1.5">
                                    <DatePicker
                                        id="occurred_at"
                                        :model-value="form.occurred_at"
                                        class="min-w-0 flex-1 tabular-nums"
                                        :aria-invalid="
                                            Boolean(form.errors.occurred_at)
                                        "
                                        @update:model-value="setOccurredAt"
                                    />
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        class="shrink-0 px-3"
                                        @click="setOccurredAtToToday"
                                    >
                                        {{ t('economy.ui.today') }}
                                    </Button>
                                </div>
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

                <Card
                    v-if="!isEditing && (!currentHouseholdId || !sharedEnabled)"
                    class="gap-3 p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.ui.linkedContact') }}
                    </h2>
                    <ContactPicker
                        :model-value="form.contact_id ?? null"
                        :placeholder="t('economy.ui.linkedContactPlaceholder')"
                        :scope="currentHouseholdId"
                        :error="form.errors.contact_id"
                        @update:model-value="form.contact_id = $event"
                    />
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
                        class="grid gap-3 border-t border-border pt-3 sm:grid-cols-2"
                    >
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
                                            form.errors.recurrence_frequency,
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
                            <FieldError v-if="form.errors.recurrence_frequency">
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
                                @input="form.validate('recurrence_interval')"
                            />
                            <FieldError v-if="form.errors.recurrence_interval">
                                {{ form.errors.recurrence_interval }}
                            </FieldError>
                        </Field>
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
                        v-if="sharedEnabled"
                        class="border-t border-border pt-3"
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
