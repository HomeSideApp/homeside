<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ChevronRight,
    Clock,
    Home,
    Landmark,
    Lock,
    Pencil,
    Repeat,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import AttachmentGallery from '@/components/economy/AttachmentGallery.vue';
import type {
    EconomyAttachment,
    EconomyCategory,
    EconomyMember,
    EconomyTransaction,
} from '@/components/economy/types';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    destroy as privateDestroy,
    edit as privateEdit,
    index as privateEconomyIndex,
} from '@/routes/economy/me';
import {
    destroy as privateAttachmentDestroy,
    file as privateAttachmentFile,
    store as privateAttachmentStore,
} from '@/routes/economy/me/attachments';
import { file as privateDocumentFile } from '@/routes/economy/me/documents';
import {
    destroy as householdDestroy,
    edit as householdEdit,
    index as householdEconomyIndex,
} from '@/routes/households/economy';
import {
    destroy as householdAttachmentDestroy,
    file as householdAttachmentFile,
    store as householdAttachmentStore,
} from '@/routes/households/economy/attachments';
import { file as householdDocumentFile } from '@/routes/households/economy/documents';

const { t, locale } = useI18n();
const page = usePage();
const props = defineProps<{
    household: { id: string; name: string } | null;
    transaction: EconomyTransaction;
    can_edit?: boolean;
    can_delete?: boolean;
    can_change_payment_status?: boolean;
    can_mark_reimbursement_paid?: boolean;
    categories?: EconomyCategory[];
}>();

type TransactionParticipant = NonNullable<
    EconomyTransaction['participants']
>[number];

/**
 * The API serializes `household_member` as null for external and unnamed participants. The shared
 * transaction type keeps it required because the transaction form maps member rows directly, so
 * the detail page widens it here.
 */
type DetailParticipant = Omit<TransactionParticipant, 'household_member'> & {
    household_member: EconomyMember | null;
};

const participants = computed(
    () => (props.transaction.participants ?? []) as DetailParticipant[],
);

const userId = computed(() => String(page.props.auth.user.id));

const category = computed<EconomyCategory | null>(
    () =>
        props.transaction.category ??
        props.categories?.find(
            (item) => item.id === props.transaction.category_id,
        ) ??
        null,
);

const isReadOnly = computed(
    () =>
        Boolean(props.transaction.is_read_only) ||
        Boolean(props.transaction.settlement_cycle_id),
);

const canModifyFallback = computed(
    () => props.transaction.created_by.id === userId.value,
);

const canEditRaw = computed(() =>
    Boolean(props.can_edit ?? canModifyFallback.value),
);

const canDeleteRaw = computed(() =>
    Boolean(props.can_delete ?? canModifyFallback.value),
);

const canEdit = computed(() => canEditRaw.value && !isReadOnly.value);

const canDelete = computed(() => canDeleteRaw.value && !isReadOnly.value);

const isHouseholdShared = computed(() => props.transaction.scope === 'shared');

const isCommonAccount = computed(() => {
    const account = props.transaction.account;

    if (!account) {
        return false;
    }

    return (
        Boolean(account.is_household_common) ||
        account.scope === 'household' ||
        account.scope === 'common' ||
        (account.household_id ?? null) !== null
    );
});

const amountMinor = computed(() => {
    if (typeof props.transaction.amount_minor === 'number') {
        return props.transaction.amount_minor;
    }

    return Math.round((Number(props.transaction.amount) || 0) * 100);
});

const payer = computed(() => {
    if (props.transaction.paid_by) {
        return {
            name:
                props.transaction.paid_by.name ??
                props.transaction.paid_by.user?.name ??
                props.transaction.created_by.name,
            userId:
                props.transaction.paid_by.user?.id ??
                props.transaction.paid_by.user_id ??
                null,
        };
    }

    return {
        name: props.transaction.created_by.name,
        userId: props.transaction.created_by.id,
    };
});

