<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Check,
    ChefHat,
    ChevronLeft,
    ChevronRight,
    CookingPot,
    ShoppingBasket,
    Sun,
    Tag,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CookingTimer from '@/components/recipes/CookingTimer.vue';
import CooklangRenderer from '@/components/recipes/CooklangRenderer.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Progress } from '@/components/ui/progress';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';

interface RecipeTimer {
    id: string;
    name: string;
    duration_seconds: number;
}

interface StepIngredient {
    id: string;
    name: string;
    quantity?: number | string | null;
    quantity_text?: string | null;
    unit?: string | null;
    preparation?: string | null;
    optional?: boolean;
}

interface StepCookware {
    id: string;
    name: string;
    quantity?: number | string | null;
    quantity_text?: string | null;
    unit?: string | null;
}

interface RecipeStep {
    id: string;
    section_id: string | null;
    description: string;
    image_url: string | null;
    order: number;
    ingredients: StepIngredient[];
    cookware: StepCookware[];
    timers: RecipeTimer[];
    recipe_references: Array<{
        path: string;
        referenced_recipe: { id: string; name: string } | null;
    }>;
}

interface RecipeSection {
    id: string;
    name: string;
    order: number;
}

interface RecipeCookware {
    id: string;
    name: string;
    type: string;
}

interface RecipeIngredient extends StepIngredient {
    notes?: string | null;
}

const props = defineProps<{
    recipe: {
        id: string;
        name: string;
        description: string | null;
        servings: number | null;
        cover_image_url?: string | null;
        sections: RecipeSection[];
        ingredients: RecipeIngredient[];
        steps: RecipeStep[];
        cookware: RecipeCookware[];
    };
}>();

const { t } = useI18n();

const steps = computed(() => props.recipe.steps ?? []);
const totalSteps = computed(() => steps.value.length);
const currentStepIndex = ref(0);
const currentStep = computed(() => steps.value[currentStepIndex.value] ?? null);

watch(
    () => steps.value.length,
    (length) => {
        if (length === 0) {
            currentStepIndex.value = 0;

            return;
        }

        if (currentStepIndex.value >= length) {
            currentStepIndex.value = length - 1;
        }
    },
);

const sectionsById = computed(
    () =>
        new Map(
            (props.recipe.sections ?? []).map((section) => [
                section.id,
                section,
            ]),
        ),
);

const currentSection = computed(() => {
    const sectionId = currentStep.value?.section_id;

    return sectionId ? (sectionsById.value.get(sectionId) ?? null) : null;
});

const progressValue = computed(() =>
    totalSteps.value > 0
        ? ((currentStepIndex.value + 1) / totalSteps.value) * 100
        : 0,
);

const stepImageUrl = computed(
    () => currentStep.value?.image_url ?? props.recipe.cover_image_url ?? null,
);

const currentIngredients = computed(() => currentStep.value?.ingredients ?? []);

const currentCookware = computed(() => currentStep.value?.cookware ?? []);

function previousStep() {
    if (currentStepIndex.value > 0) {
        currentStepIndex.value--;
    }
}

function nextStep() {
    if (currentStepIndex.value < totalSteps.value - 1) {
        currentStepIndex.value++;
    }
}

function formatQuantity(
    quantity: number | string | null | undefined,
    quantityText: string | null | undefined,
): string {
    if (quantity !== null && quantity !== undefined && quantity !== '') {
        const numeric = Number(quantity);

        if (!Number.isNaN(numeric)) {
            return Number.isInteger(numeric)
                ? String(numeric)
                : String(Number(numeric.toFixed(2)));
        }
    }

    return quantityText ?? '';
}

function formatStepIngredient(ingredient: StepIngredient): string {
    const quantity = formatQuantity(
        ingredient.quantity,
        ingredient.quantity_text,
    );
    const amount = [quantity, ingredient.unit].filter(Boolean).join(' ');
    const preparation = ingredient.preparation
        ? ` (${ingredient.preparation})`
        : '';

    return `${[amount, ingredient.name].filter(Boolean).join(' ')}${preparation}`;
}

function formatStepCookware(item: StepCookware): string {
    const quantity = formatQuantity(item.quantity, item.quantity_text);
    const amount = [quantity, item.unit].filter(Boolean).join(' ');

    return [amount, item.name].filter(Boolean).join(' ');
}

const checkedIngredientIds = ref<string[]>([]);

function isIngredientChecked(ingredientId: string): boolean {
    return checkedIngredientIds.value.includes(ingredientId);
}

