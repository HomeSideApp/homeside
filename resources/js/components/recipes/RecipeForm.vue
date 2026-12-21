<script lang="ts">
export interface RecipeData {
    id?: string;
    name: string;
    description: string | null;
    servings: number | null;
    cover_image_url: string | null;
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
    sections: Array<{
        client_id: string;
        id?: string;
        name: string;
        order: number | null;
    }>;
    ingredients: Array<{
        client_id: string;
        id?: string;
        name: string;
        product_id: string | null;
        quantity: number | null;
        quantity_text: string | null;
        unit: string | null;
        preparation: string | null;
        notes: string | null;
        optional: boolean;
        order: number | null;
        section_id: string | null;
    }>;
    steps: Array<{
        client_id: string;
        id?: string;
        description: string;
        image_path?: string | null;
        image_url?: string | null;
        section_id: string | null;
        order: number | null;
        ingredients: string[];
        cookware: string[];
        timers: Array<{
            client_id: string;
            id?: string;
            name: string;
            duration_seconds: number | null;
            duration_unit: 'seconds' | 'minutes' | 'hours';
            order: number | null;
        }>;
    }>;
    cookware: Array<{
        client_id: string;
        id?: string;
        name: string;
        type: string;
        quantity: number | null;
        quantity_text: string | null;
        unit: string | null;
        section_id: string | null;
        order: number | null;
    }>;
    tags: string[];
}
</script>

<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, Plus, Trash2 } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import RecipeAiGenerator from '@/components/recipes/RecipeAiGenerator.vue';
import RecipeImageUploader from '@/components/recipes/RecipeImageUploader.vue';
import RecipeIngredientsEditor from '@/components/recipes/RecipeIngredientsEditor.vue';
import RecipeSectionEditor from '@/components/recipes/RecipeSectionEditor.vue';
import RecipeStepsEditor from '@/components/recipes/RecipeStepsEditor.vue';
import TimeInput from '@/components/recipes/TimeInput.vue';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { vCan } from '@/directives/can';

interface Product {
    id: string;
    name: string;
}

interface RecipeCollectionOption {
    id: string;
    path: string;
}

interface Cookware {
    id: string;
    name: string;
}

/** A cookware entry as the form holds it: `id` is absent until the recipe is persisted. */
interface RecipeCookwareRow {
    client_id: string;
    id?: string;
    name: string;
    type: string;
    quantity: number | null;
    quantity_text: string | null;
    unit: string | null;
    section_id: string | null;
    order: number | null;
}

const props = withDefaults(
    defineProps<{
        action: string;
        method: string;
        recipe?: RecipeData;
        products: Product[];
        cookware?: Cookware[];
        hasAiProvider?: boolean;
        aiExtraPrompt?: string | null;
        submitPermission?: string;
        referenceRecipes?: Array<{
            id: string;
            name: string;
            collection_path: string | null;
        }>;
        collections?: RecipeCollectionOption[];
    }>(),
    {
        cookware: () => [],
        hasAiProvider: false,
        aiExtraPrompt: null,
        submitPermission: '',
        referenceRecipes: () => [],
        collections: () => [],
    },
);

const { t } = useI18n();
const page = usePage();

const collectionOptions = computed<RecipeCollectionOption[]>(() => {
    if (props.collections.length > 0) {
        return props.collections;
    }

    const pageCollections = page.props.collections as
        RecipeCollectionOption[] | undefined;

    return Array.isArray(pageCollections) ? pageCollections : [];
});

const isEdit = computed(() => props.method.toUpperCase() === 'PUT');
const cancelHref = computed(() =>
    props.recipe?.id ? `/recipes/${props.recipe.id}` : '/recipes',
);
const headerTitle = computed(() =>
    isEdit.value
        ? t('recipes.form.editorTitleEdit', {
              name: props.recipe?.name ?? '',
          })
        : t('recipes.form.editorTitle'),
);

const defaultOpenSections = [
    'classification',
    'sections',
    'ingredients',
    'cookware',
    'steps',
];

