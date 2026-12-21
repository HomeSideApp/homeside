<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CircleCheck,
    Download,
    Loader2,
    Timer,
    Utensils,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CooklangRenderer from '@/components/recipes/CooklangRenderer.vue';
import {
    formatAmount,
    formatDuration,
} from '@/components/recipes/recipeFormat';
import type {
    ImportIngredient,
    ImportStep,
    ImportStepGroup,
    ImportTimer,
    ImportedRecipePreview,
} from '@/components/recipes/recipeImportTypes';
import { Button } from '@/components/ui/button';
import { index as recipesIndex } from '@/routes/recipes';

const props = withDefaults(
    defineProps<{
        recipe: ImportedRecipePreview;
        confirming?: boolean;
    }>(),
    {
        confirming: false,
    },
);

const emit = defineEmits<{
    (e: 'confirm'): void;
}>();

const { t } = useI18n();

interface NumberedStep {
    step: ImportStep;
    number: number;
}

interface NumberedGroup {
    key: string;
    title: string | null;
    steps: NumberedStep[];
}

const utensils = computed(() => props.recipe.cookware ?? []);
const ingredients = computed(() => props.recipe.ingredients ?? []);

function ingredientMatches(ingredient: ImportIngredient): boolean {
    if (ingredient.matched !== undefined) {
        return ingredient.matched;
    }

    if (ingredient.match_status) {
        return ingredient.match_status === 'matched';
    }

    return Boolean(ingredient.product_id);
}

const matchedCount = computed(
    () => ingredients.value.filter((item) => ingredientMatches(item)).length,
);

function difficultyLabel(difficulty: string | null): string {
    const labels: Record<string, string> = {
        easy: t('recipes.householdIndex.difficulty.easy'),
        medium: t('recipes.householdIndex.difficulty.medium'),
        hard: t('recipes.householdIndex.difficulty.hard'),
        expert: t('recipes.householdIndex.difficulty.expert'),
    };

    return labels[difficulty ?? ''] ?? difficulty ?? '—';
}

const preparationValue = computed(
    () => formatDuration(props.recipe.prep_time_seconds) || '—',
);

const cookTotalValue = computed(() => {
    const cook = formatDuration(props.recipe.cook_time_seconds) || '—';
    const total = formatDuration(props.recipe.total_time_seconds) || '—';

    return `${cook} · ${total}`;
});

const servingsValue = computed(() =>
    props.recipe.servings
        ? t('recipes.show.metaServings', { count: props.recipe.servings })
        : '—',
);

const groups = computed<ImportStepGroup[]>(() => {
    const provided = (props.recipe.step_groups ?? []).filter(
        (group) => (group.steps ?? []).length > 0,
    );

    if (provided.length > 0) {
        return provided;
    }

    const steps = props.recipe.steps ?? [];

    if (steps.length === 0) {
        return [];
    }

    return [{ section_id: null, name: null, order: 1, steps }];
});

const numberedGroups = computed<NumberedGroup[]>(() => {
    let counter = 0;

    return groups.value.map((group, groupIndex) => ({
        key: group.section_id ?? `group-${groupIndex}`,
        title: group.name ? `${groupIndex + 1}. ${group.name}` : null,
        steps: group.steps.map((step) => ({
            step,
            number: ++counter,
        })),
    }));
});

const totalSteps = computed(() =>
    numberedGroups.value.reduce(
        (total, group) => total + group.steps.length,
        0,
    ),
);

function ingredientKey(ingredient: ImportIngredient, index: number): string {
    return (
        ingredient.client_id ?? ingredient.id ?? `${ingredient.name}-${index}`
    );
}

function timerKey(timer: ImportTimer, index: number): string {
    return timer.client_id ?? timer.id ?? `${timer.duration_seconds}-${index}`;
}

function timerLabel(timer: ImportTimer): string {
    return formatDuration(timer.duration_seconds) || '';
}

