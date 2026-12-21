import {
    CakeSlice,
    Calendar,
    Flame,
    Folder,
    Soup,
    Utensils,
} from '@lucide/vue';
import type { Component } from 'vue';

export const COLLECTION_ICON_KEYS = [
    'folder',
    'cake-slice',
    'flame',
    'calendar',
    'soup',
    'utensils',
] as const;

export type CollectionIconKey = (typeof COLLECTION_ICON_KEYS)[number];

const ICON_COMPONENTS: Record<CollectionIconKey, Component> = {
    folder: Folder,
    'cake-slice': CakeSlice,
    flame: Flame,
    calendar: Calendar,
    soup: Soup,
    utensils: Utensils,
};

const ICON_LABEL_KEYS: Record<CollectionIconKey, string> = {
    folder: 'recipes.collections.iconLabels.folder',
    'cake-slice': 'recipes.collections.iconLabels.cakeSlice',
    flame: 'recipes.collections.iconLabels.flame',
    calendar: 'recipes.collections.iconLabels.calendar',
    soup: 'recipes.collections.iconLabels.soup',
    utensils: 'recipes.collections.iconLabels.utensils',
};

export const COLLECTION_ICON_OPTIONS = COLLECTION_ICON_KEYS.map((key) => ({
    key,
    component: ICON_COMPONENTS[key],
    labelKey: ICON_LABEL_KEYS[key],
}));

export function collectionIconComponent(icon?: string | null): Component {
    if (icon && icon in ICON_COMPONENTS) {
        return ICON_COMPONENTS[icon as CollectionIconKey];
    }

    return Folder;
}