function generateClientId(): string {
    return crypto.randomUUID();
}

function detectBestUnit(seconds: number): 'seconds' | 'minutes' | 'hours' {
    if (seconds >= 3600 && seconds % 3600 === 0) {
        return 'hours';
    }

    if (seconds >= 60 && seconds % 60 === 0) {
        return 'minutes';
    }

    return 'seconds';
}

const submitMethod = props.method.toUpperCase() === 'PUT' ? 'put' : 'post';

const form = useForm(submitMethod, props.action, {
    name: props.recipe?.name ?? '',
    description: props.recipe?.description ?? '',
    servings: props.recipe?.servings ?? null,
    yield_text: props.recipe?.yield_text ?? '',
    prep_time_seconds: props.recipe?.prep_time_seconds ?? null,
    cook_time_seconds: props.recipe?.cook_time_seconds ?? null,
    total_time_seconds: props.recipe?.total_time_seconds ?? null,
    // Widened so the difficulty Select can clear the field to `null`; the submitted value is
    // unchanged (empty string when the recipe has no difficulty).
    difficulty: (props.recipe?.difficulty ?? '') as string | null,
    cuisine: props.recipe?.cuisine ?? '',
    cooking_method: props.recipe?.cooking_method ?? '',
    recipe_category: props.recipe?.recipe_category ?? '',
    collection_path: props.recipe?.collection_path ?? '',
    author: props.recipe?.author ?? '',
    source_url: props.recipe?.source_url ?? '',
    source_name: props.recipe?.source_name ?? '',
    notes: props.recipe?.notes ?? '',
    sections:
        props.recipe?.sections?.map((s) => ({
            client_id: s.client_id || generateClientId(),
            id: s.id,
            name: s.name,
            order: s.order,
        })) ?? [],
    ingredients:
        props.recipe?.ingredients?.map((i) => ({
            client_id: i.client_id || generateClientId(),
            id: i.id,
            name: i.name,
            product_id: i.product_id,
            quantity: i.quantity,
            quantity_text: i.quantity_text,
            unit: i.unit,
            preparation: i.preparation,
            notes: i.notes,
            optional: i.optional ?? false,
            order: i.order,
            section_id: i.section_id,
        })) ?? [],
    steps:
        props.recipe?.steps?.map((s) => ({
            client_id: s.client_id || generateClientId(),
            id: s.id,
            description: s.description,
            image_path: s.image_path ?? null,
            image_url: s.image_url ?? null,
            image: null as File | null,
            section_id: s.section_id,
            order: s.order,
            ingredients: s.ingredients ?? [],
            cookware: s.cookware ?? [],
            reference_recipe_ids: (s as any).reference_recipe_ids ?? [],
            timers:
                s.timers?.map((t) => ({
                    client_id: t.client_id || generateClientId(),
                    id: t.id,
                    name: t.name,
                    duration_seconds: t.duration_seconds,
                    duration_unit: detectBestUnit(t.duration_seconds ?? 0),
                    order: t.order,
                })) ?? [],
        })) ?? [],
    cookware:
        props.recipe?.cookware?.map((c): RecipeCookwareRow => ({
            client_id: c.client_id || generateClientId(),
            id: c.id,
            name: c.name,
            type: c.type ?? 'tool',
            quantity: c.quantity,
            quantity_text: c.quantity_text,
            unit: c.unit,
            section_id: c.section_id,
            order: c.order,
        })) ?? [],
    tags: (props.recipe?.tags ?? []).map((t: any) =>
        typeof t === 'string' ? t : (t.name ?? ''),
    ),
    cover_image: null as File | null,
});