function stepImageUrls(step: ImportStep): string[] {
    const images = (step.images ?? []).filter(
        (url): url is string => typeof url === 'string' && url.trim() !== '',
    );

    if (images.length > 0) {
        return images;
    }

    const legacy = step.image_url || step.image_path;

    return legacy ? [legacy] : [];
}
</script>

<template>
    <article
        class="flex flex-col overflow-hidden rounded-lg border border-border bg-card"
    >
        <div class="grid grid-cols-12 border-b border-border">
            <img
                v-if="recipe.cover_image_url"
                :src="recipe.cover_image_url"
                :alt="recipe.name"
                class="col-span-12 h-44 w-full object-cover sm:col-span-4 sm:h-full"
            />
            <div
                v-else
                class="col-span-12 flex h-44 w-full items-center justify-center bg-secondary text-muted-foreground sm:col-span-4 sm:h-full"
            >
                <UtensilsCrossed class="size-8" aria-hidden="true" />
            </div>
            <div
                class="col-span-12 flex min-w-0 flex-col justify-between gap-3 p-6 sm:col-span-8"
            >
                <div class="flex min-w-0 flex-col gap-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-accent px-2.5 py-0.5 font-caption text-caption text-accent-foreground"
                        >
                            <CircleCheck class="size-3.5" aria-hidden="true" />
                            {{ t('recipes.import.preview.badge') }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground tabular-nums"
                        >
                            {{
                                t('recipes.import.preview.summary', {
                                    steps: totalSteps,
                                    utensils: utensils.length,
                                })
                            }}
                        </span>
                    </div>
                    <h2 class="font-headline text-headline-sm text-foreground">
                        {{ recipe.name }}
                    </h2>
                    <p
                        v-if="recipe.description"
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ recipe.description }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-6 p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.meta.servings') }}
                    </span>
                    <span
                        class="font-label text-label-md text-foreground tabular-nums"
                    >
                        {{ servingsValue }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.meta.prep') }}
                    </span>
                    <span
                        class="font-label text-label-md text-foreground tabular-nums"
                    >
                        {{ preparationValue }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.meta.cookTotal') }}
                    </span>
                    <span
                        class="font-label text-label-md text-foreground tabular-nums"
                    >
                        {{ cookTotalValue }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.meta.difficulty') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ difficultyLabel(recipe.difficulty) }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-title text-title-md text-foreground">
                        {{
                            t('recipes.import.preview.utensilsTitle', {
                                count: utensils.length,
                            })
                        }}
                    </h3>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.utensilsCaption') }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="(item, index) in utensils"
                        :key="
                            item.client_id ?? item.id ?? `${item.name}-${index}`
                        "
                        class="inline-flex items-center gap-1.5 rounded-full bg-secondary px-3 py-1.5 font-caption text-caption text-secondary-foreground"
                    >
                        <Utensils class="size-3.5" aria-hidden="true" />
                        {{ item.name }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-title text-title-md text-foreground">
                        {{
                            t('recipes.import.preview.ingredientsTitle', {
                                count: ingredients.length,
                            })
                        }}
                    </h3>
                    <span
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{
                            t('recipes.import.preview.ingredientsMatched', {
                                count: matchedCount,
                            })
                        }}
                    </span>
                </div>

                <ul
                    class="divide-y divide-border rounded-md border border-border bg-background"
                >
                    <li
                        v-for="(ingredient, index) in ingredients"
                        :key="ingredientKey(ingredient, index)"
                        class="flex items-center justify-between gap-3 px-4 py-3"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="shrink-0 font-label text-label-md text-foreground tabular-nums"
                            >
                                {{
                                    formatAmount(
                                        ingredient.quantity,
                                        ingredient.unit,
                                        ingredient.quantity_text,
                                    ) || '—'
                                }}
                            </span>
                            <span
                                class="truncate font-body text-body-sm text-foreground"
                            >
                                {{ ingredient.name }}
                                <span
                                    v-if="ingredient.preparation"
                                    class="text-muted-foreground"
                                >
                                    ({{ ingredient.preparation }})
                                </span>
                            </span>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 font-caption text-caption"
                            :class="
                                ingredientMatches(ingredient)
                                    ? 'bg-accent text-accent-foreground'
                                    : 'bg-secondary text-secondary-foreground'
                            "
                        >
                            {{
                                ingredientMatches(ingredient)
                                    ? t('recipes.import.preview.matchedBadge')
                                    : t('recipes.import.preview.newBadge')
                            }}
                        </span>
                    </li>
                </ul>
            </div>

            <div v-if="numberedGroups.length > 0" class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-title text-title-md text-foreground">
                        {{
                            t('recipes.import.preview.stepsTitle', {
                                count: totalSteps,
                            })
                        }}
                    </h3>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.import.preview.stepsCaption') }}
                    </span>
                </div>

                <div
                    v-for="group in numberedGroups"
                    :key="group.key"
                    class="flex flex-col gap-3"
                >
                    <h4
                        v-if="group.title"
                        class="font-label text-label-md text-muted-foreground"
                    >
                        {{ group.title }}
                    </h4>

                    <article
                        v-for="item in group.steps"
                        :key="
                            item.step.client_id ??
                            item.step.id ??
                            `step-${item.number}`
                        "
                        class="overflow-hidden rounded-lg border border-border bg-background"
                        :class="
                            stepImageUrls(item.step).length > 0
                                ? 'grid grid-cols-12'
                                : 'flex flex-col gap-2.5 p-4'
                        "
                    >
                        <div
                            v-if="stepImageUrls(item.step).length > 0"
                            class="col-span-12 flex flex-col sm:col-span-4"
                        >
                            <img
                                :src="stepImageUrls(item.step)[0]"
                                :alt="
                                    t('recipes.show.stepImageAlt', {
                                        order: item.number,
                                    })
                                "
                                class="h-36 w-full object-cover"
                            />
                            <div
                                v-if="stepImageUrls(item.step).length > 1"
                                class="flex flex-wrap gap-2 border-t border-border p-2"
                            >
                                <img
                                    v-for="(
                                        imageUrl, imageIndex
                                    ) in stepImageUrls(item.step).slice(1)"
                                    :key="`${imageUrl}-${imageIndex}`"
                                    :src="imageUrl"
                                    :alt="
                                        t('recipes.show.stepImageAlt', {
                                            order: item.number,
                                        })
                                    "
                                    class="h-12 w-16 rounded-xs border border-border object-cover"
                                />
                            </div>
                        </div>
                        <div
                            class="flex flex-col gap-2.5"
                            :class="
                                stepImageUrls(item.step).length > 0
                                    ? 'col-span-12 p-4 sm:col-span-8'
                                    : ''
                            "
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span
                                    class="font-label text-label-md text-primary"
                                >
                                    {{
                                        t('recipes.cook.step', {
                                            order: item.number,
                                        })
                                    }}
                                </span>
                                <div
                                    v-if="
                                        item.step.timers &&
                                        item.step.timers.length > 0
                                    "
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="(timer, timerIndex) in item.step
                                            .timers"
                                        :key="timerKey(timer, timerIndex)"
                                        class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground tabular-nums"
                                    >
                                        <Timer
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {{ timerLabel(timer) }}
                                    </span>
                                </div>
                            </div>
                            <CooklangRenderer
                                :text="item.step.description"
                                class="font-body text-body-sm text-pretty text-foreground"
                            />
                        </div>
                    </article>
                </div>
            </div>

            <div
                class="flex items-center justify-end gap-3 border-t border-border pt-2"
            >
                <Button variant="secondary" as-child>
                    <Link :href="recipesIndex.url()">
                        {{ t('recipes.import.actions.cancel') }}
                    </Link>
                </Button>
                <Button
                    type="button"
                    :disabled="confirming"
                    @click="emit('confirm')"
                >
                    <Loader2
                        v-if="confirming"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Download v-else aria-hidden="true" />
                    {{
                        confirming
                            ? t('recipes.import.actions.importing')
                            : t('recipes.import.actions.confirm')
                    }}
                </Button>
            </div>
        </div>
    </article>
</template>
