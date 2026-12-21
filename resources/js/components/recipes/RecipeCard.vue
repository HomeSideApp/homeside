<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Clock, Utensils, UtensilsCrossed } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatDuration } from '@/components/recipes/recipeFormat';
import type { RecipeCardData } from '@/components/recipes/recipeListTypes';
import { Badge } from '@/components/ui/badge';
import { show as recipeShow } from '@/routes/recipes';

const props = defineProps<{
    recipe: RecipeCardData;
}>();

const { t } = useI18n();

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

const duration = computed(() =>
    formatDuration(props.recipe.total_time_seconds),
);
</script>

<template>
    <Link
        :href="recipeShow.url(recipe.id)"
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
                        :variant="
                            recipe.difficulty === 'easy'
                                ? 'accent'
                                : 'secondary'
                        "
                        class="shrink-0"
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
                v-if="duration"
                class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
            >
                <Clock class="size-4" aria-hidden="true" />
                {{ duration }}
            </span>
            <span
                class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
            >
                <Utensils class="size-4" aria-hidden="true" />
                {{
                    t('recipes.list.products', {
                        count: recipe.products_count ?? 0,
                    })
                }}
            </span>
        </footer>
    </Link>
</template>
