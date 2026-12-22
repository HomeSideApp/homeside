import type {
    HouseholdAccessProfile,
    HouseholdModuleAccess,
} from './household-access';

export interface HouseholdModule {
    module: string;
    label: string;
    description: string;
    icon: string;
    enabled: boolean;
}

export interface HouseholdTag {
    id: string;
    name: string;
    slug: string;
    type: string;
}

export type HouseholdIconKey =
    'home' | 'tent-tree' | 'building-2' | 'mountain' | 'trees' | 'sparkles';

export interface HouseholdTagSummary {
    id: string;
    name: string;
    slug: string;
}

export interface HouseholdStats {
    shopping_items: number;
    recipes: number;
    expenses_total: number;
}

export interface HouseholdSummary {
    id: string;
    name: string;
}

export type HouseholdInvitationStatus = 'pending' | 'accepted' | 'expired';

export interface HouseholdInvitation {
    id: string;
    email: string;
    status: HouseholdInvitationStatus;
    status_label: string;
    access_profile: HouseholdAccessProfile;
    module_access: HouseholdModuleAccess;
    expires_at: string | null;
    accepted_at: string | null;
    created_at: string;
}
