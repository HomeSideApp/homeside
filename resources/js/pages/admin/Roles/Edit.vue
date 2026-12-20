<script setup lang="ts">
import { Head, Form, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChevronDown,
    ChevronRight,
    Search,
    ShieldPlus,
} from '@lucide/vue';
import { computed, reactive, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { roles as rolesIndex } from '@/routes/admin';
import { update as updateRole } from '@/routes/admin/roles';
import RoleIconPicker from './RoleIconPicker.vue';
import { usePermissionCatalog } from './usePermissionCatalog';
import type { Permission } from './usePermissionCatalog';

interface RolePermission {
    route_name: string;
}

interface Role {
    id: string;
    name: string;
    icon: string | null;
    is_system: boolean;
    permissions: RolePermission[];
}

interface PermissionModule {
    key: string;
    permissions: Permission[];
    matchedPermissions: Permission[];
}

const props = defineProps<{
    role: Role;
    permissions: Permission[];
}>();

const { t } = useI18n();
const { groupLabel, permissionTitle, permissionDescription } =
    usePermissionCatalog();

const isReadOnly = computed(() => props.role.is_system === true);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('sidebar.roles'), href: rolesIndex.url() },
            {
                title: isReadOnly.value
                    ? t('admin.roles.viewTitle')
                    : t('common.actions.edit'),
            },
        ],
    });
});

// Estado reactivo de permisos: { routeName: boolean }
const checkedState = reactive<Record<string, boolean>>(
    Object.fromEntries(
        props.permissions.map((perm) => [
            perm.route_name,
            props.role.permissions.some(
                (rp) => rp.route_name === perm.route_name,
            ),
        ]),
    ),
);

// Permisos agrupados por la clave del grupo
const groupedPermissions = computed(() => {
    return props.permissions.reduce<Record<string, Permission[]>>(
        (acc, perm) => {
            (acc[perm.group] ??= []).push(perm);

            return acc;
        },
        {},
    );
});

const groupKeys = computed(() => Object.keys(groupedPermissions.value));

const searchQuery = ref('');
const selectedIcon = ref<string | null>(props.role.icon ?? null);
const collapsedGroups = reactive<Record<string, boolean>>({});

function matchesQuery(permission: Permission, query: string): boolean {
    if (query === '') {
        return true;
    }

    return [
        permission.route_name,
        permissionTitle(permission.route_name),
        permissionDescription(permission.route_name),
    ].some((value) => value.toLowerCase().includes(query));
}

const filteredGroups = computed<PermissionModule[]>(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return groupKeys.value
        .map((key) => {
            const permissions = groupedPermissions.value[key];
            const groupMatches =
                query === '' ||
                key.toLowerCase().includes(query) ||
                groupLabel(key).toLowerCase().includes(query);
            const matchedPermissions = groupMatches
                ? permissions
                : permissions.filter((permission) =>
                      matchesQuery(permission, query),
                  );

            return { key, permissions, matchedPermissions };
        })
        .filter((group) => group.matchedPermissions.length > 0);
});

const selectedCount = computed(
    () => Object.values(checkedState).filter(Boolean).length,
);

function isGroupOpen(key: string): boolean {
    return searchQuery.value.trim() !== '' || !collapsedGroups[key];
}

function toggleGroupVisibility(key: string): void {
    collapsedGroups[key] = !collapsedGroups[key];
}

function checkedInGroup(key: string): number {
    return groupedPermissions.value[key].filter(
        (permission) => checkedState[permission.route_name],
    ).length;
}

// ¿Están todos los permisos de un grupo activados?
function isGroupFullyChecked(key: string): boolean {
    const perms = groupedPermissions.value[key];

    return perms.every((p) => checkedState[p.route_name]);
}

// Toggle todos los permisos de un grupo
function toggleGroup(key: string, checked: boolean): void {
    const perms = groupedPermissions.value[key];
    perms.forEach((p) => {
        checkedState[p.route_name] = checked;
    });
}
</script>

