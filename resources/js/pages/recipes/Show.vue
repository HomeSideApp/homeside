<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChefHat,
    Link2,
    Pencil,
    ShoppingBasket,
    Timer,
    Trash2,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AddToShoppingModal from '@/components/recipes/AddToShoppingModal.vue';
import CooklangRenderer from '@/components/recipes/CooklangRenderer.vue';
import {
    formatAmount,
    formatDuration,
} from '@/components/recipes/recipeFormat';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface RecipeTimer {
    id: string;
    name: string | null;
    duration_seconds: number;
}

interface RecipeReference {
    path: string;
    name?: string | null;
    quantity?: number | null;
    unit?: string | null;
    scaled_quantity?: number | null;
    scaled_unit?: string | null;
    referenced_recipe: { id: string; name: string } | null;
}

interface RecipeStepImage {
    id?: string;
    image_url: string;
    order?: number;
}

interface RecipeStep {
    id: string;
    section_id: string | null;
    description: string;
    image_url: string | null;
    images?: RecipeStepImage[];
    order: number;
    timers: RecipeTimer[];
    recipe_references: RecipeReference[];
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

interface RecipeTag {
    id: string;
    name: string;
}

interface ProductRow {
    key?: string | null;
    ingredient_id?: string | null;
    product_id?: string | null;
    product_name?: string | null;
    custom_name?: string | null;
    name: string;
    quantity: number | null;
    quantity_text?: string | null;
    unit: string | null;
    preparation?: string | null;
    optional?: boolean;
}

interface ProductGroup {
    recipe_id: string;
    reference_id: string;
    name: string;
    path: string | null;
    quantity: number | null;
    unit: string | null;
    label: string;
    items: ProductRow[];
}

interface ProductsPanel {
    count: number;
    includes_subrecipe: boolean;
    items: ProductRow[];
    groups: ProductGroup[];
}

interface ShowMeta {
    household_id: string | null;
    household_name: string | null;
    scope_label: string;
    difficulty: string | null;
    total_time_seconds: number | null;
    servings: number | null;
}

const props = defineProps<{
    recipe: {
        id: string;
        name: string;
        description: string | null;
        servings: number | null;
        cover_image_url: string | null;
        owner_id: string;
        yield_text: string | null;
        prep_time_seconds: number | null;
        cook_time_seconds: number | null;
        total_time_seconds: number | null;
        difficulty: string | null;
        cuisine: string | null;
        cooking_method: string | null;
        recipe_category: string | null;
        collection_path: string | null;
        author: string | null;
        source_url: string | null;
        source_name: string | null;
        notes: string | null;
        creator: { id: string; name: string } | null;
        tags: Array<string | RecipeTag>;
        sections: RecipeSection[];
        steps: RecipeStep[];
        cookware: RecipeCookware[];
        households: Array<{ id: string; name: string }>;
        created_at: string;
    };
    meta: ShowMeta;
    products_panel: ProductsPanel;
    products_count: number;
    can: {
        fork?: boolean;
        update: boolean;
        delete: boolean;
        manage?: boolean;
        share?: boolean;
        export?: boolean;
        addToShoppingList: boolean;
    };
    shoppingLists?: Array<{
        id: string;
        name: string;
        household_id: string;
        household_name: string | null;
    }>;
}>();

const { t } = useI18n();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Recetas', href: '/recipes' },
            { title: 'Detalle', href: '#' },
        ],
    },
});

function getDifficultyLabel(difficulty: string | null): string {
    const labels: Record<string, string> = {
        easy: t('recipes.householdIndex.difficulty.easy'),
        medium: t('recipes.householdIndex.difficulty.medium'),
        hard: t('recipes.householdIndex.difficulty.hard'),
        expert: t('recipes.householdIndex.difficulty.expert'),
    };

    return labels[difficulty ?? ''] ?? difficulty ?? '';
}

function tagLabel(tag: string | RecipeTag): string {
    return typeof tag === 'string' ? tag : tag.name;
}

const metaParts = computed(() => {
    const parts: string[] = [];

    if (props.meta.scope_label) {
        parts.push(props.meta.scope_label);
    }

    if (props.meta.difficulty) {
        parts.push(getDifficultyLabel(props.meta.difficulty));
    }

    const duration = formatDuration(props.meta.total_time_seconds);

    if (duration) {
        parts.push(duration);
    }

    if (props.meta.servings) {
        parts.push(
            t('recipes.show.metaServings', { count: props.meta.servings }),
        );
    }

    return parts;
});

