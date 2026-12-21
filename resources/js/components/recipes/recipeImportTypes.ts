export interface ImportTimer {
    id?: string | null;
    client_id?: string | null;
    name?: string | null;
    duration_seconds: number;
    order?: number | null;
}

export interface ImportIngredient {
    id?: string | null;
    client_id?: string | null;
    name: string;
    product_id?: string | null;
    product_name?: string | null;
    quantity?: number | null;
    quantity_text?: string | null;
    unit?: string | null;
    preparation?: string | null;
    notes?: string | null;
    optional?: boolean;
    section_id?: string | null;
    order?: number | null;
    matched?: boolean;
    match_status?: string | null;
}

export interface ImportCookware {
    id?: string | null;
    client_id?: string | null;
    name: string;
    type?: string | null;
    quantity?: number | null;
    quantity_text?: string | null;
    unit?: string | null;
    order?: number | null;
}

export interface ImportStep {
    id?: string | null;
    client_id?: string | null;
    description: string;
    image_path?: string | null;
    image_url?: string | null;
    images?: string[];
    section_id?: string | null;
    section_name?: string | null;
    timers?: ImportTimer[];
    order?: number | null;
}

export interface ImportSection {
    id?: string | null;
    client_id?: string | null;
    name: string;
    order?: number | null;
}

export interface ImportStepGroup {
    section_id?: string | null;
    name?: string | null;
    order?: number | null;
    steps: ImportStep[];
}

export interface ImportedRecipePreview {
    id?: string | null;
    name: string;
    description: string | null;
    servings: number | null;
    yield_text?: string | null;
    prep_time_seconds: number | null;
    cook_time_seconds: number | null;
    total_time_seconds: number | null;
    difficulty: string | null;
    cuisine?: string | null;
    cover_image_url?: string | null;
    sections: ImportSection[];
    ingredients: ImportIngredient[];
    steps: ImportStep[];
    cookware: ImportCookware[];
    step_groups?: ImportStepGroup[];
    tags?: string[];
    author?: string | null;
    source_url?: string | null;
    source_name?: string | null;
    notes?: string | null;
}

export interface ImportPreviewWarning {
    code: string;
    message: string;
    level: string;
}

export interface ImportPreviewResponse {
    data: {
        recipe: ImportedRecipePreview | null;
        warnings: ImportPreviewWarning[];
        matches?: unknown[];
        source?: string | null;
    };
    error?: string | null;
}
