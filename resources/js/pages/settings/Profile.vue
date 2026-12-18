<script setup lang="ts">
import {
    Head,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import { Check, Shield, Sparkles, User } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import {
    store as storeUserAiProvider,
    test as testUserAiProvider,
    testConfig as testUserAiProviderConfig,
} from '@/actions/App/Http/Controllers/Settings/UserAiProviderController';
import GlobalPromptForm from '@/components/admin/GlobalPromptForm.vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import AiProvidersForm from '@/components/households/AiProvidersForm.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TwoFactorStatus from '@/components/TwoFactorStatus.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldDescription } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    redirect as googleLinkRedirect,
    destroy as googleLinkDestroy,
} from '@/routes/google/link';
import { edit } from '@/routes/profile';
import type {
    AiProvider,
    CatalogModel,
    CatalogPrefillData,
    CatalogProvider,
    PaginatedData,
} from '@/types';

type GlobalSetting = {
    id?: string;
    module: string | null;
    extra_prompt: string;
};

const props = withDefaults(
    defineProps<{
        twoFactorEnabled?: boolean;
        passwordRules?: string;
        providers?: AiProvider[];
        globalSettings?: GlobalSetting[];
        canManageGlobalPrompts?: boolean;
        catalogProviders?: PaginatedData<CatalogProvider> | null;
        catalogModels?: PaginatedData<CatalogModel> | null;
        catalogPrefill?: CatalogPrefillData | null;
    }>(),
    {
        twoFactorEnabled: false,
        passwordRules: '',
        providers: () => [],
        globalSettings: () => [],
        canManageGlobalPrompts: false,
        catalogProviders: null,
        catalogModels: null,
        catalogPrefill: null,
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const { t } = useI18n();
const googleConnected = computed(() => Boolean(page.props.googleConnected));
const catalogSearchUrl = '/settings/ai-providers/catalog/search';

const profileForm = useForm('patch', ProfileController.update.url(), {
    name: user.value.name,
    email: user.value.email,
    locale: user.value.locale as string,
    households_enabled: Boolean(user.value.households_enabled),
    shares_personal_products: Boolean(user.value.shares_personal_products),
});

const allowCloudAi = ref(Boolean(page.props.allowCloudAi));
const savingCloudAi = ref(false);

const showPasswordModal = ref(false);
const passwordForm = useForm('put', SecurityController.update.url(), {
    current_password: '',
    password: '',
    password_confirmation: '',
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: t('settings.profile.title'),
                href: edit(),
            },
        ],
    });
});

function submitProfile(): void {
    profileForm.patch(ProfileController.update.url(), {
        preserveScroll: true,
    });
}

function updateCloudAi(value: boolean): void {
    const previous = allowCloudAi.value;
    allowCloudAi.value = value;

    router.patch(
        ProfileController.update.url(),
        {
            name: user.value.name,
            email: user.value.email,
            locale: user.value.locale,
            allow_cloud_ai: value,
        },
        {
            preserveScroll: true,
            onStart: () => {
                savingCloudAi.value = true;
            },
            onError: () => {
                allowCloudAi.value = previous;
            },
            onFinish: () => {
                savingCloudAi.value = false;
            },
        },
    );
}

function unlinkGoogle(): void {
    router.delete(googleLinkDestroy().url);
}

function openPasswordModal(): void {
    passwordForm.clearErrors();
    showPasswordModal.value = true;
}

function closePasswordModal(): void {
    showPasswordModal.value = false;
    passwordForm.reset();
    passwordForm.clearErrors();
}

function handlePasswordModalOpen(open: boolean): void {
    if (open) {
        openPasswordModal();

        return;
    }

    closePasswordModal();
}

function submitPassword(): void {
    passwordForm.put(SecurityController.update.url(), {
        preserveScroll: true,
        onSuccess: () => closePasswordModal(),
    });
}

function refreshProviders(): void {
    router.reload({ only: ['providers'] });
}

function providerTestUrl(providerId: string): string {
    return testUserAiProvider.url(providerId);
}
</script>

