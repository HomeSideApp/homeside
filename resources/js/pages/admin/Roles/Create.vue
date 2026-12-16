<script setup lang="ts">
import { Head, Form, Link, setLayoutProps } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, Search, ShieldPlus } from '@lucide/vue';
import { computed, reactive, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { roles as rolesIndex } from '@/routes/admin';
import { store as storeRole } from '@/routes/admin/roles';

interface Permission {
    id: string;
    name: string;
    group: string;
}

const props = defineProps<{
    permissions: Permission[];
}>();

const { t } = useI18n();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('sidebar.roles'), href: rolesIndex.url() },
            { title: t('common.actions.create') },
        ],
    });
});

// Estado reactivo de permisos: todos desactivados por defecto
const checkedState = reactive<Record<string, boolean>>(
    Object.fromEntries(props.permissions.map((perm) => [perm.name, false])),
);

// Permisos agrupados por grupo
const groupedPermissions = computed(() => {
    return props.permissions.reduce<Record<string, Permission[]>>(
        (acc, perm) => {
            (acc[perm.group] ??= []).push(perm);

            return acc;
        },
        {},
    );
});

// Nombres de los grupos
const groupNames = computed(() => Object.keys(groupedPermissions.value));

const searchQuery = ref('');
const collapsedGroups = reactive<Record<string, boolean>>({});

const filteredGroups = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return groupNames.value
        .map((group) => {
            const permissions = groupedPermissions.value[group];
            const groupMatches =
                query === '' || group.toLowerCase().includes(query);
            const matchedPermissions =
                query === '' || groupMatches
                    ? permissions
                    : permissions.filter((permission) =>
                          permission.name.toLowerCase().includes(query),
                      );

            return { name: group, permissions, matchedPermissions };
        })
        .filter((group) => group.matchedPermissions.length > 0);
});

const selectedCount = computed(
    () => Object.values(checkedState).filter(Boolean).length,
);

function isGroupOpen(group: string): boolean {
    return searchQuery.value.trim() !== '' || !collapsedGroups[group];
}

function toggleGroupVisibility(group: string): void {
    collapsedGroups[group] = !collapsedGroups[group];
}

function checkedInGroup(group: string): number {
    return groupedPermissions.value[group].filter(
        (permission) => checkedState[permission.name],
    ).length;
}

// ¿Están todos los permisos de un grupo activados?
function isGroupFullyChecked(group: string): boolean {
    const perms = groupedPermissions.value[group];

    return perms.every((p) => checkedState[p.name]);
}

// Toggle todos los permisos de un grupo
function toggleGroup(group: string, checked: boolean): void {
    const perms = groupedPermissions.value[group];
    perms.forEach((p) => {
        checkedState[p.name] = checked;
    });
}
</script>

<template>
    <Head :title="t('admin.roles.createTitle')" />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div class="mx-auto flex w-full max-w-content-max flex-col gap-5">
            <div class="flex items-start justify-between gap-4">
                <Heading :title="t('admin.roles.createTitle')" />
                <Badge
                    variant="secondary"
                    class="mt-1 shrink-0 bg-accent text-accent-foreground tabular-nums"
                >
                    {{ t('admin.roles.selectedCount', selectedCount) }}
                </Badge>
            </div>

            <Form
                :action="storeRole.url()"
                method="POST"
                v-slot="{ errors, processing, hasErrors, validate }"
                class="flex flex-col gap-5"
            >
                <!-- Hidden inputs para permisos activados -->
                <template
                    v-for="(checked, name) in checkedState"
                    :key="'hp-' + name"
                >
                    <input
                        v-if="checked"
                        type="hidden"
                        name="permissions[]"
                        :value="name"
                    />
                </template>

                <!-- Nombre del rol y filtro de permisos -->
                <Card class="gap-0 p-5">
                    <div class="grid grid-cols-12 items-end gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <Field :error="errors.name">
                                <FieldLabel for="name">{{
                                    t('admin.roles.name')
                                }}</FieldLabel>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    :placeholder="
                                        t('admin.roles.namePlaceholder')
                                    "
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
                    </div>
                </Card>

                <!-- Permisos agrupados -->
                <div class="flex flex-col gap-3">
                    <Card
                        v-for="group in filteredGroups"
                        :key="group.name"
                        class="gap-0 overflow-hidden p-0"
                    >
                        <div
                            class="flex items-center justify-between gap-4 bg-secondary/50 px-5 py-3.5"
                        >
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                                :aria-expanded="isGroupOpen(group.name)"
                                @click="toggleGroupVisibility(group.name)"
                            >
                                <ChevronDown
                                    v-if="isGroupOpen(group.name)"
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <ChevronRight
                                    v-else
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="truncate font-title text-title-md text-foreground capitalize"
                                >
                                    {{ group.name }}
                                </span>
                                <Badge
                                    variant="outline"
                                    class="bg-card tabular-nums"
                                >
                                    {{ checkedInGroup(group.name) }} /
                                    {{ group.permissions.length }}
                                </Badge>
                            </button>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="shrink-0"
                                @click="
                                    toggleGroup(
                                        group.name,
                                        !isGroupFullyChecked(group.name),
                                    )
                                "
                            >
                                {{
                                    isGroupFullyChecked(group.name)
                                        ? t('admin.roles.deselectAll')
                                        : t('admin.roles.selectAll')
                                }}
                            </Button>
                        </div>

                        <div
                            v-if="isGroupOpen(group.name)"
                            class="grid gap-3 border-t border-border p-5 sm:grid-cols-2"
                        >
                            <Label
                                v-for="perm in group.matchedPermissions"
                                :key="perm.id"
                                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background px-3.5 py-2.5 hover:bg-secondary/50"
                            >
                                <Checkbox
                                    :id="`perm-${perm.id}`"
                                    v-model="checkedState[perm.name]"
                                    class="mt-0.5"
                                />
                                <span
                                    class="min-w-0 truncate font-code text-code text-foreground"
                                >
                                    {{ perm.name }}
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

                <!-- Bottom Action Bar -->
                <Card class="gap-0 px-5 py-4">
                    <div
                        class="flex flex-wrap items-center justify-between gap-4"
                    >
                        <span
                            class="font-body text-body-sm text-muted-foreground tabular-nums"
                        >
                            {{
                                t('admin.roles.modulesSummary', {
                                    modules: groupNames.length,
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
                                {{ t('admin.roles.createSubmit') }}
                            </Button>
                        </div>
                    </div>
                </Card>
            </Form>
        </div>
    </div>
</template>
