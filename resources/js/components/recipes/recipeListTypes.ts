export interface RecipeCardData {
    id: string;
    name: string;
    description: string | null;
    cover_image_url: string | null;
    difficulty: string | null;
    total_time_seconds: number | null;
    products_count?: number | null;
}

export interface RecipeListFilters {
    search?: string | null;
    difficulty?: string | null;
    tag?: string | null;
    collection?: string | null;
    cuisine?: string | null;
}
