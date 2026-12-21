<script setup lang="ts">
import { Check, ChefHat, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CookingTimer from '@/components/recipes/CookingTimer.vue';
import CooklangRenderer from '@/components/recipes/CooklangRenderer.vue';
import type {
    CookRecipeReference,
    CookStep,
    CookStepCookware,
    CookStepIngredient,
} from '@/components/recipes/recipeCookTypes';
import { formatAmount } from '@/components/recipes/recipeFormat';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    recipeId: string;
    step: CookStep;
    stepIndex: number;
    totalSteps: number;
}>();

const emit = defineEmits<{
    (e: 'previous'): void;
    (e: 'next'): void;
    (e: 'enter-recipe', reference: CookRecipeReference): void;
}>();

const { t } = useI18n();

const checkedIngredientIds = ref<string[]>([]);

const stepNumber = computed(() => props.stepIndex + 1);
const stepImageUrls = computed<string[]>(() => {
    const images = (props.step.images ?? [])
        .filter(
            (image) =>
                typeof image?.image_url === 'string' && image.image_url !== '',
        )
        .slice()
        .sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
        .map((image) => image.image_url);

    if (images.length > 0) {
        return images;
    }

    return props.step.image_url ? [props.step.image_url] : [];
});
const currentIngredients = computed<CookStepIngredient[]>(
    () => props.step.ingredients ?? [],
);
const currentCookware = computed<CookStepCookware[]>(
    () => props.step.cookware ?? [],
);
const timers = computed(() => props.step.timers ?? []);
const timerResetKey = computed(() => `${props.recipeId}-${props.step.id}`);

function isIngredientChecked(ingredientId: string): boolean {
    return checkedIngredientIds.value.includes(ingredientId);
}

function toggleIngredient(ingredientId: string): void {
    if (isIngredientChecked(ingredientId)) {
        checkedIngredientIds.value = checkedIngredientIds.value.filter(
            (id) => id !== ingredientId,
        );

        return;
    }

    checkedIngredientIds.value = [...checkedIngredientIds.value, ingredientId];
}

function formatStepIngredient(ingredient: CookStepIngredient): string {
    const amount = formatAmount(
        ingredient.quantity,
        ingredient.unit,
        ingredient.quantity_text,
    );
    const base = [amount, ingredient.name].filter(Boolean).join(' ');
    const preparation = ingredient.preparation
        ? ` (${ingredient.preparation})`
        : '';

    return `${base}${preparation}`;
}

function formatStepCookware(item: CookStepCookware): string {
    const amount = formatAmount(item.quantity, item.unit, item.quantity_text);

    return [amount, item.name].filter(Boolean).join(' ');
}

function enterRecipe(reference: CookRecipeReference): void {
    emit('enter-recipe', reference);
}
</script>

<template>
    <main
        class="mx-auto grid w-full max-w-5xl flex-1 grid-cols-12 content-center items-center gap-8 px-4 py-8 sm:px-8 sm:py-10"
    >
        <div class="col-span-12 flex flex-col gap-5 lg:col-span-5">
            <div
                class="overflow-hidden rounded-xl border border-border bg-card"
            >
                <template v-if="stepImageUrls.length > 0">
                    <img
                        :src="stepImageUrls[0]"
                        :alt="
                            t('recipes.show.stepImageAlt', {
                                order: stepNumber,
                            })
                        "
                        class="h-64 w-full object-cover"
                    />
                    <div
                        v-if="stepImageUrls.length > 1"
                        class="flex flex-wrap gap-2 border-t border-border bg-card p-2"
                    >
                        <img
                            v-for="(
                                imageUrl, imageIndex
                            ) in stepImageUrls.slice(1)"
                            :key="`${imageUrl}-${imageIndex}`"
                            :src="imageUrl"
                            :alt="
                                t('recipes.show.stepImageAlt', {
                                    order: stepNumber,
                                })
                            "
                            class="h-14 w-20 rounded-xs border border-border object-cover"
                        />
                    </div>
                </template>
                <div
                    v-else
                    class="flex h-64 w-full items-center justify-center bg-secondary text-muted-foreground"
                >
                    <ChefHat class="size-10" aria-hidden="true" />
                </div>
            </div>

            <section
                v-if="timers.length > 0"
                class="flex flex-col gap-3"
                :aria-label="t('recipes.cook.timersAria')"
            >
                <CookingTimer
                    v-for="timer in timers"
                    :key="`${timerResetKey}-${timer.id}`"
                    :name="timer.name"
                    :duration-seconds="timer.duration_seconds"
                    :auto-reset-key="timerResetKey"
                />
            </section>
        </div>

        <div class="col-span-12 flex flex-col gap-6 lg:col-span-7">
            <div class="flex flex-col gap-3">
                <h1
                    class="font-headline text-headline-lg text-balance text-foreground"
                >
                    {{ t('recipes.cook.step', { order: stepNumber }) }}
                </h1>
                <CooklangRenderer
                    :text="step.description"
                    :references="step.recipe_references ?? []"
                    interactive-references
                    class="font-body text-body-lg text-pretty text-foreground"
                    @reference-click="enterRecipe"
                />
            </div>

            <section
                v-if="
                    currentIngredients.length > 0 || currentCookware.length > 0
                "
                class="flex flex-col gap-3 rounded-lg border border-border bg-secondary p-5"
            >
                <h2 class="font-label text-label-md text-foreground">
                    {{ t('recipes.cook.neededTitle') }}
                </h2>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="ingredient in currentIngredients"
                        :key="ingredient.id"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 font-caption text-caption text-foreground transition-colors hover:bg-muted"
                        :class="
                            isIngredientChecked(ingredient.id)
                                ? 'border-primary bg-accent text-accent-foreground line-through'
                                : ''
                        "
                        :aria-pressed="isIngredientChecked(ingredient.id)"
                        @click="toggleIngredient(ingredient.id)"
                    >
                        <Check
                            v-if="isIngredientChecked(ingredient.id)"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        {{ formatStepIngredient(ingredient) }}
                    </button>
                    <span
                        v-for="item in currentCookware"
                        :key="item.id"
                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 font-caption text-caption text-secondary-foreground"
                    >
                        {{ formatStepCookware(item) }}
                    </span>
                </div>
            </section>

            <div class="flex items-center justify-between gap-4 pt-2">
                <Button
                    type="button"
                    variant="secondary"
                    size="lg"
                    class="h-11 px-5"
                    :disabled="stepIndex === 0"
                    @click="emit('previous')"
                >
                    <ChevronLeft aria-hidden="true" />
                    {{ t('recipes.cook.previousStep') }}
                </Button>
                <Button
                    type="button"
                    size="lg"
                    class="h-11 px-6"
                    @click="emit('next')"
                >
                    {{ t('recipes.cook.nextStep') }}
                    <ChevronRight aria-hidden="true" />
                </Button>
            </div>
        </div>
    </main>
</template>
