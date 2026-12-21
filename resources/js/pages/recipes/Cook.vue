<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Link2, Sun, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CookStepStage from '@/components/recipes/CookStepStage.vue';
import type {
    CookLinkedRecipe,
    CookMainRecipeIdentity,
    CookRecipe,
    CookRecipeReference,
    CookSection,
    CookStep,
} from '@/components/recipes/recipeCookTypes';
import { formatAmount } from '@/components/recipes/recipeFormat';
import { Button } from '@/components/ui/button';
import { show as showRecipe } from '@/routes/recipes';

interface CookMeta {
    household_id: string | null;
    household_name: string | null;
    scope_label: string;
    difficulty: string | null;
    total_time_seconds: number | null;
    servings: number | null;
}

interface ProductsPanel {
    count?: number;
    includes_subrecipe?: boolean;
    items?: unknown[];
    groups?: unknown[];
}

const props = withDefaults(
    defineProps<{
        recipe: CookRecipe;
        meta?: CookMeta | null;
        products_panel?: ProductsPanel | null;
        products_count?: number;
        linked_recipes?: CookLinkedRecipe[];
        main_recipe?: CookMainRecipeIdentity | null;
    }>(),
    {
        meta: null,
        products_panel: null,
        products_count: 0,
        linked_recipes: () => [],
        main_recipe: null,
    },
);

const { t } = useI18n();

const mainRecipeId = computed(() => props.main_recipe?.id ?? props.recipe.id);
const mainRecipeName = computed(
    () => props.main_recipe?.name ?? props.recipe.name,
);

const mainStepIndex = ref(0);
const linkedStepIndex = ref(0);
const activeLinkedRecipeId = ref<string | null>(null);
const activeReference = ref<CookRecipeReference | null>(null);

const mainSteps = computed<CookStep[]>(() => props.recipe.steps ?? []);
const mainCurrentStep = computed(
    () => mainSteps.value[mainStepIndex.value] ?? null,
);

const activeLinkedRecipe = computed<CookLinkedRecipe | null>(
    () =>
        props.linked_recipes.find(
            (linked) => linked.id === activeLinkedRecipeId.value,
        ) ?? null,
);

const linkedSteps = computed<CookStep[]>(
    () => activeLinkedRecipe.value?.steps ?? [],
);
const linkedCurrentStep = computed(
    () => linkedSteps.value[linkedStepIndex.value] ?? null,
);

const activeRecipeName = computed(
    () => activeLinkedRecipe.value?.name ?? mainRecipeName.value,
);
const activeStepIndex = computed(() =>
    activeLinkedRecipe.value ? linkedStepIndex.value : mainStepIndex.value,
);
const activeSteps = computed(() =>
    activeLinkedRecipe.value ? linkedSteps.value : mainSteps.value,
);
const activeCurrentStep = computed(() =>
    activeLinkedRecipe.value ? linkedCurrentStep.value : mainCurrentStep.value,
);
const activeSections = computed<CookSection[]>(
    () => activeLinkedRecipe.value?.sections ?? props.recipe.sections ?? [],
);

const sectionsById = computed(
    () => new Map(activeSections.value.map((section) => [section.id, section])),
);

const activeSectionName = computed<string | null>(() => {
    const step = activeCurrentStep.value;

    if (!step) {
        return null;
    }

    if (step.section_name) {
        return step.section_name;
    }

    return step.section_id
        ? (sectionsById.value.get(step.section_id)?.name ?? null)
        : null;
});

const progressValue = computed(() => {
    const total = activeSteps.value.length;

    if (total === 0) {
        return 0;
    }

    return ((activeStepIndex.value + 1) / total) * 100;
});

const stepProgressLabel = computed(() => {
    const total = activeSteps.value.length;

    if (total === 0) {
        return '';
    }

    const base = t('recipes.cook.stepProgress', {
        current: activeStepIndex.value + 1,
        total,
    });

    return activeSectionName.value
        ? `${base} · ${activeSectionName.value}`
        : base;
});

const linkedReferenceAmount = computed(() => {
    const reference = activeReference.value;

    if (!reference) {
        return '';
    }

    return formatAmount(
        reference.scaled_quantity ?? reference.quantity,
        reference.scaled_unit ?? reference.unit,
    );
});

const linkedContextText = computed(() => {
    const linked = activeLinkedRecipe.value;

    if (!linked) {
        return '';
    }

    const quantity = linkedReferenceAmount.value;

    return quantity
        ? t('recipes.cook.linked.cooking', {
              name: linked.name,
              quantity,
              main: mainRecipeName.value,
          })
        : t('recipes.cook.linked.cookingNoQuantity', {
              name: linked.name,
              main: mainRecipeName.value,
          });
});

watch(
    () => mainSteps.value.length,
    (length) => {
        if (length === 0) {
            mainStepIndex.value = 0;

            return;
        }

        if (mainStepIndex.value >= length) {
            mainStepIndex.value = length - 1;
        }
    },
);

watch(
    () => linkedSteps.value.length,
    (length) => {
        if (length === 0) {
            linkedStepIndex.value = 0;

            return;
        }

        if (linkedStepIndex.value >= length) {
            linkedStepIndex.value = length - 1;
        }
    },
);

