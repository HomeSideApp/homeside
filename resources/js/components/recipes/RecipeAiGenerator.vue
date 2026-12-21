<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CircleCheck,
    Download,
    Loader2,
    RotateCcw,
    Sparkles,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { generate as generateRecipe } from '@/actions/App/Http/Controllers/Web/RecipeAiController';
import type {
    AiProviderInfo,
    AiRecipeResult,
} from '@/components/recipes/recipeEditorTypes';
import {
    formatAmount,
    formatDuration,
} from '@/components/recipes/recipeFormat';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        open: boolean;
        hasProvider?: boolean | null;
        extraPrompt?: string | null;
        provider?: AiProviderInfo | null;
    }>(),
    {
        hasProvider: null,
        extraPrompt: null,
        provider: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    applied: [recipe: AiRecipeResult];
}>();

const prompt = ref('');
const extraInstructions = ref('');
const loading = ref(false);
const error = ref<string | null>(null);
const result = ref<AiRecipeResult | null>(null);
const providerFromResponse = ref<AiProviderInfo | null>(null);

const generation = useHttp<{ prompt: string }, any>(generateRecipe(), {
    prompt: '',
});

const providerInfo = computed<AiProviderInfo | null>(
    () => providerFromResponse.value ?? props.provider ?? null,
);

const providerScopeLabel = computed<string>(() => {
    const scope = providerInfo.value?.scope ?? 'global';

    return t(`recipes.aiGenerator.providerScope.${scope}`);
});

const canGenerate = computed<boolean>(
    () => prompt.value.trim() !== '' && !loading.value,
);

const detectedIngredients = computed(() => result.value?.ingredients ?? []);

const matchedCount = computed<number>(
    () =>
        detectedIngredients.value.filter(
            (ingredient) => ingredient.matched != null,
        ).length,
);

const newCount = computed<number>(
    () => detectedIngredients.value.length - matchedCount.value,
);

const resultMetaLine = computed<string>(() => {
    const recipe = result.value;

    if (!recipe) {
        return '';
    }

    const parts: string[] = [];

    if (recipe.servings != null) {
        parts.push(
            t('recipes.aiGenerator.metaServings', {
                count: recipe.servings,
            }),
        );
    }

    if (recipe.prep_time_seconds) {
        parts.push(
            t('recipes.aiGenerator.metaPrep', {
                time: formatDuration(recipe.prep_time_seconds),
            }),
        );
    }

    if (recipe.cook_time_seconds) {
        parts.push(
            t('recipes.aiGenerator.metaCook', {
                time: formatDuration(recipe.cook_time_seconds),
            }),
        );
    }

    const tags = (recipe.tags ?? []).filter(
        (tag): tag is string => typeof tag === 'string' && tag.trim() !== '',
    );

    if (tags.length > 0) {
        parts.push(tags.join(', '));
    }

    return parts.join(' · ');
});

function buildPrompt(): string {
    const base = prompt.value.trim();
    const extra = extraInstructions.value.trim();
    const combined = extra ? `${base}\n\n${extra}` : base;

    return combined.slice(0, 500);
}

async function generate(): Promise<void> {
    if (!canGenerate.value) {
        return;
    }

    loading.value = true;
    error.value = null;
    result.value = null;

    try {
        generation.prompt = buildPrompt();
        await generation.submit({
            onSuccess: (recipe: any) => {
                result.value = recipe as AiRecipeResult;
                providerFromResponse.value =
                    (recipe?.provider as AiProviderInfo | null) ?? null;
            },
            onHttpException: (response: any) => {
                let data: any = response?.data;

                if (typeof data === 'string') {
                    try {
                        data = JSON.parse(data);
                    } catch {
                        data = { message: data };
                    }
                }

                error.value = String(
                    data?.message ?? t('recipes.aiGenerator.generationError'),
                );
            },
        });
    } catch {
        if (!error.value) {
            error.value = t('common.validation.connection');
        }
    } finally {
        loading.value = false;
    }
}

function applyResult(): void {
    if (!result.value) {
        return;
    }

    emit('applied', result.value);
    emit('update:open', false);
    result.value = null;
    error.value = null;
    prompt.value = '';
    extraInstructions.value = '';
}

