<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import RecipeList from '@/components/recipes/RecipeList.vue';
import type {
    RecipeCardData,
    RecipeListFilters,
} from '@/components/recipes/recipeListTypes';
import {
    create as createRecipe,
    index as recipesIndex,
} from '@/routes/recipes';
import type { Paginated } from '@/types';

const props = defineProps<{
    recipes: Paginated<RecipeCardData>;
    filters: RecipeListFilters;
    caption: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Recetas', href: '/recipes' }] },
});

const { t } = useI18n();

const baseUrl = recipesIndex.url();
const createUrl = createRecipe.url();
</script>

<template>
    <RecipeList
        :title="t('recipes.list.personalTitle')"
        :caption="props.caption"
        :recipes="props.recipes.data"
        :filters="props.filters"
        :base-url="baseUrl"
        :create-url="createUrl"
    />
</template>
