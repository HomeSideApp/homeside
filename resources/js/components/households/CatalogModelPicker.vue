<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Paperclip, Brain, Wrench, FileJson, Cpu } from '@lucide/vue';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import SearchInput from '@/components/SearchInput.vue';
import { Skeleton } from '@/components/ui/skeleton';
import type {
    CatalogProvider,
    CatalogModel,
    CatalogPrefillData,
    PaginatedData,
} from '@/types';

const { t } = useI18n();

const props = defineProps<{
    /** Paginated catalog providers from Inertia partial reload. */
    catalogProviders: PaginatedData<CatalogProvider> | null;
    /** Paginated catalog models from Inertia partial reload. */
    catalogModels: PaginatedData<CatalogModel> | null;
    /** Prefill data from Inertia partial reload. */
    catalogPrefill: CatalogPrefillData | null;
    /** URL to hit for catalog search via Inertia partial reload. */
    catalogSearchUrl: string;
}>();

const emit = defineEmits<{
    /** Emitted when a model is selected and prefill data is fetched. */
    select: [prefill: CatalogPrefillData];
}>();

const searchQuery = ref('');
const loadingPrefill = ref(false);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

function onSearch() {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        if (searchQuery.value.trim() === '') {
            return;
        }

        router.get(
            props.catalogSearchUrl,
            { q: searchQuery.value },
            {
                only: ['catalogProviders', 'catalogModels'],
                preserveState: true,
                replace: true,
            },
        );
    }, 300);
}

function selectProvider(slug: string) {
    router.get(
        props.catalogSearchUrl,
        { provider_slug: slug },
        {
            only: ['catalogModels'],
            preserveState: true,
            replace: true,
        },
    );
}

function selectModel(model: CatalogModel) {
    loadingPrefill.value = true;

    router.get(
        props.catalogSearchUrl,
        {
            provider_slug: model.provider_slug,
            model_id: model.model_id,
        },
        {
            only: ['catalogPrefill'],
            preserveState: true,
            replace: true,
        },
    );
}

// Watch for prefill responses while the catalog dialog is open.
watch(
    () => props.catalogPrefill,
    (prefill) => {
        if (prefill) {
            emit('select', prefill);
            loadingPrefill.value = false;
        }
    },
);

function formatCost(value: number | string | null): string | null {
    if (value === null || value === undefined) {
        return null;
    }

    const num = typeof value === 'string' ? parseFloat(value) : value;

    if (Number.isNaN(num) || num === 0) {
        return null;
    }

    if (num < 0.01) {
        return `$${(num * 1000).toFixed(2)}/M`;
    }

    return `$${num.toFixed(4)}/tok`;
}

function formatTokens(value: number | null): string | null {
    if (value === null) {
        return null;
    }

    if (value >= 1_000_000) {
        return `${(value / 1_000_000).toFixed(1)}M`;
    }

    if (value >= 1_000) {
        return `${(value / 1_000).toFixed(0)}K`;
    }

    return value.toString();
}

const hasResults = (
    providers: PaginatedData<CatalogProvider> | null,
    models: PaginatedData<CatalogModel> | null,
) => {
    return (
        (providers?.data && providers.data.length > 0) ||
        (models?.data && models.data.length > 0)
    );
};
</script>

