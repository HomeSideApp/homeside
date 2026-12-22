<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, CheckCircle2, Info, Sparkles } from '@lucide/vue';
import { computed, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    test as testHouseholdAiProvider,
    testConfig as testHouseholdAiProviderConfig,
} from '@/actions/App/Http/Controllers/Web/AiProviderController';
import AiPromptsSection from '@/components/households/AiPromptsSection.vue';
import AiProvidersForm from '@/components/households/AiProvidersForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import type {
    AiModulePrompts,
    AiProvider,
    CatalogModel,
    CatalogPrefillData,
    CatalogProvider,
    HouseholdSummary,
    PaginatedData,
} from '@/types';

type ModuleDef = {
    value: string;
    label: string;
    agents: Array<{
        name: string;
        label: string;
        description: string | null;
    }>;
};

type InstallationSummary = {
    provider_name: string | null;
    model: string | null;
};

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        household: HouseholdSummary;
        use_own_ai?: boolean;
        allow_cloud_tickets?: boolean;
        extra_prompt?: string | null;
        module_prompts?: Partial<AiModulePrompts> | null;
        installation?: InstallationSummary | null;
        providers: AiProvider[];
        available_modules?: ModuleDef[];
        catalogProviders?: PaginatedData<CatalogProvider> | null;
        catalogModels?: PaginatedData<CatalogModel> | null;
        catalogPrefill?: CatalogPrefillData | null;
    }>(),
    {
        use_own_ai: true,
        allow_cloud_tickets: true,
        extra_prompt: null,
        module_prompts: null,
        installation: null,
        available_modules: () => [],
        catalogProviders: null,
        catalogModels: null,
        catalogPrefill: null,
    },
);

const settingsUrl = computed(
    () => `/households/${props.household.id}/settings/edit`,
);
const aiSettingsUrl = computed(
    () => `/households/${props.household.id}/ai-settings`,
);
const catalogSearchUrl = computed(
    () =>
        `/households/${props.household.id}/settings/ai-providers/catalog/search`,
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'nav.households', href: '/households' },
            {
                title: props.household.name,
                href: settingsUrl.value,
            },
            { title: 'ai.household.breadcrumb', href: '#' },
        ],
    });
});

const form = useForm('put', aiSettingsUrl.value, {
    use_own_ai: props.use_own_ai,
    allow_cloud_tickets: props.allow_cloud_tickets,
    extra_prompt: props.extra_prompt,
    module_prompts: {
        economy: props.module_prompts?.economy ?? null,
        recipes: props.module_prompts?.recipes ?? null,
        general: props.module_prompts?.general ?? null,
    } as AiModulePrompts,
});

const installationSummary = computed(() => {
    const providerName = props.installation?.provider_name?.trim();
    const model = props.installation?.model?.trim();

    if (providerName && model) {
        return `${providerName} · ${model}`;
    }

    if (providerName) {
        return providerName;
    }

    if (model) {
        return model;
    }

    return t('ai.household.defaultInstallation');
});

function errorFor(field: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[field];
}

function normalizePrompt(value: string | null | undefined): string | null {
    if (!value || value.trim() === '') {
        return null;
    }

    return value;
}

function submitSettings(): void {
    form.transform((data) => ({
        use_own_ai: data.use_own_ai,
        allow_cloud_tickets: data.allow_cloud_tickets,
        extra_prompt: normalizePrompt(data.extra_prompt),
        module_prompts: {
            economy: normalizePrompt(data.module_prompts.economy),
            recipes: normalizePrompt(data.module_prompts.recipes),
            general: normalizePrompt(data.module_prompts.general),
        },
    })).put(aiSettingsUrl.value, { preserveScroll: true });
}

function refreshProviders(): void {
    router.reload({ only: ['providers'] });
}

function providerTestUrl(providerId: string): string {
    return testHouseholdAiProvider.url({
        household: props.household.id,
        provider: providerId,
    });
}
</script>

