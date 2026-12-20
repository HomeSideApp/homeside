<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Ban,
    Pause,
    Pencil,
    Play,
    Plus,
    ShieldCheck,
    Trash2,
} from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import DataTable from '@/components/DataTable.vue';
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAuthorization } from '@/composables/useAuthorization';
import { users as usersIndex } from '@/routes/admin';
import {
    create as createUser,
    edit as editUser,
    suspend as suspendUser,
    unsuspend as unsuspendUser,
    block as blockUser,
    unblock as unblockUser,
    deleteMethod as deleteUser,
    deleteAndBlock as deleteAndBlockUser,
} from '@/routes/admin/users';
import type { Paginated } from '@/types';

interface User {
    id: string;
    name: string;
    email: string;
    roles: Array<{ name: string }>;
    created_at: string;
    approval_status: string;
    account_status: string;
    external_providers: string[];
    google_connected: boolean;
}

const props = defineProps<{
    roles: Array<{ name: string; slug: string }>;
    pendingCount: number;
    users: Paginated<User>;
    filters: {
        search?: string;
        perPage?: number;
        approval?: string;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Usuarios', href: '/admin/users' }] },
});

const { t, locale } = useI18n();
const { can } = useAuthorization();

const columnHelper = createColumnHelper<any, User>();

function approvalLabel(status: string): string {
    if (status === 'pending') {
        return t('admin.users.status.pending');
    }

    if (status === 'rejected') {
        return t('admin.users.status.rejected');
    }

    return t('admin.users.status.approved');
}

