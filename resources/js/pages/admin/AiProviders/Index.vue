<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    CheckCircle2,
    ChevronRight,
    Home,
    Layers,
    Server,
    User,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    test as testAdminAiProvider,
    testConfig as testAdminAiProviderConfig,
} from '@/actions/App/Http/Controllers/Admin/AdminAiProviderController';
import AiPromptsSection from '@/components/households/AiPromptsSection.vue';
import AiProvidersForm from '@/components/households/AiProvidersForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { aiProviders as adminAiProvidersIndex } from '@/routes/admin';
import type {
    AiModulePrompts,
    AiProvider,
    CatalogModel,
    CatalogPrefillData,
    CatalogProvider,
    PaginatedData,
} from '@/types';

type GlobalSetting = {
    id?: string;
    module: string | null;
    extra_prompt: string | null;
};

const props = withDefaults(
    defineProps<{
        providers: AiProvider[];
        global_settings?: GlobalSetting[];
        available_modules?: Array<{
            value: string;
            label: string;
            agents: Array<{
                name: string;
                label: string;
                description: string | null;
            }>;
        }>;
        allow_cloud_tickets?: boolean;
        prompt_categories?:
            GlobalSetting[] | Record<string, string | null> | null;
        module_prompts?: Record<string, string | null> | null;
        global_prompt?: string | null;
        catalogProviders?: PaginatedData<CatalogProvider> | null;
        catalogModels?: PaginatedData<CatalogModel> | null;
        catalogPrefill?: CatalogPrefillData | null;
    }>(),
    {
        global_settings: () => [],
        available_modules: () => [],
        allow_cloud_tickets: true,
        prompt_categories: null,
        module_prompts: null,
        global_prompt: undefined,
        catalogProviders: null,
        catalogModels: null,
        catalogPrefill: null,
    },
);

const { t } = useI18n();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ai.installation.title', href: '/admin/ai-providers' },
        ],
    },
});

const catalogSearchUrl = '/admin/ai-providers/catalog/search';

function settingsCollection(): GlobalSetting[] {
    if (
        Array.isArray(props.prompt_categories) &&
        props.prompt_categories.length > 0
    ) {
        return props.prompt_categories;
    }

    return props.global_settings ?? [];
}

function initialPrompt(module: string | null): string | null {
    if (
        module !== null &&
        props.module_prompts &&
        Object.prototype.hasOwnProperty.call(props.module_prompts, module)
    ) {
        return props.module_prompts[module] ?? null;
    }

    if (
        module !== null &&
        props.prompt_categories &&
        !Array.isArray(props.prompt_categories) &&
        Object.prototype.hasOwnProperty.call(props.prompt_categories, module)
    ) {
        return props.prompt_categories[module] ?? null;
    }

    if (module === null && props.global_prompt !== undefined) {
        return props.global_prompt;
    }

    const key = module ?? 'global';

    if (
        module === null &&
        props.module_prompts &&
        Object.prototype.hasOwnProperty.call(props.module_prompts, key)
    ) {
        return props.module_prompts[key] ?? null;
    }

    if (
        module === null &&
        props.prompt_categories &&
        !Array.isArray(props.prompt_categories) &&
        Object.prototype.hasOwnProperty.call(props.prompt_categories, key)
    ) {
        return props.prompt_categories[key] ?? null;
    }

    const setting = settingsCollection().find(
        (candidate) => (candidate.module ?? null) === module,
    );

    return setting?.extra_prompt ?? null;
}

const settingsForm = useForm('put', '/admin/ai-settings', {
    allow_cloud_tickets: props.allow_cloud_tickets,
    global_prompt: initialPrompt(null) as string | null,
    module_prompts: {
        economy: initialPrompt('economy') as string | null,
        recipes: initialPrompt('recipes') as string | null,
        general: initialPrompt('general') as string | null,
    } as AiModulePrompts,
});

function errorFor(field: string): string | undefined {
    return (settingsForm.errors as Record<string, string | undefined>)[field];
}

function normalizePrompt(value: string | null | undefined): string | null {
    if (!value || value.trim() === '') {
        return null;
    }

    return value;
}

function submitSettings(): void {
    settingsForm
        .transform((data) => ({
            allow_cloud_tickets: data.allow_cloud_tickets,
            global_prompt: normalizePrompt(data.global_prompt),
            module_prompts: {
                economy: normalizePrompt(data.module_prompts.economy),
                recipes: normalizePrompt(data.module_prompts.recipes),
                general: normalizePrompt(data.module_prompts.general),
            },
        }))
        .put('/admin/ai-settings', { preserveScroll: true });
}

const allowCloudTicketsError = computed(() => errorFor('allow_cloud_tickets'));

function refreshProviders(): void {
    router.reload({ only: ['providers'] });
}

function providerTestUrl(providerId: string): string {
    return testAdminAiProvider.url(providerId);
}
</script>