const productsCount = computed(
    () => props.products_panel?.count ?? props.products_count ?? 0,
);
const productItems = computed(() => props.products_panel?.items ?? []);
const subrecipeGroups = computed(() => props.products_panel?.groups ?? []);
const hasTags = computed(() => (props.recipe.tags ?? []).length > 0);

const showDeleteDialog = ref(false);
const showShoppingModal = ref(false);
const canAddToShoppingList = computed(() => props.can.addToShoppingList);

const deleteDescription = computed(() => {
    const base = t('recipes.show.delete.description', {
        name: props.recipe.name,
    });

    const households = props.recipe.households ?? [];

    if (households.length === 0) {
        return base;
    }

    return `${base} ${t('recipes.show.delete.sharedIn')} ${households
        .map((household) => household.name)
        .join(', ')}. ${t('recipes.show.delete.deleteNote')}`;
});

function deleteRecipe() {
    showDeleteDialog.value = false;
    router.delete(`/recipes/${props.recipe.id}`);
}

function openShoppingModal() {
    if (!canAddToShoppingList.value) {
        return;
    }

    showShoppingModal.value = true;
}

function stepImageUrls(step: RecipeStep): string[] {
    const images = (step.images ?? [])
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

    return step.image_url ? [step.image_url] : [];
}

const groupedSteps = computed(() => {
    const sections = props.recipe.sections ?? [];
    const steps = props.recipe.steps ?? [];

    const sectionMap = new Map<string, RecipeSection>();

    for (const section of sections) {
        sectionMap.set(section.id, section);
    }

    const groups: Array<{
        section: RecipeSection | null;
        steps: RecipeStep[];
    }> = [];
    const sectionGroups = new Map<string, RecipeStep[]>();
    const ungrouped: RecipeStep[] = [];

    for (const step of steps) {
        if (step.section_id && sectionMap.has(step.section_id)) {
            if (!sectionGroups.has(step.section_id)) {
                sectionGroups.set(step.section_id, []);
            }

            sectionGroups.get(step.section_id)!.push(step);
        } else {
            ungrouped.push(step);
        }
    }

    for (const section of sections) {
        const groupSteps = sectionGroups.get(section.id);

        if (groupSteps && groupSteps.length > 0) {
            groups.push({ section, steps: groupSteps });
        }
    }

    if (ungrouped.length > 0) {
        groups.push({ section: null, steps: ungrouped });
    }

    return groups;
});
</script>

