import { parseCooklangSegments } from '@/composables/useCooklangParser';

export interface EditorProduct {
    id: string;
    name: string;
    is_personal?: boolean;
}

export interface RecipeCollectionOption {
    id: string;
    path: string;
}

export interface ReferenceRecipeOption {
    id: string;
    name: string;
    collection_path: string | null;
}

export interface SubrecipeYieldOption {
    amount: number;
    unit: string;
}

export interface SubrecipeCatalogItem {
    id: string;
    name: string;
    path: string;
    label: string;
    collection_path: string | null;
    servings: number | null;
    yield_text: string | null;
    yields: SubrecipeYieldOption[];
    is_shared: boolean;
}

export interface RecipeTimerData {
    client_id?: string;
    id?: string;
    name: string | null;
    duration_seconds: number | null;
    order: number | null;
}

export interface RecipeStepImageData {
    id: string;
    image_url: string;
    order: number;
}

export interface RecipeStepData {
    client_id?: string;
    id?: string;
    description: string;
    image_path?: string | null;
    image_url?: string | null;
    images?: RecipeStepImageData[];
    section_id: string | null;
    order: number | null;
    ingredients?: string[];
    cookware?: string[];
    reference_recipe_ids?: Record<number, string> | string[];
    recipe_references?: Array<{
        referenced_recipe_id: string;
        path: string | null;
        order: number | null;
        quantity?: number | null;
        unit?: string | null;
    }>;
    timers?: RecipeTimerData[];
}