function close(): void {
    emit('update:open', false);
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            error.value = null;
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex max-h-[90vh] w-full flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
        >
            <div
                class="flex shrink-0 items-start gap-3.5 border-b border-border bg-card p-6"
            >
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                >
                    <Sparkles class="size-5" aria-hidden="true" />
                </div>
                <div class="flex min-w-0 flex-col gap-1">
                    <DialogTitle
                        class="font-headline text-headline-sm text-foreground"
                    >
                        {{ t('recipes.aiGenerator.title') }}
                    </DialogTitle>
                    <DialogDescription
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ t('recipes.aiGenerator.description') }}
                    </DialogDescription>
                </div>
            </div>

            <div class="flex flex-col gap-5 overflow-y-auto p-6">
                <div class="flex flex-col gap-1.5">
                    <label
                        class="font-label text-label-md text-foreground"
                        for="ai-modal-prompt"
                        >{{ t('recipes.aiGenerator.promptLabel') }}</label
                    >
                    <Textarea
                        id="ai-modal-prompt"
                        v-model="prompt"
                        :placeholder="
                            t('recipes.aiGenerator.promptPlaceholder')
                        "
                        rows="3"
                        class="bg-background"
                        :disabled="loading"
                    />
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="ai-modal-extra"
                            >{{ t('recipes.aiGenerator.extraLabel') }}</label
                        >
                        <span
                            class="font-caption text-caption text-muted-foreground"
                            >{{ t('recipes.aiGenerator.optional') }}</span
                        >
                    </div>
                    <Input
                        id="ai-modal-extra"
                        v-model="extraInstructions"
                        :placeholder="t('recipes.aiGenerator.extraPlaceholder')"
                        :disabled="loading"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-4 border-t border-border pt-4"
                >
                    <div
                        v-if="providerInfo"
                        class="flex min-w-0 items-center gap-2 text-muted-foreground"
                    >
                        <Sparkles class="size-4 shrink-0" aria-hidden="true" />
                        <span class="truncate font-caption text-caption">{{
                            t('recipes.aiGenerator.providerLine', {
                                provider: `${providerInfo.name} · ${providerInfo.model}`,
                                scope: providerScopeLabel,
                            })
                        }}</span>
                    </div>
                    <div v-else class="flex-1" />

                    <div class="flex shrink-0 items-center gap-3">
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="loading"
                            @click="close"
                        >
                            {{ t('common.actions.cancel') }}
                        </Button>
                        <Button
                            type="button"
                            :disabled="!canGenerate"
                            @click="generate"
                        >
                            <Loader2
                                v-if="loading"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <Sparkles
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{
                                loading
                                    ? t('recipes.aiGenerator.generating')
                                    : t('recipes.aiGenerator.generateAction')
                            }}
                        </Button>
                    </div>
                </div>

                <div
                    v-if="loading"
                    role="status"
                    aria-live="polite"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-background p-5"
                >
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5">
                            <Loader2
                                class="size-4 shrink-0 animate-spin text-primary"
                                aria-hidden="true"
                            />
                            <span
                                class="font-label text-label-md text-foreground"
                                >{{ t('recipes.aiGenerator.generating') }}</span
                            >
                        </div>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                            >{{
                                t('recipes.aiGenerator.loadingSubtitle')
                            }}</span
                        >
                    </div>
                    <div class="flex flex-col gap-2.5">
                        <div
                            class="h-5 w-2/5 animate-pulse rounded-md bg-muted"
                        />
                        <div
                            class="h-4 w-3/5 animate-pulse rounded-md bg-muted"
                        />
                        <div class="grid grid-cols-3 gap-3 pt-1">
                            <div
                                class="h-9 animate-pulse rounded-md bg-muted"
                            />
                            <div
                                class="h-9 animate-pulse rounded-md bg-muted"
                            />
                            <div
                                class="h-9 animate-pulse rounded-md bg-muted"
                            />
                        </div>
                    </div>
                </div>

                <div
                    v-if="error && !loading"
                    role="alert"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-destructive/40 bg-destructive/10 p-4"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <AlertTriangle
                            class="mt-0.5 size-5 shrink-0 text-destructive"
                            aria-hidden="true"
                        />
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <span
                                class="font-label text-label-md text-destructive"
                                >{{ t('recipes.aiGenerator.errorTitle') }}</span
                            >
                            <p
                                class="font-body text-body-sm text-pretty text-foreground"
                            >
                                {{ error }}
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        class="shrink-0"
                        @click="generate"
                    >
                        <RotateCcw class="size-4" aria-hidden="true" />
                        {{ t('recipes.aiGenerator.retry') }}
                    </Button>
                </div>

                <div
                    v-if="result && !loading"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-background p-5"
                >
                    <div
                        class="flex items-start justify-between gap-4 border-b border-border pb-3.5"
                    >
                        <div class="flex min-w-0 flex-col gap-1">
                            <Badge variant="accent" class="self-start">
                                <CircleCheck
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                {{ t('recipes.aiGenerator.resultBadge') }}
                            </Badge>
                            <h3
                                class="mt-1 font-title text-title-md text-foreground"
                            >
                                {{ result.name }}
                            </h3>
                            <p
                                v-if="resultMetaLine"
                                class="font-body text-body-sm text-muted-foreground tabular-nums"
                            >
                                {{ resultMetaLine }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            class="shrink-0"
                            @click="applyResult"
                        >
                            <Download class="size-4" aria-hidden="true" />
                            {{ t('recipes.aiGenerator.apply') }}
                        </Button>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-label text-label-md text-foreground"
                                >{{
                                    t('recipes.aiGenerator.ingredientsTitle', {
                                        count: detectedIngredients.length,
                                    })
                                }}</span
                            >
                            <span
                                class="font-caption text-caption text-muted-foreground tabular-nums"
                                >{{
                                    t('recipes.aiGenerator.catalogSummary', {
                                        matched: matchedCount,
                                        newCount: newCount,
                                    })
                                }}</span
                            >
                        </div>
                        <ul
                            class="divide-y divide-border rounded-md border border-border bg-card"
                        >
                            <li
                                v-for="(
                                    ingredient, index
                                ) in detectedIngredients"
                                :key="`${ingredient.name}-${index}`"
                                class="flex items-center justify-between gap-3 px-3.5 py-2"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="shrink-0 font-label text-label-md text-foreground tabular-nums"
                                        >{{
                                            formatAmount(
                                                ingredient.quantity,
                                                ingredient.unit,
                                            ) || '—'
                                        }}</span
                                    >
                                    <span
                                        class="truncate font-body text-body-sm text-foreground"
                                        >{{ ingredient.name }}</span
                                    >
                                </div>
                                <Badge
                                    :variant="
                                        ingredient.matched
                                            ? 'accent'
                                            : 'secondary'
                                    "
                                    class="shrink-0"
                                >
                                    {{
                                        ingredient.matched
                                            ? t(
                                                  'recipes.aiGenerator.matchedBadge',
                                              )
                                            : t('recipes.aiGenerator.newBadge')
                                    }}
                                </Badge>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
