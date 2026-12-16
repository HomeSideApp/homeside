<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Ban, Pause, Pencil, Plus, Trash2 } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useAuthorization } from '@/composables/useAuthorization';
import { users as usersIndex } from '@/routes/admin';
import {
    create as createUser,
    edit as editUser,
    suspend as suspendUser,
    block as blockUser,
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

const { t, d } = useI18n();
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

const columns: ColumnDef<any, User, any>[] = [
    columnHelper.accessor('name', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.name'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) => {
            const name = row.getValue('name') as string;

            return h('div', { class: 'flex items-center gap-2.5' }, [
                h(
                    'div',
                    {
                        class: 'flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-foreground',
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
                    { class: 'font-label text-label-md text-foreground' },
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
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.email'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'div',
                {
                    class: 'max-w-[210px] truncate text-body-sm text-muted-foreground lowercase',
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
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.users.created'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'font-caption text-caption text-muted-foreground tabular-nums',
                },
                d(new Date(row.getValue('created_at')), 'short'),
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

            if (user.account_status !== 'blocked' && can('admin.users.block')) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('admin.users.block')}: ${user.name}`,
                            variant: 'destructive',
                            onClick: () => confirmLifecycle(blockUser, user),
                        },
                        { default: () => h(Ban, { 'aria-hidden': 'true' }) },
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

const showDeleteDialog = ref(false);
const deleting = ref(false);
const userToDelete = ref<User | null>(null);

function openDeleteDialog(user: User): void {
    userToDelete.value = user;
    showDeleteDialog.value = true;
}

function confirmDelete(): void {
    if (!userToDelete.value) {
        return;
    }

    const user = userToDelete.value;
    const route = can('admin.users.delete') ? deleteUser : deleteAndBlockUser;

    deleting.value = true;

    router.delete(route({ id: String(user.id) }).url, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
            userToDelete.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.users.indexTitle')" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="default"
                    :title="t('admin.users.heading')"
                    :description="t('admin.users.description')"
                />
                <Badge variant="secondary" class="mt-2 shrink-0 tabular-nums">
                    {{ t('admin.users.count', { count: props.users.total }) }}
                </Badge>
            </div>

            <Button v-if="can('admin.users')" as-child class="shrink-0">
                <Link :href="createUser.url()">
                    <Plus aria-hidden="true" />
                    {{ t('admin.users.create') }}
                </Link>
            </Button>
        </div>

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
                            filters.approval !== 'pending' ? 'page' : undefined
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
                            filters.approval === 'pending' ? 'page' : undefined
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
    </div>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('admin.users.deleteTitle')"
        :description="
            t('admin.users.deleteDescription', {
                name: userToDelete?.name,
            })
        "
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
