<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Utensils, UtensilsCrossed } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import SearchInput from '@/components/SearchInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { vCan } from '@/directives/can';
import { index as householdRecipesIndex } from '@/routes/households/recipes';
import { create as createRecipe, show as recipeShow } from '@/routes/recipes';

interface HouseholdRecipe {
    id: string;
    household_id: string;
    recipe_id: string;
    shared_by: string;
    recipe: {
        id: string;
        name: string;
        description: string | null;
        servings: number | null;
        created_by: string;
        owner_id: string;
        difficulty: string | null;
        cuisine: string | null;
        cover_image_url: string | null;
        created_at: string;
        updated_at: string;
        owner?: { id: string; name: string };
        tags?: Array<{ id: string; name: string }>;
    };
}

interface Household {
    id: string;
    name: string;
}

const props = defineProps<{
    household: Household;
    householdRecipes: {
        data: HouseholdRecipe[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters: {
        search?: string;
    };
}>();

const { t } = useI18n();

const recipes = computed(
    () => props.householdRecipes?.data?.map((hr) => hr.recipe) ?? [],
);

const search = computed({
    get: () => props.filters.search ?? '',
    set: (value: string) => {
        router.get(
            householdRecipesIndex.url(props.household),
            { search: value, page: 1 },
            { preserveState: true, replace: true },
        );
    },
});

defineOptions({
    layout: { breadcrumbs: [{ title: 'Recetas', href: '/recipes' }] },
});

function getDifficultyLabel(difficulty: string | null): string {
    switch (difficulty) {
        case 'easy':
            return t('recipes.householdIndex.difficulty.easy');
        case 'medium':
            return t('recipes.householdIndex.difficulty.medium');
        case 'hard':
            return t('recipes.householdIndex.difficulty.hard');
        case 'expert':
            return t('recipes.householdIndex.difficulty.expert');
        default:
            return difficulty ?? '';
    }
}
</script>

<template>
    <Head
        :title="t('recipes.householdIndex.title', { name: household.name })"
    />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="small"
                    :title="
                        t('recipes.householdIndex.title', {
                            name: household.name,
                        })
                    "
                    :description="t('recipes.householdIndex.description')"
                />
                <Badge variant="secondary" class="mt-0.5 shrink-0 tabular-nums">
                    {{
                        t('recipes.index.count', {
                            count: householdRecipes.total,
                        })
                    }}
                </Badge>
            </div>

            <Button v-can="'recipes.create'" as-child class="shrink-0">
                <Link :href="createRecipe.url()">
                    <Plus aria-hidden="true" />
                    {{ t('recipes.index.newRecipe') }}
                </Link>
            </Button>
        </div>

        <div class="max-w-md">
            <SearchInput
                v-model="search"
                always-open
                input-class="w-full"
                :placeholder="t('recipes.householdIndex.searchPlaceholder')"
            />
        </div>

        <div
            v-if="recipes.length === 0"
            class="rounded-lg border border-dashed border-border bg-card p-8 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.householdIndex.empty') }}
        </div>

        <div
            v-else
            class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <Link
                v-for="recipe in recipes"
                :key="recipe.id"
                :href="recipeShow.url(recipe)"
                class="flex h-full flex-col justify-between overflow-hidden rounded-lg border border-border bg-card text-card-foreground transition-colors hover:bg-secondary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <div>
                    <img
                        v-if="recipe.cover_image_url"
                        :src="recipe.cover_image_url"
                        :alt="recipe.name"
                        class="h-44 w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-44 w-full items-center justify-center bg-secondary text-muted-foreground"
                    >
                        <UtensilsCrossed class="size-8" aria-hidden="true" />
                    </div>
                    <div class="flex flex-col gap-2 p-5">
                        <header class="flex items-start justify-between gap-2">
                            <h2
                                class="min-w-0 font-title text-title-md text-card-foreground"
                            >
                                {{ recipe.name }}
                            </h2>
                            <Badge
                                v-if="recipe.difficulty"
                                variant="secondary"
                                class="shrink-0"
                                :class="
                                    recipe.difficulty === 'easy'
                                        ? 'bg-accent text-accent-foreground'
                                        : 'bg-secondary text-secondary-foreground'
                                "
                            >
                                {{ getDifficultyLabel(recipe.difficulty) }}
                            </Badge>
                        </header>
                        <p
                            v-if="recipe.description"
                            class="line-clamp-2 font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ recipe.description }}
                        </p>
                    </div>
                </div>
                <footer
                    class="flex items-center gap-4 border-t border-border px-5 py-3 text-muted-foreground"
                >
                    <span
                        v-if="recipe.servings"
                        class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
                    >
                        <Utensils class="size-4" aria-hidden="true" />
                        {{
                            t('recipes.householdIndex.servings', {
                                count: recipe.servings,
                            })
                        }}
                    </span>
                    <span
                        v-if="recipe.owner"
                        class="truncate font-caption text-caption"
                    >
                        {{
                            t('recipes.householdIndex.by', {
                                name: recipe.owner.name,
                            })
                        }}
                    </span>
                </footer>
            </Link>
        </div>
    </div>
</template>
