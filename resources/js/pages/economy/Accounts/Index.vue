<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Coins,
    Landmark,
    Pencil,
    PiggyBank,
    Plus,
    Trash2,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, ref, watch, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    currencyLabel,
    formatCurrencyAmount,
} from '@/components/economy/format';
import type {
    CryptoAsset,
    EconomicAccount,
    PaymentMethod,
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
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MultiSelect } from '@/components/ui/multi-select';
import type { MultiSelectOption } from '@/components/ui/multi-select';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAuthorization } from '@/composables/useAuthorization';

type AccountScope = 'personal' | 'common';

const { t, locale } = useI18n();
const { can } = useAuthorization();

const props = defineProps<{
    household: { id: string; name: string } | null;
    accounts: EconomicAccount[];
    payment_methods?: PaymentMethod[];
    paymentMethods?: PaymentMethod[];
    crypto_assets?: CryptoAsset[];
    cryptoAssets?: CryptoAsset[];
    can_manage_household: boolean;
    totals: {
        balance_minor: number;
        accounts_count: number;
    };
}>();

const paymentMethods = computed<PaymentMethod[]>(
    () => props.payment_methods ?? props.paymentMethods ?? [],
);

const isHouseholdContext = computed(() => props.household !== null);

const storeUrl = computed(() =>
    props.household
        ? `/households/${props.household.id}/economy/accounts`
        : '/economy/me/accounts',
);

const updateUrl = (accountId: string): string =>
    props.household
        ? `/households/${props.household.id}/economy/accounts/${accountId}`
        : `/economy/me/accounts/${accountId}`;

const destroyUrl = (accountId: string): string => updateUrl(accountId);

const storePermission = computed(() =>
    props.household
        ? 'households.economy.accounts.store'
        : 'economy.me.accounts.store',
);
const updatePermission = computed(() =>
    props.household
        ? 'households.economy.accounts.update'
        : 'economy.me.accounts.update',
);
const destroyPermission = computed(() =>
    props.household
        ? 'households.economy.accounts.destroy'
        : 'economy.me.accounts.destroy',
);

const canCreate = computed(() => can(storePermission.value));

const supportedCurrencies = ['EUR', 'USD', 'GBP'];

function isCommonAccount(account: EconomicAccount): boolean {
    return (
        Boolean(account.is_household_common) ||
        account.scope === 'common' ||
        account.scope === 'household' ||
        Boolean(account.household_id)
    );
}

function canManageAccount(account: EconomicAccount): boolean {
    if (!can(updatePermission.value)) {
        return false;
    }

    return isCommonAccount(account) ? props.can_manage_household : true;
}

function canDeleteAccount(account: EconomicAccount): boolean {
    if (!can(destroyPermission.value)) {
        return false;
    }

    return isCommonAccount(account) ? props.can_manage_household : true;
}

function accountIcon(account: EconomicAccount): Component {
    if (account.crypto_asset_id) {
        return Coins;
    }

    if (account.icon === 'piggy-bank') {
        return PiggyBank;
    }

    if (account.icon === 'wallet') {
        return Wallet;
    }

    return isCommonAccount(account) ? Landmark : Wallet;
}

function accountScopeLabel(account: EconomicAccount): string {
    if (isCommonAccount(account)) {
        return t('economy.accounts.scopeCommonLabel', {
            household: props.household?.name ?? '',
        });
    }

    return t('economy.accounts.scopePersonalLabel');
}

function formatBalance(account: EconomicAccount): string {
    return formatCurrencyAmount(
        account.balance_minor ?? 0,
        account.currency,
        String(locale.value),
        account.decimal_places ?? 2,
    );
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: props.household
            ? [
                  {
                      title: 'economy.title',
                      href: `/households/${props.household.id}/economy`,
                  },
                  {
                      title: 'economy.accounts.pageTitle',
                      href: `/households/${props.household.id}/economy/accounts`,
                  },
              ]
            : [
                  {
                      title: 'economy.myEconomy',
                      href: '/economy/me',
                  },
                  {
                      title: 'economy.accounts.pageTitle',
                      href: '/economy/me/accounts',
                  },
              ],
    });
});