function toggleIngredient(ingredientId: string) {
    if (isIngredientChecked(ingredientId)) {
        checkedIngredientIds.value = checkedIngredientIds.value.filter(
            (id) => id !== ingredientId,
        );

        return;
    }

    checkedIngredientIds.value = [...checkedIngredientIds.value, ingredientId];
}

// --- Screen Wake Lock ---
const wakeLockSupported = ref(false);
const wakeLockActive = ref(false);
let wakeLockSentinel: WakeLockSentinel | null = null;

async function acquireWakeLock() {
    if (
        !wakeLockSupported.value ||
        document.visibilityState !== 'visible' ||
        wakeLockSentinel !== null
    ) {
        return;
    }

    try {
        const sentinel = await navigator.wakeLock.request('screen');
        wakeLockSentinel = sentinel;
        wakeLockActive.value = true;
        sentinel.addEventListener('release', () => {
            if (wakeLockSentinel === sentinel) {
                wakeLockSentinel = null;
                wakeLockActive.value = false;
            }
        });
    } catch {
        wakeLockSentinel = null;
        wakeLockActive.value = false;
    }
}

async function releaseWakeLock() {
    const sentinel = wakeLockSentinel;
    wakeLockSentinel = null;
    wakeLockActive.value = false;

    if (sentinel) {
        try {
            await sentinel.release();
        } catch {
            // The browser may have already released the lock.
        }
    }
}

function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        void acquireWakeLock();

        return;
    }

    void releaseWakeLock();
}

