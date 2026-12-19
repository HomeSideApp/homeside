<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    ArrowUpDown,
    Eye,
    Languages,
    Package,
    Pencil,
    Plus,
    ShieldAlert,
    Trash2,
    User,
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
import { useAuthorization } from '@/composables/useAuthorization';
import {
    create as createRole,
    destroy as destroyRole,
    edit as editRole,
    show as showRole,
} from '@/routes/admin/roles';
import type { Paginated } from '@/types';

interface Role {
    id: number;
    name: string;
    users_count: number;
    permissions_count: number;
    is_system: boolean;
}

const props = defineProps<{
    roles: Paginated<Role>;
    filters: {
        search?: string;
        perPage?: number;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles', href: '/admin/roles' }] },
});

const { t } = useI18n();
const { can } = useAuthorization();

function roleIcon(role: Role) {
    const name = role.name.toLowerCase();

    if (name.includes('admin') || name.includes('administrador')) {
        return ShieldAlert;
    }

    if (
        name.includes('catálogo') ||
        name.includes('catalogo') ||
        name.includes('catalog')
    ) {
        return Package;
    }

    if (name.includes('traduc') || name.includes('translat')) {
        return Languages;
    }

    if (
        name.includes('técnico') ||
        name.includes('tecnico') ||
        name.includes('operador')
    ) {
        return Activity;
    }

    return User;
}

const showDeleteDialog = ref(false);
const roleToDelete = ref<Role | null>(null);

function openDeleteDialog(role: Role): void {
    roleToDelete.value = role;
    showDeleteDialog.value = true;
}

function confirmDelete(): void {
    if (!roleToDelete.value) {
        return;
    }

    router.delete(destroyRole.url(String(roleToDelete.value.id)), {
        preserveScroll: true,
    });

    showDeleteDialog.value = false;
    roleToDelete.value = null;
}

const columnHelper = createColumnHelper<any, Role>();

const columns: ColumnDef<any, Role, any>[] = [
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
                    t('admin.roles.nameColumn'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) => {
            const role = row.original;
            const icon = roleIcon(role);

            return h('div', { class: 'flex items-center gap-2.5' }, [
                h(
                    'div',
                    {
                        class: `flex size-8 shrink-0 items-center justify-center rounded-md ${
                            role.is_system
                                ? 'bg-accent text-accent-foreground'
                                : 'bg-secondary text-secondary-foreground'
                        }`,
                    },
                    [h(icon, { class: 'size-4', 'aria-hidden': 'true' })],
                ),
                h(
                    'span',
                    {
                        class: 'font-label text-label-md text-foreground',
                    },
                    row.getValue('name'),
                ),
            ]);
        },
    }),
    columnHelper.accessor('is_system', {
        header: () => t('admin.roles.type.label'),
        cell: ({ row }) =>
            h(Badge, { variant: 'secondary', class: 'py-0.5' }, () =>
                row.original.is_system
                    ? t('admin.roles.type.system')
                    : t('admin.roles.type.custom'),
            ),
    }),
    columnHelper.accessor('users_count', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.roles.users'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'font-body text-body-sm text-foreground tabular-nums',
                },
                String(row.getValue('users_count')),
            ),
    }),
    columnHelper.accessor('permissions_count', {
        header: ({ column }) =>
            h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () =>
                        column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => [
                    t('admin.roles.permissions'),
                    h(ArrowUpDown, { class: 'ml-2 h-4 w-4' }),
                ],
            ),
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'font-body text-body-sm text-foreground tabular-nums',
                },
                String(row.getValue('permissions_count')),
            ),
    }),
    columnHelper.display({
        id: 'actions',
        enableHiding: false,
        header: () =>
            h('div', { class: 'text-right' }, t('common.actions.title')),
        cell: ({ row }) => {
            const role = row.original;
            const actions = [
                h(
                    IconAction,
                    {
                        href: showRole.url(String(role.id)),
                        label: `${t('admin.roles.viewPermissions')}: ${role.name}`,
                    },
                    { default: () => h(Eye, { 'aria-hidden': 'true' }) },
                ),
            ];

            if (!role.is_system && can('admin.roles.edit')) {
                actions.push(
                    h(
                        IconAction,
                        {
                            href: editRole.url(String(role.id)),
                            label: `${t('common.actions.edit')}: ${role.name}`,
                        },
                        { default: () => h(Pencil, { 'aria-hidden': 'true' }) },
                    ),
                );
            }

            if (!role.is_system && can('admin.roles.destroy')) {
                actions.push(
                    h(
                        IconAction,
                        {
                            label: `${t('common.actions.delete')}: ${role.name}`,
                            variant: 'destructive',
                            onClick: () => openDeleteDialog(role),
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
</script>

<template>
    <Head :title="t('admin.roles.indexTitle')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('admin.roles.heading') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('admin.roles.count', {
                                count: props.roles.total,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('admin.roles.description') }}
                </p>
            </div>

            <Button v-if="can('admin.roles')" as-child class="shrink-0">
                <Link :href="createRole.url()">
                    <Plus aria-hidden="true" />
                    {{ t('admin.roles.create') }}
                </Link>
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <DataTable
                :columns="columns"
                :data="roles.data"
                :pagination="{
                    current_page: roles.current_page,
                    last_page: roles.last_page,
                    per_page: roles.per_page,
                    total: roles.total,
                    from: roles.from,
                    to: roles.to,
                }"
                :filters="filters"
                :search-placeholder="t('admin.roles.searchPlaceholder')"
            />
        </main>
    </div>

    <AlertDialog v-model:open="showDeleteDialog">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{
                    t('admin.roles.deleteTitle')
                }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{
                        t('admin.roles.deleteDescription', {
                            name: roleToDelete?.name,
                        })
                    }}
                </AlertDialogDescription>
            </AlertDialogHeader>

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