<template>
    <Head :title="t('ai.installation.title')" />

    <div class="flex min-h-full flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('ai.installation.title') }}
                    </h1>
                    <Badge
                        class="shrink-0 bg-accent text-accent-foreground hover:bg-accent"
                    >
                        {{ t('ai.installation.badge') }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('ai.installation.description') }}
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <span
                    v-if="settingsForm.recentlySuccessful"
                    role="status"
                    class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3 py-1.5 font-caption text-caption text-accent-foreground"
                >
                    <CheckCircle2 class="size-3.5" aria-hidden="true" />
                    {{ t('ai.saved') }}
                </span>
                <Button
                    type="submit"
                    form="ai-settings-form"
                    :disabled="settingsForm.processing"
                >
                    <Check aria-hidden="true" />
                    {{ t('ai.installation.save') }}
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-3xl flex-1 flex-col px-4 py-8 sm:px-8"
        >
            <form
                id="ai-settings-form"
                class="flex flex-col divide-y divide-border"
                @submit.prevent="submitSettings"
            >
                <!-- AI priority order -->
                <section class="flex flex-col gap-4 pb-8">
                    <div
                        class="flex items-start gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                        >
                            <Layers class="size-5" aria-hidden="true" />
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('ai.installation.priorityTitle') }}
                                </h2>
                                <Badge variant="secondary">
                                    {{ t('ai.installation.priorityBadge') }}
                                </Badge>
                            </div>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{ t('ai.installation.priorityDescription') }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md border border-border bg-background px-2.5 py-1 font-caption text-caption text-muted-foreground"
                                >
                                    <User class="size-3.5" aria-hidden="true" />
                                    {{ t('ai.installation.priorityUser') }}
                                </span>
                                <ChevronRight
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md border border-border bg-background px-2.5 py-1 font-caption text-caption text-muted-foreground"
                                >
                                    <Home class="size-3.5" aria-hidden="true" />
                                    {{ t('ai.installation.priorityHousehold') }}
                                </span>
                                <ChevronRight
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md border border-primary bg-accent px-2.5 py-1 font-caption text-caption text-accent-foreground"
                                >
                                    <Server
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {{
                                        t(
                                            'ai.installation.priorityInstallation',
                                        )
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Ticket cloud privacy -->
                <section class="flex items-start justify-between gap-6 py-8">
                    <div class="flex max-w-prose flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('ai.tickets.title') }}
                        </h2>
                        <p
                            class="font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ t('ai.tickets.installationDescription') }}
                        </p>
                        <p
                            v-if="allowCloudTicketsError"
                            class="font-caption text-caption text-destructive"
                            role="alert"
                        >
                            {{ allowCloudTicketsError }}
                        </p>
                    </div>
                    <Switch
                        :checked="settingsForm.allow_cloud_tickets"
                        :aria-label="t('ai.tickets.title')"
                        @update:checked="
                            (value: boolean) =>
                                (settingsForm.allow_cloud_tickets = value)
                        "
                    />
                </section>

                <!-- Installation AI providers -->
                <section class="py-8">
                    <AiProvidersForm
                        embedded
                        :base-url="adminAiProvidersIndex.url()"
                        :test-config-url="testAdminAiProviderConfig.url()"
                        :test-provider-url="providerTestUrl"
                        :providers="providers"
                        :title="t('ai.installation.providersTitle')"
                        :description="t('ai.installation.providersDescription')"
                        :empty-text="t('admin.aiProviders.empty')"
                        :show-global-badge="true"
                        :catalog-providers="catalogProviders"
                        :catalog-models="catalogModels"
                        :catalog-prefill="catalogPrefill"
                        :catalog-search-url="catalogSearchUrl"
                        @refresh="refreshProviders"
                    />
                </section>

                <!-- Installation extra global prompts -->
                <AiPromptsSection
                    v-model:global-prompt="settingsForm.global_prompt"
                    v-model:module-prompts="settingsForm.module_prompts"
                    class="pt-8"
                    :title="t('ai.installation.promptsTitle')"
                    :description="t('ai.installation.promptsDescription')"
                    :modules-description="
                        t('ai.installation.promptsModulesDescription')
                    "
                    :placeholders="{
                        global: t('ai.installation.globalPlaceholder'),
                        economy: t('ai.installation.economyPlaceholder'),
                        recipes: t('ai.installation.recipesPlaceholder'),
                        general: t('ai.installation.generalPlaceholder'),
                    }"
                    :global-error="errorFor('global_prompt')"
                    :module-errors="{
                        economy: errorFor('module_prompts.economy'),
                        recipes: errorFor('module_prompts.recipes'),
                        general: errorFor('module_prompts.general'),
                    }"
                    :disabled="settingsForm.processing"
                />
            </form>
        </main>
    </div>
</template>
