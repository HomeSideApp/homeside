<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowUpDown,
    Eye,
    Languages,
    Package,
    Plus,
    ShieldAlert,
    User,
} from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import { useI18n } from 'vue-i18n';
import IconAction from '@/components/admin/IconAction.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useAuthorization } from '@/composables/useAuthorization';
import { create as createRole, show as showRole } from '@/routes/admin/roles';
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
            h(Badge, { variant: 'secondary', class: 'text-xs' }, () =>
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
                { class: 'font-body text-body-sm tabular-nums' },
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
                { class: 'font-body text-body-sm tabular-nums' },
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

            return h(
                'div',
                { class: 'flex items-center justify-end gap-0.5' },
                [
                    h(
                        IconAction,
                        {
                            href: showRole.url(String(role.id)),
                            label: `${t('admin.roles.viewPermissions')}: ${role.name}`,
                        },
                        { default: () => h(Eye, { 'aria-hidden': 'true' }) },
                    ),
                ],
            );
        },
    }),
];
</script>

<template>
    <Head :title="t('admin.roles.indexTitle')" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="default"
                    :title="t('admin.roles.heading')"
                    :description="t('admin.roles.description')"
                />
                <Badge variant="secondary" class="mt-2 shrink-0 tabular-nums">
                    {{ t('admin.roles.count', { count: props.roles.total }) }}
                </Badge>
            </div>

            <Button v-if="can('admin.roles')" as-child class="shrink-0">
                <Link :href="createRole.url()">
                    <Plus aria-hidden="true" />
                    {{ t('admin.roles.create') }}
                </Link>
            </Button>
        </div>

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
    </div>
</template>