function formatCreated(value: string): string {
    return new Intl.DateTimeFormat(locale.value, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(new Date(value));
}

const columns: ColumnDef<any, User, any>[] = [
    columnHelper.accessor('name', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    class: 'h-auto gap-0.5 px-0 py-0 font-label text-label-md text-foreground hover:bg-transparent has-[>svg]:px-0',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.name'),
                    h(ArrowUpDown, { class: 'size-3.5' }),
                ],
            ),
        cell: ({ row }) => {
            const name = row.getValue('name') as string;

            return h('div', { class: 'flex items-center gap-2.5' }, [
                h(
                    'div',
                    {
                        class: 'w-8 h-8 rounded-full bg-secondary text-secondary-foreground flex items-center justify-center shrink-0',
                    },
                    [
                        h(
                            'span',
                            { class: 'font-caption text-caption' },
                            name.charAt(0).toUpperCase(),
                        ),
                    ],
                ),
                h(
                    'span',
                    {
                        class: 'max-w-[150px] truncate font-label text-label-md text-foreground',
                    },
                    name,
                ),
            ]);
        },
    }),
    columnHelper.accessor('email', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    class: 'h-auto gap-0.5 px-0 py-0 font-label text-label-md text-foreground hover:bg-transparent has-[>svg]:px-0',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.email'),
                    h(ArrowUpDown, { class: 'size-3.5' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'div',
                {
                    class: 'max-w-[160px] truncate text-body-sm text-muted-foreground lowercase',
                },
                row.getValue('email'),
            ),
    }),
    columnHelper.accessor('external_providers', {
        header: () => t('admin.users.provider'),
        cell: ({ row }) => {
            const providers = row.original.external_providers;

            return h(
                'div',
                { class: 'flex flex-wrap gap-1' },
                providers.length
                    ? providers.map((provider) =>
                          h(
                              Badge,
                              { variant: 'secondary', class: 'text-xs' },
                              () =>
                                  provider === 'google' ? 'Google' : provider,
                          ),
                      )
                    : h(Badge, { variant: 'secondary', class: 'text-xs' }, () =>
                          t('admin.users.providerLocal'),
                      ),
            );
        },
    }),
    columnHelper.accessor('roles', {
        header: () => t('admin.users.roles'),
        cell: ({ row }) => {
            const roles = row.getValue('roles') as Array<{ name: string }>;

            return h(
                'div',
                { class: 'flex flex-wrap gap-1' },
                roles.length
                    ? roles.map((role) =>
                          h(
                              Badge,
                              { variant: 'secondary', class: 'text-xs' },
                              () => role.name,
                          ),
                      )
                    : h(
                          Badge,
                          {
                              variant: 'secondary',
                              class: 'bg-muted text-muted-foreground',
                          },
                          () => t('admin.users.noRole'),
                      ),
            );
        },
    }),
    columnHelper.accessor('approval_status', {
        header: () => t('admin.users.statusLabel'),
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap items-center gap-1' }, [
                h(
                    Badge,
                    {
                        variant: 'secondary',
                        class:
                            row.original.approval_status === 'approved'
                                ? 'bg-accent text-accent-foreground'
                                : row.original.approval_status === 'rejected'
                                  ? 'bg-destructive text-destructive-foreground'
                                  : 'bg-secondary text-secondary-foreground',
                    },
                    () => approvalLabel(row.original.approval_status),
                ),
                ...(row.original.account_status !== 'active'
                    ? [
                          h(
                              Badge,
                              {
                                  variant: 'destructive',
                                  class: 'text-xs',
                              },
                              () =>
                                  row.original.account_status === 'suspended'
                                      ? t('admin.users.status.suspended')
                                      : t('admin.users.status.blocked'),
                          ),
                      ]
                    : []),
            ]),
    }),
    columnHelper.accessor('created_at', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    class: 'h-auto gap-0.5 px-0 py-0 font-label text-label-md text-foreground hover:bg-transparent has-[>svg]:px-0',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.created'),
                    h(ArrowUpDown, { class: 'size-3.5' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'font-caption text-caption text-muted-foreground tabular-nums',
                },
                formatCreated(row.getValue('created_at') as string),
            ),
    }),
    columnHelper.display({
        id: 'actions',
        enableHiding: false,
        header: () =>
            h('div', { class: 'text-right' }, t('common.actions.title')),
        cell: ({ row }) => {
            const user = row.original;
            const actions = [];

            if (
                user.account_status === 'active' &&
                can('admin.users.suspend')
            ) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('admin.users.suspend')}: ${user.name}`,
                            onClick: () => confirmLifecycle(suspendUser, user),
                        },
                        { default: () => h(Pause, { 'aria-hidden': 'true' }) },
                    ),
                );
            }

            if (
                user.account_status === 'suspended' &&
                can('admin.users.suspend')
            ) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('admin.users.unsuspend')}: ${user.name}`,
                            onClick: () =>
                                confirmLifecycle(unsuspendUser, user),
                        },
                        { default: () => h(Play, { 'aria-hidden': 'true' }) },
                    ),
                );
            }

            if (user.account_status !== 'blocked' && can('admin.users.block')) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('admin.users.block')}: ${user.name}`,
                            variant: 'destructive',
                            onClick: () => openBlockDialog(user),
                        },
                        { default: () => h(Ban, { 'aria-hidden': 'true' }) },
                    ),
                );
            }

            if (
                user.account_status === 'blocked' &&
                can('admin.users.unblock')
            ) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('admin.users.unblock')}: ${user.name}`,
                            onClick: () => confirmLifecycle(unblockUser, user),
                        },
                        {
                            default: () =>
                                h(ShieldCheck, { 'aria-hidden': 'true' }),
                        },
                    ),
                );
            }

            actions.push(
                h(
                    IconAction,
                    {
                        href: editUser.url(String(user.id)),
                        label: `${t('common.actions.edit')}: ${user.name}`,
                    },
                    { default: () => h(Pencil, { 'aria-hidden': 'true' }) },
                ),
            );

            if (
                can('admin.users.delete') ||
                can('admin.users.delete-and-block')
            ) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('common.actions.delete')}: ${user.name}`,
                            variant: 'destructive',
                            onClick: () => openDeleteDialog(user),
                        },
                        { default: () => h(Trash2, { 'aria-hidden': 'true' }) },
                    ),
                );
            }

            return h(
                'div',
                { class: 'flex items-center justify-end gap-0.5' },
                actions,
            );
        },
    }),
];

function confirmLifecycle(
    route: (user: { id: string }) => { url: string },
    user: User,
): void {
    router.post(
        route({ id: String(user.id) }).url,
        {},
        { preserveScroll: true },
    );
}

const showBlockDialog = ref(false);
const userToBlock = ref<User | null>(null);
const blockReason = ref('');

function openBlockDialog(user: User): void {
    userToBlock.value = user;
    blockReason.value = '';
    showBlockDialog.value = true;
}

function confirmBlock(): void {
    if (!userToBlock.value) {
        return;
    }

    router.post(
        blockUser({ id: String(userToBlock.value.id) }).url,
        { reason: blockReason.value || undefined },
        {
            preserveScroll: true,
            onFinish: () => {
                showBlockDialog.value = false;
                userToBlock.value = null;
                blockReason.value = '';
            },
        },
    );
}

const showDeleteDialog = ref(false);
const userToDelete = ref<User | null>(null);
const deleteAlsoBlock = ref(false);
const deleteReason = ref('');

function openDeleteDialog(user: User): void {
    userToDelete.value = user;
    deleteAlsoBlock.value = false;
    deleteReason.value = '';
    showDeleteDialog.value = true;
}

function confirmDelete(): void {
    if (!userToDelete.value) {
        return;
    }

    const user = userToDelete.value;
    const alsoBlock =
        deleteAlsoBlock.value && can('admin.users.delete-and-block');

    if (alsoBlock) {
        router.delete(deleteAndBlockUser({ id: String(user.id) }).url, {
            data: { reason: deleteReason.value || undefined },
            preserveScroll: true,
        });
    } else {
        router.delete(deleteUser({ id: String(user.id) }).url, {
            preserveScroll: true,
        });
    }

    showDeleteDialog.value = false;
    userToDelete.value = null;
    deleteAlsoBlock.value = false;
    deleteReason.value = '';
}
</script>

<template>
    <Head :title="t('admin.users.indexTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('admin.users.heading') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('admin.users.count', {
                                count: props.users.total,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('admin.users.description') }}
                </p>
            </div>

            <Button v-if="can('admin.users')" as-child class="shrink-0">
                <Link :href="createUser.url()">
                    <Plus aria-hidden="true" />
                    {{ t('admin.users.create') }}
                </Link>
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <DataTable
                :columns="columns"
                :data="users.data"
                :pagination="{
                    current_page: users.current_page,
                    last_page: users.last_page,
                    per_page: users.per_page,
                    total: users.total,
                    from: users.from,
                    to: users.to,
                }"
                :filters="filters"
                compact
                :search-placeholder="t('admin.users.searchPlaceholder')"
            >
                <template #filters>
                    <nav
                        class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                        role="tablist"
                        :aria-label="t('admin.users.tabs.ariaLabel')"
                    >
                        <Link
                            :href="usersIndex.url()"
                            role="tab"
                            :aria-selected="filters.approval !== 'pending'"
                            :aria-current="
                                filters.approval !== 'pending'
                                    ? 'page'
                                    : undefined
                            "
                            class="rounded-sm px-3.5 py-1.5 font-caption text-caption"
                            :class="
                                filters.approval !== 'pending'
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            {{ t('admin.users.tabs.all') }}
                        </Link>
                        <Link
                            :href="
                                usersIndex.url({
                                    query: { approval: 'pending' },
                                })
                            "
                            role="tab"
                            :aria-selected="filters.approval === 'pending'"
                            :aria-current="
                                filters.approval === 'pending'
                                    ? 'page'
                                    : undefined
                            "
                            class="rounded-sm px-3.5 py-1.5 font-caption text-caption tabular-nums"
                            :class="
                                filters.approval === 'pending'
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            {{
                                t('admin.users.tabs.pending', {
                                    count: props.pendingCount,
                                })
                            }}
                        </Link>
                    </nav>
                </template>
            </DataTable>
        </main>
    </div>

    <Dialog
        :open="showBlockDialog"
        @update:open="
            (open) => {
                if (!open) {
                    showBlockDialog = false;
                    userToBlock = null;
                }
            }
        "
    >
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('admin.users.blockTitle') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('admin.users.blockDescription', {
                            name: userToBlock?.name,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-2">
                <Label for="block-reason">
                    {{ t('admin.users.blockReason') }}
                </Label>
                <Input
                    id="block-reason"
                    v-model="blockReason"
                    maxlength="500"
                />
            </div>

            <DialogFooter>
                <Button variant="outline" @click="showBlockDialog = false">
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button variant="destructive" @click="confirmBlock">
                    {{ t('admin.users.block') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <AlertDialog v-model:open="showDeleteDialog">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{
                    t('admin.users.deleteTitle')
                }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{
                        t('admin.users.deleteDescription', {
                            name: userToDelete?.name,
                        })
                    }}
                </AlertDialogDescription>
            </AlertDialogHeader>

            <div
                v-if="can('admin.users.delete-and-block')"
                class="grid gap-3 rounded-lg border bg-muted/30 p-4"
            >
                <Label class="flex items-center gap-2 text-sm">
                    <Checkbox v-model="deleteAlsoBlock" />
                    {{ t('admin.users.deleteAlsoBlock') }}
                </Label>
                <div v-if="deleteAlsoBlock" class="grid gap-2">
                    <Label for="delete-reason">
                        {{ t('admin.users.blockReason') }}
                    </Label>
                    <Input
                        id="delete-reason"
                        v-model="deleteReason"
                        maxlength="500"
                    />
                </div>
            </div>

            <AlertDialogFooter>
                <AlertDialogCancel>{{
                    t('common.actions.cancel')
                }}</AlertDialogCancel>
                <AlertDialogAction @click="confirmDelete">{{
                    t('common.actions.delete')
                }}</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
