import {
    Building2,
    Home,
    Mountain,
    Sparkles,
    TentTree,
    Trees,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { HouseholdIconKey } from '@/types';

export const HOUSEHOLD_ICON_OPTIONS: Array<{
    value: HouseholdIconKey;
    key: string;
    component: Component;
}> = [
    { value: 'home', key: 'home', component: Home },
    { value: 'tent-tree', key: 'tentTree', component: TentTree },
    { value: 'building-2', key: 'building2', component: Building2 },
    { value: 'mountain', key: 'mountain', component: Mountain },
    { value: 'trees', key: 'trees', component: Trees },
    { value: 'sparkles', key: 'sparkles', component: Sparkles },
];

export const DEFAULT_HOUSEHOLD_ICON: HouseholdIconKey = 'home';

export function householdIconComponent(
    icon: string | null | undefined,
): Component {
    return (
        HOUSEHOLD_ICON_OPTIONS.find((option) => option.value === icon)
            ?.component ?? Home
    );
}
