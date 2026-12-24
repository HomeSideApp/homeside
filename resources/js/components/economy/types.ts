export interface ImageProcessingPayload {
    crop: { x: number; y: number; width: number; height: number } | null;
    rotate: number;
    brightness: number;
    contrast: number;
    greyscale: boolean;
    sharpen: boolean;
}

export interface EconomyMember {
    id: string;
    user: { id: string; name: string };
    /** Contact of the member resolved from the viewer's address book. */
    contact?: {
        display_name: string;
        avatar_url: string | null;
        email: string | null;
        phone: string | null;
        labels?: Array<{ id: string; name: string }>;
    } | null;
}

export interface EconomyItem {
    id?: string;
    name: string;
    quantity: number;
    unit_amount: string;
    subtotal: string;
    tax_amount: string | null;
    total: string;
    unit_amount_minor?: number;
    subtotal_minor?: number;
    tax_amount_minor?: number;
    total_minor?: number;
}

export interface EconomyTax {
    id?: string;
    name: string;
    rate: string;
    taxable_base: string;
    amount: string;
    /** Alias used by the detail table, mirroring the persisted column name. */
    tax_amount?: string;
    taxable_base_minor?: number;
    amount_minor?: number;
}

export type SplitType = 'equal' | 'fixed' | 'percentage' | 'mixed';

/**
 * A single share of a shared transaction, either a household member, a named external person
 * without a household membership, or the single unnamed portion of the split.
 */
export interface EconomyParticipant {
    id?: string;
    household_member_id: string | null;
    /** Address book contact linked to a named external participant. */
    contact_id?: string | null;
    /** Name of an external participant; null or missing for members and the unnamed share. */
    display_name?: string | null;
    /** Number of people represented by the unnamed share. */
    share_count?: number;
    split_type: SplitType;
    amount: string;
    percentage: number | null;
    /** Mixed split flag: variable rows share the remainder after fixed rows. */
    is_variable?: boolean;
    amount_minor?: number;
    settled?: boolean;
    settlement_status?: 'pending' | 'paid' | null;
}

export type PaymentMethodKind =
    | 'cash'
    | 'card'
    | 'bank_transfer'
    | 'digital_wallet'
    | 'crypto'
    | 'cheque'
    | 'other';

export interface PaymentMethod {
    id: string;
    name: string;
    label?: string;
    slug?: string;
    icon?: string | null;
    color?: string;
    kind: PaymentMethodKind;
    kind_label?: string;
    origin?: 'global' | 'personal';
    is_global?: boolean;
    is_active?: boolean;
    sort_order?: number;
    accounts_count?: number;
    usage_count?: number;
}

export interface CryptoAsset {
    id: string;
    symbol: string;
    name: string;
    decimal_places: number;
}

export interface CryptoPortfolioSlice {
    asset_id: string;
    symbol: string;
    name: string;
    decimal_places: number;
    quantity_minor: number;
    price: number | null;
    value_minor: number | null;
    accounts_count: number;
}

export interface CryptoPortfolio {
    base_currency: string;
    total_value_minor: number;
    updated_at: string | null;
    has_prices: boolean;
    slices: CryptoPortfolioSlice[];
}

export interface EconomicAccount {
    id: string;
    name: string;
    currency: string;
    decimal_places: number;
    initial_balance_minor: number;
    initial_balance_at: string | null;
    balance_minor: number | null;
    icon: string | null;
    color: string;
    last_four_digits: string | null;
    include_in_totals: boolean;
    archived_at: string | null;
    is_archived: boolean;
    household_id?: string | null;
    is_household_common?: boolean;
    is_personal?: boolean;
    scope?: 'personal' | 'common' | 'household';
    bucket?: 'personal' | 'household';
    crypto_asset_id?: string | null;
    crypto_asset?: CryptoAsset | null;
    payment_methods?: PaymentMethod[];
}

export interface EconomyAttachment {
    id: string;
    original_filename: string;
    mime_type: string;
    size: number;
    sort_order: number;
    is_mine: boolean;
    uploaded_by?: { id: string; name: string } | null;
    created_at: string | null;
}

export interface EconomyCategory {
    id: string;
    name: string;
    slug?: string;
    icon?: string | null;
    color?: string | null;
}

export interface EconomyCategoryStat {
    category_id?: string | null;
    name: string | null;
    color?: string | null;
    amount_minor: number;
    percentage: number;
}

export interface EconomyExternalReimbursement {
    transaction_id: string;
    title: string;
    contact_name: string | null;
    amount_minor: number;
    currency: string;
    status: 'pending' | 'paid' | string;
    occurred_at: string | null;
    can_mark_paid: boolean;
    household_id?: string | null;
}

export interface EconomyPersonalTotals {
    own_minor?: number;
    own_total_minor?: number;
    shared_participation_minor: number;
    personal_total_minor: number;
    without_house_minor?: number;
    by_currency?: Record<string, number>;
}

export interface EconomyDestinationOption {
    id: string;
    name: string;
    type: 'personal' | 'household';
    locked: boolean;
}

export interface EconomyTransaction {
    id: string;
    type: 'expense' | 'income';
    scope: 'personal' | 'shared';
    title: string;
    amount: string;
    amount_minor?: number;
    currency: string;
    account?: EconomicAccount | null;
    attachments?: EconomyAttachment[];
    place: string | null;
    occurred_at: string | null;
    notes: string | null;
    recurrence_parent_id: string | null;
    recurrence_frequency: RecurrenceFrequency | null;
    recurrence_interval: number | null;
    recurrence_weekdays: number[];
    recurrence_ends_at: string | null;
    recurrence_next_at: string | null;
    household_id: string | null;
    category_id?: string | null;
    category?: EconomyCategory | null;
    payment_method_id?: string | null;
    payment_method?: {
        id: string;
        name: string;
        kind: PaymentMethodKind;
    } | null;
    payment_status?: 'paid' | 'pending';
    paid_by_member_id?: string | null;
    paid_by?: {
        id: string;
        user_id?: string | null;
        name?: string | null;
        contact_id?: string | null;
        user?: { id: string | null; name: string | null } | null;
    } | null;
    contact_relation?: 'shared' | 'invitation' | null;
    reimbursable_amount_minor?: number | null;
    reimbursable_amount?: string | null;
    reimbursement_status?: 'pending' | 'paid' | null;
    settlement_cycle_id?: string | null;
    settled_at?: string | null;
    is_read_only?: boolean;
    origin?: string | null;
    created_by: { id: string; name: string };
    contact?: {
        id: string;
        display_name: string;
        avatar_url: string | null;
    } | null;
    items?: EconomyItem[];
    taxes?: Array<EconomyTax & { tax_amount: string }>;
    participants?: Array<{
        id: string;
        split_type: SplitType;
        amount: string;
        amount_minor?: number;
        percentage: number | null;
        display_name?: string | null;
        contact_id?: string | null;
        share_count?: number;
        is_variable?: boolean;
        settled?: boolean;
        settlement_status?: 'pending' | 'paid' | null;
        /**
         * Null for external and unnamed participants, which carry `display_name` instead.
         */
        household_member: EconomyMember | null;
    }>;
    source_document?: EconomyDocument | null;
}

export type RecurrenceFrequency = 'daily' | 'weekly' | 'monthly' | 'yearly';

export interface EconomyDocument {
    id: string;
    original_filename: string;
    mime_type: string;
    size: number;
    processing?: ImageProcessingPayload | null;
}