// When editing an existing recipe, remap section_id references from DB IDs to client_ids.
// The backend $sectionMap uses client_id as keys, so steps/ingredients/cookware must
// reference the client_id, not the DB id.
if (form.sections.length > 0) {
    const sectionIdToClientId = new Map<string, string>();

    for (const section of form.sections) {
        if (section.id) {
            sectionIdToClientId.set(section.id, section.client_id);
        }
    }

    for (const step of form.steps) {
        if (step.section_id && sectionIdToClientId.has(step.section_id)) {
            step.section_id = sectionIdToClientId.get(step.section_id)!;
        }
    }

    for (const ingredient of form.ingredients) {
        if (
            ingredient.section_id &&
            sectionIdToClientId.has(ingredient.section_id)
        ) {
            ingredient.section_id = sectionIdToClientId.get(
                ingredient.section_id,
            )!;
        }
    }

    for (const cookware of form.cookware) {
        if (
            cookware.section_id &&
            sectionIdToClientId.has(cookware.section_id)
        ) {
            cookware.section_id = sectionIdToClientId.get(cookware.section_id)!;
        }
    }
}

const sections = computed(() => form.sections);

const tagInput = ref('');

function cleanErrorMessage(message: string): string {
    // Strip Laravel's default field path prefix from messages like "The field steps.0.ingredients.0 ..."
    return message.replace(/^(El campo |The )\S+ (field )?/i, '').trim();
}

function addTag(tag: string) {
    const trimmed = tag.trim();

    if (trimmed && !form.tags.includes(trimmed)) {
        form.tags.push(trimmed);
    }
}

function addTagFromInput() {
    addTag(tagInput.value);
    tagInput.value = '';
}

function removeTag(index: number) {
    form.tags.splice(index, 1);
}

function handleTagKeydown(event: KeyboardEvent) {
    const target = event.target as HTMLInputElement;

    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addTag(target.value);
        target.value = '';
        tagInput.value = '';
    }
}

function addCookware() {
    form.cookware.push({
        client_id: generateClientId(),
        name: '',
        type: 'tool',
        quantity: null,
        quantity_text: null,
        unit: null,
        section_id: null,
        order: form.cookware.length + 1,
    });
}

function removeCookware(index: number) {
    form.cookware.splice(index, 1);
}

function handleSubmit() {
    if (props.method.toUpperCase() === 'PUT') {
        form.put(props.action);
    } else {
        form.post(props.action);
    }
}

function handleAiGenerated(recipe: any) {
    form.name = recipe.name ?? '';
    form.description = recipe.description ?? '';
    form.servings = recipe.servings ?? null;
    form.yield_text = recipe.yield_text ?? '';
    form.prep_time_seconds = recipe.prep_time_seconds ?? null;
    form.cook_time_seconds = recipe.cook_time_seconds ?? null;
    form.total_time_seconds = recipe.total_time_seconds ?? null;
    form.difficulty = recipe.difficulty ?? '';
    form.cuisine = recipe.cuisine ?? '';
    form.cooking_method = recipe.cooking_method ?? '';
    form.recipe_category = recipe.recipe_category ?? '';
    form.collection_path = recipe.collection_path ?? '';
    form.author = recipe.author ?? '';
    form.notes = recipe.notes ?? '';
    form.tags = recipe.tags ?? [];

    form.sections = (recipe.sections ?? []).map((s: any) => ({
        client_id: s.client_id || generateClientId(),
        name: s.name,
        order: s.order,
    }));

    form.ingredients = (recipe.ingredients ?? []).map((i: any) => ({
        client_id: i.client_id || generateClientId(),
        name: i.name,
        product_id: i.product_id ?? null,
        quantity: i.quantity,
        quantity_text: null,
        unit: i.unit,
        preparation: i.preparation,
        notes: i.notes,
        optional: i.optional ?? false,
        order: i.order,
        section_id: i.section_id,
    }));

    form.steps = (recipe.steps ?? []).map((s: any) => ({
        client_id: s.client_id || generateClientId(),
        description: s.description,
        image_path: null,
        image_url: null,
        image: null,
        section_id: s.section_id,
        order: s.order,
        ingredients: s.ingredients ?? [],
        cookware: s.cookware ?? [],
        reference_recipe_ids: s.reference_recipe_ids ?? [],
        timers: (s.timers ?? []).map((t: any) => ({
            client_id: t.client_id || generateClientId(),
            name: t.name,
            duration_seconds: t.duration_seconds,
            duration_unit: detectBestUnit(t.duration_seconds ?? 0),
            order: t.order,
        })),
    }));

    form.cookware = (recipe.cookware ?? []).map((c: any) => ({
        client_id: c.client_id || generateClientId(),
        name: c.name,
        type: c.type ?? 'tool',
        quantity: c.quantity,
        quantity_text: null,
        unit: c.unit,
        section_id: c.section_id,
        order: c.order,
    }));
}
</script>

