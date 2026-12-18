<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Clock, Pencil, Plus, Utensils, UtensilsCrossed } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import SearchInput from '@/components/SearchInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { vCan } from '@/directives/can';
import { create as createRecipe } from '@/routes/recipes';
import type { Paginated } from '@/types';

interface Recipe {
    id: string;
    name: string;
    description: string | null;
    cover_image_url: string | null;
    servings: number | null;
    total_time_seconds?: number | null;
    difficulty: string | null;
    owner_id: string;
    tags: string[];
    created_at: string;
    collection_path: string | null;
}

const props = defineProps<{
    recipes: Paginated<Recipe>;
    filters: {
        search: string;
        tag: string | null;
        collection: string | null;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Recetas', href: '/recipes' }] },
});

const { t } = useI18n();

const searchValue = ref(props.filters.search ?? '');

function debounce(
    fn: (...args: any[]) => void,
    delay: number,
): (...args: any[]) => void {
    let timeoutId: ReturnType<typeof setTimeout>;

    return (...args: any[]) => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fn(...args), delay);
    };
}

const updateSearch = debounce((value: string) => {
    const url = new URL(window.location.href);

    if (value) {
        url.searchParams.set('search', value);
    } else {
        url.searchParams.delete('search');
    }

    url.searchParams.delete('page');
    router.get(
        url.pathname + url.search,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}, 300);

function onSearchInput(value: string) {
    searchValue.value = value;
    updateSearch(value);
}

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

function formatDuration(seconds: number | null | undefined): string {
    if (!seconds) {
        return '';
    }

    const minutes = Math.round(seconds / 60);

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;

        return remainingMinutes
            ? `${hours}h ${remainingMinutes}min`
            : `${hours}h`;
    }

    return `${minutes} min`;
}
</script>

<template>
    <Head :title="t('recipes.index.title')" />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="small"
                    :title="t('recipes.index.title')"
                    :description="t('recipes.index.description')"
                />
                <Badge variant="secondary" class="mt-0.5 shrink-0 tabular-nums">
                    {{ t('recipes.index.count', { count: recipes.total }) }}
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
                v-model="searchValue"
                always-open
                input-class="w-full"
                :placeholder="t('recipes.index.searchPlaceholder')"
                @update:model-value="onSearchInput"
            />
        </div>

        <div
            v-if="recipes.data.length === 0"
            class="rounded-lg border border-dashed border-border bg-card p-8 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.index.empty') }}
        </div>

        <div
            v-else
            class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <Card
                v-for="recipe in recipes.data"
                :key="recipe.id"
                class="h-full justify-between gap-0 overflow-hidden py-0 transition-colors hover:border-primary"
            >
                <div>
                    <Link
                        :href="`/recipes/${recipe.id}`"
                        class="block overflow-hidden"
                    >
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
                            <UtensilsCrossed
                                class="size-8"
                                aria-hidden="true"
                            />
                        </div>
                    </Link>
                    <div class="flex flex-col gap-2 p-5">
                        <header class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0">
                                <Link
                                    :href="`/recipes/${recipe.id}`"
                                    class="font-title text-title-md text-card-foreground hover:underline"
                                >
                                    {{ recipe.name }}
                                </Link>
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
                        v-if="recipe.total_time_seconds"
                        class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
                    >
                        <Clock class="size-4" aria-hidden="true" />
                        {{ formatDuration(recipe.total_time_seconds) }}
                    </span>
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
                    <div class="ml-auto">
                        <Button
                            v-can="'recipes.edit'"
                            variant="ghost"
                            size="icon-sm"
                            as-child
                        >
                            <Link
                                :href="`/recipes/${recipe.id}/edit`"
                                :aria-label="`${t('common.actions.edit')}: ${recipe.name}`"
                            >
                                <Pencil aria-hidden="true" />
                            </Link>
                        </Button>
                    </div>
                </footer>
            </Card>
        </div>
    </div>
</template>
