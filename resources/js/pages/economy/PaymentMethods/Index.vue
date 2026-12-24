<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    CircleDot,
    Coins,
    CreditCard,
    FileText,
    Landmark,
    Pencil,
    Plus,
    Trash2,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type {
    PaymentMethod,
    PaymentMethodKind,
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
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAuthorization } from '@/composables/useAuthorization';

const { t } = useI18n();
const { can } = useAuthorization();

const props = defineProps<{
    payment_methods?: PaymentMethod[];
    paymentMethods?: PaymentMethod[];
}>();

const methods = computed<PaymentMethod[]>(
    () => props.payment_methods ?? props.paymentMethods ?? [],
);

setLayoutProps({
    breadcrumbs: [
        { title: 'economy.myEconomy', href: '/economy/me' },
        {
            title: 'economy.paymentMethods.title',
            href: '/economy/me/payment-methods',
        },
    ],
});

const kinds: PaymentMethodKind[] = [
    'cash',
    'card',
    'bank_transfer',
    'digital_wallet',
    'crypto',
    'cheque',
    'other',
];

const kindIcons: Record<PaymentMethodKind, Component> = {
    cash: Banknote,
    card: CreditCard,
    bank_transfer: Landmark,
    digital_wallet: Wallet,
    crypto: Coins,
    cheque: FileText,
    other: CircleDot,
};

const canCreate = computed(() => can('economy.me.payment-methods.store'));
const canUpdate = computed(() => can('economy.me.payment-methods.update'));
const canDestroy = computed(() => can('economy.me.payment-methods.destroy'));

function isGlobal(method: PaymentMethod): boolean {
    return method.origin === 'global' || method.is_global === true;
}

function kindLabel(method: PaymentMethod): string {
    return (
        method.kind_label ?? t(`economy.paymentMethods.kinds.${method.kind}`)
    );
}

function usageCount(method: PaymentMethod): number {
    return method.usage_count ?? method.accounts_count ?? 0;
}

function usageLabel(method: PaymentMethod): string {
    const count = usageCount(method);

    if (count === 0) {
        return t('economy.paymentMethods.unused');
    }

    return t('economy.paymentMethods.accountsUsage', { count });
}

const modalOpen = ref(false);
const editingMethod = ref<PaymentMethod | null>(null);

const form = useForm({
    name: '',
    kind: 'card' as PaymentMethodKind,
    icon: '' as string | null,
    color: '#9E9E9E',
    is_active: true,
    sort_order: 0,
});

const isEditing = computed(() => editingMethod.value !== null);

function openCreateModal(): void {
    editingMethod.value = null;
    form.clearErrors();
    form.name = '';
    form.kind = 'card';
    form.icon = '';
    form.color = '#9E9E9E';
    form.is_active = true;
    form.sort_order = 0;
    modalOpen.value = true;
}

function openEditModal(method: PaymentMethod): void {
    editingMethod.value = method;
    form.clearErrors();
    form.name = method.name;
    form.kind = method.kind;
    form.icon = method.icon ?? '';
    form.color = method.color ?? '#9E9E9E';
    form.is_active = method.is_active ?? true;
    form.sort_order = method.sort_order ?? 0;
    modalOpen.value = true;
}

function submitForm(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            editingMethod.value = null;
            form.reset();
        },
    };

    if (editingMethod.value) {
        form.put(
            `/economy/me/payment-methods/${editingMethod.value.id}`,
            options,
        );

        return;
    }

    form.post('/economy/me/payment-methods', options);
}

const deleteDialogOpen = ref(false);
const deletingMethod = ref<PaymentMethod | null>(null);
const deleting = ref(false);

function openDeleteModal(method: PaymentMethod): void {
    if (usageCount(method) > 0) {
        return;
    }

    deletingMethod.value = method;
    deleteDialogOpen.value = true;
}

