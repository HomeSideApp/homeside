export interface CookTimer {
    id: string;
    name: string | null;
    duration_seconds: number;
    order?: number;
}

export interface CookStepIngredient {
    id: string;
    name: string;
    quantity?: number | string | null;
    quantity_text?: string | null;
    unit?: string | null;
    preparation?: string | null;
    optional?: boolean | null;
    notes?: string | null;
    order?: number;
}

export interface CookStepCookware {
    id: string;
    name: string;
    type?: string | null;
    quantity?: number | string | null;
    quantity_text?: string | null;
    unit?: string | null;
    order?: number;
}

export interface CookRecipeReference {
    id?: string;
    path: string;
    name?: string | null;
    quantity?: number | string | null;
    unit?: string | null;
    scaled_quantity?: number | string | null;
    scaled_unit?: string | null;
    scale_factor?: number | null;
    referenced_recipe: { id: string; name: string } | null;
    can_enter?: boolean;
}

export interface CookStepImage {
    id?: string;
    image_url: string;
    order?: number;
}

export interface CookStep {
    id: string;
    section_id: string | null;
    section_name?: string | null;
    description: string;
    image_url: string | null;
    images?: CookStepImage[];
    order: number;
    ingredients?: CookStepIngredient[];
    cookware?: CookStepCookware[];
    timers?: CookTimer[];
    recipe_references?: CookRecipeReference[];
}

export interface CookSection {
    id: string;
    name: string;
    order: number;
}

export interface CookRecipe {
    id: string;
    name: string;
    description: string | null;
    servings: number | null;
    cover_image_url?: string | null;
    sections: CookSection[];
    ingredients: CookStepIngredient[];
    steps: CookStep[];
    cookware: CookStepCookware[];
}

export interface CookLinkedRecipe {
    id: string;
    name: string;
    description: string | null;
    servings: number | null;
    cover_image_url: string | null;
    sections: CookSection[];
    steps: CookStep[];
    cookware: CookStepCookware[];
    ingredients: CookStepIngredient[];
    tags: string[];
}

export interface CookMainRecipeIdentity {
    id: string;
    name: string;
}