<template>
    <div class="flex min-h-0 flex-col">
        <header
            class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 border-b border-border bg-card px-4 py-4 sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Button
                    variant="outline"
                    size="icon"
                    as-child
                    :aria-label="t('common.actions.back')"
                >
                    <Link :href="cancelHref">
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="min-w-0">
                    <h1
                        class="truncate font-headline text-headline-md text-foreground"
                    >
                        {{ headerTitle }}
                    </h1>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('recipes.form.subtitle') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
                <RecipeAiGenerator
                    :has-provider="props.hasAiProvider ?? false"
                    :extra-prompt="props.aiExtraPrompt"
                    @generated="handleAiGenerated"
                />
                <Button
                    type="submit"
                    form="recipe-form"
                    v-can="props.submitPermission ?? ''"
                >
                    {{
                        isEdit
                            ? t('recipes.form.save')
                            : t('recipes.form.create')
                    }}
                </Button>
            </div>
        </header>

        <form
            id="recipe-form"
            method="POST"
            :action="props.action"
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
            @submit.prevent="handleSubmit"
        >
            <!-- Errores de validación -->
            <div
                v-if="form.hasErrors"
                class="rounded-md border border-destructive/50 bg-destructive/10 p-4"
            >
                <p class="mb-2 font-label text-label-md text-destructive">
                    {{ t('recipes.form.errors') }}
                </p>
                <ul
                    class="list-inside list-disc space-y-1 font-body text-body-sm text-destructive"
                >
                    <li v-for="(message, key) in form.errors" :key="key">
                        {{ cleanErrorMessage(message ?? '') }}
                    </li>
                </ul>
            </div>

            <Accordion
                type="multiple"
                :default-value="defaultOpenSections"
                class="grid grid-cols-12 items-start gap-6"
            >
                <!-- Left column -->
                <section class="col-span-12 flex flex-col gap-5 lg:col-span-5">
                    <!-- Imagen de portada -->
                    <RecipeImageUploader
                        :model-value="form.cover_image"
                        :current-url="recipe?.cover_image_url"
                        :error="form.errors.cover_image"
                        @update:model-value="
                            (val: File | null) => {
                                form.cover_image = val;
                            }
                        "
                    />

                    <!-- Datos generales -->
                    <div
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('recipes.form.generalData') }}
                        </h2>

                        <Field>
                            <FieldLabel for="name">{{
                                t('recipes.form.name')
                            }}</FieldLabel>
                            <Input
                                id="name"
                                v-model="form.name"
                                required
                                :placeholder="t('recipes.form.namePlaceholder')"
                                @blur="form.validate('name')"
                                @input="form.validate('name')"
                            />
                            <InputError :message="form.errors.name" />
                        </Field>

                        <Field>
                            <FieldLabel for="description">{{
                                t('recipes.form.description')
                            }}</FieldLabel>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                :placeholder="
                                    t('recipes.form.descriptionPlaceholder')
                                "
                                rows="2"
                                @blur="form.validate('description')"
                            />
                            <InputError :message="form.errors.description" />
                        </Field>

                        <div class="grid grid-cols-2 gap-3">
                            <Field>
                                <FieldLabel for="servings">{{
                                    t('recipes.form.servings')
                                }}</FieldLabel>
                                <Input
                                    id="servings"
                                    :model-value="form.servings ?? undefined"
                                    type="number"
                                    min="1"
                                    :placeholder="
                                        t('recipes.form.servingsPlaceholder')
                                    "
                                    @update:model-value="
                                        (val: string | number) => {
                                            form.servings = val
                                                ? Number(val)
                                                : null;
                                            form.validate('servings');
                                        }
                                    "
                                />
                                <InputError :message="form.errors.servings" />
                            </Field>

                            <Field>
                                <FieldLabel for="yield_text">{{
                                    t('recipes.form.yieldText')
                                }}</FieldLabel>
                                <Input
                                    id="yield_text"
                                    v-model="form.yield_text"
                                    :placeholder="
                                        t('recipes.form.yieldPlaceholder')
                                    "
                                    @blur="form.validate('yield_text')"
                                    @input="form.validate('yield_text')"
                                />
                                <InputError :message="form.errors.yield_text" />
                            </Field>
                        </div>

                        <div
                            class="flex flex-col gap-3 border-t border-border pt-2"
                        >
                            <Field>
                                <FieldLabel>{{
                                    t('recipes.form.prepTime')
                                }}</FieldLabel>
                                <TimeInput
                                    :label="t('recipes.form.prepTime')"
                                    :model-value="form.prep_time_seconds"
                                    @update:model-value="
                                        (val: number | null) => {
                                            form.prep_time_seconds = val;
                                            form.validate('prep_time_seconds');
                                        }
                                    "
                                />
                                <InputError
                                    :message="form.errors.prep_time_seconds"
                                />
                            </Field>

                            <Field>
                                <FieldLabel>{{
                                    t('recipes.form.cookTime')
                                }}</FieldLabel>
                                <TimeInput
                                    :label="t('recipes.form.cookTime')"
                                    :model-value="form.cook_time_seconds"
                                    @update:model-value="
                                        (val: number | null) => {
                                            form.cook_time_seconds = val;
                                            form.validate('cook_time_seconds');
                                        }
                                    "
                                />
                                <InputError
                                    :message="form.errors.cook_time_seconds"
                                />
                            </Field>

                            <Field>
                                <FieldLabel>{{
                                    t('recipes.form.totalTime')
                                }}</FieldLabel>
                                <TimeInput
                                    :label="t('recipes.form.totalTime')"
                                    :model-value="form.total_time_seconds"
                                    @update:model-value="
                                        (val: number | null) => {
                                            form.total_time_seconds = val;
                                            form.validate('total_time_seconds');
                                        }
                                    "
                                />
                                <InputError
                                    :message="form.errors.total_time_seconds"
                                />
                            </Field>
                        </div>

                        <div
                            class="grid grid-cols-2 gap-3 border-t border-border pt-2"
                        >
                            <Field>
                                <FieldLabel for="difficulty">{{
                                    t('recipes.form.difficulty')
                                }}</FieldLabel>
                                <Select
                                    :model-value="form.difficulty ?? '__none__'"
                                    @update:model-value="
                                        (val: AcceptableValue) => {
                                            form.difficulty =
                                                val === '__none__'
                                                    ? null
                                                    : String(val);
                                            form.validate('difficulty');
                                        }
                                    "
                                >
                                    <SelectTrigger
                                        id="difficulty"
                                        class="w-full"
                                    >
                                        <SelectValue
                                            :placeholder="
                                                t('recipes.form.select')
                                            "
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__none__">{{
                                            t('recipes.form.noSpecified')
                                        }}</SelectItem>
                                        <SelectItem value="easy">{{
                                            t(
                                                'recipes.householdIndex.difficulty.easy',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="medium">{{
                                            t(
                                                'recipes.householdIndex.difficulty.medium',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="hard">{{
                                            t(
                                                'recipes.householdIndex.difficulty.hard',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="expert">{{
                                            t(
                                                'recipes.householdIndex.difficulty.expert',
                                            )
                                        }}</SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.difficulty" />
                            </Field>

                            <Field>
                                <FieldLabel for="cuisine">{{
                                    t('recipes.form.cuisine')
                                }}</FieldLabel>
                                <Input
                                    id="cuisine"
                                    v-model="form.cuisine"
                                    :placeholder="
                                        t('recipes.form.cuisinePlaceholder')
                                    "
                                    @blur="form.validate('cuisine')"
                                    @input="form.validate('cuisine')"
                                />
                                <InputError :message="form.errors.cuisine" />
                            </Field>

                            <Field>
                                <FieldLabel for="cooking_method">{{
                                    t('recipes.form.cookingMethod')
                                }}</FieldLabel>
                                <Input
                                    id="cooking_method"
                                    v-model="form.cooking_method"
                                    :placeholder="
                                        t(
                                            'recipes.form.cookingMethodPlaceholder',
                                        )
                                    "
                                    @blur="form.validate('cooking_method')"
                                    @input="form.validate('cooking_method')"
                                />
                                <InputError
                                    :message="form.errors.cooking_method"
                                />
                            </Field>

                            <Field>
                                <FieldLabel for="recipe_category">{{
                                    t('recipes.form.recipeCategory')
                                }}</FieldLabel>
                                <Input
                                    id="recipe_category"
                                    v-model="form.recipe_category"
                                    :placeholder="
                                        t(
                                            'recipes.form.recipeCategoryPlaceholder',
                                        )
                                    "
                                    @blur="form.validate('recipe_category')"
                                    @input="form.validate('recipe_category')"
                                />
                                <InputError
                                    :message="form.errors.recipe_category"
                                />
                            </Field>
                        </div>

                        <Field>
                            <FieldLabel for="notes">{{
                                t('recipes.form.notes')
                            }}</FieldLabel>
                            <Textarea
                                id="notes"
                                v-model="form.notes"
                                :placeholder="
                                    t('recipes.form.notesPlaceholder')
                                "
                                rows="2"
                                @blur="form.validate('notes')"
                            />
                            <InputError :message="form.errors.notes" />
                        </Field>
                    </div>

                    <!-- Clasificación y origen -->
                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem
                            value="classification"
                            class="border-b-0"
                        >
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                {{ t('recipes.form.classification') }}
                            </AccordionTrigger>
                            <AccordionContent
                                class="flex flex-col gap-4 border-t border-border px-5 pt-4 pb-5"
                            >
                                <Field>
                                    <FieldLabel for="collection_path">{{
                                        t('recipes.form.collectionLabel')
                                    }}</FieldLabel>
                                    <Select
                                        :model-value="
                                            form.collection_path || '__none__'
                                        "
                                        @update:model-value="
                                            (val: AcceptableValue) => {
                                                form.collection_path =
                                                    val === '__none__'
                                                        ? ''
                                                        : String(val);
                                                form.validate(
                                                    'collection_path',
                                                );
                                            }
                                        "
                                    >
                                        <SelectTrigger
                                            id="collection_path"
                                            class="w-full"
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    t(
                                                        'recipes.form.noCollection',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__none__">{{
                                                t('recipes.form.noCollection')
                                            }}</SelectItem>
                                            <SelectItem
                                                v-for="collection in collectionOptions"
                                                :key="collection.id"
                                                :value="collection.path"
                                            >
                                                {{ collection.path }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        :message="form.errors.collection_path"
                                    />
                                </Field>

                                <div class="flex flex-col gap-2">
                                    <span
                                        class="font-label text-label-md text-foreground"
                                        >{{ t('recipes.form.tagsLabel') }}</span
                                    >
                                    <div
                                        v-if="form.tags.length > 0"
                                        class="flex flex-wrap gap-1.5"
                                    >
                                        <span
                                            v-for="(tag, idx) in form.tags"
                                            :key="idx"
                                            class="inline-flex items-center gap-1 rounded-full bg-accent px-2.5 py-1 font-caption text-caption text-accent-foreground"
                                        >
                                            {{ tag }}
                                            <button
                                                type="button"
                                                class="text-accent-foreground/70 hover:text-accent-foreground"
                                                :aria-label="
                                                    t('recipes.form.removeTag')
                                                "
                                                @click="removeTag(idx)"
                                            >
                                                ×
                                            </button>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <Input
                                            v-model="tagInput"
                                            class="h-9 flex-1"
                                            :placeholder="
                                                t('recipes.form.tagPlaceholder')
                                            "
                                            :aria-label="
                                                t('recipes.form.tagsLabel')
                                            "
                                            @keydown="handleTagKeydown"
                                        />
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            class="h-9"
                                            @click="addTagFromInput"
                                        >
                                            {{ t('recipes.form.addTag') }}
                                        </Button>
                                    </div>
                                    <InputError :message="form.errors.tags" />
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <Field>
                                        <FieldLabel for="author">{{
                                            t('recipes.form.author')
                                        }}</FieldLabel>
                                        <Input
                                            id="author"
                                            v-model="form.author"
                                            :placeholder="
                                                t(
                                                    'recipes.form.authorPlaceholder',
                                                )
                                            "
                                            @blur="form.validate('author')"
                                            @input="form.validate('author')"
                                        />
                                        <InputError
                                            :message="form.errors.author"
                                        />
                                    </Field>

                                    <Field>
                                        <FieldLabel for="source_name">{{
                                            t('recipes.form.sourceName')
                                        }}</FieldLabel>
                                        <Input
                                            id="source_name"
                                            v-model="form.source_name"
                                            :placeholder="
                                                t(
                                                    'recipes.form.sourceNamePlaceholder',
                                                )
                                            "
                                            @blur="form.validate('source_name')"
                                            @input="
                                                form.validate('source_name')
                                            "
                                        />
                                        <InputError
                                            :message="form.errors.source_name"
                                        />
                                    </Field>
                                </div>

                                <Field>
                                    <FieldLabel for="source_url">{{
                                        t('recipes.form.sourceUrl')
                                    }}</FieldLabel>
                                    <Input
                                        id="source_url"
                                        v-model="form.source_url"
                                        type="url"
                                        placeholder="https://..."
                                        @blur="form.validate('source_url')"
                                        @input="form.validate('source_url')"
                                    />
                                    <InputError
                                        :message="form.errors.source_url"
                                    />
                                </Field>

                                <div
                                    class="flex gap-3 rounded-md border border-border bg-secondary p-3"
                                >
                                    <BookOpen
                                        class="mt-0.5 size-4 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                    <div class="grid gap-1">
                                        <p
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{
                                                t(
                                                    'recipes.form.dependentRecipes',
                                                )
                                            }}
                                        </p>
                                        <p
                                            class="font-body text-body-sm text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'recipes.form.dependentDescription',
                                                )
                                            }}
                                        </p>
                                        <p
                                            v-if="
                                                props.referenceRecipes
                                                    .length === 0
                                            "
                                            class="font-caption text-caption text-warning-foreground"
                                        >
                                            {{
                                                t(
                                                    'recipes.form.noReferenceRecipes',
                                                )
                                            }}
                                        </p>
                                        <p
                                            v-else
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'recipes.form.availableRecipes',
                                                    {
                                                        count: props
                                                            .referenceRecipes
                                                            .length,
                                                    },
                                                )
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </AccordionContent>
                        </AccordionItem>
                    </div>
                </section>

                <!-- Right column -->
                <section class="col-span-12 flex flex-col gap-5 lg:col-span-7">
                    <!-- Secciones -->
                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem value="sections" class="border-b-0">
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{
                                        t('recipes.form.sections')
                                    }}</span>
                                    <Badge
                                        variant="secondary"
                                        class="tabular-nums"
                                        >{{ form.sections.length }}</Badge
                                    >
                                </span>
                            </AccordionTrigger>
                            <AccordionContent
                                class="border-t border-border px-5 pt-4 pb-5"
                            >
                                <RecipeSectionEditor
                                    :sections="sections"
                                    :errors="form.errors"
                                    :validate="() => {}"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>

                    <!-- Ingredientes -->
                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem value="ingredients" class="border-b-0">
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{
                                        t('recipes.form.ingredients')
                                    }}</span>
                                    <Badge
                                        variant="secondary"
                                        class="tabular-nums"
                                        >{{ form.ingredients.length }}</Badge
                                    >
                                </span>
                            </AccordionTrigger>
                            <AccordionContent
                                class="border-t border-border px-5 pt-4 pb-5"
                            >
                                <RecipeIngredientsEditor
                                    :ingredients="form.ingredients"
                                    :products="products"
                                    :errors="form.errors"
                                    :sections="sections"
                                    :validate="() => {}"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>

                    <!-- Menaje y utensilios -->
                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem value="cookware" class="border-b-0">
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{
                                        t('recipes.form.cookware')
                                    }}</span>
                                    <Badge
                                        variant="secondary"
                                        class="tabular-nums"
                                        >{{ form.cookware.length }}</Badge
                                    >
                                </span>
                            </AccordionTrigger>
                            <AccordionContent
                                class="border-t border-border px-5 pt-4 pb-5"
                            >
                                <div class="flex flex-col gap-3">
                                    <p
                                        v-if="form.cookware.length === 0"
                                        class="rounded-md border border-dashed border-border p-4 text-center font-body text-body-sm text-muted-foreground"
                                    >
                                        {{ t('recipes.form.noCookware') }}
                                    </p>

                                    <div
                                        v-for="(item, index) in form.cookware"
                                        :key="item.client_id"
                                        class="grid grid-cols-12 items-start gap-2"
                                    >
                                        <div
                                            class="col-span-12 flex flex-col gap-1 sm:col-span-7"
                                        >
                                            <Input
                                                :id="`cookware-name-${index}`"
                                                v-model="item.name"
                                                class="h-9"
                                                :placeholder="
                                                    t(
                                                        'recipes.form.cookwareNamePlaceholder',
                                                    )
                                                "
                                                :aria-label="
                                                    t(
                                                        'recipes.form.cookwareName',
                                                    )
                                                "
                                            />
                                            <InputError
                                                :message="
                                                    form.errors[
                                                        `cookware.${index}.name`
                                                    ]
                                                "
                                            />
                                        </div>
                                        <div
                                            class="col-span-10 flex flex-col gap-1 sm:col-span-4"
                                        >
                                            <Select v-model="item.type">
                                                <SelectTrigger
                                                    class="h-9 w-full"
                                                    :aria-label="
                                                        t(
                                                            'recipes.form.cookwareType',
                                                        )
                                                    "
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="tool">{{
                                                        t('recipes.form.tool')
                                                    }}</SelectItem>
                                                    <SelectItem
                                                        value="supply"
                                                        >{{
                                                            t(
                                                                'recipes.form.supply',
                                                            )
                                                        }}</SelectItem
                                                    >
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div
                                            class="col-span-2 flex justify-end sm:col-span-1"
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                class="text-muted-foreground hover:text-destructive"
                                                :aria-label="
                                                    t(
                                                        'recipes.form.removeCookware',
                                                    )
                                                "
                                                @click="removeCookware(index)"
                                            >
                                                <Trash2 aria-hidden="true" />
                                            </Button>
                                        </div>
                                    </div>

                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        class="self-start"
                                        @click="addCookware"
                                    >
                                        <Plus aria-hidden="true" />
                                        {{ t('recipes.form.addCookware') }}
                                    </Button>
                                </div>
                            </AccordionContent>
                        </AccordionItem>
                    </div>

                    <!-- Pasos -->
                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem value="steps" class="border-b-0">
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{ t('recipes.form.steps') }}</span>
                                    <Badge
                                        variant="secondary"
                                        class="tabular-nums"
                                        >{{ form.steps.length }}</Badge
                                    >
                                </span>
                            </AccordionTrigger>
                            <AccordionContent
                                class="border-t border-border px-5 pt-4 pb-5"
                            >
                                <RecipeStepsEditor
                                    :steps="form.steps"
                                    :ingredients="form.ingredients"
                                    :cookware="form.cookware"
                                    :errors="form.errors"
                                    :sections="sections"
                                    :reference-recipes="props.referenceRecipes"
                                    :validate="() => {}"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>
                </section>
            </Accordion>
        </form>
    </div>
</template>