function confirmDelete(): void {
    if (!deletingMethod.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/economy/me/payment-methods/${deletingMethod.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteDialogOpen.value = false;
            deletingMethod.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('economy.paymentMethods.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b border-border bg-card px-4 py-5 sm:px-8"
        >
            <div class="flex min-w-0 flex-col gap-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('economy.paymentMethods.title') }}
                    </h1>
                    <span
                        class="inline-flex shrink-0 items-center rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground tabular-nums"
                    >
                        {{
                            t('economy.paymentMethods.count', {
                                count: methods.length,
                            })
                        }}
                    </span>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('economy.paymentMethods.pageDescription') }}
                </p>
            </div>
            <Button
                v-if="canCreate"
                type="button"
                class="shrink-0"
                @click="openCreateModal"
            >
                <Plus aria-hidden="true" />
                {{ t('economy.paymentMethods.create') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <section
                v-if="methods.length > 0"
                class="flex flex-col overflow-hidden rounded-lg border border-border bg-card"
            >
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr
                                class="border-b border-border bg-secondary text-muted-foreground"
                            >
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{
                                        t('economy.paymentMethods.columns.name')
                                    }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{
                                        t('economy.paymentMethods.columns.kind')
                                    }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{
                                        t('economy.paymentMethods.columns.slug')
                                    }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{
                                        t(
                                            'economy.paymentMethods.columns.origin',
                                        )
                                    }}
                                </th>
                                <th class="px-5 py-3 font-label text-label-md">
                                    {{
                                        t(
                                            'economy.paymentMethods.columns.accounts',
                                        )
                                    }}
                                </th>
                                <th
                                    class="px-5 py-3 text-right font-label text-label-md"
                                >
                                    {{
                                        t(
                                            'economy.paymentMethods.columns.actions',
                                        )
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="method in methods"
                                :key="method.id"
                                class="transition-colors hover:bg-secondary/50"
                            >
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                            :class="
                                                method.kind === 'other'
                                                    ? 'text-muted-foreground'
                                                    : ''
                                            "
                                        >
                                            <component
                                                :is="kindIcons[method.kind]"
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
                                                {{ method.name }}
                                            </span>
                                            <span
                                                v-if="method.kind === 'crypto'"
                                                class="rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                            >
                                                {{
                                                    t(
                                                        'economy.paymentMethods.cryptoBadge',
                                                    )
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="font-body text-body-sm text-foreground"
                                    >
                                        {{ kindLabel(method) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="font-code text-code text-muted-foreground"
                                    >
                                        {{ method.slug ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 font-caption text-caption whitespace-nowrap"
                                        :class="
                                            isGlobal(method)
                                                ? 'bg-secondary text-secondary-foreground'
                                                : 'bg-accent text-accent-foreground'
                                        "
                                    >
                                        {{
                                            isGlobal(method)
                                                ? t(
                                                      'economy.paymentMethods.originGlobal',
                                                  )
                                                : t(
                                                      'economy.paymentMethods.originPersonal',
                                                  )
                                        }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="font-body text-body-sm tabular-nums"
                                        :class="
                                            usageCount(method) === 0
                                                ? 'text-muted-foreground'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ usageLabel(method) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <span
                                        v-if="isGlobal(method)"
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('economy.paymentMethods.system') }}
                                    </span>
                                    <div
                                        v-else
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            v-if="canUpdate"
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            :title="t('economy.ui.edit')"
                                            :aria-label="`${t('economy.ui.edit')} ${method.name}`"
                                            @click="openEditModal(method)"
                                        >
                                            <Pencil aria-hidden="true" />
                                        </Button>
                                        <Button
                                            v-if="canDestroy"
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            :disabled="usageCount(method) > 0"
                                            :title="
                                                usageCount(method) > 0
                                                    ? t(
                                                          'economy.paymentMethods.inUseTitle',
                                                          {
                                                              count: usageCount(
                                                                  method,
                                                              ),
                                                          },
                                                      )
                                                    : t('economy.ui.delete')
                                            "
                                            :aria-label="`${t('economy.ui.delete')} ${method.name}`"
                                            @click="openDeleteModal(method)"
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
                    <CreditCard class="size-6" aria-hidden="true" />
                </div>
                <div class="flex max-w-md flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.paymentMethods.emptyStateTitle') }}
                    </h2>
                    <p
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ t('economy.paymentMethods.emptyStateDescription') }}
                    </p>
                </div>
                <Button v-if="canCreate" type="button" @click="openCreateModal">
                    <Plus aria-hidden="true" />
                    {{ t('economy.paymentMethods.create') }}
                </Button>
            </section>
        </main>
    </div>

    <Dialog v-model:open="modalOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? t('economy.paymentMethods.editTitle')
                            : t('economy.paymentMethods.createTitleModal')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submitForm">
                <div class="flex flex-col gap-1.5">
                    <Label for="method-name">
                        {{ t('economy.accounts.form.nameLabel') }}
                    </Label>
                    <Input
                        id="method-name"
                        v-model="form.name"
                        required
                        :placeholder="
                            t('economy.paymentMethods.namePlaceholder')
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

                <div class="flex flex-col gap-1.5">
                    <Label for="method-kind">
                        {{ t('economy.paymentMethods.kindLabel') }}
                    </Label>
                    <Select v-model="form.kind">
                        <SelectTrigger id="method-kind">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="kind in kinds"
                                    :key="kind"
                                    :value="kind"
                                >
                                    {{
                                        t(
                                            `economy.paymentMethods.kinds.${kind}`,
                                        )
                                    }}
                                    ({{ kind }})
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="form.errors.kind"
                        class="font-caption text-caption text-destructive"
                    >
                        {{ form.errors.kind }}
                    </p>
                </div>

                <div
                    v-if="form.kind === 'crypto'"
                    class="flex items-start gap-2 rounded-md border border-border bg-secondary px-3 py-2.5"
                >
                    <Coins
                        class="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <p
                        class="font-caption text-caption text-pretty text-foreground"
                    >
                        {{ t('economy.paymentMethods.cryptoHint') }}
                    </p>
                </div>

                <DialogFooter class="gap-2 border-t border-border pt-3">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="modalOpen = false"
                    >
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
                    {{ t('economy.paymentMethods.deleteTitle') }}
                </AlertDialogTitle>
                <AlertDialogDescription>
                    {{ t('economy.paymentMethods.deleteModalDetail') }}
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