onMounted(() => {
    wakeLockSupported.value =
        'wakeLock' in navigator &&
        typeof navigator.wakeLock?.request === 'function';

    if (!wakeLockSupported.value) {
        return;
    }

    void acquireWakeLock();
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onBeforeUnmount(() => {
    if (wakeLockSupported.value) {
        document.removeEventListener(
            'visibilitychange',
            handleVisibilityChange,
        );
    }

    void releaseWakeLock();
});
</script>

<template>
    <Head :title="t('recipes.cook.title', { name: recipe.name })" />

    <div class="flex min-h-screen flex-col bg-background">
        <header
            class="flex flex-col gap-4 border-b border-border bg-card px-4 py-4 sm:px-8 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Button variant="outline" size="icon" as-child class="shrink-0">
                    <Link
                        :href="`/recipes/${recipe.id}`"
                        :aria-label="t('recipes.cook.exit')"
                        :title="t('recipes.cook.exit')"
                    >
                        <X aria-hidden="true" />
                    </Link>
                </Button>
                <div class="min-w-0">
                    <p
                        class="truncate font-caption text-caption text-muted-foreground"
                    >
                        {{ recipe.name }}
                    </p>
                    <p
                        class="font-label text-label-md text-foreground tabular-nums"
                    >
                        {{
                            t('recipes.cook.stepProgress', {
                                current: currentStepIndex + 1,
                                total: totalSteps,
                            })
                        }}
                        <template v-if="currentSection">
                            · {{ currentSection.name }}
                        </template>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                <Sheet
                    v-if="
                        recipe.ingredients.length > 0 ||
                        recipe.cookware.length > 0
                    "
                >
                    <SheetTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :aria-label="t('recipes.cook.miseEnPlace')"
                            :title="t('recipes.cook.miseEnPlace')"
                        >
                            <ShoppingBasket aria-hidden="true" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="right" class="w-80 sm:w-96">
                        <SheetHeader>
                            <SheetTitle>
                                {{ t('recipes.cook.miseEnPlaceTitle') }}
                            </SheetTitle>
                        </SheetHeader>
                        <div
                            class="mt-4 flex-1 space-y-8 overflow-y-auto px-6 pb-6"
                        >
                            <div
                                v-if="recipe.ingredients.length > 0"
                                class="flex flex-col gap-4"
                            >
                                <h3
                                    class="flex items-center gap-2 font-label text-label-md text-foreground"
                                >
                                    <Tag
                                        class="size-4 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ t('recipes.show.ingredients') }}
                                </h3>
                                <ul class="flex flex-col gap-2">
                                    <li
                                        v-for="ingredient in recipe.ingredients"
                                        :key="ingredient.id"
                                    >
                                        <label
                                            class="flex cursor-pointer items-start gap-2 rounded-lg bg-muted/50 px-3 py-2 font-body text-body-sm"
                                        >
                                            <Checkbox
                                                :model-value="
                                                    isIngredientChecked(
                                                        ingredient.id,
                                                    )
                                                "
                                                class="mt-0.5"
                                                @update:model-value="
                                                    toggleIngredient(
                                                        ingredient.id,
                                                    )
                                                "
                                            />
                                            <span
                                                :class="
                                                    isIngredientChecked(
                                                        ingredient.id,
                                                    )
                                                        ? 'text-muted-foreground line-through'
                                                        : ''
                                                "
                                            >
                                                {{
                                                    formatStepIngredient(
                                                        ingredient,
                                                    )
                                                }}
                                            </span>
                                        </label>
                                    </li>
                                </ul>
                            </div>

                            <div
                                v-if="recipe.cookware.length > 0"
                                class="flex flex-col gap-4"
                            >
                                <h3
                                    class="flex items-center gap-2 font-label text-label-md text-foreground"
                                >
                                    <CookingPot
                                        class="size-4 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ t('recipes.show.utensils') }}
                                </h3>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="item in recipe.cookware"
                                        :key="item.id"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 font-caption text-caption text-secondary-foreground"
                                    >
                                        {{ item.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </SheetContent>
                </Sheet>

                <Progress
                    :value="progressValue"
                    :aria-label="
                        t('recipes.cook.stepProgress', {
                            current: currentStepIndex + 1,
                            total: totalSteps,
                        })
                    "
                    class="h-2.5 w-full max-w-72 bg-muted"
                />

                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 font-caption text-caption"
                    :class="
                        wakeLockActive
                            ? 'bg-accent text-accent-foreground'
                            : 'bg-secondary text-secondary-foreground'
                    "
                    :title="
                        wakeLockSupported
                            ? undefined
                            : t('recipes.cook.keepAwakeUnsupported')
                    "
                >
                    <Sun class="size-3.5" aria-hidden="true" />
                    <span>{{ t('recipes.cook.screenActive') }}</span>
                </span>
            </div>
        </header>

        <main
            v-if="currentStep"
            class="mx-auto grid w-full max-w-5xl flex-1 grid-cols-12 items-center gap-8 px-4 py-8 sm:px-8 sm:py-10"
        >
            <div class="col-span-12 flex flex-col gap-5 lg:col-span-5">
                <div
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <img
                        v-if="stepImageUrl"
                        :src="stepImageUrl"
                        :alt="
                            currentStep.image_url
                                ? t('recipes.show.stepImageAlt', {
                                      order: currentStep.order,
                                  })
                                : recipe.name
                        "
                        class="h-64 w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-64 w-full items-center justify-center bg-secondary text-muted-foreground"
                    >
                        <ChefHat class="size-10" aria-hidden="true" />
                    </div>
                </div>

                <div
                    v-if="currentStep.timers && currentStep.timers.length > 0"
                    class="flex flex-col gap-3"
                >
                    <CookingTimer
                        v-for="timer in currentStep.timers"
                        :key="`${currentStep.id}-${timer.id}`"
                        :name="timer.name"
                        :duration-seconds="timer.duration_seconds"
                        :auto-reset-key="currentStep.id"
                    />
                </div>
            </div>

            <div class="col-span-12 flex flex-col gap-6 lg:col-span-7">
                <div class="flex flex-col gap-3">
                    <h1
                        class="font-headline text-headline-lg text-balance text-foreground"
                    >
                        {{
                            t('recipes.cook.step', {
                                order: currentStep.order,
                            })
                        }}
                    </h1>
                    <CooklangRenderer
                        :text="currentStep.description"
                        :references="currentStep.recipe_references"
                        class="font-body text-body-lg text-foreground"
                    />
                </div>

                <section
                    v-if="
                        currentIngredients.length > 0 ||
                        currentCookware.length > 0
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

                <div
                    class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between"
                >
                    <Button
                        type="button"
                        variant="secondary"
                        size="lg"
                        :disabled="currentStepIndex === 0"
                        @click="previousStep"
                    >
                        <ChevronLeft aria-hidden="true" />
                        {{ t('recipes.cook.previousStep') }}
                    </Button>
                    <Button
                        type="button"
                        size="lg"
                        :disabled="currentStepIndex >= totalSteps - 1"
                        @click="nextStep"
                    >
                        {{ t('recipes.cook.nextStep') }}
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </main>

        <main
            v-else
            class="flex flex-1 items-center justify-center px-4 py-8 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.cook.noSteps') }}
        </main>
    </div>
</template>
