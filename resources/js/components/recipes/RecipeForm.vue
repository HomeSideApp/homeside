<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CircleCheck, Plus, Sparkles, Trash2 } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import RecipeAiGenerator from '@/components/recipes/RecipeAiGenerator.vue';
import type {
    AiProviderInfo,
    AiRecipeResult,
    EditorProduct,
    RecipeCollectionOption,
    RecipeCookwareRow,
    RecipeData,
    RecipeIngredientRow,
    RecipeSectionRow,
    RecipeStepData,
    RecipeStepImageRow,
    RecipeStepRow,
    RecipeTimerRow,
    ReferenceRecipeOption,
    ReferenceTargets,
    SubrecipeCatalogItem,
} from '@/components/recipes/recipeEditorTypes';
import {
    buildReferenceTargets,
    detectBestUnit,
    existingReferencesByOrder,
    generateClientId,
    normalizeKnownPathTargets,
    normalizeSearchText,
} from '@/components/recipes/recipeEditorTypes';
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
import { store as storeStepImage } from '@/routes/recipes/steps/image';

const props = withDefaults(
    defineProps<{
        action: string;
        method: string;
        recipe?: RecipeData | null;
        products: EditorProduct[];
        cookware?: Array<{ id: string; name: string }>;
        hasAiProvider?: boolean | null;
        aiExtraPrompt?: string | null;
        aiProvider?: AiProviderInfo | null;
        submitPermission?: string;
        referenceRecipes?: ReferenceRecipeOption[];
        collections?: RecipeCollectionOption[];
        subrecipeCatalog?: SubrecipeCatalogItem[];
    }>(),
    {
        recipe: null,
        cookware: () => [],
        hasAiProvider: null,
        aiExtraPrompt: null,
        aiProvider: null,
        submitPermission: '',
        referenceRecipes: () => [],
        collections: () => [],
        subrecipeCatalog: () => [],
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
const headerTitle = computed(() => t('recipes.form.editorTitle'));
const showAiButton = computed(() => props.hasAiProvider !== false);

const defaultOpenSections = [
    'classification',
    'sections',
    'ingredients',
    'cookware',
    'steps',
];

const submitMethod = props.method.toUpperCase() === 'PUT' ? 'put' : 'post';

const knownReferenceTargets = normalizeKnownPathTargets(props.recipe?.steps);

const initialSections: RecipeSectionRow[] = (props.recipe?.sections ?? []).map(
    (section) => ({
        client_id: section.client_id || generateClientId(),
        id: section.id,
        name: section.name,
        order: section.order,
    }),
);

const sectionIdToClientId = new Map<string, string>();

for (const section of initialSections) {
    if (section.id) {
        sectionIdToClientId.set(section.id, section.client_id);
    }
}

function remapSectionId(sectionId: string | null | undefined): string | null {
    if (!sectionId) {
        return null;
    }

    return sectionIdToClientId.get(sectionId) ?? sectionId;
}

function initialReferenceTargets(step: RecipeStepData): ReferenceTargets {
    const existingByOrder = existingReferencesByOrder(step);

    return buildReferenceTargets(step.description ?? '', {
        catalog: props.subrecipeCatalog,
        knownPathTargets: knownReferenceTargets,
        existingByOrder,
    });
}

function initialStepImages(step: RecipeStepData): RecipeStepImageRow[] {
    const images = (step.images ?? [])
        .filter(
            (image) =>
                typeof image?.image_url === 'string' && image.image_url !== '',
        )
        .slice()
        .sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
        .map((image, index) => ({
            client_id: image.id || generateClientId(),
            id: image.id,
            image_path: null,
            image_url: image.image_url,
            order: image.order ?? index,
        }));

    if (images.length > 0) {
        return images;
    }

    if (step.image_url || step.image_path) {
        return [
            {
                client_id: generateClientId(),
                image_path: step.image_path ?? null,
                image_url: step.image_url ?? null,
                order: 0,
            },
        ];
    }

    return [];
}

const initialIngredients: RecipeIngredientRow[] = (
    props.recipe?.ingredients ?? []
).map((ingredient) => ({
    client_id: ingredient.client_id || generateClientId(),
    id: ingredient.id,
    name: ingredient.name,
    product_id: ingredient.product_id,
    quantity: ingredient.quantity,
    quantity_text: ingredient.quantity_text,
    unit: ingredient.unit,
    preparation: ingredient.preparation,
    notes: ingredient.notes,
    optional: ingredient.optional ?? false,
    order: ingredient.order,
    section_id: remapSectionId(ingredient.section_id),
}));

const initialCookware: RecipeCookwareRow[] = (props.recipe?.cookware ?? []).map(
    (item) => ({
        client_id: item.client_id || generateClientId(),
        id: item.id,
        name: item.name,
        type: item.type ?? 'tool',
        quantity: item.quantity,
        quantity_text: item.quantity_text,
        unit: item.unit,
        section_id: remapSectionId(item.section_id),
        order: item.order,
    }),
);

const initialSteps: RecipeStepRow[] = (props.recipe?.steps ?? []).map(
    (step) => {
        const timers: RecipeTimerRow[] = (step.timers ?? []).map((timer) => ({
            client_id: timer.client_id || generateClientId(),
            id: timer.id,
            name: timer.name ?? '',
            duration_seconds: timer.duration_seconds,
            duration_unit: detectBestUnit(timer.duration_seconds ?? 0),
            order: timer.order,
        }));

        return {
            client_id: step.client_id || generateClientId(),
            id: step.id,
            description: step.description ?? '',
            image_path: step.image_path ?? null,
            image_url: step.image_url ?? null,
            images: initialStepImages(step),
            section_id: remapSectionId(step.section_id),
            order: step.order,
            ingredients: step.ingredients ?? [],
            cookware: step.cookware ?? [],
            reference_recipe_ids: initialReferenceTargets(step),
            timers,
        };
    },
);

const form = useForm(submitMethod, props.action, {
    name: props.recipe?.name ?? '',
    description: props.recipe?.description ?? '',
    servings: props.recipe?.servings ?? null,
    yield_text: props.recipe?.yield_text ?? '',
    prep_time_seconds: props.recipe?.prep_time_seconds ?? null,
    cook_time_seconds: props.recipe?.cook_time_seconds ?? null,
    total_time_seconds: props.recipe?.total_time_seconds ?? null,
    difficulty: (props.recipe?.difficulty ?? '') as string | null,
    cuisine: props.recipe?.cuisine ?? '',
    cooking_method: props.recipe?.cooking_method ?? '',
    recipe_category: props.recipe?.recipe_category ?? '',
    collection_path: props.recipe?.collection_path ?? '',
    author: props.recipe?.author ?? '',
    source_url: props.recipe?.source_url ?? '',
    source_name: props.recipe?.source_name ?? '',
    notes: props.recipe?.notes ?? '',
    sections: initialSections,
    ingredients: initialIngredients,
    steps: initialSteps,
    cookware: initialCookware,
    tags: (props.recipe?.tags ?? []).map((tag: string) => tag),
});

const coverFile = ref<File | null>(null);
const tagInput = ref('');
const aiModalOpen = ref(false);
const appliedToast = ref(false);
let appliedToastTimer: ReturnType<typeof setTimeout> | null = null;

const postSaveUploads = ref<Array<{ url: string; file: File }>>([]);

function cleanErrorMessage(message: string): string {
    return message.replace(/^(El campo |The )\S+ (field )?/i, '').trim();
}

function addTag(tag: string): void {
    const trimmed = tag.trim();

    if (trimmed && !form.tags.includes(trimmed)) {
        form.tags.push(trimmed);
    }
}

function addTagFromInput(): void {
    addTag(tagInput.value);
    tagInput.value = '';
}

function removeTag(index: number): void {
    form.tags.splice(index, 1);
}

function handleTagKeydown(event: KeyboardEvent): void {
    const target = event.target as HTMLInputElement;

    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addTag(target.value);
        target.value = '';
        tagInput.value = '';
    }
}

function addCookware(): void {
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

function removeCookware(index: number): void {
    form.cookware.splice(index, 1);
}

function findProductIdByName(name: string | null | undefined): string | null {
    if (!name) {
        return null;
    }

    const normalized = normalizeSearchText(name.trim());
    const match = props.products.find(
        (product) => normalizeSearchText(product.name.trim()) === normalized,
    );

    return match?.id ?? null;
}

function handleAiApplied(recipe: AiRecipeResult): void {
    const aiSections: RecipeSectionRow[] = (recipe.sections ?? []).map(
        (section, index) => ({
            client_id: section.client_id || generateClientId(),
            name: section.name ?? '',
            order: section.order ?? index + 1,
        }),
    );
    const sectionIds = new Set(aiSections.map((section) => section.client_id));

    const aiCookware: RecipeCookwareRow[] = (recipe.cookware ?? []).map(
        (item, index) => ({
            client_id: item.client_id || generateClientId(),
            name: item.name ?? '',
            type: item.type ?? 'tool',
            quantity: item.quantity ?? null,
            quantity_text: null,
            unit: item.unit ?? null,
            section_id:
                item.section_id && sectionIds.has(item.section_id)
                    ? item.section_id
                    : null,
            order: item.order ?? index + 1,
        }),
    );
    const cookwareIds = new Set(aiCookware.map((item) => item.client_id));

    const aiIngredients: RecipeIngredientRow[] = (recipe.ingredients ?? []).map(
        (ingredient, index) => ({
            client_id: ingredient.client_id || generateClientId(),
            name: ingredient.name ?? '',
            product_id:
                ingredient.matched?.id ??
                ingredient.product_id ??
                findProductIdByName(ingredient.name),
            quantity: ingredient.quantity ?? null,
            quantity_text: null,
            unit: ingredient.unit ?? null,
            preparation: ingredient.preparation ?? null,
            notes: ingredient.notes ?? null,
            optional: Boolean(ingredient.optional),
            order: ingredient.order ?? index + 1,
            section_id:
                ingredient.section_id && sectionIds.has(ingredient.section_id)
                    ? ingredient.section_id
                    : null,
        }),
    );
    const ingredientIds = new Set(
        aiIngredients.map((ingredient) => ingredient.client_id),
    );

    const aiSteps: RecipeStepRow[] = (recipe.steps ?? []).map((step, index) => {
        const timers: RecipeTimerRow[] = (step.timers ?? []).map(
            (timer, timerIndex) => {
                const seconds = Number(timer.duration_seconds ?? 0);
                const safeSeconds = Number.isFinite(seconds) ? seconds : 0;

                return {
                    client_id: timer.client_id || generateClientId(),
                    name: timer.name ?? '',
                    duration_seconds: safeSeconds,
                    duration_unit: detectBestUnit(safeSeconds),
                    order: timer.order ?? timerIndex + 1,
                };
            },
        );
        const description = step.description ?? '';

        return {
            client_id: step.client_id || generateClientId(),
            description,
            image_path: null,
            image_url: null,
            images: [],
            section_id:
                step.section_id && sectionIds.has(step.section_id)
                    ? step.section_id
                    : null,
            order: step.order ?? index + 1,
            ingredients: (step.ingredients ?? []).filter(
                (id): id is string =>
                    typeof id === 'string' && ingredientIds.has(id),
            ),
            cookware: (step.cookware ?? []).filter(
                (id): id is string =>
                    typeof id === 'string' && cookwareIds.has(id),
            ),
            reference_recipe_ids: buildReferenceTargets(description, {
                catalog: props.subrecipeCatalog,
                knownPathTargets: knownReferenceTargets,
            }),
            timers,
        };
    });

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
    form.author = recipe.author ?? '';

    if (recipe.collection_path != null) {
        form.collection_path = recipe.collection_path;
    }

    form.notes = recipe.notes ?? '';
    form.tags = (recipe.tags ?? [])
        .filter((tag): tag is string => typeof tag === 'string')
        .map((tag) => tag.trim())
        .filter((tag) => tag !== '');
    form.sections = aiSections;
    form.ingredients = aiIngredients;
    form.cookware = aiCookware;
    form.steps = aiSteps;
    form.clearErrors();

    appliedToast.value = true;

    if (appliedToastTimer !== null) {
        clearTimeout(appliedToastTimer);
    }

    appliedToastTimer = setTimeout(() => {
        appliedToast.value = false;
    }, 2600);
}

function normalizeOrder(): void {
    form.sections.forEach((section, index) => {
        section.order = index + 1;
    });
    form.ingredients.forEach((ingredient, index) => {
        ingredient.order = index + 1;
    });
    form.cookware.forEach((item, index) => {
        item.order = index + 1;
    });
    form.steps.forEach((step, index) => {
        step.order = index + 1;
        step.timers.forEach((timer, timerIndex) => {
            timer.order = timerIndex + 1;
        });
        step.reference_recipe_ids = buildReferenceTargets(step.description, {
            catalog: props.subrecipeCatalog,
            knownPathTargets: knownReferenceTargets,
        });
    });
}

function applyPayloadTransform(): void {
    form.transform((data) => ({
        ...data,
        steps: data.steps.map((step) => ({
            client_id: step.client_id,
            id: step.id,
            description: step.description,
            images: step.images
                .map(
                    (image) =>
                        image.id ?? image.image_path ?? image.image_url ?? null,
                )
                .filter(
                    (value): value is string =>
                        typeof value === 'string' && value !== '',
                ),
            section_id: step.section_id,
            order: step.order,
            ingredients: step.ingredients,
            cookware: step.cookware,
            reference_recipe_ids: step.reference_recipe_ids,
            timers: step.timers.map((timer) => ({
                client_id: timer.client_id,
                id: timer.id,
                name: timer.name,
                duration_seconds: timer.duration_seconds,
                order: timer.order,
            })),
        })),
    }));
}

function uploadPostSaveQueue(queue: Array<{ url: string; file: File }>): void {
    const [next, ...rest] = queue;

    if (!next) {
        return;
    }

    router.post(
        next.url,
        { image: next.file },
        {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                uploadPostSaveQueue(rest);
            },
        },
    );
}

function handleSubmit(): void {
    normalizeOrder();

    const pendingPhotos = form.steps.flatMap((step) => {
        if (step.id) {
            return [];
        }

        const order = step.order ?? 0;

        return step.images
            .filter(
                (image): image is RecipeStepImageRow & { file: File } =>
                    image.file instanceof File,
            )
            .map((image) => ({ order, file: image.file }));
    });

    postSaveUploads.value = [];
    applyPayloadTransform();

    const options = {
        preserveScroll: true,
        onSuccess: (responsePage: any) => {
            const savedRecipe = responsePage?.props?.recipe;
            const savedSteps: any[] = Array.isArray(savedRecipe?.steps)
                ? savedRecipe.steps
                : [];
            const savedId: string | undefined =
                savedRecipe?.id ?? props.recipe?.id;

            if (!savedId || pendingPhotos.length === 0) {
                return;
            }

            for (const pending of pendingPhotos) {
                const target =
                    savedSteps.find(
                        (candidate) =>
                            Number(candidate.order) === pending.order,
                    ) ?? savedSteps[pending.order - 1];

                if (target?.id) {
                    postSaveUploads.value.push({
                        url: storeStepImage.url([savedId, target.id]),
                        file: pending.file,
                    });
                }
            }
        },
        onFinish: () => {
            if (postSaveUploads.value.length === 0) {
                return;
            }

            const queue = [...postSaveUploads.value];
            postSaveUploads.value = [];
            uploadPostSaveQueue(queue);
        },
    };

    if (isEdit.value) {
        form.put(props.action, options);
    } else {
        form.post(props.action, options);
    }
}

onBeforeUnmount(() => {
    if (appliedToastTimer !== null) {
        clearTimeout(appliedToastTimer);
    }
});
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
                <Button
                    v-if="showAiButton"
                    type="button"
                    variant="secondary"
                    @click="aiModalOpen = true"
                >
                    <Sparkles class="size-4" aria-hidden="true" />
                    {{ t('recipes.aiGenerator.generate') }}
                </Button>
                <Button
                    type="submit"
                    form="recipe-form"
                    v-can="props.submitPermission ?? ''"
                >
                    {{ t('recipes.form.save') }}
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
                <section class="col-span-12 flex flex-col gap-5 lg:col-span-5">
                    <RecipeImageUploader
                        v-model="coverFile"
                        :current-url="props.recipe?.cover_image_url ?? null"
                    />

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
                                    class="tabular-nums"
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
                            class="flex flex-col gap-3 border-t border-border pt-3"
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
                            class="grid grid-cols-2 gap-3 border-t border-border pt-3"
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
                            </AccordionContent>
                        </AccordionItem>
                    </div>
                </section>

                <section class="col-span-12 flex flex-col gap-5 lg:col-span-7">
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
                                    :sections="form.sections"
                                    :errors="form.errors"
                                    :validate="() => {}"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>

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
                                    :products="props.products"
                                    :errors="form.errors"
                                    :sections="form.sections"
                                    :validate="() => {}"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>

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
                                            <select
                                                :id="`cookware-type-${index}`"
                                                v-model="item.type"
                                                :aria-label="
                                                    t(
                                                        'recipes.form.cookwareType',
                                                    )
                                                "
                                                class="h-9 w-full rounded-md border border-input bg-card px-2 font-body text-body-sm text-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                                            >
                                                <option value="tool">
                                                    {{ t('recipes.form.tool') }}
                                                </option>
                                                <option value="supply">
                                                    {{
                                                        t('recipes.form.supply')
                                                    }}
                                                </option>
                                            </select>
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

                    <div class="rounded-lg border border-border bg-card">
                        <AccordionItem value="steps" class="border-b-0">
                            <AccordionTrigger
                                class="px-5 py-4 font-title text-title-md text-foreground hover:no-underline"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{
                                        t('recipes.stepsEditor.title')
                                    }}</span>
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
                                    :sections="form.sections"
                                    :validate="() => {}"
                                    :subrecipe-catalog="props.subrecipeCatalog"
                                    :known-reference-targets="
                                        knownReferenceTargets
                                    "
                                    :recipe-id="props.recipe?.id ?? null"
                                />
                            </AccordionContent>
                        </AccordionItem>
                    </div>
                </section>
            </Accordion>
        </form>

        <RecipeAiGenerator
            v-model:open="aiModalOpen"
            :has-provider="props.hasAiProvider"
            :extra-prompt="props.aiExtraPrompt"
            :provider="props.aiProvider"
            @applied="handleAiApplied"
        />

        <div
            v-if="appliedToast"
            role="status"
            class="fixed right-6 bottom-6 z-50 flex items-center gap-3 rounded-lg border border-border bg-card px-4 py-3 shadow-lg"
        >
            <CircleCheck
                class="size-4 shrink-0 text-primary"
                aria-hidden="true"
            />
            <span class="font-body text-body-sm text-foreground">{{
                t('recipes.aiGenerator.appliedToast')
            }}</span>
        </div>
    </div>
</template>
