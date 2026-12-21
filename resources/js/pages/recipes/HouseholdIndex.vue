<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import RecipeList from '@/components/recipes/RecipeList.vue';
import type {
    RecipeCardData,
    RecipeListFilters,
} from '@/components/recipes/recipeListTypes';
import { index as householdRecipesIndex } from '@/routes/households/recipes';
import { create as createRecipe } from '@/routes/recipes';

interface HouseholdRecipe {
    id: string;
    household_id: string;
    recipe_id: string;
    shared_by: string;
    recipe: RecipeCardData & {
        servings: number | null;
        created_by: string;
        owner_id: string;
        cuisine: string | null;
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
    filters: RecipeListFilters;
    caption: string;
}>();

const { t } = useI18n();

const recipes = computed(
    () => props.householdRecipes.data?.map((item) => item.recipe) ?? [],
);
const baseUrl = computed(() => householdRecipesIndex.url(props.household.id));
const createUrl = createRecipe.url();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Recetas', href: '/recipes' }] },
});
</script>

<template>
    <RecipeList
        :title="t('recipes.list.householdTitle')"
        :caption="props.caption"
        :recipes="recipes"
        :filters="props.filters"
        :base-url="baseUrl"
        :create-url="createUrl"
        :empty-title="t('recipes.list.emptyTitle')"
        :empty-description="t('recipes.list.emptyHouseholdDescription')"
    />
</template>
