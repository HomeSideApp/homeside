import type { PaginationMeta } from './pagination';

export interface InventoryHousehold {
    id: string;
    name: string;
}

export interface InventoryBreadcrumbEntry {
    id: string;
    name: string;
}

export interface InventoryCan {
    manage_items: boolean;
    manage_locations: boolean;
    manage_categories: boolean;
    manage_loans: boolean;
    admin: boolean;
}

export interface InventoryCategoryRef {
    id: string;
    name: string;
    slug: string;
    kind: string;
    icon: string | null;
    color: string | null;
}

export interface InventoryLocationRef {
    id: string;
    name: string;
    type: string;
    breadcrumb: InventoryBreadcrumbEntry[];
    breadcrumb_names: string[];
}

export interface InventoryLocation {
    id: string;
    household_id: string;
    parent_id: string | null;
    name: string;
    type: string;
    type_label: string;
    custom_type: string | null;
    path: string;
    depth: number;
    description: string | null;
    capacity_slots: number | null;
    photo_path: string | null;
    photo_url: string | null;
    has_photo: boolean;
    tags: string[];
    qr_code: string;
    qr_payload: string;
    qr_url: string;
    url: string;
    sort_order: number;
    last_reviewed_at: string | null;
    created_by: string | null;
    parent?: { id: string; name: string; type: string } | null;
    breadcrumb: InventoryBreadcrumbEntry[];
    breadcrumb_names: string[];
    children_count: number;
    items_count: number;
    lots_count: number;
    units_count: number;
    occupancy: number;
    occupancy_percentage: number | null;
    contents_summary: {
        items_count: number;
        lots_count: number;
        units_count: number;
        occupancy: number;
        capacity_slots: number | null;
        occupancy_percentage: number | null;
    };
    contents: InventoryLocationContent[];
    children?: InventoryLocation[];
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryLocationContent {
    item_id: string;
    name: string | null;
    code: string | null;
    lot_quantity: number;
    units_count: number;
}

export interface InventoryActivity {
    id: string;
    household_id: string;
    subject_type: string;
    subject_id: string;
    actor_id: string | null;
    actor: { id: string; name: string } | null;
    type: string;
    description: string | null;
    meta: Record<string, unknown> | null;
    created_at: string | null;
}

export interface InventoryLocationDetail extends InventoryLocation {
    items: InventoryItem[];
    activity: InventoryActivity[];
}

export interface InventoryWarrantySummary {
    status: 'none' | 'active' | 'expiring_soon' | 'expired';
    expires_at: string | null;
    days_until_expiry: number | null;
    warranties_count: number;
}

export interface InventoryItem {
    id: string;
    household_id: string;
    code: string;
    qr_code: string;
    qr_payload: string;
    qr_url: string;
    name: string;
    category: InventoryCategoryRef | null;
    category_id: string | null;
    primary_location: InventoryLocationRef | null;
    location: InventoryLocationRef | null;
    location_breadcrumb: string[];
    quantity: number | string;
    units_count: number;
    total_stock: number;
    unit: string;
    unit_label: string;
    condition: string;
    condition_label: string;
    effective_condition: string;
    effective_condition_label: string;
    lifecycle_status: string;
    archived_at: string | null;
    archive_reason: string | null;
    tags: string[];
    owner_type: string;
    owner_member_id: string | null;
    owner_member: { id: string; user_id: string; name: string | null } | null;
    purchase_price_minor: number | null;
    currency: string | null;
    installation_cost_minor: number | null;
    has_open_incident: boolean;
    open_incidents_count: number;
    out_of_service: boolean;
    borrowed: boolean;
    active_loans_count: number;
    active_loaned_quantity: number;
    available_quantity: number;
    warranty_status: string;
    warranty_summary: InventoryWarrantySummary;
    next_maintenance_at: string | null;
    stock_low: boolean;
    thumbnail_url: string | null;
    primary_photo: {
        id: string;
        url: string | null;
        is_primary: boolean;
        sort_order: number;
    } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryCategory {
    id: string;
    translation_key: string | null;
    name: string;
    slug: string;
    icon: string | null;
    color: string;
    kind: string;
    kind_label: string;
    suggested_blocks: string[] | null;
    sort_order: number;
    items_count?: number;
}

export interface InventoryCategoryFilters {
    search: string;
    per_page: number;
}

export interface InventoryCategoriesPayload {
    data: InventoryCategory[];
    meta: PaginationMeta;
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
}

export interface InventoryFilters {
    search: string;
    category_id: string | null;
    state: string;
    condition: string | null;
    location_id: string | null;
    borrowed: boolean | null;
    out_of_service: boolean | null;
    sort: string;
    direction: 'asc' | 'desc';
    per_page: number;
}

export interface InventoryStats {
    items_count: number;
    archived_items_count: number;
    locations_count: number;
    boxes_count: number;
    warranties_count: number;
    warranties_expiring_count: number;
    warranties_expired_count: number;
    warranties_maintenance_count: number;
    maintenance_due_count: number;
    maintenance_overdue_count: number;
    open_incidents_count: number;
    low_stock_count: number;
    incidents_low_stock_count: number;
    active_loans_count: number;
    overdue_loans_count: number;
}

export interface InventoryStorageStats {
    locations_count: number;
    boxes_count: number;
    rooms_count: number;
    containers_count: number;
}

export interface InventoryItemsPayload {
    data: InventoryItem[];
    meta: PaginationMeta;
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
}

export interface InventoryQr {
    code: string;
    payload: string;
    url: string;
}

export type InventoryLocationType =
    | 'home'
    | 'floor'
    | 'room'
    | 'cupboard'
    | 'shelf'
    | 'tray'
    | 'drawer'
    | 'box'
    | 'garage'
    | 'storage'
    | 'custom';

export type InventoryCategoryKind =
    'object' | 'asset' | 'consumable' | 'spare' | 'accessory';

export type InventoryArchiveReason =
    | 'substituted_by_new'
    | 'end_of_life'
    | 'sold_or_donated'
    | 'recycled'
    | 'other';

export interface InventoryMember {
    id: string;
    role: string;
    access_profile: string;
    user: {
        id: string | null;
        name: string | null;
        email: string | null;
    };
}

export interface InventoryEconomicTransaction {
    id: string;
    title: string;
    amount_minor: number;
    amount: string;
    currency: string;
    date: string | null;
}

export interface InventoryShoppingList {
    id: string;
    name: string;
}

export interface InventoryItemPermissions {
    can_view: boolean;
    can_edit: boolean;
    can_move: boolean;
    can_archive: boolean;
    can_manage_loans: boolean;
    can_manage_documents: boolean;
    can_manage_maintenance: boolean;
}

export interface InventoryItemLot {
    id: string;
    inventory_item_id: string;
    location_id: string;
    quantity: number | string;
    notes: string | null;
    location?: {
        id: string;
        name: string;
        type: string;
        path: string;
    } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryItemUnit {
    id: string;
    inventory_item_id: string;
    location_id: string | null;
    location: {
        id: string;
        name: string;
        type: string;
    } | null;
    qr_code: string;
    qr_payload: string;
    qr_url: string | null;
    serial_number: string | null;
    condition: string | null;
    condition_label: string | null;
    notes: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryItemRelation {
    id: string;
    inventory_item_id: string;
    related_item_id: string;
    type: string;
    type_label: string;
    quantity: number | string | null;
    replacement_interval_days: number | null;
    notes: string | null;
    related_item: InventoryItem | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryWarranty {
    id: string;
    inventory_item_id: string;
    name: string;
    provider: string | null;
    starts_at: string | null;
    expires_at: string | null;
    coverage_terms: string | null;
    reminder_days_before: number;
    is_active: boolean;
    document_id: string | null;
    document: { id: string; title: string | null; kind: string } | null;
    status: string;
    status_label: string;
    is_expired: boolean;
    is_expiring_soon: boolean;
    days_until_expiry: number | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryMaintenanceTask {
    id: string;
    inventory_item_id: string;
    name: string;
    frequency: string;
    frequency_label: string;
    interval_value: number | null;
    interval_unit: string | null;
    next_due_at: string | null;
    responsible_member_id: string | null;
    responsible_member: {
        id: string;
        user_id: string;
        name: string | null;
    } | null;
    reminder_days_before: number;
    notes: string | null;
    is_active: boolean;
    last_completed_at: string | null;
    is_overdue: boolean;
    days_until_due: number | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryMaintenanceLog {
    id: string;
    inventory_item_id: string;
    maintenance_task_id: string | null;
    task: { id: string; name: string; frequency: string } | null;
    completed_at: string;
    completed_by: string | null;
    completed_by_user: { id: string; name: string | null } | null;
    cost_minor: number | null;
    currency: string | null;
    notes: string | null;
    economic_transaction_id: string | null;
    economic_transaction: {
        id: string;
        title: string;
        amount_minor: number;
        currency: string;
    } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryIncident {
    id: string;
    inventory_item_id: string;
    title: string;
    occurred_at: string;
    impact: string;
    impact_label: string;
    description: string | null;
    status: string;
    status_label: string;
    is_open: boolean;
    resolved_at: string | null;
    resolution_notes: string | null;
    cost_minor: number | null;
    currency: string | null;
    economic_transaction_id: string | null;
    economic_transaction: {
        id: string;
        title: string;
        amount_minor: number;
        currency: string;
    } | null;
    reported_by: string | null;
    reporter: { id: string; name: string | null } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryLoan {
    id: string;
    inventory_item_id: string;
    item?: InventoryItem;
    quantity: number | string;
    contact_id: string | null;
    borrower_name: string;
    contact: { id: string; display_name: string } | null;
    loaned_at: string;
    expected_return_at: string | null;
    returned_quantity: number | string;
    returned_at: string | null;
    remaining_quantity: number;
    status: string;
    status_label: string;
    is_active: boolean;
    is_overdue: boolean;
    is_partially_returned: boolean;
    notes: string | null;
    created_by: string | null;
    creator: { id: string; name: string | null } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryRestockRule {
    id: string;
    inventory_item_id: string;
    min_quantity: number | string;
    target_quantity: number | string | null;
    warning_threshold: number | string | null;
    default_shopping_list_id: string | null;
    default_shopping_list: {
        id: string;
        name: string;
        household_id: string;
    } | null;
    alerts_enabled: boolean;
    auto_add_to_shopping_list: boolean;
    last_alerted_at: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryDocument {
    id: string;
    inventory_item_id: string;
    kind: string;
    kind_label: string;
    title: string | null;
    disk: string;
    mime: string | null;
    size: number | null;
    uploaded_by: string | null;
    uploader: { id: string; name: string | null } | null;
    file_url: string | null;
    linked_document_type: string | null;
    linked_document_id: string | null;
    is_linked: boolean;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryItemPhoto {
    id: string;
    inventory_item_id: string;
    disk: string;
    path: string;
    url: string | null;
    is_primary: boolean;
    sort_order: number;
    uploaded_by: string | null;
    uploader: { id: string; name: string | null } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface InventoryEconomicLink {
    role: string;
    transaction_id: string;
    source_id: string | null;
    title: string | null;
    amount_minor: number | null;
    currency: string | null;
    occurred_at: string | null;
}

export interface InventoryCostTotals {
    purchase_minor: number;
    installation_minor: number;
    maintenance_minor: number;
    incidents_minor: number;
    total_minor: number;
    currency: string | null;
}

export interface InventoryItemSpec {
    label: string;
    value: string | null;
}

export interface InventoryItemDetail extends InventoryItem {
    description: string | null;
    barcode: string | null;
    manufacturer: string | null;
    model: string | null;
    serial_number: string | null;
    manufacturer_ref: string | null;
    manufactured_at: string | null;
    manufacturer_url: string | null;
    specs: InventoryItemSpec[];
    acquired_at: string | null;
    supplier: string | null;
    acquisition_method: string | null;
    condition_at_acquisition: string | null;
    economic_transaction_id: string | null;
    installed_at: string | null;
    commissioned_at: string | null;
    installer_name: string | null;
    installation_economic_transaction_id: string | null;
    notes: string | null;
    last_reviewed_at: string | null;
    created_by: string | null;
    replaced_by_item_id: string | null;
    lots: InventoryItemLot[];
    units: InventoryItemUnit[];
    relations: InventoryItemRelation[];
    warranties: InventoryWarranty[];
    maintenance_tasks: InventoryMaintenanceTask[];
    maintenance_logs: InventoryMaintenanceLog[];
    incidents: InventoryIncident[];
    loans: InventoryLoan[];
    restock_rule: InventoryRestockRule | null;
    documents: InventoryDocument[];
    photos: InventoryItemPhoto[];
    activity: InventoryActivity[];
    cost_totals: InventoryCostTotals;
    total_cost_minor: number;
    economic_links: InventoryEconomicLink[];
    permissions: InventoryItemPermissions;
}

export interface InventoryPersonalContact {
    id: string;
    name: string;
    email: string | null;
    phone: string | null;
}

export interface InventoryLoanStats {
    active_count: number;
    overdue_count: number;
    returns_this_week: number;
    completed_count: number;
}

export type InventoryLinkableDocumentType =
    'economic_document' | 'economic_transaction_attachment';

export interface InventoryLinkableDocument {
    linked_document_type: InventoryLinkableDocumentType;
    linked_document_id: string;
    title: string;
    subtitle: string | null;
    mime: string | null;
    size: number | null;
    date: string | null;
}

export interface InventoryNewExpenseDraft {
    title: string;
    amount: string;
    currency: string;
    occurred_at: string;
}

export interface InventoryEconomicLinkDraft {
    transaction_id: string;
    new_expense: InventoryNewExpenseDraft | null;
}

export interface InventoryWarrantyDraft {
    name: string;
    provider: string | null;
    starts_at: string | null;
    expires_at: string | null;
    coverage_terms: string | null;
    reminder_days_before: number;
    is_active: boolean;
    document_id: string | null;
}

export interface InventoryMaintenanceTaskDraft {
    name: string;
    frequency: string;
    interval_value: number | null;
    interval_unit: string | null;
    next_due_at: string | null;
    responsible_member_id: string | null;
    reminder_days_before: number;
    notes: string | null;
    is_active: boolean;
}

export interface InventoryRestockRuleDraft {
    min_quantity: number;
    target_quantity: number | null;
    warning_threshold: number | null;
    default_shopping_list_id: string | null;
    alerts_enabled: boolean;
    auto_add_to_shopping_list: boolean;
}

export interface InventoryRelationDraft {
    related_item_id: string;
    type: string;
    quantity: number | null;
    replacement_interval_days: number | null;
    notes: string | null;
}

export interface InventoryLinkedDocumentDraft {
    linked_document_type: InventoryLinkableDocumentType;
    linked_document_id: string;
    kind: string;
    title: string | null;
}

export interface InventoryPendingPhoto {
    file: File;
    previewUrl: string;
}

export interface InventoryPendingDocument {
    file: File;
    kind: string;
    title: string;
}
