import type {
    HouseholdAccessLevel,
    HouseholdAccessProfile,
    HouseholdArea,
    HouseholdModuleAccess,
} from '@/types/household-access';

export const HOUSEHOLD_AREAS: HouseholdArea[] = [
    'shopping_lists',
    'recipes',
    'economy',
    'contacts',
    'inventory',
    'tasks',
];

export const HOUSEHOLD_ACCESS_LEVELS: HouseholdAccessLevel[] = [
    'none',
    'read',
    'write',
];

export function memberAccessProfile(member: {
    role: string;
    access_profile?: HouseholdAccessProfile;
}): HouseholdAccessProfile {
    return (
        member.access_profile ?? (member.role === 'admin' ? 'admin' : 'member')
    );
}

export function memberModuleAccess(
    member: {
        role: string;
        access_profile?: HouseholdAccessProfile;
        module_access?: HouseholdModuleAccess;
    },
    defaults: Record<HouseholdAccessProfile, HouseholdModuleAccess>,
): HouseholdModuleAccess {
    return member.module_access ?? defaults[memberAccessProfile(member)];
}