<template>
    <Head :title="t('ai.household.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child>
                    <Link
                        :href="settingsUrl"
                        :aria-label="t('ai.household.backLabel')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col">
                    <nav
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link href="/households" class="hover:text-foreground">
                            {{ t('nav.households') }}
                        </Link>
                        <span>/</span>
                        <Link
                            :href="settingsUrl"
                            class="truncate hover:text-foreground"
                        >
                            {{ household.name }}
                        </Link>
                        <span>/</span>
                        <span class="truncate text-foreground">
                            {{ t('ai.household.breadcrumb') }}
                        </span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1
                            class="truncate font-headline text-headline-lg text-foreground"
                        >
                            {{ t('ai.household.title') }}
                        </h1>
                        <Badge
                            class="shrink-0 bg-accent text-accent-foreground hover:bg-accent"
                        >
                            {{ household.name }}
                        </Badge>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:shrink-0">
                <span
                    v-if="form.recentlySuccessful"
                    role="status"
                    class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3 py-1.5 font-caption text-caption text-accent-foreground"
                >
                    <CheckCircle2 class="size-3.5" aria-hidden="true" />
                    {{ t('ai.saved') }}
                </span>
                <Button variant="outline" as-child>
                    <Link :href="settingsUrl">
                        {{ t('ai.household.cancel') }}
                    </Link>
                </Button>
                <Button
                    type="submit"
                    form="household-ai-settings-form"
                    :disabled="form.processing"
                >
                    <Check aria-hidden="true" />
                    {{ t('ai.household.save') }}
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-3xl flex-1 flex-col px-4 py-8 sm:px-8"
        >
            <form
                id="household-ai-settings-form"
                class="flex flex-col divide-y divide-border"
                @submit.prevent="submitSettings"
            >
                <!-- Own AI mode -->
                <section class="flex flex-col gap-4 pb-8">
                    <div
                        class="flex items-start justify-between gap-6 rounded-lg border border-border bg-card p-5"
                    >
                        <div class="flex min-w-0 items-start gap-3.5">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                            >
                                <Sparkles class="size-5" aria-hidden="true" />
                            </div>
                            <div class="flex max-w-prose flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2
                                        class="font-title text-title-md text-foreground"
                                    >
                                        {{ t('ai.household.ownTitle') }}
                                    </h2>
                                    <Badge
                                        :variant="
                                            form.use_own_ai
                                                ? 'accent'
                                                : 'secondary'
                                        "
                                    >
                                        {{
                                            form.use_own_ai
                                                ? t('ai.household.badgeCustom')
                                                : t(
                                                      'ai.household.badgeInherited',
                                                  )
                                        }}
                                    </Badge>
                                </div>
                                <p
                                    class="font-body text-body-sm text-pretty text-muted-foreground"
                                >
                                    {{
                                        t('ai.household.ownDescription', {
                                            name: household.name,
                                        })
                                    }}
                                </p>
                            </div>
                        </div>
                        <Switch
                            :checked="form.use_own_ai"
                            :aria-label="t('ai.household.ownTitle')"
                            @update:checked="
                                (value: boolean) => (form.use_own_ai = value)
                            "
                        />
                    </div>

                    <div
                        v-if="!form.use_own_ai"
                        class="flex items-center gap-3 rounded-lg border border-border bg-secondary/50 p-4"
                        role="status"
                    >
                        <Info
                            class="size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <p class="font-body text-body-sm text-foreground">
                            {{
                                t('ai.household.inheritedNotice', {
                                    summary: installationSummary,
                                    name: household.name,
                                })
                            }}
                        </p>
                    </div>
                </section>

                <!-- Editable body when the household uses its own AI -->
                <div
                    v-show="form.use_own_ai"
                    class="flex flex-col divide-y divide-border"
                >
                    <!-- Ticket privacy -->
                    <section
                        class="flex items-start justify-between gap-6 py-8"
                    >
                        <div class="flex max-w-prose flex-col gap-1">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('ai.tickets.title') }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{
                                    t('ai.tickets.householdDescription', {
                                        name: household.name,
                                    })
                                }}
                            </p>
                            <p
                                v-if="errorFor('allow_cloud_tickets')"
                                class="font-caption text-caption text-destructive"
                                role="alert"
                            >
                                {{ errorFor('allow_cloud_tickets') }}
                            </p>
                        </div>
                        <Switch
                            :checked="form.allow_cloud_tickets"
                            :aria-label="t('ai.tickets.title')"
                            @update:checked="
                                (value: boolean) =>
                                    (form.allow_cloud_tickets = value)
                            "
                        />
                    </section>

                    <!-- Household providers -->
                    <section class="py-8">
                        <AiProvidersForm
                            embedded
                            :base-url="`/households/${household.id}/settings/ai-providers`"
                            :test-config-url="
                                testHouseholdAiProviderConfig.url(household.id)
                            "
                            :test-provider-url="providerTestUrl"
                            :providers="providers"
                            :title="t('ai.household.providersTitle')"
                            :description="
                                t('ai.household.providersDescription', {
                                    name: household.name,
                                })
                            "
                            :empty-text="t('households.aiProviders.empty')"
                            :catalog-providers="catalogProviders"
                            :catalog-models="catalogModels"
                            :catalog-prefill="catalogPrefill"
                            :catalog-search-url="catalogSearchUrl"
                            @refresh="refreshProviders"
                        />
                    </section>

                    <!-- Household extra prompts -->
                    <AiPromptsSection
                        v-model:global-prompt="form.extra_prompt"
                        v-model:module-prompts="form.module_prompts"
                        class="pt-8"
                        :title="t('ai.household.promptsTitle')"
                        :description="
                            t('ai.household.promptsDescription', {
                                name: household.name,
                            })
                        "
                        :modules-description="
                            t('ai.household.promptsModulesDescription')
                        "
                        :placeholders="{
                            global: t('ai.household.globalPlaceholder'),
                            economy: t('ai.household.economyPlaceholder'),
                            recipes: t('ai.household.recipesPlaceholder'),
                            general: t('ai.household.generalPlaceholder'),
                        }"
                        :global-error="errorFor('extra_prompt')"
                        :module-errors="{
                            economy: errorFor('module_prompts.economy'),
                            recipes: errorFor('module_prompts.recipes'),
                            general: errorFor('module_prompts.general'),
                        }"
                        :disabled="form.processing"
                    />
                </div>
            </form>
        </main>
    </div>
</template>