<template>
    <Head
        :title="`${isReadOnly ? t('admin.roles.viewTitle') : t('admin.roles.editTitle')}: ${role.name}`"
    />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    :href="rolesIndex.url()"
                    :aria-label="t('admin.roles.backToRoles')"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-card text-foreground hover:bg-secondary"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <nav
                        aria-label="Breadcrumb"
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link :href="rolesIndex.url()" class="hover:underline">
                            {{ t('sidebar.roles') }}
                        </Link>
                        <ChevronRight class="size-3.5" aria-hidden="true" />
                        <span aria-current="page" class="text-foreground">
                            {{
                                isReadOnly
                                    ? t('admin.roles.viewTitle')
                                    : t('common.actions.edit')
                            }}
                        </span>
                    </nav>
                    <div class="flex min-w-0 items-center gap-2.5">
                        <h1
                            class="truncate font-headline text-headline-lg text-foreground"
                        >
                            {{
                                isReadOnly
                                    ? t('admin.roles.viewTitle')
                                    : t('admin.roles.editTitle')
                            }}
                        </h1>
                        <Badge variant="secondary" class="shrink-0 py-0.5">
                            {{ role.name }}
                        </Badge>
                        <Badge
                            v-if="role.is_system"
                            variant="secondary"
                            class="shrink-0 py-0.5"
                        >
                            {{ t('admin.roles.type.system') }}
                        </Badge>
                    </div>
                </div>
            </div>

            <Badge
                variant="accent"
                class="shrink-0 px-3 py-1 font-caption text-caption tabular-nums"
            >
                {{ t('admin.roles.selectedCount', selectedCount) }}
            </Badge>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <!-- Modo solo lectura (rol del sistema) -->
            <template v-if="isReadOnly">
                <Card class="grid grid-cols-12 items-end gap-4 p-5">
                    <div
                        class="col-span-12 flex flex-col gap-1.5 md:col-span-6"
                    >
                        <Label for="name">{{ t('admin.roles.name') }}</Label>
                        <Input id="name" :default-value="role.name" disabled />
                    </div>

                    <div
                        class="col-span-12 flex flex-col gap-1.5 md:col-span-6"
                    >
                        <Label for="search-perms">{{
                            t('admin.roles.filterLabel')
                        }}</Label>
                        <div class="relative flex items-center">
                            <Search
                                class="pointer-events-none absolute left-3 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                id="search-perms"
                                v-model="searchQuery"
                                type="search"
                                class="pl-10"
                                :placeholder="
                                    t('admin.roles.filterPlaceholder')
                                "
                            />
                        </div>
                    </div>

                    <div class="col-span-12 flex flex-col gap-1.5">
                        <RoleIconPicker
                            :model-value="role.icon ?? null"
                            disabled
                        />
                    </div>
                </Card>

                <div class="flex flex-col gap-3">
                    <Card
                        v-for="group in filteredGroups"
                        :key="group.key"
                        class="gap-0 overflow-hidden p-0"
                    >
                        <div
                            class="flex items-center justify-between gap-4 bg-secondary/50 px-5 py-3.5"
                        >
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                                :aria-expanded="isGroupOpen(group.key)"
                                @click="toggleGroupVisibility(group.key)"
                            >
                                <ChevronDown
                                    v-if="isGroupOpen(group.key)"
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <ChevronRight
                                    v-else
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="truncate font-title text-title-md text-foreground"
                                >
                                    {{ groupLabel(group.key) }}
                                </span>
                                <span
                                    class="shrink-0 rounded-full border border-border bg-card px-2.5 py-0.5 font-caption text-caption text-muted-foreground tabular-nums"
                                >
                                    {{ checkedInGroup(group.key) }} /
                                    {{ group.permissions.length }}
                                </span>
                            </button>
                        </div>

                        <div
                            v-if="isGroupOpen(group.key)"
                            class="grid gap-3 border-t border-border p-5 sm:grid-cols-2"
                        >
                            <Label
                                v-for="perm in group.matchedPermissions"
                                :key="perm.route_name"
                                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background px-3.5 py-2.5 opacity-80"
                            >
                                <Checkbox
                                    :id="`perm-${perm.id}`"
                                    :model-value="checkedState[perm.route_name]"
                                    disabled
                                    class="mt-0.5"
                                />
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span
                                        class="truncate font-label text-label-md text-foreground"
                                    >
                                        {{ permissionTitle(perm.route_name) }}
                                    </span>
                                    <span
                                        v-if="
                                            permissionDescription(
                                                perm.route_name,
                                            )
                                        "
                                        class="font-caption text-caption text-pretty text-muted-foreground"
                                    >
                                        {{
                                            permissionDescription(
                                                perm.route_name,
                                            )
                                        }}
                                    </span>
                                </span>
                            </Label>
                        </div>
                    </Card>

                    <p
                        v-if="filteredGroups.length === 0"
                        class="rounded-lg border border-border bg-card px-5 py-6 text-center font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('admin.roles.noPermissions') }}
                    </p>
                </div>

                <Card class="gap-0 px-5 py-4">
                    <div
                        class="flex flex-wrap items-center justify-between gap-4"
                    >
                        <span
                            class="font-body text-body-sm text-muted-foreground tabular-nums"
                        >
                            {{
                                t('admin.roles.modulesSummary', {
                                    modules: groupKeys.length,
                                    permissions: selectedCount,
                                })
                            }}
                        </span>
                        <Button variant="outline" as-child>
                            <Link :href="rolesIndex.url()">
                                <ArrowLeft aria-hidden="true" />
                                {{ t('common.actions.back') }}
                            </Link>
                        </Button>
                    </div>
                </Card>
            </template>

            <!-- Modo edición (rol personalizado) -->
            <Form
                v-else
                :action="updateRole.url(String(role.id))"
                method="PUT"
                v-slot="{ errors, processing, hasErrors, validate }"
                class="flex flex-col gap-5"
            >
                <!-- Hidden inputs para permisos activados -->
                <template
                    v-for="(checked, routeName) in checkedState"
                    :key="'hp-' + routeName"
                >
                    <input
                        v-if="checked"
                        type="hidden"
                        name="permissions[]"
                        :value="routeName"
                    />
                </template>

                <!-- Nombre del rol y filtro de permisos -->
                <Card class="grid grid-cols-12 items-end gap-4 p-5">
                    <div class="col-span-12 md:col-span-6">
                        <Field :error="errors.name">
                            <FieldLabel for="name">{{
                                t('admin.roles.name')
                            }}</FieldLabel>
                            <Input
                                id="name"
                                name="name"
                                :default-value="role.name"
                                required
                                :placeholder="t('admin.roles.namePlaceholder')"
                                :aria-invalid="Boolean(errors.name)"
                                @blur="validate"
                                @input="validate"
                            />
                        </Field>
                    </div>

                    <div
                        class="col-span-12 flex flex-col gap-1.5 md:col-span-6"
                    >
                        <Label for="search-perms">{{
                            t('admin.roles.filterLabel')
                        }}</Label>
                        <div class="relative flex items-center">
                            <Search
                                class="pointer-events-none absolute left-3 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                id="search-perms"
                                v-model="searchQuery"
                                type="search"
                                class="pl-10"
                                :placeholder="
                                    t('admin.roles.filterPlaceholder')
                                "
                            />
                        </div>
                    </div>

                    <div class="col-span-12 flex flex-col gap-1.5">
                        <input
                            type="hidden"
                            name="icon"
                            :value="selectedIcon ?? ''"
                        />
                        <RoleIconPicker v-model="selectedIcon" />
                        <FieldError :errors="[errors.icon]" />
                    </div>
                </Card>

                <!-- Permisos agrupados por módulo -->
                <div class="flex flex-col gap-3">
                    <Card
                        v-for="group in filteredGroups"
                        :key="group.key"
                        class="gap-0 overflow-hidden p-0"
                    >
                        <div
                            class="flex items-center justify-between gap-4 bg-secondary/50 px-5 py-3.5"
                        >
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                                :aria-expanded="isGroupOpen(group.key)"
                                @click="toggleGroupVisibility(group.key)"
                            >
                                <ChevronDown
                                    v-if="isGroupOpen(group.key)"
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <ChevronRight
                                    v-else
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="truncate font-title text-title-md text-foreground"
                                >
                                    {{ groupLabel(group.key) }}
                                </span>
                                <span
                                    class="shrink-0 rounded-full border border-border bg-card px-2.5 py-0.5 font-caption text-caption text-muted-foreground tabular-nums"
                                >
                                    {{ checkedInGroup(group.key) }} /
                                    {{ group.permissions.length }}
                                </span>
                            </button>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="shrink-0 font-caption text-caption"
                                @click="
                                    toggleGroup(
                                        group.key,
                                        !isGroupFullyChecked(group.key),
                                    )
                                "
                            >
                                {{
                                    isGroupFullyChecked(group.key)
                                        ? t('admin.roles.deselectAll')
                                        : t('admin.roles.selectAll')
                                }}
                            </Button>
                        </div>

                        <div
                            v-if="isGroupOpen(group.key)"
                            class="grid gap-3 border-t border-border p-5 sm:grid-cols-2"
                        >
                            <Label
                                v-for="perm in group.matchedPermissions"
                                :key="perm.route_name"
                                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background px-3.5 py-2.5 hover:bg-secondary/50"
                            >
                                <Checkbox
                                    :id="`perm-${perm.id}`"
                                    v-model="checkedState[perm.route_name]"
                                    class="mt-0.5"
                                />
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span
                                        class="truncate font-label text-label-md text-foreground"
                                    >
                                        {{ permissionTitle(perm.route_name) }}
                                    </span>
                                    <span
                                        v-if="
                                            permissionDescription(
                                                perm.route_name,
                                            )
                                        "
                                        class="font-caption text-caption text-pretty text-muted-foreground"
                                    >
                                        {{
                                            permissionDescription(
                                                perm.route_name,
                                            )
                                        }}
                                    </span>
                                </span>
                            </Label>
                        </div>
                    </Card>

                    <p
                        v-if="filteredGroups.length === 0"
                        class="rounded-lg border border-border bg-card px-5 py-6 text-center font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('admin.roles.noPermissions') }}
                    </p>
                </div>

                <FieldError :errors="[errors.permissions]" />

                <!-- Resumen y acciones -->
                <Card class="sticky bottom-0 z-10 gap-0 px-5 py-4">
                    <div
                        class="flex flex-wrap items-center justify-between gap-4"
                    >
                        <span
                            class="font-body text-body-sm text-muted-foreground tabular-nums"
                        >
                            {{
                                t('admin.roles.modulesSummary', {
                                    modules: groupKeys.length,
                                    permissions: selectedCount,
                                })
                            }}
                        </span>
                        <div class="flex items-center gap-3">
                            <Button variant="outline" as-child>
                                <Link :href="rolesIndex.url()">{{
                                    t('common.actions.cancel')
                                }}</Link>
                            </Button>
                            <Button
                                type="submit"
                                :disabled="processing || hasErrors"
                            >
                                <ShieldPlus aria-hidden="true" />
                                {{ t('common.actions.save') }}
                            </Button>
                        </div>
                    </div>
                </Card>
            </Form>
        </main>
    </div>
</template>
