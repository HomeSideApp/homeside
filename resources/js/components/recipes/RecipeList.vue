<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, SearchX, UtensilsCrossed } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import RecipeCard from '@/components/recipes/RecipeCard.vue';
import type {
    RecipeCardData,
    RecipeListFilters,
} from '@/components/recipes/recipeListTypes';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { vCan } from '@/directives/can';

type DifficultyValue = 'easy' | 'medium' | 'hard' | null;

const props = withDefaults(
    defineProps<{
        title: string;
        caption: string;
        recipes: RecipeCardData[];
        filters: RecipeListFilters;
        baseUrl: string;
        createUrl: string;
        emptyTitle?: string;
        emptyDescription?: string;
    }>(),
    {
        emptyTitle: '',
        emptyDescription: '',
    },
);

const { t } = useI18n();

const searchValue = ref(props.filters.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | undefined;

const difficultyOptions = computed<
    Array<{ value: DifficultyValue; label: string }>
>(() => [
    {
        value: null,
        label: t('recipes.list.difficulty.all'),
    },
    {
        value: 'easy',
        label: t('recipes.householdIndex.difficulty.easy'),
    },
    {
        value: 'medium',
        label: t('recipes.householdIndex.difficulty.medium'),
    },
    {
        value: 'hard',
        label: t('recipes.householdIndex.difficulty.hard'),
    },
]);

const activeDifficulty = computed<DifficultyValue>(
    () => (props.filters.difficulty as DifficultyValue | undefined) ?? null,
);

const hasActiveFilters = computed(() =>
    Boolean(
        props.filters.search?.trim() ||
        props.filters.difficulty ||
        props.filters.tag ||
        props.filters.collection ||
        props.filters.cuisine,
    ),
);

const resolvedEmptyTitle = computed(
    () => props.emptyTitle || t('recipes.list.emptyTitle'),
);
const resolvedEmptyDescription = computed(
    () => props.emptyDescription || t('recipes.list.emptyDescription'),
);

watch(
    () => props.filters.search,
    (value) => {
        if ((value ?? '') !== searchValue.value) {
            searchValue.value = value ?? '';
        }
    },
);

function applyFilters(overrides: Partial<RecipeListFilters>): void {
    const merged: RecipeListFilters = { ...props.filters, ...overrides };
    const query: Record<string, string> = {};
    const keys: Array<keyof RecipeListFilters> = [
        'search',
        'tag',
        'difficulty',
        'collection',
        'cuisine',
    ];

    for (const key of keys) {
        const value = merged[key];

        if (typeof value === 'string' && value.trim() !== '') {
            query[key] = value.trim();
        }
    }

    router.get(props.baseUrl, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onSearchInput(value: string | number): void {
    const next = String(value);
    searchValue.value = next;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters({ search: next.trim() || null });
    }, 300);
}

function selectDifficulty(value: DifficultyValue): void {
    if (activeDifficulty.value === value) {
        return;
    }

    applyFilters({ difficulty: value });
}

function clearFilters(): void {
    clearTimeout(searchTimeout);
    searchValue.value = '';
    applyFilters({
        search: null,
        difficulty: null,
        tag: null,
        collection: null,
        cuisine: null,
    });
}

onBeforeUnmount(() => clearTimeout(searchTimeout));
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-1">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ title }}
                </h1>
                <span class="font-body text-body-sm text-muted-foreground">
                    {{ caption }}
                </span>
            </div>

            <Button v-can="'recipes.create'" as-child class="shrink-0">
                <Link :href="createUrl">
                    <Plus aria-hidden="true" />
                    {{ t('recipes.list.newRecipe') }}
                </Link>
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <section
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="relative flex w-full max-w-md items-center">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        :model-value="searchValue"
                        type="search"
                        class="h-10 border-input bg-card pl-10"
                        :placeholder="t('recipes.list.searchPlaceholder')"
                        :aria-label="t('recipes.list.searchLabel')"
                        @update:model-value="onSearchInput"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center gap-2"
                    role="group"
                    :aria-label="t('recipes.list.difficultyFilter')"
                >
                    <button
                        v-for="option in difficultyOptions"
                        :key="option.value ?? 'all'"
                        type="button"
                        :aria-pressed="activeDifficulty === option.value"
                        class="inline-flex h-9 items-center rounded-full px-4 font-label text-label-md transition-colors"
                        :class="
                            activeDifficulty === option.value
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-secondary-foreground hover:bg-muted'
                        "
                        @click="selectDifficulty(option.value)"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </section>

            <section
                v-if="recipes.length > 0"
                class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                <RecipeCard
                    v-for="recipe in recipes"
                    :key="recipe.id"
                    :recipe="recipe"
                />
            </section>

            <section
                v-else-if="hasActiveFilters"
                class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-border bg-card p-8 text-center"
            >
                <SearchX
                    class="size-8 text-muted-foreground"
                    aria-hidden="true"
                />
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('recipes.list.noResultsTitle') }}
                </h2>
                <p
                    class="max-w-md font-body text-body-sm text-muted-foreground"
                >
                    {{ t('recipes.list.noResultsDescription') }}
                </p>
                <Button type="button" variant="outline" @click="clearFilters">
                    {{ t('recipes.list.clearFilters') }}
                </Button>
            </section>

            <section
                v-else
                class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-border bg-card p-8 text-center"
            >
                <UtensilsCrossed
                    class="size-8 text-muted-foreground"
                    aria-hidden="true"
                />
                <h2 class="font-title text-title-md text-foreground">
                    {{ resolvedEmptyTitle }}
                </h2>
                <p
                    class="max-w-md font-body text-body-sm text-muted-foreground"
                >
                    {{ resolvedEmptyDescription }}
                </p>
                <Button v-can="'recipes.create'" as-child>
                    <Link :href="createUrl">
                        <Plus aria-hidden="true" />
                        {{ t('recipes.list.newRecipe') }}
                    </Link>
                </Button>
            </section>
        </main>
    </div>
</template>
