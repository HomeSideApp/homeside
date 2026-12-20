<script setup lang="ts">
import { Head, Form, Link } from '@inertiajs/vue3';
import { ArrowLeft, ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAuthorization } from '@/composables/useAuthorization';
import { users as usersIndex } from '@/routes/admin';
import { update } from '@/routes/admin/users';

const props = defineProps<{
    user: {
        id: string;
        name: string;
        email: string;
        can_create_households_override: boolean | null;
        roles: Array<{ name: string; slug: string }>;
    };
    roles: Array<{ id: string; name: string; slug: string }>;
}>();

const { t } = useI18n();

const { can } = useAuthorization();
const selectedRoles = ref<string[]>(props.user.roles.map((role) => role.slug));
// Empty string means null on the wire (delegate to Policy + entitlement);
// '0' is the explicit prohibition. There is no 'true' state by design.
const canCreateHouseholdsOverride = ref<string>(
    props.user.can_create_households_override === false ? '0' : '',
);
function toggleRole(slug: string, checked: unknown): void {
    selectedRoles.value = checked
        ? [...selectedRoles.value, slug]
        : selectedRoles.value.filter((value) => value !== slug);
}
</script>

<template>
    <Head :title="`${t('admin.users.editTitle')}: ${user.name}`" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    :href="usersIndex.url()"
                    :aria-label="t('admin.users.backToUsers')"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md border border-border bg-card text-foreground hover:bg-secondary"
                >
                    <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <nav
                        aria-label="Breadcrumb"
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link :href="usersIndex.url()" class="hover:underline">
                            {{ t('sidebar.users') }}
                        </Link>
                        <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
                        <span aria-current="page" class="text-foreground">
                            {{ t('common.actions.edit') }}
                        </span>
                    </nav>
                    <div class="flex min-w-0 items-center gap-2.5">
                        <h1
                            class="truncate font-headline text-headline-lg text-foreground"
                        >
                            {{ t('admin.users.editTitle') }}
                        </h1>
                        <Badge variant="secondary" class="shrink-0 py-0.5">
                            {{ user.name }}
                        </Badge>
                    </div>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <div class="flex max-w-2xl flex-col gap-6">
                <Form
                    :action="update.url(user.id)"
                    method="POST"
                    v-slot="{ errors, processing, hasErrors, validate }"
                    class="space-y-6"
                >
                    <input type="hidden" name="_method" value="PUT" />

                    <div class="grid gap-2">
                        <Label for="name">Nombre</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="user.name"
                            required
                            @blur="validate"
                            @input="validate"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            :default-value="user.email"
                            required
                            @blur="validate"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div
                        v-if="can('admin.users.assign-roles')"
                        class="grid gap-3"
                    >
                        <Label>{{
                            t('households.access.platformRoles')
                        }}</Label>
                        <input type="hidden" name="roles[]" value="user" />
                        <template
                            v-for="role in roles.filter(
                                (item) => item.slug !== 'user',
                            )"
                            :key="role.id"
                        >
                            <Label class="flex items-center gap-2"
                                ><Checkbox
                                    :model-value="
                                        selectedRoles.includes(role.slug)
                                    "
                                    @update:model-value="
                                        toggleRole(role.slug, $event)
                                    "
                                />{{ role.name }}</Label
                            >
                            <input
                                v-if="selectedRoles.includes(role.slug)"
                                type="hidden"
                                name="roles[]"
                                :value="role.slug"
                            />
                        </template>
                        <InputError :message="errors.roles" />
                        <Label for="can_create_households_override">{{
                            t('households.access.canCreateHouseholds')
                        }}</Label>
                        <select
                            id="can_create_households_override"
                            v-model="canCreateHouseholdsOverride"
                            name="can_create_households_override"
                            class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        >
                            <option value="">Delegar al plan</option>
                            <option value="0">Prohibido</option>
                        </select>
                        <InputError
                            :message="errors.can_create_households_override"
                        />
                    </div>

                    <Button :disabled="processing || hasErrors">Guardar</Button>
                </Form>
            </div>
        </main>
    </div>
</template>