watch(
    () => props.linked_recipes,
    () => {
        if (activeLinkedRecipeId.value && activeLinkedRecipe.value === null) {
            returnToMainRecipe();
        }
    },
);

function findLinkedRecipe(
    reference: CookRecipeReference,
): CookLinkedRecipe | null {
    const targetId = reference.referenced_recipe?.id;
    const referenceName = (reference.name ?? reference.path ?? '').replace(
        /^\.\//,
        '',
    );

    return (
        props.linked_recipes.find(
            (linked) =>
                (targetId !== undefined && linked.id === targetId) ||
                linked.name === referenceName,
        ) ?? null
    );
}

function enterLinkedRecipe(reference: CookRecipeReference): void {
    const target = findLinkedRecipe(reference);

    if (!target || (target.steps?.length ?? 0) === 0) {
        return;
    }

    activeReference.value = reference;
    activeLinkedRecipeId.value = target.id;
    linkedStepIndex.value = 0;
}

function returnToMainRecipe(): void {
    activeLinkedRecipeId.value = null;
    activeReference.value = null;
    linkedStepIndex.value = 0;
}

function previousStep(): void {
    if (activeLinkedRecipe.value) {
        if (linkedStepIndex.value > 0) {
            linkedStepIndex.value--;
        }

        return;
    }

    if (mainStepIndex.value > 0) {
        mainStepIndex.value--;
    }
}

function nextStep(): void {
    if (activeLinkedRecipe.value) {
        if (linkedStepIndex.value < linkedSteps.value.length - 1) {
            linkedStepIndex.value++;

            return;
        }

        returnToMainRecipe();

        return;
    }

    if (mainStepIndex.value < mainSteps.value.length - 1) {
        mainStepIndex.value++;

        return;
    }

    router.visit(showRecipe(mainRecipeId.value).url);
}

// --- Screen Wake Lock ---
const wakeLockSupported = ref(false);
const wakeLockActive = ref(false);
let wakeLockSentinel: WakeLockSentinel | null = null;

async function acquireWakeLock(): Promise<void> {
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

async function releaseWakeLock(): Promise<void> {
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

function handleVisibilityChange(): void {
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
    <Head :title="t('recipes.cook.title', { name: activeRecipeName })" />

    <div class="flex min-h-screen flex-col bg-background">
        <header
            class="flex flex-col gap-4 border-b border-border bg-card px-4 py-4 sm:px-8 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Button
                    variant="outline"
                    size="icon"
                    as-child
                    class="shrink-0 bg-background"
                >
                    <Link
                        :href="showRecipe(mainRecipeId).url"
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
                        {{ activeRecipeName }}
                    </p>
                    <p
                        v-if="stepProgressLabel"
                        class="font-label text-label-md text-foreground tabular-nums"
                    >
                        {{ stepProgressLabel }}
                    </p>
                </div>
            </div>

            <div
                class="flex flex-wrap items-center gap-3 lg:flex-nowrap lg:justify-end"
            >
                <div
                    v-if="activeSteps.length > 0"
                    class="h-2.5 w-full max-w-72 overflow-hidden rounded-full bg-muted lg:w-72"
                    role="progressbar"
                    :aria-valuenow="Math.round(progressValue)"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-label="stepProgressLabel"
                >
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-200"
                        :style="{ width: `${progressValue}%` }"
                    />
                </div>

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

        <div
            v-if="activeLinkedRecipe"
            class="flex flex-col gap-3 border-b border-primary/25 bg-primary/10 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary px-2.5 py-1 font-caption text-caption whitespace-nowrap text-primary-foreground"
                >
                    <Link2 class="size-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ t('recipes.cook.linked.badge') }}</span>
                </span>
                <p
                    class="truncate font-body text-body-md text-foreground"
                    :title="linkedContextText"
                >
                    {{ linkedContextText }}
                </p>
            </div>
            <Button
                type="button"
                variant="outline"
                class="h-9 shrink-0 border-primary/30 bg-card px-4 whitespace-nowrap text-primary hover:bg-primary hover:text-primary-foreground"
                @click="returnToMainRecipe"
            >
                <ArrowLeft aria-hidden="true" />
                {{ t('recipes.cook.linked.return') }}
            </Button>
        </div>

        <CookStepStage
            v-if="mainCurrentStep"
            v-show="!activeLinkedRecipe"
            :recipe-id="recipe.id"
            :step="mainCurrentStep"
            :step-index="mainStepIndex"
            :total-steps="mainSteps.length"
            @previous="previousStep"
            @next="nextStep"
            @enter-recipe="enterLinkedRecipe"
        />

        <CookStepStage
            v-if="activeLinkedRecipe && linkedCurrentStep"
            :key="activeLinkedRecipe.id"
            :recipe-id="activeLinkedRecipe.id"
            :step="linkedCurrentStep"
            :step-index="linkedStepIndex"
            :total-steps="linkedSteps.length"
            @previous="previousStep"
            @next="nextStep"
            @enter-recipe="enterLinkedRecipe"
        />

        <main
            v-if="!activeLinkedRecipe && !mainCurrentStep"
            class="flex flex-1 items-center justify-center px-4 py-8 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.cook.noSteps') }}
        </main>
    </div>
</template>