<template>
    <div class="space-y-5">
        <!-- Unified search -->
        <SearchInput
            v-model="searchQuery"
            always-open
            input-class="w-full"
            :placeholder="t('catalog.searchModels')"
            @update:model-value="onSearch"
        />

        <!-- Loading skeleton -->
        <div
            v-if="searchQuery && !catalogProviders && !catalogModels"
            class="flex flex-col gap-2"
        >
            <Skeleton v-for="i in 4" :key="i" class="h-16 w-full" />
        </div>

        <!-- Results -->
        <div
            v-else-if="
                searchQuery && hasResults(catalogProviders, catalogModels)
            "
            class="flex flex-col gap-5"
        >
            <!-- Providers section -->
            <div
                v-if="
                    catalogProviders?.data && catalogProviders.data.length > 0
                "
                class="flex flex-col gap-2.5"
            >
                <p
                    class="font-label text-caption tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('catalog.providers') }}
                </p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        v-for="provider in catalogProviders.data"
                        :key="provider.slug"
                        type="button"
                        class="flex items-center gap-3 rounded-md border border-border bg-background p-3 text-left transition-colors hover:border-primary hover:bg-secondary/50"
                        @click="selectProvider(provider.slug)"
                    >
                        <img
                            v-if="provider.logo_url"
                            :src="provider.logo_url"
                            :alt="provider.name"
                            class="size-9 shrink-0 rounded-md"
                        />
                        <div
                            v-else
                            class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-foreground"
                        >
                            <Cpu class="size-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <p
                                class="truncate font-label text-label-md text-foreground"
                            >
                                {{ provider.name }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ provider.models_count }}
                                {{ t('catalog.models') }}
                            </p>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Models section -->
            <div
                v-if="catalogModels?.data && catalogModels.data.length > 0"
                class="flex flex-col gap-2.5"
            >
                <p
                    class="font-label text-caption tracking-wider text-muted-foreground uppercase"
                >
                    {{ t('catalog.models') }}
                </p>
                <div class="flex flex-col gap-2">
                    <button
                        v-for="model in catalogModels.data"
                        :key="model.id"
                        type="button"
                        class="flex items-center justify-between gap-4 rounded-md border border-border bg-background p-3.5 text-left transition-colors hover:border-primary hover:bg-secondary/40 disabled:cursor-wait disabled:opacity-60"
                        :disabled="loadingPrefill"
                        @click="selectModel(model)"
                    >
                        <div class="flex min-w-0 items-start gap-3">
                            <img
                                v-if="model.provider?.logo_url"
                                :src="model.provider.logo_url"
                                :alt="model.provider?.name"
                                class="mt-0.5 size-9 shrink-0 rounded-md"
                            />
                            <div
                                v-else
                                class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-foreground"
                            >
                                <Cpu class="size-4" aria-hidden="true" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="font-label text-label-md text-foreground"
                                        >{{ model.name }}</span
                                    >
                                    <span
                                        v-if="model.provider?.name"
                                        class="font-caption text-caption text-muted-foreground"
                                        >{{ model.provider.name }}</span
                                    >
                                </div>
                                <span
                                    class="truncate font-code text-caption text-muted-foreground"
                                    >{{ model.model_id }}</span
                                >
                                <div
                                    class="mt-1 flex flex-wrap items-center gap-3 font-caption text-caption text-muted-foreground"
                                >
                                    <span v-if="model.context_window">{{
                                        formatTokens(model.context_window)
                                    }}</span>
                                    <span v-if="model.cost_input">
                                        {{ formatCost(model.cost_input) }} in /
                                        {{ formatCost(model.cost_output) }} out
                                    </span>
                                    <span v-if="model.family">{{
                                        model.family
                                    }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <span
                                v-if="model.reasoning"
                                :title="t('catalog.reasoning')"
                                class="flex size-7 items-center justify-center rounded-md border border-border bg-card text-foreground"
                            >
                                <Brain class="size-3.5" aria-hidden="true" />
                            </span>
                            <span
                                v-if="model.attachment"
                                :title="t('catalog.vision')"
                                class="flex size-7 items-center justify-center rounded-md border border-border bg-card text-foreground"
                            >
                                <Paperclip
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                            </span>
                            <span
                                v-if="model.tool_call"
                                :title="t('catalog.tools')"
                                class="flex size-7 items-center justify-center rounded-md border border-border bg-card text-foreground"
                            >
                                <Wrench class="size-3.5" aria-hidden="true" />
                            </span>
                            <span
                                v-if="model.structured_output"
                                :title="t('catalog.json')"
                                class="flex size-7 items-center justify-center rounded-md border border-border bg-card text-foreground"
                            >
                                <FileJson class="size-3.5" aria-hidden="true" />
                            </span>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else-if="searchQuery"
            class="py-6 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('catalog.noResults') }}
        </div>
    </div>
</template>