const methodOptions = computed<MultiSelectOption[]>(() => {
    const options = paymentMethods.value.map((method): MultiSelectOption => {
        const personal = method.origin === 'personal' || !method.is_global;

        return {
            value: method.id,
            label: method.name,
            description:
                method.kind_label ??
                t(`economy.paymentMethods.kinds.${method.kind}`),
            group: personal
                ? t('economy.paymentMethods.originPersonal')
                : t('economy.paymentMethods.originGlobal'),
        };
    });

    return [...options].sort((left, right) => {
        const leftPersonal =
            left.group === t('economy.paymentMethods.originPersonal');
        const rightPersonal =
            right.group === t('economy.paymentMethods.originPersonal');

        if (leftPersonal === rightPersonal) {
            return 0;
        }

        return leftPersonal ? -1 : 1;
    });
});

const modalOpen = ref(false);
const editingAccount = ref<EconomicAccount | null>(null);

const form = useForm({
    name: '',
    scope: 'personal' as AccountScope,
    currency: 'EUR',
    initial_balance: '0.00',
    decimal_places: '2',
    crypto_asset_id: '',
    initial_balance_at: '',
    icon: '',
    color: '#6366F1',
    last_four_digits: '',
    include_in_totals: true,
    payment_method_ids: [] as string[],
});

const availableCryptoAssets = computed<CryptoAsset[]>(
    () => props.crypto_assets ?? props.cryptoAssets ?? [],
);

const isCrypto = computed(() =>
    paymentMethods.value.some(
        (method) =>
            form.payment_method_ids.includes(method.id) &&
            method.kind === 'crypto',
    ),
);

const currencyOptions = computed<string[]>(() =>
    supportedCurrencies.includes(form.currency)
        ? supportedCurrencies
        : [...supportedCurrencies, form.currency],
);

function selectCryptoAsset(assetId: string): void {
    form.crypto_asset_id = assetId;

    const asset = availableCryptoAssets.value.find(
        (candidate) => candidate.id === assetId,
    );

    if (asset) {
        form.currency = asset.symbol;
        form.decimal_places = String(asset.decimal_places);
    }

    form.clearErrors('crypto_asset_id', 'currency');
}

watch(isCrypto, (crypto) => {
    if (!crypto) {
        form.crypto_asset_id = '';
        form.clearErrors('crypto_asset_id');
    }
});

const isEditing = computed(() => editingAccount.value !== null);

const isEditingCommon = computed(() =>
    editingAccount.value ? isCommonAccount(editingAccount.value) : false,
);

function minorToDecimal(minor: number, decimalPlaces: number): string {
    return (minor / 10 ** decimalPlaces).toFixed(decimalPlaces);
}

function defaultScope(): AccountScope {
    if (!props.household) {
        return 'personal';
    }

    return props.can_manage_household ? 'common' : 'personal';
}

function openCreateModal(): void {
    editingAccount.value = null;
    form.clearErrors();
    form.name = '';
    form.scope = defaultScope();
    form.currency = 'EUR';
    form.initial_balance = '0.00';
    form.decimal_places = '2';
    form.crypto_asset_id = '';
    form.initial_balance_at = '';
    form.icon = '';
    form.color = '#6366F1';
    form.last_four_digits = '';
    form.include_in_totals = true;
    form.payment_method_ids = [];
    modalOpen.value = true;
}

