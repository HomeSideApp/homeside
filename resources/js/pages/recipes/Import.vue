<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    FileCode2,
    Globe,
    Link2,
    Loader2,
    RotateCw,
    Sparkles,
} from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import RecipeImportPreview from '@/components/recipes/RecipeImportPreview.vue';
import type {
    ImportPreviewResponse,
    ImportedRecipePreview,
} from '@/components/recipes/recipeImportTypes';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { index as recipesIndex } from '@/routes/recipes';
import {
    cooklang as previewCooklang,
    jsonLd as previewJsonLd,
    review as reviewImport,
} from '@/routes/recipes/import';

type ImportTab = 'url' | 'cooklang';

const { t } = useI18n();

const activeTab = ref<ImportTab>('url');
const url = ref('');
const jsonLdText = ref('');
const cooklangText = ref('');

const loading = ref(false);
const errorMessage = ref<string | null>(null);
const preview = ref<ImportedRecipePreview | null>(null);

const confirming = ref(false);
const confirmError = ref<string | null>(null);

const jsonLdRequest = useHttp<
    { url?: string; json_ld?: string },
    ImportPreviewResponse
>(previewJsonLd(), {});
const cooklangRequest = useHttp<{ cooklang: string }, ImportPreviewResponse>(
    previewCooklang(),
    { cooklang: '' },
);

function extractErrorMessage(response: { data: unknown }): string | null {
    let data = response.data;

    if (typeof data === 'string') {
        try {
            data = JSON.parse(data);
        } catch {
            return null;
        }
    }

    if (!data || typeof data !== 'object') {
        return null;
    }

    const record = data as Record<string, unknown>;

    if (typeof record.error === 'string' && record.error.trim() !== '') {
        return record.error;
    }

    if (record.errors && typeof record.errors === 'object') {
        const errors = record.errors as Record<string, unknown>;

        for (const field of ['url', 'cooklang', 'recipe']) {
            const value = errors[field];

            if (Array.isArray(value) && typeof value[0] === 'string') {
                return value[0];
            }
        }
    }

    if (typeof record.message === 'string' && record.message.trim() !== '') {
        return record.message;
    }

    return null;
}

function applyPreview(response: ImportPreviewResponse): void {
    const recipe = response?.data?.recipe ?? null;

    if (!recipe) {
        errorMessage.value = t('recipes.import.error.description');

        return;
    }

    preview.value = recipe;
}

async function analyze(): Promise<void> {
    if (loading.value) {
        return;
    }

    loading.value = true;
    errorMessage.value = null;
    confirmError.value = null;
    preview.value = null;

    try {
        if (activeTab.value === 'cooklang') {
            if (!cooklangText.value.trim()) {
                errorMessage.value = t(
                    'recipes.import.errors.cooklangRequired',
                );

                return;
            }

            cooklangRequest.cooklang = cooklangText.value;

            await cooklangRequest.submit({
                onSuccess: (response) => {
                    applyPreview(response);
                },
                onHttpException: (response) => {
                    errorMessage.value =
                        extractErrorMessage(response) ??
                        t('recipes.import.error.description');
                },
                onNetworkError: () => {
                    errorMessage.value = t('common.validation.connection');
                },
            });

            return;
        }

        const hasUrl = url.value.trim() !== '';
        const hasJsonLd = jsonLdText.value.trim() !== '';

        if (!hasUrl && !hasJsonLd) {
            errorMessage.value = t('recipes.import.errors.urlRequired');

            return;
        }

        if (hasUrl) {
            jsonLdRequest.url = url.value.trim();
            jsonLdRequest.json_ld = undefined;
        } else {
            jsonLdRequest.url = undefined;
            jsonLdRequest.json_ld = jsonLdText.value.trim();
        }

        await jsonLdRequest.submit({
            onSuccess: (response) => {
                applyPreview(response);
            },
            onHttpException: (response) => {
                errorMessage.value =
                    extractErrorMessage(response) ??
                    t('recipes.import.error.description');
            },
            onNetworkError: () => {
                errorMessage.value = t('common.validation.connection');
            },
        });
    } catch {
        if (!errorMessage.value) {
            errorMessage.value = t('recipes.import.error.description');
        }
    } finally {
        loading.value = false;
    }
}