export interface RecipeData {
    id?: string;
    name: string;
    description: string | null;
    servings: number | null;
    cover_image_url?: string | null;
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
        client_id?: string;
        id?: string;
        name: string;
        order: number | null;
    }>;
    ingredients: Array<{
        client_id?: string;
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
    steps: RecipeStepData[];
    cookware: Array<{
        client_id?: string;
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

export type ReferenceTargets = Record<number, string>;

export interface RecipeSectionRow {
    client_id: string;
    id?: string;
    name: string;
    order: number | null;
}

export interface RecipeIngredientRow {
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
}

export interface RecipeCookwareRow {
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

export interface RecipeTimerRow {
    client_id: string;
    id?: string;
    name: string;
    duration_seconds: number | null;
    duration_unit: 'seconds' | 'minutes' | 'hours';
    order: number | null;
}

export interface RecipeStepImageRow {
    client_id: string;
    id?: string;
    image_path: string | null;
    image_url: string | null;
    order: number;
    file?: File | null;
    preview_url?: string | null;
}

export interface RecipeStepRow {
    client_id: string;
    id?: string;
    description: string;
    image_path: string | null;
    image_url: string | null;
    images: RecipeStepImageRow[];
    section_id: string | null;
    order: number | null;
    ingredients: string[];
    cookware: string[];
    reference_recipe_ids: ReferenceTargets | string[];
    timers: RecipeTimerRow[];
}

export interface ReferenceResolutionContext {
    catalog?: SubrecipeCatalogItem[];
    knownPathTargets?: Record<string, string>;
    existingByOrder?: Map<number, string>;
    existingByPath?: Record<string, string>;
}

export interface StepReferenceInsert {
    text: string;
    recipeId: string;
    path: string;
    quantity: number | null;
    unit: string | null;
}

export interface AiProviderInfo {
    id?: string;
    name: string;
    model: string;
    driver?: string;
    scope?: string;
}

export interface AiMatchedProduct {
    id: string;
    name: string;
}

export interface AiRecipeIngredient {
    client_id?: string | null;
    name: string;
    quantity?: number | null;
    unit?: string | null;
    preparation?: string | null;
    notes?: string | null;
    optional?: boolean | null;
    order?: number | null;
    section_id?: string | null;
    product_id?: string | null;
    matched?: AiMatchedProduct | null;
}

export interface AiRecipeStep {
    client_id?: string | null;
    description?: string | null;
    order?: number | null;
    section_id?: string | null;
    ingredients?: string[];
    cookware?: string[];
    timers?: Array<{
        client_id?: string | null;
        name?: string | null;
        duration_seconds?: number | null;
        order?: number | null;
    }>;
    reference_recipe_ids?: Record<number, string> | string[];
}

export interface AiRecipeResult {
    name?: string;
    description?: string | null;
    servings?: number | null;
    yield_text?: string | null;
    prep_time_seconds?: number | null;
    cook_time_seconds?: number | null;
    total_time_seconds?: number | null;
    difficulty?: string | null;
    cuisine?: string | null;
    cooking_method?: string | null;
    recipe_category?: string | null;
    collection_path?: string | null;
    author?: string | null;
    notes?: string | null;
    tags?: string[];
    sections?: Array<{
        client_id?: string | null;
        name?: string | null;
        order?: number | null;
    }>;
    ingredients?: AiRecipeIngredient[];
    steps?: AiRecipeStep[];
    cookware?: Array<{
        client_id?: string | null;
        name?: string | null;
        type?: string | null;
        quantity?: number | null;
        unit?: string | null;
        section_id?: string | null;
        order?: number | null;
    }>;
    provider?: AiProviderInfo | null;
}

export function generateClientId(): string {
    return crypto.randomUUID();
}

export function detectBestUnit(
    seconds: number,
): 'seconds' | 'minutes' | 'hours' {
    if (seconds >= 3600 && seconds % 3600 === 0) {
        return 'hours';
    }

    if (seconds >= 60 && seconds % 60 === 0) {
        return 'minutes';
    }

    return 'seconds';
}

export function normalizeSearchText(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

export function normalizeReferencePath(path: string): string {
    return path
        .trim()
        .replace(/^\.{1,2}\//, '')
        .replace(/\.cook$/i, '')
        .replace(/\/+/g, '/')
        .toLowerCase();
}

export function extractRecipeReferencePaths(description: string): string[] {
    if (!description) {
        return [];
    }

    return parseCooklangSegments(description)
        .filter((segment) => segment.type === 'recipe')
        .map((segment) => segment.content);
}

/**
 * Resolve the recipe id of each Cooklang recipe reference in a step
 * description, keyed by the reference position (Cooklang order).
 */
export function buildReferenceTargets(
    description: string,
    context: ReferenceResolutionContext = {},
): ReferenceTargets {
    const paths = extractRecipeReferencePaths(description);

    if (paths.length === 0) {
        return {};
    }

    const byPath = new Map<string, string>();

    for (const item of context.catalog ?? []) {
        byPath.set(normalizeReferencePath(item.path), item.id);
    }

    for (const [path, id] of Object.entries(context.knownPathTargets ?? {})) {
        const normalized = normalizeReferencePath(path);

        if (!byPath.has(normalized)) {
            byPath.set(normalized, id);
        }
    }

    for (const [path, id] of Object.entries(context.existingByPath ?? {})) {
        const normalized = normalizeReferencePath(path);

        if (!byPath.has(normalized)) {
            byPath.set(normalized, id);
        }
    }

    const targets: ReferenceTargets = {};

    paths.forEach((path, order) => {
        const normalized = normalizeReferencePath(path);
        const fromPath = byPath.get(normalized);
        const fromOrder = context.existingByOrder?.get(order);

        const resolved = fromPath ?? fromOrder;

        if (resolved) {
            targets[order] = resolved;
        }
    });

    return targets;
}

export function normalizeKnownPathTargets(
    steps: RecipeStepData[] | undefined,
): Record<string, string> {
    const targets: Record<string, string> = {};

    for (const step of steps ?? []) {
        for (const reference of step.recipe_references ?? []) {
            if (reference.path && reference.referenced_recipe_id) {
                targets[reference.path] = reference.referenced_recipe_id;
            }
        }
    }

    return targets;
}

export function existingReferencesByOrder(
    step: RecipeStepData,
): Map<number, string> {
    const byOrder = new Map<number, string>();

    for (const reference of step.recipe_references ?? []) {
        if (
            typeof reference.order === 'number' &&
            reference.referenced_recipe_id
        ) {
            byOrder.set(reference.order, reference.referenced_recipe_id);
        }
    }

    return byOrder;
}