function openEditModal(account: EconomicAccount): void {
    editingAccount.value = account;
    form.clearErrors();
    form.name = account.name;
    form.scope = isCommonAccount(account) ? 'common' : 'personal';
    form.currency = account.currency;
    form.initial_balance = minorToDecimal(
        account.initial_balance_minor ?? 0,
        account.decimal_places ?? 2,
    );
    form.decimal_places = String(account.decimal_places ?? 2);
    form.crypto_asset_id = account.crypto_asset_id ?? '';
    form.initial_balance_at = account.initial_balance_at ?? '';
    form.icon = account.icon ?? '';
    form.color = account.color ?? '#6366F1';
    form.last_four_digits = account.last_four_digits ?? '';
    form.include_in_totals = account.include_in_totals ?? true;
    form.payment_method_ids = (account.payment_methods ?? []).map(
        (method) => method.id,
    );
    modalOpen.value = true;
}

function closeModal(): void {
    modalOpen.value = false;
}

function submitForm(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            editingAccount.value = null;
            form.reset();
        },
    };

    if (editingAccount.value) {
        form.put(updateUrl(editingAccount.value.id), options);

        return;
    }

    form.post(storeUrl.value, options);
}

const deleteDialogOpen = ref(false);
const deletingAccount = ref<EconomicAccount | null>(null);
const deleting = ref(false);

function openDeleteModal(account: EconomicAccount): void {
    deletingAccount.value = account;
    deleteDialogOpen.value = true;
}

function confirmDelete(): void {
    if (!deletingAccount.value) {
        return;
    }

    deleting.value = true;

    form.delete(destroyUrl(deletingAccount.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteDialogOpen.value = false;
            deletingAccount.value = null;
        },
    });
}

const scopeHint = computed(() =>
    form.scope === 'common'
        ? t('economy.accounts.scopeCommonHint')
        : t('economy.accounts.scopePersonalHint'),
);
</script>

