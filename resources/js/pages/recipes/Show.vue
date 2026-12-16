<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChefHat,
    Pencil,
    ShoppingBasket,
    Timer,
    Trash2,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import CooklangRenderer from '@/components/recipes/CooklangRenderer.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface RecipeTimer {
    id: string;
    name: string;
    duration_seconds: number;
}

interface RecipeStep {
    id: string;
    section_id: string | null;
    description: string;
    image_url: string | null;
    order: number;
    ingredients: Array<{ id: string; name: string }>;
    cookware: Array<{ id: string; name: string }>;
    timers: RecipeTimer[];
    recipe_references: Array<{
        path: string;
        referenced_recipe: { id: string; name: string } | null;
    }>;
}

interface RecipeIngredient {
    id: string;
    name: string;
    quantity: number | string | null;
    quantity_text: string | null;
    unit: string | null;
    preparation: string | null;
    notes: string | null;
    optional: boolean;
    product?: { id: string; name: string } | null;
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

interface ShoppingListOption {
    id: string;
    name: string;
    household_id: string;
    household_name: string | null;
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
        ingredients: RecipeIngredient[];
        steps: RecipeStep[];
        cookware: RecipeCookware[];
        households: Array<{ id: string; name: string }>;
        created_at: string;
    };
    can: {
        fork: boolean;
        update: boolean;
        delete: boolean;
        manage: boolean;
        share: boolean;
        export: boolean;
        addToShoppingList: boolean;
    };
    shoppingLists?: ShoppingListOption[];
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

function formatTime(seconds: number | null): string {
    if (!seconds) {
        return '-';
    }

    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;

    if (hours > 0) {
        return minutes > 0 ? `${hours}h ${minutes}min` : `${hours}h`;
    }

    if (minutes > 0) {
        return secs > 0 ? `${minutes} min ${secs}s` : `${minutes} min`;
    }

    return `${secs}s`;
}

function getDifficultyLabel(difficulty: string | null): string {
    const labels: Record<string, string> = {
        easy: t('recipes.householdIndex.difficulty.easy'),
        medium: t('recipes.householdIndex.difficulty.medium'),
        hard: t('recipes.householdIndex.difficulty.hard'),
        expert: t('recipes.householdIndex.difficulty.expert'),
    };

    return labels[difficulty ?? ''] ?? difficulty ?? '';
}

function formatQuantity(
    quantity: number | string | null,
    quantityText: string | null,
): string {
    if (quantity !== null && quantity !== '') {
        const numeric = Number(quantity);

        if (!Number.isNaN(numeric)) {
            return Number.isInteger(numeric)
                ? String(numeric)
                : String(Number(numeric.toFixed(2)));
        }
    }

    return quantityText ?? '';
}

function ingredientAmount(ingredient: RecipeIngredient): string {
    const quantity = formatQuantity(
        ingredient.quantity,
        ingredient.quantity_text,
    );

    return [quantity, ingredient.unit].filter(Boolean).join(' ');
}

function tagLabel(tag: string | RecipeTag): string {
    return typeof tag === 'string' ? tag : tag.name;
}

const metaParts = computed(() => {
    const parts: string[] = [];

    if (props.recipe.difficulty) {
        parts.push(getDifficultyLabel(props.recipe.difficulty));
    }

    if (props.recipe.total_time_seconds) {
        parts.push(formatTime(props.recipe.total_time_seconds));
    }

    if (props.recipe.servings) {
        parts.push(`${props.recipe.servings} ${t('recipes.show.servings')}`);
    }

    return parts;
});

const showDeleteDialog = ref(false);
const showShoppingDialog = ref(false);
const shoppingProcessing = ref(false);
const selectedListId = ref('');
const targetServings = ref<number>(props.recipe.servings ?? 1);

const shoppingLists = computed(() => props.shoppingLists ?? []);
const selectedList = computed(
    () =>
        shoppingLists.value.find((list) => list.id === selectedListId.value) ??
        null,
);
const canAddToShoppingList = computed(
    () => props.can.addToShoppingList && shoppingLists.value.length > 0,
);

const deleteDescription = computed(() => {
    const base = t('recipes.show.delete.description', {
        name: props.recipe.name,
    });

    if (props.recipe.households.length === 0) {
        return base;
    }

    return `${base} ${t('recipes.show.delete.sharedIn')} ${props.recipe.households
        .map((household) => household.name)
        .join(', ')}. ${t('recipes.show.delete.deleteNote')}`;
});

function deleteRecipe() {
    showDeleteDialog.value = false;
    router.delete(`/recipes/${props.recipe.id}`);
}

function openShoppingDialog() {
    if (!canAddToShoppingList.value) {
        return;
    }

    selectedListId.value = shoppingLists.value[0]?.id ?? '';
    targetServings.value = props.recipe.servings ?? 1;
    showShoppingDialog.value = true;
}

function updateTargetServings(value: string | number) {
    const parsed =
        typeof value === 'number' ? value : Number.parseInt(value, 10);
    targetServings.value = Number.isFinite(parsed) && parsed > 0 ? parsed : 1;
}

function submitAddToShoppingList() {
    const list = selectedList.value;

    if (!list) {
        return;
    }

    const servings = Math.max(1, Math.round(Number(targetServings.value) || 1));

    router.post(
        `/households/${list.household_id}/recipes/${props.recipe.id}/add-to-list/${list.id}`,
        { target_servings: servings },
        {
            preserveScroll: true,
            onStart: () => {
                shoppingProcessing.value = true;
            },
            onFinish: () => {
                shoppingProcessing.value = false;
            },
            onSuccess: () => {
                showShoppingDialog.value = false;
            },
        },
    );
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

    <div
        class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
    >
        <header
            class="flex flex-col gap-4 border-b border-border pb-5 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex min-w-0 items-start gap-3">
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
                        class="mt-1 font-caption text-caption text-muted-foreground tabular-nums"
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

        <main class="grid grid-cols-12 items-start gap-6">
            <aside class="col-span-12 flex flex-col gap-5 lg:col-span-4">
                <div
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <img
                        v-if="recipe.cover_image_url"
                        :src="recipe.cover_image_url"
                        :alt="recipe.name"
                        class="h-48 w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-48 w-full items-center justify-center bg-secondary text-muted-foreground"
                    >
                        <UtensilsCrossed class="size-8" aria-hidden="true" />
                    </div>
                    <div
                        v-if="
                            recipe.description ||
                            (recipe.tags && recipe.tags.length > 0)
                        "
                        class="flex flex-col gap-3 p-4"
                    >
                        <p
                            v-if="recipe.description"
                            class="font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ recipe.description }}
                        </p>
                        <div
                            v-if="recipe.tags && recipe.tags.length > 0"
                            class="flex flex-wrap gap-1.5"
                        >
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
                    v-if="recipe.ingredients.length > 0"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{
                            t('recipes.show.products', {
                                count: recipe.ingredients.length,
                            })
                        }}
                    </h2>
                    <div class="divide-y divide-border">
                        <div
                            v-for="ingredient in recipe.ingredients"
                            :key="ingredient.id"
                            class="flex items-center justify-between gap-3 py-2"
                        >
                            <span
                                class="min-w-0 font-body text-body-sm text-foreground"
                            >
                                {{ ingredient.name }}
                                <span
                                    v-if="ingredient.preparation"
                                    class="text-muted-foreground"
                                >
                                    ({{ ingredient.preparation }})
                                </span>
                                <span
                                    v-if="ingredient.optional"
                                    class="ml-1 font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('recipes.show.optional') }}
                                </span>
                            </span>
                            <span
                                class="shrink-0 font-label text-label-md text-primary tabular-nums"
                            >
                                {{ ingredientAmount(ingredient) || '-' }}
                            </span>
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
                                : t('recipes.show.addToList.noLists')
                        "
                        @click="openShoppingDialog"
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
                            step.image_url
                                ? 'grid grid-cols-12'
                                : 'flex flex-col gap-3 p-5'
                        "
                    >
                        <img
                            v-if="step.image_url"
                            :src="step.image_url"
                            :alt="
                                t('recipes.show.stepImageAlt', {
                                    order: step.order,
                                })
                            "
                            class="col-span-12 h-44 w-full object-cover sm:col-span-5"
                        />
                        <div
                            class="flex flex-col justify-center gap-3"
                            :class="
                                step.image_url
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
                                            order: step.order,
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
                                        {{ formatTime(timer.duration_seconds) }}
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