const isPayerCurrentUser = computed(
    () =>
        payer.value.userId !== null &&
        String(payer.value.userId) === userId.value,
);

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat(String(locale.value), {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function signedAmount(transaction: EconomyTransaction, minor: number): string {
    const sign = transaction.type === 'income' ? '+' : '−';

    return `${sign}${formatMoney(minor, transaction.currency)}`;
}

function minorFromString(value: string | null | undefined): number {
    return Math.round((Number(value) || 0) * 100);
}

function participantName(participant: DetailParticipant): string {
    if (participant.household_member) {
        return participant.household_member.user.name;
    }

    if (participant.display_name) {
        return participant.display_name;
    }

    const shareCount = participant.share_count ?? 1;

    return shareCount === 1
        ? t('economy.ui.anonymousShareOne')
        : t('economy.ui.anonymousShareMany', { count: shareCount });
}

function participantInitial(participant: DetailParticipant): string | null {
    const label = participant.household_member
        ? participant.household_member.user.name
        : participant.display_name;

    return label ? label.charAt(0).toUpperCase() : null;
}

function participantContact(participant: DetailParticipant): string | null {
    const contact = participant.household_member?.contact;

    if (!contact) {
        return null;
    }

    const line = [contact.email, contact.phone].filter(Boolean).join(' · ');

    return line === '' ? null : line;
}

function participantIsCurrentUser(participant: DetailParticipant): boolean {
    return participant.household_member?.user?.id === userId.value;
}

function participantIsPayer(participant: DetailParticipant): boolean {
    if (props.transaction.paid_by?.id && participant.household_member?.id) {
        return participant.household_member.id === props.transaction.paid_by.id;
    }

    if (!props.transaction.paid_by && participant.household_member?.user) {
        return (
            participant.household_member.user.id ===
            props.transaction.created_by.id
        );
    }

    return false;
}

function participantAmountMinor(participant: DetailParticipant): number {
    if (typeof participant.amount_minor === 'number') {
        return participant.amount_minor;
    }

    return minorFromString(participant.amount);
}

function splitTypeLabel(splitType: string): string {
    const keys: Record<string, string> = {
        equal: 'economy.ui.splitEqual',
        fixed: 'economy.ui.splitFixed',
        percentage: 'economy.ui.splitPercentage',
        mixed: 'economy.ui.splitMixed',
    };

    return t(keys[splitType] ?? 'economy.ui.splitEqual');
}

function participantSplitLabel(participant: DetailParticipant): string {
    if (participant.split_type === 'mixed') {
        return participant.is_variable
            ? t('economy.ui.splitVariable')
            : t('economy.ui.splitFixed');
    }

    if (participant.split_type === 'percentage') {
        return `${participant.percentage ?? 0}%`;
    }

    return splitTypeLabel(participant.split_type);
}

function participantSettlementLabel(
    participant: DetailParticipant,
): string | null {
    if (participant.settlement_status === 'paid') {
        return t('economy.detail.participantPaidStatus');
    }

    if (participant.settlement_status === 'pending') {
        return t('economy.detail.participantPending');
    }

    return null;
}

const participantsMode = computed(() => {
    const splitType = participants.value[0]?.split_type ?? 'equal';

    return splitTypeLabel(splitType);
});

const participantsModeKey = computed(
    () => participants.value[0]?.split_type ?? 'equal',
);

const mixedFixTotals = computed(() => {
    const fixedMinor = participants.value
        .filter((participant) => !participant.is_variable)
        .reduce(
            (total, participant) => total + participantAmountMinor(participant),
            0,
        );
    const remainderMinor = participants.value
        .filter((participant) => participant.is_variable)
        .reduce(
            (total, participant) => total + participantAmountMinor(participant),
            0,
        );

    return { fixedMinor, remainderMinor };
});

const contactRelationBadge = computed(() => {
    if (props.transaction.contact_relation === 'invitation') {
        return t('economy.detail.contactBadgeInvitation');
    }

    const status =
        props.transaction.reimbursement_status === 'paid'
            ? t('economy.detail.reimbursementPaid')
            : t('economy.detail.reimbursementPending');

    return t('economy.detail.contactBadgeShared', { status });
});

const canMarkPaid = computed(
    () =>
        Boolean(
            props.can_mark_reimbursement_paid ??
            (props.transaction.created_by.id === userId.value &&
                props.transaction.contact_relation === 'shared' &&
                props.transaction.reimbursement_status === 'pending'),
        ) &&
        !isReadOnly.value &&
        props.transaction.contact_relation === 'shared' &&
        props.transaction.reimbursement_status === 'pending',
);

const reimbursementAmountMinor = computed(
    () =>
        props.transaction.reimbursable_amount_minor ??
        minorFromString(props.transaction.reimbursable_amount),
);

const confirmDelete = ref(false);

const editUrl = computed(() =>
    props.household
        ? householdEdit.url({
              household: props.household.id,
              transaction: props.transaction.id,
          })
        : privateEdit.url(props.transaction.id),
);

const economyIndexUrl = computed(() =>
    props.household
        ? householdEconomyIndex.url(props.household.id)
        : privateEconomyIndex.url(),
);

const documentUrl = computed(() =>
    !props.transaction.source_document
        ? null
        : props.household
          ? householdDocumentFile.url({
                household: props.household.id,
                document: props.transaction.source_document.id,
            })
          : privateDocumentFile.url(props.transaction.source_document.id),
);

const attachmentStoreUrl = computed(() =>
    props.household
        ? householdAttachmentStore.url({
              household: props.household.id,
              transaction: props.transaction.id,
          })
        : privateAttachmentStore.url(props.transaction.id),
);

const attachmentFileUrl = (attachment: EconomyAttachment): string =>
    props.household
        ? householdAttachmentFile.url({
              household: props.household.id,
              transaction: props.transaction.id,
              attachment: attachment.id,
          })
        : privateAttachmentFile.url({
              transaction: props.transaction.id,
              attachment: attachment.id,
          });

const attachmentDestroyUrl = (attachment: EconomyAttachment): string =>
    props.household
        ? householdAttachmentDestroy.url({
              household: props.household.id,
              transaction: props.transaction.id,
              attachment: attachment.id,
          })
        : privateAttachmentDestroy.url({
              transaction: props.transaction.id,
              attachment: attachment.id,
          });

const markPaidUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/economy/reimbursements/${props.transaction.id}/paid`
        : `/economy/me/reimbursements/${props.transaction.id}/paid`,
);

const recurrenceWeekdays = computed(() => {
    const keys = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ] as const;

    return props.transaction.recurrence_weekdays
        .map((weekday) => t(`economy.recurrence.weekdays.${keys[weekday - 1]}`))
        .join(', ');
});

const recurrenceIsActive = computed(
    () =>
        Boolean(props.transaction.recurrence_frequency) &&
        Boolean(props.transaction.recurrence_next_at),
);

const deleteDescription = computed(() => {
    const amount = signedAmount(props.transaction, amountMinor.value);

    if (props.household) {
        return t('economy.transaction.deleteDialogDescription', {
            title: props.transaction.title,
            amount,
            household: props.household.name,
        });
    }

    return t('economy.transaction.deleteDialogDescriptionPersonal', {
        title: props.transaction.title,
        amount,
    });
});

function markPaid(): void {
    router.post(markPaidUrl.value, {}, { preserveScroll: true });
}

function destroy(): void {
    router.delete(
        props.household
            ? householdDestroy.url({
                  household: props.household.id,
                  transaction: props.transaction.id,
              })
            : privateDestroy.url(props.transaction.id),
    );
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: props.household ? 'economy.title' : 'economy.myEconomy',
                href: economyIndexUrl.value,
            },
            { title: 'economy.show' },
        ],
    });
});
</script>

<template>
    <Head :title="transaction.title" />
    <div class="flex flex-col">
        <header
            class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 border-b border-border bg-card px-4 py-4 sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child class="shrink-0">
                    <Link
                        :href="economyIndexUrl"
                        :aria-label="t('economy.detail.back')"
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
                            :href="economyIndexUrl"
                            class="font-caption text-caption hover:text-foreground"
                        >
                            {{ t('economy.title') }}
                        </Link>
                        <ChevronRight
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="font-caption text-caption text-foreground">
                            {{ t('economy.show') }}
                        </span>
                    </nav>
                    <h1
                        class="truncate font-headline text-headline-lg text-foreground"
                    >
                        {{ transaction.title }}
                    </h1>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <div class="text-right">
                    <span
                        class="block font-caption text-caption text-muted-foreground"
                    >
                        {{ t('economy.detail.amountTotal') }}
                    </span>
                    <span
                        class="font-code text-headline-lg text-foreground tabular-nums"
                    >
                        {{ signedAmount(transaction, amountMinor) }}
                    </span>
                </div>
                <div class="h-9 w-px bg-border" aria-hidden="true" />
                <div
                    v-if="
                        canEdit ||
                        canDelete ||
                        (isReadOnly &&
                            (canEditRaw || canDeleteRaw || canModifyFallback))
                    "
                    class="flex items-center gap-2.5"
                >
                    <Button v-if="canEdit" variant="secondary" as-child>
                        <Link :href="editUrl">
                            <Pencil aria-hidden="true" />
                            {{ t('economy.ui.edit') }}
                        </Link>
                    </Button>
                    <Button
                        v-else-if="
                            isReadOnly && (canEditRaw || canModifyFallback)
                        "
                        variant="secondary"
                        disabled
                    >
                        <Pencil aria-hidden="true" />
                        {{ t('economy.ui.edit') }}
                    </Button>
                    <Button
                        v-if="canDelete"
                        variant="destructive"
                        @click="confirmDelete = true"
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('economy.ui.delete') }}
                    </Button>
                    <Button
                        v-else-if="
                            isReadOnly && (canDeleteRaw || canModifyFallback)
                        "
                        variant="destructive"
                        disabled
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('economy.ui.delete') }}
                    </Button>
                </div>
            </div>
        </header>

        <div
            v-if="isReadOnly"
            role="status"
            class="mx-auto w-full max-w-content-max px-4 pt-6 sm:px-8"
        >
            <div
                class="flex items-center justify-between gap-3 rounded-lg border border-border bg-secondary px-4 py-3"
            >
                <div class="flex items-center gap-2.5">
                    <Lock
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <p class="font-body text-body-sm text-foreground">
                        <strong>
                            {{
                                transaction.settled_at
                                    ? t('economy.detail.settledOn', {
                                          date: formatDate(
                                              transaction.settled_at,
                                          ),
                                      })
                                    : t('economy.detail.settledCycle')
                            }}
                        </strong>
                        · {{ t('economy.detail.closedCycleDescription') }}
                    </p>
                </div>
                <Badge
                    variant="secondary"
                    class="shrink-0 bg-muted text-muted-foreground"
                >
                    {{ t('economy.detail.readOnly') }}
                </Badge>
            </div>
        </div>

        <main
            class="mx-auto grid w-full max-w-content-max grid-cols-12 items-start gap-6 px-4 py-6 sm:px-8"
        >
            <section class="col-span-12 flex flex-col gap-5 lg:col-span-5">
                <Card class="gap-4 p-5">
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('economy.detail.summaryTitle') }}
                        </h2>
                        <div
                            class="flex flex-wrap items-center justify-end gap-1.5"
                        >
                            <Badge
                                v-if="transaction.type === 'income'"
                                variant="accent"
                            >
                                {{ t('economy.index.chips.income') }}
                            </Badge>
                            <Badge
                                v-else-if="isHouseholdShared"
                                variant="accent"
                            >
                                <Home class="size-3" aria-hidden="true" />
                                {{ t('economy.index.chips.sharedHousehold') }}
                            </Badge>
                            <Badge v-else variant="secondary">
                                <Lock class="size-3" aria-hidden="true" />
                                {{
                                    transaction.household_id
                                        ? t(
                                              'economy.index.chips.privateHousehold',
                                          )
                                        : t('economy.index.chips.private')
                                }}
                            </Badge>
                            <Badge v-if="isCommonAccount" variant="secondary">
                                <Landmark class="size-3" aria-hidden="true" />
                                {{ t('economy.index.chips.commonAccount') }}
                            </Badge>
                            <Badge
                                v-if="isHouseholdShared"
                                :variant="
                                    transaction.payment_status === 'pending'
                                        ? 'secondary'
                                        : 'secondary'
                                "
                                :class="
                                    transaction.payment_status === 'pending'
                                        ? 'text-warning-foreground'
                                        : 'text-primary'
                                "
                            >
                                <Clock
                                    v-if="
                                        transaction.payment_status === 'pending'
                                    "
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                <CheckCircle2
                                    v-else
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                {{
                                    transaction.payment_status === 'pending'
                                        ? t(
                                              'economy.index.chips.paymentPending',
                                          )
                                        : t('economy.index.chips.paid')
                                }}
                            </Badge>
                        </div>
                    </div>

                    <dl
                        class="grid grid-cols-2 gap-x-4 gap-y-4 border-t border-border pt-3"
                    >
                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.ui.type') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{
                                    transaction.type === 'income'
                                        ? t('economy.transaction.typeIncome')
                                        : t('economy.transaction.typeExpense')
                                }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.transaction.category') }}
                            </dt>
                            <dd>
                                <Badge v-if="category" variant="secondary">
                                    <span
                                        class="size-2 shrink-0 rounded-full"
                                        :style="{
                                            backgroundColor:
                                                category.color ??
                                                'var(--primary)',
                                        }"
                                        aria-hidden="true"
                                    />
                                    {{ category.name }}
                                </Badge>
                                <span
                                    v-else
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ t('economy.transaction.categoryNone') }}
                                </span>
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.transaction.destination') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{
                                    household
                                        ? t(
                                              'economy.detail.destinationHousehold',
                                              {
                                                  name: household.name,
                                              },
                                          )
                                        : t(
                                              'economy.detail.destinationPersonal',
                                          )
                                }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.ui.scope') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{
                                    isHouseholdShared
                                        ? t('economy.transaction.scopeShared')
                                        : t('economy.transaction.scopePrivate')
                                }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.transaction.date') }}
                            </dt>
                            <dd
                                class="font-body text-body-sm text-foreground tabular-nums"
                            >
                                {{ formatDate(transaction.occurred_at) }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.transaction.place') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{ transaction.place || '—' }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.account.label') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{
                                    transaction.account
                                        ? `${transaction.account.name} (${transaction.account.currency})`
                                        : t('economy.account.none')
                                }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.transaction.paymentMethod') }}
                            </dt>
                            <dd class="font-body text-body-sm text-foreground">
                                {{ transaction.payment_method?.name ?? '—' }}
                            </dd>
                        </div>

                        <div class="col-span-2 flex flex-col gap-1">
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.detail.paidBy') }}
                            </dt>
                            <dd class="flex items-center gap-2">
                                <span
                                    class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-accent font-caption text-caption text-accent-foreground"
                                    aria-hidden="true"
                                >
                                    {{ payer.name.charAt(0).toUpperCase() }}
                                </span>
                                <span
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ payer.name }}
                                    <template v-if="isPayerCurrentUser">
                                        ({{ t('economy.detail.you') }})
                                    </template>
                                </span>
                            </dd>
                        </div>

                        <div
                            v-if="transaction.notes"
                            class="col-span-2 flex flex-col gap-1 border-t border-border pt-3"
                        >
                            <dt
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.ui.notes') }}
                            </dt>
                            <dd
                                class="rounded-md border border-border bg-background px-3 py-2.5 font-body text-body-sm text-pretty text-foreground"
                            >
                                {{ transaction.notes }}
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card v-if="transaction.contact" class="gap-3 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('economy.ui.linkedContact') }}
                        </h2>
                        <Badge
                            :variant="
                                transaction.contact_relation === 'shared' &&
                                transaction.reimbursement_status !== 'paid'
                                    ? 'accent'
                                    : 'secondary'
                            "
                        >
                            {{ contactRelationBadge }}
                        </Badge>
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <Avatar class="size-9 shrink-0">
                                <AvatarImage
                                    v-if="transaction.contact.avatar_url"
                                    :src="transaction.contact.avatar_url"
                                    :alt="transaction.contact.display_name"
                                />
                                <AvatarFallback>
                                    {{
                                        transaction.contact.display_name
                                            .charAt(0)
                                            .toUpperCase()
                                    }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="min-w-0">
                                <p
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ transaction.contact.display_name }}
                                </p>
                                <p
                                    class="truncate font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('economy.detail.reimbursementOutside')
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2.5">
                            <span
                                v-if="transaction.contact_relation === 'shared'"
                                class="font-code text-label-md text-foreground tabular-nums"
                            >
                                {{
                                    formatMoney(
                                        reimbursementAmountMinor,
                                        transaction.currency,
                                    )
                                }}
                            </span>
                            <Button
                                v-if="canMarkPaid"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="markPaid"
                            >
                                {{ t('economy.index.markPaid') }}
                            </Button>
                            <Badge
                                v-else-if="
                                    transaction.reimbursement_status === 'paid'
                                "
                                variant="accent"
                            >
                                <CheckCircle2
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                {{ t('economy.detail.reimbursementPaid') }}
                            </Badge>
                        </div>
                    </div>
                </Card>

                <Card
                    v-if="
                        (transaction.attachments?.length ?? 0) > 0 ||
                        transaction.source_document
                    "
                    class="gap-3 p-5"
                >
                    <AttachmentGallery
                        v-if="(transaction.attachments?.length ?? 0) > 0"
                        :attachments="transaction.attachments ?? []"
                        :store-url="attachmentStoreUrl"
                        :file-url-for="attachmentFileUrl"
                        :destroy-url-for="attachmentDestroyUrl"
                        readonly
                    />
                    <Button
                        v-if="transaction.source_document && documentUrl"
                        variant="outline"
                        as-child
                        class="self-start"
                    >
                        <a :href="documentUrl">
                            {{ t('economy.ui.download') }}
                            {{ transaction.source_document.original_filename }}
                        </a>
                    </Button>
                </Card>
            </section>

            <section class="col-span-12 flex flex-col gap-5 lg:col-span-7">
                <Card
                    v-if="
                        transaction.recurrence_frequency ||
                        transaction.recurrence_parent_id
                    "
                    class="gap-4 p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                            >
                                <Repeat class="size-4" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('economy.recurrence.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        transaction.recurrence_frequency
                                            ? t(
                                                  'economy.detail.recurrenceSubtitle',
                                                  {
                                                      frequency: t(
                                                          `economy.recurrence.frequencies.${transaction.recurrence_frequency}`,
                                                      ).toLowerCase(),
                                                  },
                                              )
                                            : t(
                                                  'economy.recurrence.generatedTitle',
                                              )
                                    }}
                                </p>
                            </div>
                        </div>
                        <Badge
                            :variant="
                                recurrenceIsActive ? 'accent' : 'secondary'
                            "
                            class="shrink-0"
                        >
                            <span
                                v-if="recurrenceIsActive"
                                class="size-1.5 rounded-full bg-primary"
                                aria-hidden="true"
                            />
                            {{
                                recurrenceIsActive
                                    ? t('economy.detail.recurrenceActive')
                                    : t('economy.detail.recurrenceEnded')
                            }}
                        </Badge>
                    </div>

                    <div
                        v-if="transaction.recurrence_frequency"
                        class="grid grid-cols-1 gap-4 border-t border-border pt-3 sm:grid-cols-3"
                    >
                        <div class="flex flex-col gap-0.5">
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.recurrence.frequency') }}
                            </span>
                            <span
                                class="font-body text-body-sm text-foreground"
                            >
                                {{
                                    t(
                                        'economy.detail.recurrenceFrequencyValue',
                                        {
                                            frequency: t(
                                                `economy.recurrence.frequencies.${transaction.recurrence_frequency}`,
                                            ),
                                            interval:
                                                transaction.recurrence_interval ??
                                                1,
                                        },
                                    )
                                }}
                            </span>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.detail.recurrenceNext') }}
                            </span>
                            <span
                                class="font-body text-body-sm text-foreground tabular-nums"
                            >
                                {{ formatDate(transaction.recurrence_next_at) }}
                            </span>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('economy.detail.recurrenceEnds') }}
                            </span>
                            <span
                                class="font-body text-body-sm text-foreground tabular-nums"
                            >
                                {{ formatDate(transaction.recurrence_ends_at) }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="
                            transaction.recurrence_frequency === 'weekly' &&
                            recurrenceWeekdays
                        "
                        class="flex flex-col gap-1.5"
                    >
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.detail.recurrenceWeekdays') }}
                        </span>
                        <div class="grid grid-cols-7 gap-2">
                            <span
                                v-for="day in 7"
                                :key="day"
                                class="inline-flex h-8 items-center justify-center rounded-md border font-label text-label-md"
                                :class="
                                    transaction.recurrence_weekdays.includes(
                                        day,
                                    )
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-background text-muted-foreground'
                                "
                            >
                                {{
                                    t(
                                        `economy.recurrence.weekdaysShort.${['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'][day - 1]}`,
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                </Card>

                <Card v-if="participants.length > 0" class="gap-4 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('economy.transaction.participantsTitle') }}
                            </h2>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('economy.detail.participantsSubtitle', {
                                        mode: participantsMode,
                                        count: participants.length,
                                    })
                                }}
                            </p>
                        </div>
                        <Badge variant="secondary" class="shrink-0">
                            {{ participantsMode }}
                        </Badge>
                    </div>

                    <ul class="flex flex-col gap-2 border-t border-border pt-3">
                        <li
                            v-for="participant in participants"
                            :key="participant.id"
                            class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <Avatar class="size-8 shrink-0">
                                    <AvatarImage
                                        v-if="
                                            participant.household_member
                                                ?.contact?.avatar_url
                                        "
                                        :src="
                                            participant.household_member.contact
                                                .avatar_url
                                        "
                                        :alt="participantName(participant)"
                                    />
                                    <AvatarFallback>
                                        {{
                                            participantInitial(participant) ??
                                            '·'
                                        }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ participantName(participant) }}
                                            <template
                                                v-if="
                                                    participantIsCurrentUser(
                                                        participant,
                                                    )
                                                "
                                            >
                                                ({{ t('economy.detail.you') }})
                                            </template>
                                        </p>
                                        <Badge
                                            v-if="
                                                participantIsPayer(participant)
                                            "
                                            variant="accent"
                                            class="shrink-0 px-1.5 py-0.5 text-caption"
                                        >
                                            {{
                                                t(
                                                    'economy.detail.participantPaid',
                                                )
                                            }}
                                        </Badge>
                                    </div>
                                    <p
                                        class="truncate font-caption text-caption text-muted-foreground"
                                    >
                                        <template
                                            v-if="
                                                participantContact(participant)
                                            "
                                        >
                                            {{
                                                participantContact(participant)
                                            }}
                                            ·
                                        </template>
                                        {{ participantSplitLabel(participant) }}
                                        <template
                                            v-if="
                                                participantSettlementLabel(
                                                    participant,
                                                )
                                            "
                                        >
                                            ·
                                            {{
                                                participantSettlementLabel(
                                                    participant,
                                                )
                                            }}
                                        </template>
                                    </p>
                                </div>
                            </div>
                            <span
                                class="shrink-0 font-code text-label-md text-foreground tabular-nums"
                            >
                                {{
                                    formatMoney(
                                        participantAmountMinor(participant),
                                        transaction.currency,
                                    )
                                }}
                            </span>
                        </li>
                    </ul>

                    <div
                        v-if="participantsModeKey === 'mixed'"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-2"
                    >
                        <span
                            class="font-caption text-caption text-muted-foreground tabular-nums"
                        >
                            {{
                                t('economy.ui.splitMixedSummary', {
                                    fixed: (
                                        mixedFixTotals.fixedMinor / 100
                                    ).toFixed(2),
                                    variable: (
                                        mixedFixTotals.remainderMinor / 100
                                    ).toFixed(2),
                                    currency: transaction.currency,
                                })
                            }}
                        </span>
                        <span
                            class="font-caption text-caption text-primary tabular-nums"
                        >
                            {{
                                t('economy.ui.splitMixedDistributed', {
                                    allocated: (
                                        (mixedFixTotals.fixedMinor +
                                            mixedFixTotals.remainderMinor) /
                                        100
                                    ).toFixed(2),
                                    total: (amountMinor / 100).toFixed(2),
                                    currency: transaction.currency,
                                })
                            }}
                        </span>
                    </div>
                </Card>

                <Card v-if="transaction.items?.length" class="gap-3 p-5">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.transaction.items') }} ({{
                            transaction.items.length
                        }})
                    </h2>
                    <Table>
                        <TableHeader>
                            <TableRow class="border-b border-border">
                                <TableHead
                                    class="px-3 py-1 font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.itemsConcept') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.unitShort') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.unitPrice') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.ui.subtotal') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.ui.total') }}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody class="divide-y divide-border">
                            <TableRow
                                v-for="item in transaction.items"
                                :key="item.id ?? item.name"
                            >
                                <TableCell
                                    class="px-3 py-2.5 font-label text-label-md text-foreground"
                                >
                                    {{ item.name }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right tabular-nums"
                                >
                                    {{ item.quantity }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            item.unit_amount_minor ??
                                                minorFromString(
                                                    item.unit_amount,
                                                ),
                                            transaction.currency,
                                        )
                                    }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            item.subtotal_minor ??
                                                minorFromString(item.subtotal),
                                            transaction.currency,
                                        )
                                    }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right font-code text-label-md tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            item.total_minor ??
                                                minorFromString(item.total),
                                            transaction.currency,
                                        )
                                    }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </Card>

                <Card v-if="transaction.taxes?.length" class="gap-3 p-5">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.transaction.taxes') }} ({{
                            transaction.taxes.length
                        }})
                    </h2>
                    <Table>
                        <TableHeader>
                            <TableRow class="border-b border-border">
                                <TableHead
                                    class="px-3 py-1 font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.ui.tax') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.taxPercent') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.taxBase') }}
                                </TableHead>
                                <TableHead
                                    class="px-3 py-1 text-right font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.detail.taxAmountShort') }}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody class="divide-y divide-border">
                            <TableRow
                                v-for="tax in transaction.taxes"
                                :key="tax.id ?? tax.name"
                            >
                                <TableCell
                                    class="px-3 py-2.5 font-label text-label-md text-foreground"
                                >
                                    {{ tax.name }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right tabular-nums"
                                >
                                    {{ Number(tax.rate).toFixed(2) }}%
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            tax.taxable_base_minor ??
                                                minorFromString(
                                                    tax.taxable_base,
                                                ),
                                            transaction.currency,
                                        )
                                    }}
                                </TableCell>
                                <TableCell
                                    class="px-3 py-2.5 text-right font-code text-label-md tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            tax.amount_minor ??
                                                minorFromString(
                                                    tax.tax_amount ??
                                                        tax.amount,
                                                ),
                                            transaction.currency,
                                        )
                                    }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </Card>
            </section>
        </main>
    </div>

    <AlertDialog v-model:open="confirmDelete">
        <AlertDialogContent class="gap-5 p-6 sm:max-w-md">
            <div class="flex items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-destructive/15 text-destructive"
                >
                    <AlertTriangle class="size-5" aria-hidden="true" />
                </div>
                <AlertDialogHeader class="flex-1 gap-1 text-left">
                    <AlertDialogTitle>
                        {{ t('economy.transaction.deleteDialogTitle') }}
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {{ deleteDescription }}
                    </AlertDialogDescription>
                </AlertDialogHeader>
            </div>
            <AlertDialogFooter class="border-t border-border pt-3">
                <AlertDialogCancel variant="outline" class="h-10 px-4">
                    {{ t('economy.ui.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    class="h-10 bg-destructive px-4 text-destructive-foreground hover:bg-destructive hover:opacity-90"
                    @click="destroy"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    {{ t('economy.transaction.deleteDialogConfirm') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