<template>
    <Head :title="t('economy.accounts.pageTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b border-border bg-card px-4 py-5 sm:px-8"
        >
            <div class="flex min-w-0 flex-col gap-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('economy.accounts.pageTitle') }}
                    </h1>
                    <span
                        class="inline-flex shrink-0 items-center rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground tabular-nums"
                    >
                        {{
                            t('economy.accounts.accountsCountLabel', {
                                count: totals.accounts_count,
                            })
                        }}
                    </span>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('economy.accounts.pageDescription') }}
                </p>
            </div>
            <Button
                v-if="canCreate"
                type="button"
                class="shrink-0"
                @click="openCreateModal"
            >
                <Plus aria-hidden="true" />
                {{ t('economy.accounts.create') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <section
                v-if="accounts.length > 0"
                class="flex flex-col overflow-hidden rounded-lg border border-border bg-card"
            >
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr
                                class="border-b border-border bg-secondary text-muted-foreground"
                            >
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{ t('economy.accounts.columns.account') }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{ t('economy.accounts.columns.scope') }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{ t('economy.accounts.columns.currency') }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{ t('economy.accounts.columns.methods') }}
                                </th>
                                <th
                                    class="px-5 py-3 text-right font-label text-label-md"
                                >
                                    {{ t('economy.accounts.columns.balance') }}
                                </th>
                                <th
                                    class="px-5 py-3 text-right font-label text-label-md"
                                >
                                    {{ t('economy.accounts.columns.actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="account in accounts"
                                :key="account.id"
                                class="transition-colors hover:bg-secondary/50"
                            >
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                        >
                                            <component
                                                :is="accountIcon(account)"
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="font-label text-label-md text-foreground"
                                            >
                                                {{ account.name }}
                                            </span>
                                            <span
                                                v-if="account.crypto_asset_id"
                                                class="rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                            >
                                                {{
                                                    t(
                                                        'economy.accounts.cryptoBadge',
                                                    )
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 font-caption text-caption whitespace-nowrap"
                                        :class="
                                            isCommonAccount(account)
                                                ? 'bg-secondary text-secondary-foreground'
                                                : 'bg-accent text-accent-foreground'
                                        "
                                    >
                                        {{ accountScopeLabel(account) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="font-code text-code text-muted-foreground"
                                    >
                                        {{ account.currency }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div
                                        class="flex flex-wrap items-center gap-1.5"
                                    >
                                        <span
                                            v-for="method in account.payment_methods ??
                                            []"
                                            :key="method.id"
                                            class="rounded-md bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                        >
                                            {{ method.name }}
                                        </span>
                                        <span
                                            v-if="
                                                (account.payment_methods ?? [])
                                                    .length === 0
                                            "
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            —
                                        </span>
                                    </div>
                                </td>
                                <td
                                    class="px-5 py-3.5 text-right whitespace-nowrap"
                                >
                                    <span
                                        class="font-code text-label-md text-foreground tabular-nums"
                                    >
                                        {{ formatBalance(account) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            v-if="canManageAccount(account)"
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            :title="t('economy.ui.edit')"
                                            :aria-label="`${t('economy.ui.edit')} ${account.name}`"
                                            @click="openEditModal(account)"
                                        >
                                            <Pencil aria-hidden="true" />
                                        </Button>
                                        <Button
                                            v-if="canDeleteAccount(account)"
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            :title="t('economy.ui.delete')"
                                            :aria-label="`${t('economy.ui.delete')} ${account.name}`"
                                            @click="openDeleteModal(account)"
                                        >
                                            <Trash2 aria-hidden="true" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                v-else
                class="flex flex-col items-center justify-center gap-4 rounded-lg border border-border bg-card p-12 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <Landmark class="size-6" aria-hidden="true" />
                </div>
                <div class="flex max-w-md flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.accounts.emptyStateTitle') }}
                    </h2>
                    <p
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ t('economy.accounts.emptyStateDescription') }}
                    </p>
                </div>
                <Button v-if="canCreate" type="button" @click="openCreateModal">
                    <Plus aria-hidden="true" />
                    {{ t('economy.accounts.create') }}
                </Button>
            </section>
        </main>
    </div>

    <Dialog v-model:open="modalOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? t('economy.accounts.editTitle')
                            : t('economy.accounts.createTitle')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submitForm">
                <div
                    v-if="form.hasErrors"
                    class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 font-caption text-caption text-destructive"
                    role="alert"
                >
                    <ul class="list-disc pl-4">
                        <li
                            v-for="(message, field) in form.errors"
                            :key="field"
                        >
                            {{ message }}
                        </li>
                    </ul>
                </div>
                <div class="flex flex-col gap-1.5">
                    <Label for="account-name">
                        {{ t('economy.accounts.form.nameLabel') }}
                    </Label>
                    <Input
                        id="account-name"
                        v-model="form.name"
                        required
                        :placeholder="
                            t('economy.accounts.form.namePlaceholder')
                        "
                        :aria-invalid="Boolean(form.errors.name)"
                    />
                    <p
                        v-if="form.errors.name"
                        class="font-caption text-caption text-destructive"
                    >
                        {{ form.errors.name }}
                    </p>
                </div>

                <div
                    class="grid gap-4"
                    :class="isHouseholdContext ? 'sm:grid-cols-2' : ''"
                >
                    <div
                        v-if="isHouseholdContext"
                        class="flex flex-col gap-1.5"
                    >
                        <Label for="account-scope">
                            {{ t('economy.accounts.form.scopeLabel') }}
                        </Label>
                        <Select
                            v-model="form.scope"
                            :disabled="isEditingCommon && !can_manage_household"
                        >
                            <SelectTrigger id="account-scope">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem
                                        value="common"
                                        :disabled="!can_manage_household"
                                    >
                                        {{
                                            t(
                                                'economy.accounts.form.scopeCommonOption',
                                                {
                                                    household:
                                                        household?.name ?? '',
                                                },
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem value="personal">
                                        {{
                                            t(
                                                'economy.accounts.form.scopePersonalOption',
                                            )
                                        }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ scopeHint }}
                        </p>
                        <p
                            v-if="form.errors.scope"
                            class="font-caption text-caption text-destructive"
                        >
                            {{ form.errors.scope }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="account-currency">
                            {{ t('economy.accounts.form.currencyLabel') }}
                        </Label>
                        <Select v-model="form.currency">
                            <SelectTrigger id="account-currency">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem
                                        v-for="code in currencyOptions"
                                        :key="code"
                                        :value="code"
                                    >
                                        {{ currencyLabel(code) }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="form.errors.currency"
                            class="font-caption text-caption text-destructive"
                        >
                            {{ form.errors.currency }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="account-initial-balance">
                        {{ t('economy.accounts.form.initialBalanceLabel') }}
                    </Label>
                    <Input
                        id="account-initial-balance"
                        v-model="form.initial_balance"
                        type="number"
                        step="0.01"
                        class="font-code tabular-nums"
                        :aria-invalid="Boolean(form.errors.initial_balance)"
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('economy.accounts.form.initialBalanceHelp') }}
                    </p>
                    <p
                        v-if="form.errors.initial_balance"
                        class="font-caption text-caption text-destructive"
                    >
                        {{ form.errors.initial_balance }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="account-methods">
                        {{ t('economy.accounts.form.methodsLabel') }}
                    </Label>
                    <MultiSelect
                        id="account-methods"
                        v-model="form.payment_method_ids"
                        :options="methodOptions"
                        :placeholder="
                            t('economy.accounts.form.methodsPlaceholder')
                        "
                        :search-placeholder="
                            t('economy.accounts.form.methodsSearch')
                        "
                        :empty-text="t('economy.accounts.form.methodsEmpty')"
                        :invalid="Boolean(form.errors.payment_method_ids)"
                    />
                    <p
                        v-if="form.errors.payment_method_ids"
                        class="font-caption text-caption text-destructive"
                    >
                        {{ form.errors.payment_method_ids }}
                    </p>
                </div>

                <div v-if="isCrypto" class="flex flex-col gap-1.5">
                    <Label for="account-crypto-asset">
                        {{ t('economy.account.cryptoAsset') }}
                    </Label>
                    <Select
                        :model-value="form.crypto_asset_id"
                        @update:model-value="
                            (value) => selectCryptoAsset(String(value))
                        "
                    >
                        <SelectTrigger
                            id="account-crypto-asset"
                            :aria-invalid="Boolean(form.errors.crypto_asset_id)"
                        >
                            <SelectValue
                                :placeholder="t('economy.account.selectAsset')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="asset in availableCryptoAssets"
                                    :key="asset.id"
                                    :value="asset.id"
                                >
                                    {{ asset.symbol }} — {{ asset.name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('economy.accounts.cryptoNotice') }}
                    </p>
                    <p
                        v-if="form.errors.crypto_asset_id"
                        class="font-caption text-caption text-destructive"
                    >
                        {{ form.errors.crypto_asset_id }}
                    </p>
                </div>

                <DialogFooter class="gap-2 border-t border-border pt-3">
                    <Button type="button" variant="outline" @click="closeModal">
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('common.actions.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <AlertDialog
        :open="deleteDialogOpen"
        @update:open="deleteDialogOpen = $event"
    >
        <AlertDialogContent class="gap-4 p-6">
            <AlertDialogHeader class="gap-1">
                <AlertDialogTitle>
                    {{ t('economy.accounts.deleteTitle') }}
                </AlertDialogTitle>
                <AlertDialogDescription>
                    {{ t('economy.accounts.deleteDetail') }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter class="gap-2">
                <AlertDialogCancel variant="outline" :disabled="deleting">
                    {{ t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    class="bg-primary text-primary-foreground hover:bg-primary-hover"
                    :disabled="deleting"
                    @click.prevent="confirmDelete"
                >
                    {{ t('economy.accounts.deleteConfirm') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
