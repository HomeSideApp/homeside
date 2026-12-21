export interface CollectionCardData {
    id: string;
    name: string;
    path: string;
    parent_id: string | null;
    icon: string | null;
    cover_image_url: string | null;
    recipes_count: number;
    children_count: number;
    recipes?: Array<{
        id: string;
        name: string;
        collection_id?: string | null;
    }>;
}

export interface CollectionOption {
    id: string;
    name: string;
    path: string;
    parent_id: string | null;
    icon?: string | null;
    cover_image_url?: string | null;
}