<template>
    <Head :title="t('settings.profile.title')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-8 px-4 py-6 sm:px-8">
        <header
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('settings.profile.title') }}
                </h1>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ t('settings.profile.description') }}
                </p>
            </div>
            <Button
                type="button"
                class="shrink-0"
                :disabled="profileForm.processing"
                data-test="update-profile-button"
                @click="submitProfile"
            >
                <Check class="size-4" aria-hidden="true" />
                {{ t('settings.profile.saveChanges') }}
            </Button>
        </header>

        <Tabs
            :default-value="page.props.errors?.google ? 'security' : 'general'"
            class="w-full"
        >
            <TabsList
                class="grid h-auto w-full grid-cols-1 gap-1 p-1 sm:grid-cols-3"
            >
                <TabsTrigger value="general" class="h-10 gap-2">
                    <User class="size-4" aria-hidden="true" />
                    {{ t('settings.profile.tabs.general') }}
                </TabsTrigger>
                <TabsTrigger value="ai" class="h-10 gap-2">
                    <Sparkles class="size-4" aria-hidden="true" />
                    {{ t('settings.profile.tabs.privacyAi') }}
                </TabsTrigger>
                <TabsTrigger value="security" class="h-10 gap-2">
                    <Shield class="size-4" aria-hidden="true" />
                    {{ t('settings.profile.tabs.security') }}
                </TabsTrigger>
            </TabsList>

            <!-- TAB 1: General -->
            <TabsContent
                value="general"
                class="mt-6 flex flex-col divide-y divide-border"
            >
                <section class="flex flex-col gap-4 pb-8">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.profile.personalInfo') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('settings.profile.personalInfoDescription') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field
                            :label="t('settings.profile.name')"
                            :error="profileForm.errors.name"
                        >
                            <Input
                                id="name"
                                v-model="profileForm.name"
                                required
                                autocomplete="name"
                                :placeholder="t('settings.profile.fullName')"
                                :aria-invalid="Boolean(profileForm.errors.name)"
                                @blur="profileForm.validate('name')"
                                @keyup.enter="submitProfile"
                            />
                        </Field>

                        <Field
                            :label="t('settings.profile.email')"
                            :error="profileForm.errors.email"
                        >
                            <Input
                                id="email"
                                v-model="profileForm.email"
                                type="email"
                                required
                                autocomplete="username"
                                :placeholder="t('settings.profile.email')"
                                :aria-invalid="
                                    Boolean(profileForm.errors.email)
                                "
                                @blur="profileForm.validate('email')"
                                @keyup.enter="submitProfile"
                            />
                        </Field>

                        <Field
                            :label="t('settings.profile.language')"
                            :error="profileForm.errors.locale"
                        >
                            <Select
                                :model-value="profileForm.locale"
                                @update:model-value="
                                    (value) => {
                                        profileForm.locale = String(value);
                                        profileForm.validate('locale');
                                    }
                                "
                            >
                                <SelectTrigger
                                    id="locale"
                                    class="w-full"
                                    :aria-invalid="
                                        Boolean(profileForm.errors.locale)
                                    "
                                >
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'settings.profile.languagePlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem
                                            v-for="locale in page.props
                                                .localization.supportedLocales"
                                            :key="locale.code"
                                            :value="locale.code"
                                        >
                                            {{ locale.label }}
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <FieldDescription>{{
                                t('settings.profile.languageDescription')
                            }}</FieldDescription>
                        </Field>
                    </div>
                </section>

                <section class="flex flex-col gap-4 py-8">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.appearance.title') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('settings.appearance.description') }}
                        </p>
                    </div>
                    <AppearanceTabs />
                </section>

                <section class="flex flex-col gap-5 pt-8">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.profile.sharedFeatures') }}
                        </h2>
                    </div>

                    <div class="flex items-start justify-between gap-6">
                        <div class="flex max-w-prose flex-col gap-1">
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('settings.profile.householdsEnabled') }}
                            </span>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{
                                    t(
                                        'settings.profile.householdsEnabledDescription',
                                    )
                                }}
                            </p>
                        </div>
                        <Switch
                            :checked="profileForm.households_enabled"
                            :aria-label="
                                t('settings.profile.householdsEnabled')
                            "
                            @update:checked="
                                (value: boolean) =>
                                    (profileForm.households_enabled = value)
                            "
                        />
                    </div>

                    <div class="flex items-start justify-between gap-6">
                        <div class="flex max-w-prose flex-col gap-1">
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{
                                    t('settings.profile.sharesPersonalProducts')
                                }}
                            </span>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{
                                    t(
                                        'settings.profile.sharesPersonalProductsDescription',
                                    )
                                }}
                            </p>
                        </div>
                        <Switch
                            :checked="profileForm.shares_personal_products"
                            :aria-label="
                                t('settings.profile.sharesPersonalProducts')
                            "
                            @update:checked="
                                (value: boolean) =>
                                    (profileForm.shares_personal_products =
                                        value)
                            "
                        />
                    </div>
                </section>
            </TabsContent>

            <!-- TAB 2: Privacidad e IA -->
            <TabsContent
                value="ai"
                class="mt-6 flex flex-col divide-y divide-border"
            >
                <section class="flex items-start justify-between gap-6 pb-8">
                    <div class="flex max-w-prose flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.profile.allowCloudAi') }}
                        </h2>
                        <p
                            class="font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ t('settings.profile.allowCloudAiDescription') }}
                        </p>
                    </div>
                    <Switch
                        :checked="allowCloudAi"
                        :disabled="savingCloudAi"
                        :aria-label="t('settings.profile.allowCloudAi')"
                        @update:checked="updateCloudAi"
                    />
                </section>

                <section class="py-8">
                    <AiProvidersForm
                        embedded
                        :base-url="storeUserAiProvider.url()"
                        :test-config-url="testUserAiProviderConfig.url()"
                        :test-provider-url="providerTestUrl"
                        :providers="props.providers"
                        :title="t('settings.aiProviders.title')"
                        :description="t('settings.aiProviders.description')"
                        :empty-text="t('settings.aiProviders.empty')"
                        :catalog-providers="props.catalogProviders"
                        :catalog-models="props.catalogModels"
                        :catalog-prefill="props.catalogPrefill"
                        :catalog-search-url="catalogSearchUrl"
                        @refresh="refreshProviders"
                    />
                </section>

                <section class="pt-8">
                    <GlobalPromptForm
                        embedded
                        :global-settings="props.globalSettings"
                        :disabled="!props.canManageGlobalPrompts"
                    />
                </section>
            </TabsContent>

            <!-- TAB 3: Seguridad -->
            <TabsContent
                value="security"
                class="mt-6 flex flex-col divide-y divide-border"
            >
                <section class="flex flex-col gap-4 pb-8">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.profile.externalAccountsTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{
                                t(
                                    'settings.profile.externalAccountsDescription',
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="flex flex-col divide-y divide-border rounded-lg border border-border bg-card"
                    >
                        <div
                            class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary font-headline text-label-md text-secondary-foreground"
                                >
                                    G
                                </div>
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="font-label text-label-md text-foreground"
                                            >Google</span
                                        >
                                        <Badge
                                            v-if="googleConnected"
                                            class="bg-accent text-accent-foreground hover:bg-accent"
                                            >{{
                                                t(
                                                    'settings.profile.googleConnectedBadge',
                                                )
                                            }}</Badge
                                        >
                                        <Badge v-else variant="secondary">{{
                                            t(
                                                'settings.profile.googleNotConnectedBadge',
                                            )
                                        }}</Badge>
                                    </div>
                                    <p
                                        class="truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            googleConnected
                                                ? t(
                                                      'settings.profile.googleConnectedDescription',
                                                  )
                                                : t(
                                                      'settings.profile.googleNotConnectedDescription',
                                                  )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!googleConnected"
                                variant="outline"
                                size="sm"
                                type="button"
                                class="shrink-0"
                                as-child
                            >
                                <a :href="googleLinkRedirect().url">{{
                                    t('settings.profile.linkGoogle')
                                }}</a>
                            </Button>
                            <Button
                                v-else
                                variant="outline"
                                size="sm"
                                type="button"
                                class="shrink-0"
                                @click="unlinkGoogle"
                            >
                                {{ t('settings.profile.unlinkGoogle') }}
                            </Button>
                        </div>

                        <div
                            class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary font-headline text-label-md text-secondary-foreground"
                                >
                                    f
                                </div>
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="font-label text-label-md text-foreground"
                                            >Facebook</span
                                        >
                                        <Badge variant="secondary">{{
                                            t('settings.profile.comingSoon')
                                        }}</Badge>
                                    </div>
                                    <p
                                        class="truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'settings.profile.facebookDescription',
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                type="button"
                                disabled
                                class="shrink-0"
                            >
                                {{ t('settings.profile.unavailable') }}
                            </Button>
                        </div>
                    </div>

                    <p
                        v-if="page.props.errors?.google"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ page.props.errors.google }}
                    </p>
                </section>

                <section
                    class="flex flex-col gap-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
                >
                    <div class="flex max-w-prose flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('settings.security.passwordTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('settings.security.passwordDescription') }}
                        </p>
                    </div>
                    <Button
                        variant="secondary"
                        type="button"
                        class="shrink-0"
                        @click="openPasswordModal"
                    >
                        {{ t('settings.security.changePassword') }}
                    </Button>
                </section>

                <section class="py-8">
                    <TwoFactorStatus
                        :two-factor-enabled="props.twoFactorEnabled"
                    />
                </section>

                <section class="pt-8">
                    <DeleteUser />
                </section>
            </TabsContent>
        </Tabs>
    </div>

    <!-- MODAL: Cambio de contraseña -->
    <Dialog :open="showPasswordModal" @update:open="handlePasswordModalOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="font-title text-title-md text-foreground">
                    {{ t('settings.security.passwordTitle') }}
                </DialogTitle>
            </DialogHeader>

            <div class="flex flex-col gap-3">
                <Field
                    :label="t('settings.security.currentPassword')"
                    :error="passwordForm.errors.current_password"
                >
                    <PasswordInput
                        id="current_password"
                        :model-value="passwordForm.current_password"
                        autocomplete="current-password"
                        :placeholder="t('settings.security.currentPassword')"
                        @update:model-value="
                            (value: string | number) =>
                                (passwordForm.current_password = String(value))
                        "
                        @blur="passwordForm.validate('current_password')"
                    />
                </Field>

                <Field
                    :label="t('settings.security.newPassword')"
                    :error="passwordForm.errors.password"
                >
                    <PasswordInput
                        id="password"
                        :model-value="passwordForm.password"
                        autocomplete="new-password"
                        :placeholder="t('settings.security.newPassword')"
                        :passwordrules="props.passwordRules"
                        @update:model-value="
                            (value: string | number) =>
                                (passwordForm.password = String(value))
                        "
                        @blur="passwordForm.validate('password')"
                    />
                </Field>

                <Field
                    :label="t('settings.security.confirmPassword')"
                    :error="passwordForm.errors.password_confirmation"
                >
                    <PasswordInput
                        id="password_confirmation"
                        :model-value="passwordForm.password_confirmation"
                        autocomplete="new-password"
                        :placeholder="t('settings.security.confirmPassword')"
                        :passwordrules="props.passwordRules"
                        @update:model-value="
                            (value: string | number) =>
                                (passwordForm.password_confirmation =
                                    String(value))
                        "
                        @blur="passwordForm.validate('password_confirmation')"
                    />
                </Field>
            </div>

            <DialogFooter class="gap-2 border-t border-border pt-3">
                <Button
                    variant="outline"
                    type="button"
                    @click="closePasswordModal"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="passwordForm.processing"
                    data-test="update-password-button"
                    @click="submitPassword"
                >
                    {{ t('common.actions.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