<template>
    <Head :title="recipe.name" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Button variant="outline" size="icon" as-child class="shrink-0">
                    <Link
                        href="/recipes"
                        :aria-label="t('recipes.collections.backToRecipes')"
                        :title="t('recipes.collections.backToRecipes')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="min-w-0">
                    <h1
                        class="font-headline text-headline-md text-balance text-foreground"
                    >
                        {{ recipe.name }}
                    </h1>
                    <p
                        v-if="metaParts.length > 0"
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{ metaParts.join(' · ') }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-3">
                <Button v-if="can.update" variant="secondary" as-child>
                    <Link :href="`/recipes/${recipe.id}/edit`">
                        <Pencil aria-hidden="true" />
                        {{ t('common.actions.edit') }}
                    </Link>
                </Button>
                <Button v-if="recipe.steps.length > 0" as-child>
                    <Link :href="`/recipes/${recipe.id}/cook`">
                        <ChefHat aria-hidden="true" />
                        {{ t('recipes.show.cookMode') }}
                    </Link>
                </Button>
                <Button
                    v-if="can.delete"
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                    :aria-label="t('recipes.show.delete.title')"
                    :title="t('recipes.show.delete.title')"
                    @click="showDeleteDialog = true"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </div>
        </header>

        <main
            class="mx-auto grid w-full max-w-content-max grid-cols-12 items-start gap-6 px-4 py-6 sm:px-8"
        >
            <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                <div
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <img
                        v-if="recipe.cover_image_url"
                        :src="recipe.cover_image_url"
                        :alt="recipe.name"
                        class="h-56 w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-56 w-full items-center justify-center bg-secondary text-muted-foreground"
                    >
                        <UtensilsCrossed class="size-8" aria-hidden="true" />
                    </div>
                    <div
                        v-if="recipe.description || hasTags"
                        class="flex flex-col gap-3 p-4"
                    >
                        <p
                            v-if="recipe.description"
                            class="font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ recipe.description }}
                        </p>
                        <div v-if="hasTags" class="flex flex-wrap gap-1.5">
                            <Badge
                                v-for="(tag, index) in recipe.tags"
                                :key="`${tagLabel(tag)}-${index}`"
                                variant="secondary"
                            >
                                {{ tagLabel(tag) }}
                            </Badge>
                        </div>
                    </div>
                </div>

                <section
                    v-if="productsCount > 0"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="shrink-0 font-title text-title-md text-foreground"
                        >
                            {{
                                t('recipes.show.products', {
                                    count: productsCount,
                                })
                            }}
                        </h2>
                        <span
                            v-if="products_panel.includes_subrecipe"
                            class="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 font-caption text-caption text-primary"
                        >
                            {{ t('recipes.show.includesSubrecipe') }}
                        </span>
                    </div>

                    <div
                        v-if="productItems.length > 0"
                        class="divide-y divide-border"
                    >
                        <div
                            v-for="item in productItems"
                            :key="
                                item.key ??
                                `${item.name}-${item.ingredient_id ?? ''}`
                            "
                            class="flex items-center justify-between gap-2 py-2"
                        >
                            <span
                                class="min-w-0 font-body text-body-sm text-foreground"
                            >
                                {{ item.name }}
                                <span
                                    v-if="item.preparation"
                                    class="text-muted-foreground"
                                >
                                    ({{ item.preparation }})
                                </span>
                                <span
                                    v-if="item.optional"
                                    class="ml-1 font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('recipes.show.optional') }}
                                </span>
                            </span>
                            <span
                                class="shrink-0 font-label text-label-md text-primary tabular-nums"
                            >
                                {{
                                    formatAmount(
                                        item.quantity,
                                        item.unit,
                                        item.quantity_text,
                                    ) || '-'
                                }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-for="group in subrecipeGroups"
                        :key="group.reference_id"
                        class="flex flex-col gap-2 rounded-md border border-primary/25 bg-primary/5 p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="inline-flex min-w-0 items-center gap-1.5 font-caption text-caption text-primary"
                            >
                                <Link2
                                    class="size-3.5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="truncate">
                                    {{
                                        t('recipes.show.fromSubrecipe', {
                                            name: group.name,
                                        })
                                    }}
                                </span>
                            </span>
                            <span
                                class="shrink-0 font-caption text-caption whitespace-nowrap text-muted-foreground tabular-nums"
                            >
                                {{ formatAmount(group.quantity, group.unit) }}
                            </span>
                        </div>
                        <div class="divide-y divide-primary/15">
                            <div
                                v-for="item in group.items"
                                :key="
                                    item.key ??
                                    `${item.name}-${item.ingredient_id ?? ''}`
                                "
                                class="flex items-center justify-between gap-2 py-1.5"
                            >
                                <span
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ item.name }}
                                </span>
                                <span
                                    class="shrink-0 font-label text-label-md text-primary tabular-nums"
                                >
                                    {{
                                        formatAmount(
                                            item.quantity,
                                            item.unit,
                                            item.quantity_text,
                                        ) || '-'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <Button
                        type="button"
                        variant="secondary"
                        class="mt-1 w-full"
                        :disabled="!canAddToShoppingList"
                        :title="
                            canAddToShoppingList
                                ? undefined
                                : t('recipes.show.addToList.noPermission')
                        "
                        @click="openShoppingModal"
                    >
                        <ShoppingBasket aria-hidden="true" />
                        {{ t('recipes.show.addToShoppingList') }}
                    </Button>
                </section>

                <section
                    v-if="recipe.cookware.length > 0"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{
                            t('recipes.show.utensilsCount', {
                                count: recipe.cookware.length,
                            })
                        }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="item in recipe.cookware"
                            :key="item.id"
                            class="inline-flex items-center gap-1.5 rounded-full bg-secondary px-3 py-1.5 font-caption text-caption text-secondary-foreground"
                        >
                            {{ item.name }}
                        </span>
                    </div>
                </section>
            </aside>

            <section class="col-span-12 flex flex-col gap-6 lg:col-span-8">
                <div
                    v-for="(group, groupIndex) in groupedSteps"
                    :key="group.section?.id ?? `ungrouped-${groupIndex}`"
                    class="flex flex-col gap-3"
                >
                    <h2
                        v-if="group.section"
                        class="font-title text-title-md text-foreground"
                    >
                        {{ groupIndex + 1 }}. {{ group.section.name }}
                    </h2>

                    <article
                        v-for="step in group.steps"
                        :key="step.id"
                        class="overflow-hidden rounded-lg border border-border bg-card"
                        :class="
                            stepImageUrls(step).length > 0
                                ? 'grid grid-cols-12'
                                : 'flex flex-col gap-3 p-5'
                        "
                    >
                        <div
                            v-if="stepImageUrls(step).length > 0"
                            class="col-span-12 flex flex-col sm:col-span-5"
                        >
                            <img
                                :src="stepImageUrls(step)[0]"
                                :alt="
                                    t('recipes.show.stepImageAlt', {
                                        order: step.order,
                                    })
                                "
                                class="h-44 w-full object-cover"
                            />
                            <div
                                v-if="stepImageUrls(step).length > 1"
                                class="flex flex-wrap gap-2 border-t border-border p-2"
                            >
                                <img
                                    v-for="(
                                        imageUrl, imageIndex
                                    ) in stepImageUrls(step).slice(1)"
                                    :key="`${imageUrl}-${imageIndex}`"
                                    :src="imageUrl"
                                    :alt="
                                        t('recipes.show.stepImageAlt', {
                                            order: step.order,
                                        })
                                    "
                                    class="h-14 w-20 rounded-xs border border-border object-cover"
                                />
                            </div>
                        </div>
                        <div
                            class="flex flex-col justify-center gap-2"
                            :class="
                                stepImageUrls(step).length > 0
                                    ? 'col-span-12 p-5 sm:col-span-7'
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
                                            order: step.order + 1,
                                        })
                                    }}
                                </span>
                                <div
                                    v-if="step.timers && step.timers.length > 0"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="timer in step.timers"
                                        :key="timer.id"
                                        class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground tabular-nums"
                                    >
                                        <Timer
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {{
                                            formatDuration(
                                                timer.duration_seconds,
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>
                            <CooklangRenderer
                                :text="step.description"
                                :references="step.recipe_references"
                                class="font-body text-body-md text-foreground"
                            />
                        </div>
                    </article>
                </div>

                <section
                    v-if="
                        recipe.notes ||
                        recipe.author ||
                        recipe.source_name ||
                        recipe.source_url ||
                        recipe.creator
                    "
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                >
                    <div v-if="recipe.notes" class="flex flex-col gap-2">
                        <h3 class="font-title text-title-md text-foreground">
                            {{ t('recipes.show.notes') }}
                        </h3>
                        <p
                            class="font-body text-body-sm whitespace-pre-line text-muted-foreground"
                        >
                            {{ recipe.notes }}
                        </p>
                    </div>

                    <div
                        v-if="
                            recipe.author ||
                            recipe.source_name ||
                            recipe.source_url
                        "
                        class="flex flex-col gap-2"
                    >
                        <h3 class="font-title text-title-md text-foreground">
                            {{ t('recipes.show.source') }}
                        </h3>
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 font-body text-body-sm text-muted-foreground"
                        >
                            <span v-if="recipe.author">
                                {{
                                    t('recipes.show.author', {
                                        name: recipe.author,
                                    })
                                }}
                            </span>
                            <span v-if="recipe.source_name">
                                {{
                                    t('recipes.show.sourceName', {
                                        name: recipe.source_name,
                                    })
                                }}
                            </span>
                            <a
                                v-if="recipe.source_url"
                                :href="recipe.source_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-primary hover:underline"
                            >
                                {{ t('recipes.show.viewOriginal') }}
                            </a>
                        </div>
                    </div>

                    <p
                        v-if="recipe.creator"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('recipes.show.createdBy', {
                                name: recipe.creator.name,
                            })
                        }}
                    </p>
                </section>
            </section>
        </main>
    </div>

    <AddToShoppingModal
        v-model:open="showShoppingModal"
        :recipe-id="recipe.id"
        :household-id="meta.household_id"
        :recipe-servings="meta.servings ?? recipe.servings"
    />

    <ConfirmDialog
        v-model:open="showDeleteDialog"
        :title="t('recipes.show.delete.title')"
        :description="deleteDescription"
        :confirm-label="t('common.actions.delete')"
        :cancel-label="t('common.actions.cancel')"
        @confirm="deleteRecipe"
    />
</template>