function confirmImport(): void {
    if (!preview.value || confirming.value) {
        return;
    }

    confirming.value = true;
    confirmError.value = null;

    router.post(
        reviewImport.url(),
        { recipe: preview.value },
        {
            preserveScroll: true,
            onError: () => {
                confirmError.value = t('recipes.import.errors.confirm');
            },
            onHttpException: (response) => {
                confirmError.value =
                    extractErrorMessage(response) ??
                    t('recipes.import.errors.confirm');
            },
            onNetworkError: () => {
                confirmError.value = t('common.validation.connection');
            },
            onFinish: () => {
                confirming.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('recipes.import.title')" />

    <div class="flex flex-col">
        <header
            class="flex items-center gap-4 border-b border-border px-4 py-4 sm:px-8 sm:py-5"
        >
            <Button variant="outline" size="icon" as-child class="shrink-0">
                <Link
                    :href="recipesIndex.url()"
                    :aria-label="t('recipes.import.back')"
                    :title="t('recipes.import.back')"
                >
                    <ArrowLeft aria-hidden="true" />
                </Link>
            </Button>

            <div class="flex min-w-0 flex-col gap-0.5">
                <nav
                    :aria-label="t('recipes.import.breadcrumbAria')"
                    class="flex items-center gap-1.5 text-muted-foreground"
                >
                    <Link
                        :href="recipesIndex.url()"
                        class="font-caption text-caption hover:text-foreground"
                    >
                        {{ t('recipes.import.breadcrumb.recipes') }}
                    </Link>
                    <span class="font-caption text-caption" aria-hidden="true">
                        ›
                    </span>
                    <span class="font-caption text-caption text-foreground">
                        {{ t('recipes.import.breadcrumb.import') }}
                    </span>
                </nav>
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('recipes.import.title') }}
                </h1>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-1 flex-col gap-8 px-4 py-6 sm:px-8 sm:py-8"
        >
            <section
                class="mx-auto flex w-full max-w-3xl flex-col gap-6 rounded-lg border border-border bg-card p-6"
                :aria-label="t('recipes.import.sourceAria')"
            >
                <div
                    role="tablist"
                    :aria-label="t('recipes.import.tabsAria')"
                    class="inline-flex gap-1 self-start rounded-md bg-secondary p-1"
                >
                    <button
                        id="tab-url"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'url'"
                        aria-controls="panel-url"
                        class="inline-flex h-9 items-center gap-2 rounded-sm px-4 font-label text-label-md transition-colors"
                        :class="
                            activeTab === 'url'
                                ? 'border border-border bg-card text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'url'"
                    >
                        <Link2 class="size-4" aria-hidden="true" />
                        {{ t('recipes.import.tabs.url') }}
                    </button>
                    <button
                        id="tab-cooklang"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'cooklang'"
                        aria-controls="panel-cooklang"
                        class="inline-flex h-9 items-center gap-2 rounded-sm px-4 font-label text-label-md transition-colors"
                        :class="
                            activeTab === 'cooklang'
                                ? 'border border-border bg-card text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'cooklang'"
                    >
                        <FileCode2 class="size-4" aria-hidden="true" />
                        {{ t('recipes.import.tabs.cooklang') }}
                    </button>
                </div>

                <div
                    v-show="activeTab === 'url'"
                    id="panel-url"
                    role="tabpanel"
                    aria-labelledby="tab-url"
                    class="flex flex-col gap-5"
                >
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('recipes.import.url.label') }}
                        </span>
                        <div class="relative flex items-center">
                            <span
                                class="pointer-events-none absolute left-3 flex items-center text-muted-foreground"
                                aria-hidden="true"
                            >
                                <Globe class="size-4" />
                            </span>
                            <Input
                                id="recipe-url-input"
                                v-model="url"
                                type="url"
                                class="h-10 bg-background pr-3 pl-10"
                                :placeholder="
                                    t('recipes.import.url.placeholder')
                                "
                                @keydown.enter.prevent="analyze"
                            />
                        </div>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('recipes.import.url.hint') }}
                        </span>
                    </label>

                    <div class="flex items-center gap-3">
                        <div class="h-px flex-1 bg-border" />
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('recipes.import.url.divider') }}
                        </span>
                        <div class="h-px flex-1 bg-border" />
                    </div>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('recipes.import.url.jsonLdLabel') }}
                        </span>
                        <Textarea
                            id="recipe-jsonld-input"
                            v-model="jsonLdText"
                            rows="4"
                            class="min-h-24 bg-background px-3 py-2.5 font-code text-code"
                            :placeholder="
                                t('recipes.import.url.jsonLdPlaceholder')
                            "
                        />
                    </label>

                    <div class="flex items-center justify-end gap-3 pt-1">
                        <Button
                            type="button"
                            :disabled="loading"
                            @click="analyze"
                        >
                            <Loader2
                                v-if="loading"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <Sparkles v-else aria-hidden="true" />
                            {{ t('recipes.import.analyze') }}
                        </Button>
                    </div>
                </div>

                <div
                    v-show="activeTab === 'cooklang'"
                    id="panel-cooklang"
                    role="tabpanel"
                    aria-labelledby="tab-cooklang"
                    class="flex flex-col gap-5"
                >
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('recipes.import.cooklang.label') }}
                        </span>
                        <Textarea
                            id="recipe-cooklang-input"
                            v-model="cooklangText"
                            rows="6"
                            class="min-h-36 bg-background px-3 py-2.5 font-code text-code"
                            :placeholder="
                                t('recipes.import.cooklang.placeholder')
                            "
                        />
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('recipes.import.cooklang.hint') }}
                        </span>
                    </label>

                    <div class="flex items-center justify-end gap-3 pt-1">
                        <Button
                            type="button"
                            :disabled="loading"
                            @click="analyze"
                        >
                            <Loader2
                                v-if="loading"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <Sparkles v-else aria-hidden="true" />
                            {{ t('recipes.import.analyze') }}
                        </Button>
                    </div>
                </div>
            </section>

            <section
                aria-live="polite"
                class="mx-auto flex w-full max-w-3xl flex-col gap-6"
            >
                <div
                    v-if="loading"
                    class="flex items-center gap-4 rounded-lg border border-border bg-card p-6"
                >
                    <Loader2
                        class="size-5 shrink-0 animate-spin text-primary"
                        aria-hidden="true"
                    />
                    <div class="flex flex-col gap-0.5">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('recipes.import.loading.title') }}
                        </span>
                        <span
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.import.loading.description') }}
                        </span>
                    </div>
                </div>

                <div
                    v-else-if="errorMessage"
                    role="alert"
                    class="flex items-center justify-between gap-4 rounded-lg border border-destructive/40 bg-destructive/10 p-5"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <AlertCircle
                            class="mt-0.5 size-5 shrink-0 text-destructive"
                            aria-hidden="true"
                        />
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <span
                                class="font-label text-label-md text-destructive"
                            >
                                {{ t('recipes.import.error.title') }}
                            </span>
                            <p
                                class="font-body text-body-sm text-pretty text-foreground"
                            >
                                {{
                                    errorMessage ||
                                    t('recipes.import.error.description')
                                }}
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        variant="destructive"
                        class="h-9 shrink-0 px-4"
                        @click="analyze"
                    >
                        <RotateCw aria-hidden="true" />
                        {{ t('recipes.import.error.retry') }}
                    </Button>
                </div>

                <template v-else-if="preview">
                    <div
                        v-if="confirmError"
                        role="alert"
                        class="flex items-center justify-between gap-4 rounded-lg border border-destructive/40 bg-destructive/10 p-5"
                    >
                        <div class="flex min-w-0 items-start gap-3">
                            <AlertCircle
                                class="mt-0.5 size-5 shrink-0 text-destructive"
                                aria-hidden="true"
                            />
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <span
                                    class="font-label text-label-md text-destructive"
                                >
                                    {{ t('recipes.import.error.title') }}
                                </span>
                                <p
                                    class="font-body text-body-sm text-pretty text-foreground"
                                >
                                    {{ confirmError }}
                                </p>
                            </div>
                        </div>
                        <Button
                            type="button"
                            variant="destructive"
                            class="h-9 shrink-0 px-4"
                            :disabled="confirming"
                            @click="confirmImport"
                        >
                            <RotateCw aria-hidden="true" />
                            {{ t('recipes.import.error.retry') }}
                        </Button>
                    </div>

                    <RecipeImportPreview
                        :recipe="preview"
                        :confirming="confirming"
                        @confirm="confirmImport"
                    />
                </template>
            </section>
        </main>
    </div>
</template>
