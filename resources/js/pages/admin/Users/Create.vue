<script setup lang="ts">
import { Head, Form, Link, setLayoutProps } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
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
import { users as usersIndex } from '@/routes/admin';
import { store } from '@/routes/admin/users';

const DELEGATE_VALUE = '__delegate__';

const props = defineProps<{
    roles: Array<{ id: string; name: string; slug: string }>;
}>();

const { t } = useI18n();
const { can } = useAuthorization();
const selectedRoles = ref<string[]>(['user']);
// Empty string means null on the wire (delegate to Policy + entitlement);
// '0' is the explicit prohibition. There is no 'true' state by design.
const canCreateHouseholdsOverride = ref('');

const assignableRoles = computed(() =>
    props.roles.filter((role) => role.slug !== 'user'),
);

const overrideSelectValue = computed<string>({
    get: () =>
        canCreateHouseholdsOverride.value === ''
            ? DELEGATE_VALUE
            : canCreateHouseholdsOverride.value,
    set: (value) => {
        canCreateHouseholdsOverride.value =
            value === DELEGATE_VALUE ? '' : value;
    },
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('sidebar.users'), href: usersIndex.url() },
            { title: t('common.actions.create') },
        ],
    });
});

function toggleRole(slug: string, checked: unknown): void {
    selectedRoles.value = checked
        ? [...selectedRoles.value, slug]
        : selectedRoles.value.filter((value) => value !== slug);
}
</script>

<template>
    <Head :title="t('admin.users.createTitle')" />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
            <Heading :title="t('admin.users.createTitle')" />

            <Card class="gap-0 p-6">
                <Form
                    :action="store.url()"
                    method="POST"
                    v-slot="{ errors, processing, hasErrors, validate }"
                    class="flex flex-col gap-6"
                >
                    <section class="flex flex-col gap-4">
                        <div>
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('admin.users.accountSectionTitle') }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{ t('admin.users.accountSectionDescription') }}
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <Field :error="errors.name">
                                <FieldLabel for="name">{{
                                    t('admin.users.name')
                                }}</FieldLabel>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    :placeholder="
                                        t('admin.users.namePlaceholder')
                                    "
                                    :aria-invalid="Boolean(errors.name)"
                                    @blur="validate"
                                    @input="validate"
                                />
                            </Field>

                            <Field :error="errors.email">
                                <FieldLabel for="email">{{
                                    t('admin.users.email')
                                }}</FieldLabel>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    :placeholder="
                                        t('admin.users.emailPlaceholder')
                                    "
                                    :aria-invalid="Boolean(errors.email)"
                                    @blur="validate"
                                />
                            </Field>
                        </div>
                    </section>

                    <template v-if="can('admin.users.assign-roles')">
                        <section
                            class="flex flex-col gap-3 border-t border-border pt-5"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('households.access.platformRoles') }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-pretty text-muted-foreground"
                                >
                                    {{ t('admin.users.rolesDescription') }}
                                </p>
                            </div>

                            <input name="roles[]" type="hidden" value="user" />

                            <div class="grid gap-3 sm:grid-cols-2">
                                <Label
                                    v-for="role in assignableRoles"
                                    :key="role.id"
                                    class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background p-3.5 hover:bg-secondary/60"
                                >
                                    <Checkbox
                                        class="mt-0.5"
                                        :model-value="
                                            selectedRoles.includes(role.slug)
                                        "
                                        @update:model-value="
                                            toggleRole(role.slug, $event)
                                        "
                                    />
                                    <span
                                        class="min-w-0 font-label text-label-md text-foreground"
                                    >
                                        {{ role.name }}
                                    </span>
                                </Label>
                            </div>

                            <FieldError :errors="[errors.roles]" />

                            <template
                                v-for="role in assignableRoles"
                                :key="`hidden-${role.id}`"
                            >
                                <input
                                    v-if="selectedRoles.includes(role.slug)"
                                    type="hidden"
                                    name="roles[]"
                                    :value="role.slug"
                                />
                            </template>
                        </section>

                        <section
                            class="flex flex-col gap-2 border-t border-border pt-5"
                        >
                            <Field
                                :error="errors.can_create_households_override"
                            >
                                <FieldLabel
                                    for="can_create_households_override"
                                    >{{
                                        t(
                                            'households.access.canCreateHouseholds',
                                        )
                                    }}</FieldLabel
                                >
                                <Select v-model="overrideSelectValue">
                                    <SelectTrigger
                                        id="can_create_households_override"
                                        class="w-full"
                                        :aria-invalid="
                                            Boolean(
                                                errors.can_create_households_override,
                                            )
                                        "
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem :value="DELEGATE_VALUE">
                                                {{
                                                    t(
                                                        'admin.users.canCreateHouseholdsDelegate',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="0">
                                                {{
                                                    t(
                                                        'admin.users.canCreateHouseholdsForbid',
                                                    )
                                                }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <input
                                    name="can_create_households_override"
                                    type="hidden"
                                    :value="canCreateHouseholdsOverride"
                                />
                                <FieldDescription>
                                    {{
                                        t('admin.users.canCreateHouseholdsHint')
                                    }}
                                </FieldDescription>
                            </Field>
                        </section>
                    </template>

                    <div
                        class="flex items-center justify-end gap-3 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="usersIndex.url()">{{
                                t('common.actions.cancel')
                            }}</Link>
                        </Button>
                        <Button
                            type="submit"
                            :disabled="processing || hasErrors"
                        >
                            <UserPlus aria-hidden="true" />
                            {{ t('admin.users.createSubmit') }}
                        </Button>
                    </div>
                </Form>
            </Card>
        </div>
    </div>
</template>