    <Dialog v-model:open="showShoppingDialog">
        <DialogContent>
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <ShoppingBasket class="size-5" aria-hidden="true" />
                    {{ t('recipes.show.addToList.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('recipes.show.addToList.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <Label for="shopping-list-target">
                        {{ t('recipes.show.addToList.listLabel') }}
                    </Label>
                    <Select v-model="selectedListId">
                        <SelectTrigger id="shopping-list-target" class="w-full">
                            <SelectValue
                                :placeholder="
                                    t('recipes.show.addToList.listPlaceholder')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="list in shoppingLists"
                                    :key="list.id"
                                    :value="list.id"
                                >
                                    {{
                                        list.household_name
                                            ? `${list.household_name} · ${list.name}`
                                            : list.name
                                    }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="shopping-list-servings">
                        {{ t('recipes.show.addToList.servingsLabel') }}
                    </Label>
                    <Input
                        id="shopping-list-servings"
                        type="number"
                        min="1"
                        :model-value="targetServings"
                        @update:model-value="updateTargetServings"
                    />
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="showShoppingDialog = false"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="!selectedListId || shoppingProcessing"
                    @click="submitAddToShoppingList"
                >
                    <ShoppingBasket aria-hidden="true" />
                    {{ t('recipes.show.addToList.submit') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="showDeleteDialog"
        :title="t('recipes.show.delete.title')"
        :description="deleteDescription"
        :confirm-label="t('common.actions.delete')"
        :cancel-label="t('common.actions.cancel')"
        @confirm="deleteRecipe"
    />
</template>
