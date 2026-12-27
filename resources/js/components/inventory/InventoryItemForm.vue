<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Barcode,
    Camera,
    Check,
    Cpu,
    FileText,
    HardHat,
    Info,
    Layers,
    Link2,
    MapPin,
    Package,
    PackagePlus,
    Pencil,
    Plus,
    QrCode,
    Receipt,
    RefreshCw,
    ScanLine,
    ShieldCheck,
    Sparkles,
    Tag,
    Trash2,
    UploadCloud,
    Wrench,
    X,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import BarcodeScanModal from '@/components/inventory/BarcodeScanModal.vue';
import EconomicLinkPicker from '@/components/inventory/EconomicLinkPicker.vue';
import ItemDocumentsPanel from '@/components/inventory/ItemDocumentsPanel.vue';
import ItemLocationPickerModal from '@/components/inventory/ItemLocationPickerModal.vue';
import ItemMaintenanceSection from '@/components/inventory/ItemMaintenanceSection.vue';
import ItemPhotosPanel from '@/components/inventory/ItemPhotosPanel.vue';
import ItemRelationsBlock from '@/components/inventory/ItemRelationsBlock.vue';
import ItemWarrantySection from '@/components/inventory/ItemWarrantySection.vue';
import LinkExistingDocumentModal from '@/components/inventory/LinkExistingDocumentModal.vue';
import MaintenanceTaskModal from '@/components/inventory/MaintenanceTaskModal.vue';
import RelationLinkModal from '@/components/inventory/RelationLinkModal.vue';
import RestockRuleModal from '@/components/inventory/RestockRuleModal.vue';
import WarrantyModal from '@/components/inventory/WarrantyModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    BLOCK_KEYS,
    dateInputValue,
    formatBytes,
    formatDate,
    formatQuantity,
    INVENTORY_ACQUISITION_METHODS,
    INVENTORY_COMPONENT_RELATION_TYPES,
    INVENTORY_CONDITIONS,
    INVENTORY_CONDITION_AT_ACQUISITION,
    INVENTORY_CONSUMABLE_RELATION_TYPES,
    INVENTORY_DOCUMENT_KINDS,
    INVENTORY_SUGGESTED_BLOCKS,
    INVENTORY_UNITS,
    inventoryItemUrl,
    inventoryUrl,
    numberOf,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryEconomicLink,
    InventoryEconomicLinkDraft,
    InventoryEconomicTransaction,
    InventoryHousehold,
    InventoryItem,
    InventoryItemDetail,
    InventoryLinkableDocument,
    InventoryLinkedDocumentDraft,
    InventoryLocation,
    InventoryMaintenanceTaskDraft,
    InventoryMember,
    InventoryPendingDocument,
    InventoryPendingPhoto,
    InventoryRelationDraft,
    InventoryRestockRuleDraft,
    InventoryShoppingList,
    InventoryWarrantyDraft,
} from '@/types';

const NONE_VALUE = '__none__';

const props = defineProps<{
    household: InventoryHousehold;
    categories: InventoryCategory[];
    locations: InventoryLocation[];
    members: InventoryMember[];
    items: InventoryItem[];
    item: InventoryItemDetail | null;
    economic_transactions: InventoryEconomicTransaction[];
    shopping_lists: InventoryShoppingList[];
    linkable_documents?: InventoryLinkableDocument[];
    can: InventoryCan;
}>();

const { t, te, locale } = useI18n();

const isEdit = computed(() => props.item !== null);
const isArchived = computed(() => props.item?.lifecycle_status === 'archived');
const storeUrl = computed(() => inventoryUrl(props.household.id, 'items'));
const updateUrl = computed(() =>
    props.item
        ? inventoryItemUrl(props.household.id, props.item.id)
        : storeUrl.value,
);
const cancelUrl = computed(() =>
    props.item
        ? inventoryItemUrl(props.household.id, props.item.id)
        : inventoryUrl(props.household.id),
);

watchEffect(() => {
    const breadcrumbs = [
        {
            title: t('sidebar.inventory'),
            href: inventoryUrl(props.household.id),
        },
    ];

    if (props.item) {
        breadcrumbs.push({
            title: props.item.name,
            href: inventoryItemUrl(props.household.id, props.item.id),
        });
        breadcrumbs.push({
            title: t('inventory.form.editBreadcrumb'),
            href: inventoryItemUrl(props.household.id, props.item.id, 'edit'),
        });
    } else {
        breadcrumbs.push({
            title: t('inventory.form.createBreadcrumb'),
            href: inventoryUrl(props.household.id, 'items/create'),
        });
    }

    setLayoutProps({ breadcrumbs });
});

interface SpecRow {
    label: string;
    value: string;
}

interface ItemFormData {
    category_id: string;
    name: string;
    description: string;
    barcode: string;
    quantity: string;
    unit: string;
    condition: string;
    owner_type: string;
    owner_member_id: string;
    tags: string[];
    manufacturer: string;
    model: string;
    serial_number: string;
    manufacturer_ref: string;
    manufactured_at: string;
    manufacturer_url: string;
    specs: SpecRow[];
    acquired_at: string;
    purchase_price_minor: string;
    currency: string;
    supplier: string;
    acquisition_method: string;
    condition_at_acquisition: string;
    economic_link: InventoryEconomicLinkDraft;
    installed_at: string;
    commissioned_at: string;
    installer_name: string;
    installation_cost_minor: string;
    installation_link: InventoryEconomicLinkDraft;
    notes: string;
    location_id: string;
}

const page = usePage();

function initialLocationFromQuery(): string {
    const rawUrl = page.url;
    const queryIndex = rawUrl.indexOf('?');

    if (queryIndex === -1) {
        return '';
    }

    const params = new URLSearchParams(rawUrl.slice(queryIndex + 1));
    const locationId = params.get('location_id') ?? '';

    return props.locations.some((location) => location.id === locationId)
        ? locationId
        : '';
}

function buildInitial(item: InventoryItemDetail | null): ItemFormData {
    if (!item) {
        return {
            category_id: '',
            name: '',
            description: '',
            barcode: '',
            quantity: '1',
            unit: 'unit',
            condition: 'good',
            owner_type: 'household',
            owner_member_id: '',
            tags: [],
            manufacturer: '',
            model: '',
            serial_number: '',
            manufacturer_ref: '',
            manufactured_at: '',
            manufacturer_url: '',
            specs: [],
            acquired_at: '',
            purchase_price_minor: '',
            currency: 'EUR',
            supplier: '',
            acquisition_method: '',
            condition_at_acquisition: '',
            economic_link: { transaction_id: '', new_expense: null },
            installed_at: '',
            commissioned_at: '',
            installer_name: '',
            installation_cost_minor: '',
            installation_link: { transaction_id: '', new_expense: null },
            notes: '',
            location_id: initialLocationFromQuery(),
        };
    }

    return {
        category_id: item.category_id ?? '',
        name: item.name,
        description: item.description ?? '',
        barcode: item.barcode ?? '',
        quantity: String(numberOf(item.quantity)),
        unit: item.unit,
        condition: item.condition,
        owner_type: item.owner_type,
        owner_member_id: item.owner_member_id ?? '',
        tags: [...(item.tags ?? [])],
        manufacturer: item.manufacturer ?? '',
        model: item.model ?? '',
        serial_number: item.serial_number ?? '',
        manufacturer_ref: item.manufacturer_ref ?? '',
        manufactured_at: dateInputValue(item.manufactured_at),
        manufacturer_url: item.manufacturer_url ?? '',
        specs: (item.specs ?? []).map((spec) => ({
            label: spec.label,
            value: spec.value ?? '',
        })),
        acquired_at: dateInputValue(item.acquired_at),
        purchase_price_minor:
            item.purchase_price_minor !== null
                ? (item.purchase_price_minor / 100).toFixed(2)
                : '',
        currency: item.currency ?? 'EUR',
        supplier: item.supplier ?? '',
        acquisition_method: item.acquisition_method ?? '',
        condition_at_acquisition: item.condition_at_acquisition ?? '',
        economic_link: {
            transaction_id: item.economic_transaction_id ?? '',
            new_expense: null,
        },
        installed_at: dateInputValue(item.installed_at),
        commissioned_at: dateInputValue(item.commissioned_at),
        installer_name: item.installer_name ?? '',
        installation_cost_minor:
            item.installation_cost_minor !== null
                ? (item.installation_cost_minor / 100).toFixed(2)
                : '',
        installation_link: {
            transaction_id: item.installation_economic_transaction_id ?? '',
            new_expense: null,
        },
        notes: item.notes ?? '',
        location_id:
            item.primary_location?.id ?? item.lots[0]?.location_id ?? '',
    };
}

const form = useForm<ItemFormData>(
    'post',
    storeUrl.value,
    buildInitial(props.item),
);

const method = computed(() => (isEdit.value ? 'put' : 'post'));
const submitUrl = computed(() =>
    isEdit.value ? updateUrl.value : storeUrl.value,
);
form.withPrecognition(method.value, submitUrl.value);

const nextSpec = ref<SpecRow>({ label: '', value: '' });
const tagInput = ref('');
const locationPickerOpen = ref(false);
const restockModalOpen = ref(false);
const specsExpanded = ref(true);
const barcodeScanOpen = ref(false);
const photoInput = ref<HTMLInputElement | null>(null);
const pendingDocumentInput = ref<HTMLInputElement | null>(null);
const photoLocalError = ref<string | null>(null);
const documentLocalError = ref<string | null>(null);

const draftWarranties = ref<InventoryWarrantyDraft[]>([]);
const draftMaintenanceTasks = ref<InventoryMaintenanceTaskDraft[]>([]);
const draftRestockRule = ref<InventoryRestockRuleDraft | null>(null);
const draftRelations = ref<InventoryRelationDraft[]>([]);
const draftLinkedDocuments = ref<InventoryLinkedDocumentDraft[]>([]);
const pendingPhotos = ref<InventoryPendingPhoto[]>([]);
const pendingDocuments = ref<InventoryPendingDocument[]>([]);

const warrantyModalOpen = ref(false);
const editingWarrantyIndex = ref<number | null>(null);
const editingWarrantyDraft = ref<InventoryWarrantyDraft | null>(null);

const maintenanceModalOpen = ref(false);
const editingTaskIndex = ref<number | null>(null);
const editingTaskDraft = ref<InventoryMaintenanceTaskDraft | null>(null);

const relationModalOpen = ref(false);
const relationMode = ref<'component' | 'consumable'>('component');
const editingRelationIndex = ref<number | null>(null);
const editingRelationDraft = ref<InventoryRelationDraft | null>(null);

const linkDocumentModalOpen = ref(false);

const blockState = ref<Record<string, boolean>>(buildInitialBlocks());

function buildInitialBlocks(): Record<string, boolean> {
    const item = props.item;

    if (!item) {
        return {
            technical: false,
            acquisition: false,
            warranties: false,
            installation: false,
            documents: false,
            maintenance: false,
            components: false,
            consumables: false,
            restock: false,
            photos: false,
        };
    }

    const relationTypes = item.relations.map((relation) => relation.type);

    return {
        technical: Boolean(
            item.manufacturer ||
            item.model ||
            item.serial_number ||
            item.manufacturer_ref ||
            item.manufactured_at ||
            item.manufacturer_url ||
            item.specs.length > 0,
        ),
        acquisition: Boolean(
            item.acquired_at ||
            item.purchase_price_minor !== null ||
            item.supplier ||
            item.acquisition_method ||
            item.condition_at_acquisition ||
            item.economic_transaction_id,
        ),
        warranties: item.warranties.length > 0,
        installation: Boolean(
            item.installed_at ||
            item.commissioned_at ||
            item.installer_name ||
            item.installation_cost_minor !== null ||
            item.installation_economic_transaction_id,
        ),
        documents: item.documents.length > 0,
        maintenance: item.maintenance_tasks.length > 0,
        components: relationTypes.some((type) =>
            ['part_of', 'accessory', 'installed_with'].includes(type),
        ),
        consumables: relationTypes.some((type) =>
            ['consumable', 'spare'].includes(type),
        ),
        restock: item.restock_rule !== null,
        photos: item.photos.length > 0,
    };
}

type BlockKey = (typeof BLOCK_KEYS)[number];

const MAIN_BLOCK_KEYS = BLOCK_KEYS.filter((key) => key !== 'photos');

const BLOCK_ICONS: Record<string, Component> = {
    technical: Cpu,
    acquisition: Receipt,
    warranties: ShieldCheck,
    installation: HardHat,
    documents: FileText,
    maintenance: Wrench,
    components: Layers,
    consumables: PackagePlus,
    restock: RefreshCw,
    photos: Camera,
};

function blockIcon(key: BlockKey): Component {
    return BLOCK_ICONS[key] ?? Package;
}

const selectedCategory = computed(
    () =>
        props.categories.find((category) => category.id === form.category_id) ??
        null,
);

const suggestedKind = computed(() => selectedCategory.value?.kind ?? 'object');
const suggestedBlocks = computed<readonly BlockKey[]>(() => {
    const configured: readonly string[] = selectedCategory.value
        ?.suggested_blocks ??
        INVENTORY_SUGGESTED_BLOCKS[suggestedKind.value] ?? [
            'technical',
            'acquisition',
        ];

    return BLOCK_KEYS.filter((key) => configured.includes(key));
});
const allSuggestedActive = computed(() =>
    suggestedBlocks.value.every((key) => blockState.value[key] === true),
);
const activeBlocksCount = computed(
    () => MAIN_BLOCK_KEYS.filter((key) => blockState.value[key]).length,
);
const inactiveBlockKeys = computed(() =>
    MAIN_BLOCK_KEYS.filter((key) => !blockState.value[key]),
);

const selectedLocation = computed(
    () =>
        props.locations.find((location) => location.id === form.location_id) ??
        null,
);

const initialLocationId = computed(
    () =>
        props.item?.primary_location?.id ??
        props.item?.lots[0]?.location_id ??
        '',
);

const hasMultipleLotLocations = computed(() => {
    if (props.item === null) {
        return false;
    }

    const locationIds = new Set(
        (props.item.lots ?? [])
            .map((lot) => lot.location_id)
            .filter((locationId) => locationId !== ''),
    );

    return locationIds.size > 1;
});

const selectedLocationLabel = computed(() =>
    selectedLocation.value
        ? selectedLocation.value.breadcrumb_names.join(' > ')
        : t('inventory.form.noLocation'),
);

const ownerValue = computed({
    get: () =>
        form.owner_type === 'member' && form.owner_member_id !== ''
            ? form.owner_member_id
            : 'household',
    set: (value: string) => {
        if (value === 'household') {
            form.owner_type = 'household';
            form.owner_member_id = '';

            return;
        }

        form.owner_type = 'member';
        form.owner_member_id = value;
    },
});

const acquisitionTransactions = computed<InventoryEconomicTransaction[]>(() =>
    mergeTransactions(selectedRoleTransactions('acquisition')),
);

const installationTransactions = computed<InventoryEconomicTransaction[]>(() =>
    mergeTransactions(selectedRoleTransactions('installation')),
);

function selectedRoleTransactions(
    role: string,
): InventoryEconomicTransaction[] {
    const links = props.item?.economic_links ?? [];
    const result: InventoryEconomicTransaction[] = [];

    for (const link of links) {
        if (link.role !== role) {
            continue;
        }

        result.push(linkToTransaction(link));
    }

    return result;
}

function linkToTransaction(
    link: InventoryEconomicLink,
): InventoryEconomicTransaction {
    const amountMinor = link.amount_minor ?? 0;

    return {
        id: link.transaction_id,
        title: link.title ?? t('inventory.form.linkedExpense'),
        amount_minor: amountMinor,
        amount: (amountMinor / 100).toFixed(2),
        currency: link.currency ?? 'EUR',
        date: link.occurred_at ? link.occurred_at.slice(0, 10) : null,
    };
}

function mergeTransactions(
    extras: InventoryEconomicTransaction[],
): InventoryEconomicTransaction[] {
    const merged = [...props.economic_transactions];

    for (const extra of extras) {
        if (!merged.some((transaction) => transaction.id === extra.id)) {
            merged.unshift(extra);
        }
    }

    return merged;
}

const restockRule = computed(() => props.item?.restock_rule ?? null);

const availableBulk = computed(() => numberOf(props.item?.quantity ?? 0));

const restockModalStock = computed(() =>
    isEdit.value ? availableBulk.value : numberOf(form.quantity),
);

const restockModalUnitLabel = computed(() =>
    isEdit.value
        ? (props.item?.unit_label ?? '')
        : t(`inventory.units.${form.unit}`),
);

const draftRestockSummary = computed(() => {
    const rule = draftRestockRule.value;

    if (!rule) {
        return '';
    }

    return t('inventory.restockSummary.summary', {
        min: numberOf(rule.min_quantity),
        target:
            rule.target_quantity !== null
                ? numberOf(rule.target_quantity)
                : '—',
        threshold:
            rule.warning_threshold !== null
                ? numberOf(rule.warning_threshold)
                : '—',
    });
});

function blockLabel(key: BlockKey): string {
    return t(`inventory.form.blocks.${key}.title`);
}

function blockDescription(key: BlockKey): string {
    return t(`inventory.form.blocks.${key}.description`);
}

function blockConfigured(key: BlockKey): boolean {
    if (isEdit.value && props.item) {
        const item = props.item;

        switch (key) {
            case 'technical':
                return Boolean(
                    item.manufacturer ||
                    item.model ||
                    item.serial_number ||
                    item.manufacturer_ref ||
                    item.manufactured_at ||
                    item.manufacturer_url ||
                    item.specs.length > 0,
                );
            case 'acquisition':
                return Boolean(
                    item.acquired_at ||
                    item.purchase_price_minor !== null ||
                    item.supplier ||
                    item.acquisition_method ||
                    item.condition_at_acquisition ||
                    item.economic_transaction_id,
                );
            case 'warranties':
                return item.warranties.length > 0;
            case 'installation':
                return Boolean(
                    item.installed_at ||
                    item.commissioned_at ||
                    item.installer_name ||
                    item.installation_cost_minor !== null ||
                    item.installation_economic_transaction_id,
                );
            case 'documents':
                return item.documents.length > 0;
            case 'maintenance':
                return item.maintenance_tasks.length > 0;
            case 'components':
                return item.relations.some((relation) =>
                    (
                        INVENTORY_COMPONENT_RELATION_TYPES as readonly string[]
                    ).includes(relation.type),
                );
            case 'consumables':
                return item.relations.some((relation) =>
                    (
                        INVENTORY_CONSUMABLE_RELATION_TYPES as readonly string[]
                    ).includes(relation.type),
                );
            case 'restock':
                return item.restock_rule !== null;
            case 'photos':
                return item.photos.length > 0;
        }
    }

    switch (key) {
        case 'technical':
            return Boolean(
                form.manufacturer.trim() ||
                form.model.trim() ||
                form.serial_number.trim() ||
                form.manufacturer_ref.trim() ||
                form.manufactured_at ||
                form.manufacturer_url.trim() ||
                form.specs.some((spec) => spec.label.trim() !== ''),
            );
        case 'acquisition':
            return Boolean(
                form.acquired_at ||
                (form.purchase_price_minor !== null &&
                    form.purchase_price_minor !== '') ||
                form.supplier.trim() ||
                form.acquisition_method ||
                form.condition_at_acquisition ||
                form.economic_link.transaction_id ||
                form.economic_link.new_expense !== null,
            );
        case 'warranties':
            return draftWarranties.value.length > 0;
        case 'installation':
            return Boolean(
                form.installed_at ||
                form.commissioned_at ||
                form.installer_name.trim() ||
                form.installation_cost_minor !== '' ||
                form.installation_link.transaction_id ||
                form.installation_link.new_expense !== null,
            );
        case 'documents':
            return (
                pendingDocuments.value.length > 0 ||
                draftLinkedDocuments.value.length > 0
            );
        case 'maintenance':
            return draftMaintenanceTasks.value.length > 0;
        case 'components':
            return draftRelations.value.some((relation) =>
                (
                    INVENTORY_COMPONENT_RELATION_TYPES as readonly string[]
                ).includes(relation.type),
            );
        case 'consumables':
            return draftRelations.value.some((relation) =>
                (
                    INVENTORY_CONSUMABLE_RELATION_TYPES as readonly string[]
                ).includes(relation.type),
            );
        case 'restock':
            return draftRestockRule.value !== null;
        case 'photos':
            return pendingPhotos.value.length > 0;
    }

    return false;
}

function toggleBlock(key: BlockKey): void {
    blockState.value[key] = !blockState.value[key];
}

function activateSuggested(): void {
    for (const key of suggestedBlocks.value) {
        blockState.value[key] = true;
    }
}

function onCategoryChange(value: string): void {
    form.category_id = value;
    form.validate('category_id');
}

function addTag(): void {
    const raw = tagInput.value.trim();

    if (raw === '') {
        return;
    }

    const parts = raw
        .split(',')
        .map((part) => part.trim())
        .filter((part) => part !== '');

    for (const tag of parts) {
        if (
            tag.length <= 50 &&
            !form.tags.includes(tag) &&
            form.tags.length < 30
        ) {
            form.tags = [...form.tags, tag];
        }
    }

    tagInput.value = '';
}

function removeTag(tag: string): void {
    form.tags = form.tags.filter((existing) => existing !== tag);
}

function addSpec(): void {
    const label = nextSpec.value.label.trim();

    if (label === '') {
        return;
    }

    form.specs = [...form.specs, { label, value: nextSpec.value.value.trim() }];
    nextSpec.value = { label: '', value: '' };
}

function removeSpec(index: number): void {
    form.specs = form.specs.filter((_, current) => current !== index);
}

function warrantyDateRange(warranty: InventoryWarrantyDraft): string {
    const starts = formatDate(warranty.starts_at, locale.value);
    const expires = formatDate(warranty.expires_at, locale.value);

    if (starts && expires) {
        return `${starts} – ${expires}`;
    }

    if (expires) {
        return t('inventory.warrantySection.expiresOnly', { date: expires });
    }

    if (starts) {
        return t('inventory.warrantySection.startsOnly', { date: starts });
    }

    return '';
}

function openWarrantyModal(index: number | null = null): void {
    editingWarrantyIndex.value = index;
    editingWarrantyDraft.value =
        index !== null ? { ...draftWarranties.value[index] } : null;
    warrantyModalOpen.value = true;
}

function onWarrantyDraftSaved(payload: InventoryWarrantyDraft): void {
    if (editingWarrantyIndex.value !== null) {
        const next = [...draftWarranties.value];
        next[editingWarrantyIndex.value] = payload;
        draftWarranties.value = next;
    } else {
        draftWarranties.value = [...draftWarranties.value, payload];
    }

    editingWarrantyIndex.value = null;
    editingWarrantyDraft.value = null;
}

function removeDraftWarranty(index: number): void {
    draftWarranties.value = draftWarranties.value.filter(
        (_, current) => current !== index,
    );
}

function openMaintenanceModal(index: number | null = null): void {
    editingTaskIndex.value = index;
    editingTaskDraft.value =
        index !== null ? { ...draftMaintenanceTasks.value[index] } : null;
    maintenanceModalOpen.value = true;
}

function onMaintenanceDraftSaved(payload: InventoryMaintenanceTaskDraft): void {
    if (editingTaskIndex.value !== null) {
        const next = [...draftMaintenanceTasks.value];
        next[editingTaskIndex.value] = payload;
        draftMaintenanceTasks.value = next;
    } else {
        draftMaintenanceTasks.value = [...draftMaintenanceTasks.value, payload];
    }

    editingTaskIndex.value = null;
    editingTaskDraft.value = null;
}

function removeDraftTask(index: number): void {
    draftMaintenanceTasks.value = draftMaintenanceTasks.value.filter(
        (_, current) => current !== index,
    );
}

function maintenanceFrequencyLabel(
    task: InventoryMaintenanceTaskDraft,
): string {
    if (
        task.frequency === 'custom' &&
        task.interval_value !== null &&
        task.interval_unit !== null
    ) {
        return t('inventory.maintenanceSection.customFrequency', {
            value: task.interval_value,
            unit: t(`inventory.intervalUnits.${task.interval_unit}`),
        });
    }

    return t(`inventory.maintenanceFrequencies.${task.frequency}`);
}

function memberLabel(memberId: string | null): string {
    if (!memberId) {
        return t('inventory.maintenanceSection.sharedResponsible');
    }

    return (
        props.members.find((member) => member.id === memberId)?.user.name ??
        t('inventory.maintenanceSection.sharedResponsible')
    );
}

function relationItem(relatedItemId: string): InventoryItem | null {
    return props.items.find((item) => item.id === relatedItemId) ?? null;
}

function draftRelationsForMode(
    mode: 'component' | 'consumable',
): Array<{ relation: InventoryRelationDraft; index: number }> {
    const types =
        mode === 'consumable'
            ? INVENTORY_CONSUMABLE_RELATION_TYPES
            : INVENTORY_COMPONENT_RELATION_TYPES;

    return draftRelations.value
        .map((relation, index) => ({ relation, index }))
        .filter(({ relation }) =>
            (types as readonly string[]).includes(relation.type),
        );
}

function openRelationModal(
    mode: 'component' | 'consumable',
    index: number | null = null,
): void {
    relationMode.value = mode;
    editingRelationIndex.value = index;
    editingRelationDraft.value =
        index !== null ? { ...draftRelations.value[index] } : null;
    relationModalOpen.value = true;
}

function onRelationDraftSaved(payload: InventoryRelationDraft): void {
    if (editingRelationIndex.value !== null) {
        const next = [...draftRelations.value];
        next[editingRelationIndex.value] = payload;
        draftRelations.value = next;
    } else {
        draftRelations.value = [...draftRelations.value, payload];
    }

    editingRelationIndex.value = null;
    editingRelationDraft.value = null;
}

function removeDraftRelation(index: number): void {
    draftRelations.value = draftRelations.value.filter(
        (_, current) => current !== index,
    );
}

const linkedDocumentKeys = computed(() =>
    draftLinkedDocuments.value.map(
        (document) =>
            `${document.linked_document_type}:${document.linked_document_id}`,
    ),
);

function onLinkedDocumentSelected(payload: InventoryLinkedDocumentDraft): void {
    const key = `${payload.linked_document_type}:${payload.linked_document_id}`;

    if (linkedDocumentKeys.value.includes(key)) {
        return;
    }

    draftLinkedDocuments.value = [...draftLinkedDocuments.value, payload];
}

function removeDraftLinkedDocument(index: number): void {
    draftLinkedDocuments.value = draftLinkedDocuments.value.filter(
        (_, current) => current !== index,
    );
}

function linkedDocumentCandidate(
    document: InventoryLinkedDocumentDraft,
): InventoryLinkableDocument | null {
    return (
        (props.linkable_documents ?? []).find(
            (candidate) =>
                candidate.linked_document_type ===
                    document.linked_document_type &&
                candidate.linked_document_id === document.linked_document_id,
        ) ?? null
    );
}

function linkedDocumentTitle(document: InventoryLinkedDocumentDraft): string {
    return (
        document.title ??
        linkedDocumentCandidate(document)?.title ??
        t('inventory.documents.pickerSelected')
    );
}

function linkedDocumentSubtitle(
    document: InventoryLinkedDocumentDraft,
): string | null {
    return linkedDocumentCandidate(document)?.subtitle ?? null;
}

function onDocumentFilesSelected(event: Event): void {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files ?? []);
    target.value = '';
    documentLocalError.value = null;

    const next = [...pendingDocuments.value];

    for (const file of files) {
        if (next.length >= 10) {
            documentLocalError.value = t('inventory.form.documentsLimit');

            break;
        }

        if (file.size > 10 * 1024 * 1024) {
            documentLocalError.value = t('inventory.form.documentTooLarge', {
                name: file.name,
            });

            continue;
        }

        next.push({ file, kind: 'invoice', title: '' });
    }

    pendingDocuments.value = next;
}

function updatePendingDocumentKind(index: number, value: string): void {
    const current = pendingDocuments.value[index];

    if (!current) {
        return;
    }

    const next = [...pendingDocuments.value];
    next[index] = { ...current, kind: value };
    pendingDocuments.value = next;
}

function updatePendingDocumentTitle(index: number, value: string): void {
    const current = pendingDocuments.value[index];

    if (!current) {
        return;
    }

    const next = [...pendingDocuments.value];
    next[index] = { ...current, title: value };
    pendingDocuments.value = next;
}

function removePendingDocument(index: number): void {
    pendingDocuments.value = pendingDocuments.value.filter(
        (_, current) => current !== index,
    );
}

function onPhotoFilesSelected(event: Event): void {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files ?? []);
    target.value = '';
    photoLocalError.value = null;

    const next = [...pendingPhotos.value];

    for (const file of files) {
        if (next.length >= 10) {
            photoLocalError.value = t('inventory.form.photosLimit');

            break;
        }

        if (file.size > 2 * 1024 * 1024) {
            photoLocalError.value = t('inventory.form.photoTooLarge', {
                name: file.name,
            });

            continue;
        }

        next.push({ file, previewUrl: URL.createObjectURL(file) });
    }

    pendingPhotos.value = next;
}

function removePendingPhoto(index: number): void {
    const removed = pendingPhotos.value[index];

    if (removed) {
        URL.revokeObjectURL(removed.previewUrl);
    }

    pendingPhotos.value = pendingPhotos.value.filter(
        (_, current) => current !== index,
    );
}

function onBarcodeScanned(code: string): void {
    form.barcode = code;
    form.validate('barcode');
}

function onRestockDraftSaved(payload: InventoryRestockRuleDraft): void {
    draftRestockRule.value = payload;
}

function configureTransform(): void {
    form.transform((data) => {
        const acqTx = acquisitionTransactions.value.find(
            (transaction) =>
                transaction.id === data.economic_link.transaction_id,
        );
        const instTx = installationTransactions.value.find(
            (transaction) =>
                transaction.id === data.installation_link.transaction_id,
        );
        const acqNew = data.economic_link.new_expense;
        const instNew = data.installation_link.new_expense;
        const currency =
            acqTx?.currency ??
            instTx?.currency ??
            (data.currency.trim().toUpperCase() || null);

        const payload = {
            category_id: data.category_id || null,
            name: data.name.trim(),
            description: data.description.trim() || null,
            barcode: data.barcode.trim() || null,
            quantity:
                data.quantity === '' || data.quantity === null
                    ? null
                    : Number(data.quantity),
            unit: data.unit,
            condition: data.condition,
            owner_type: data.owner_type,
            owner_member_id:
                data.owner_type === 'member'
                    ? data.owner_member_id || null
                    : null,
            tags: data.tags,
            manufacturer: data.manufacturer.trim() || null,
            model: data.model.trim() || null,
            serial_number: data.serial_number.trim() || null,
            manufacturer_ref: data.manufacturer_ref.trim() || null,
            manufactured_at: data.manufactured_at || null,
            manufacturer_url: data.manufacturer_url.trim() || null,
            specs: data.specs
                .filter((spec) => spec.label.trim() !== '')
                .map((spec) => ({
                    label: spec.label.trim(),
                    value: spec.value.trim() || null,
                })),
            acquired_at: data.acquired_at || null,
            purchase_price_minor:
                data.purchase_price_minor === ''
                    ? null
                    : Math.round(Number(data.purchase_price_minor) * 100),
            currency,
            supplier: data.supplier.trim() || null,
            acquisition_method: data.acquisition_method || null,
            condition_at_acquisition: data.condition_at_acquisition || null,
            economic_transaction_id: data.economic_link.transaction_id || null,
            new_expense: acqNew
                ? {
                      title: acqNew.title.trim(),
                      amount:
                          acqNew.amount === '' ? null : Number(acqNew.amount),
                      currency: currency || acqNew.currency || 'EUR',
                      occurred_at: acqNew.occurred_at || null,
                  }
                : null,
            installed_at: data.installed_at || null,
            commissioned_at: data.commissioned_at || null,
            installer_name: data.installer_name.trim() || null,
            installation_cost_minor:
                data.installation_cost_minor === ''
                    ? null
                    : Math.round(Number(data.installation_cost_minor) * 100),
            installation_economic_transaction_id:
                data.installation_link.transaction_id || null,
            installation_new_expense: instNew
                ? {
                      title: instNew.title.trim(),
                      amount:
                          instNew.amount === '' ? null : Number(instNew.amount),
                      currency: currency || instNew.currency || 'EUR',
                      occurred_at: instNew.occurred_at || null,
                  }
                : null,
            notes: data.notes.trim() || null,
            last_reviewed_at: props.item?.last_reviewed_at ?? null,
        };

        if (isEdit.value) {
            if (data.location_id !== initialLocationId.value) {
                return { ...payload, location_id: data.location_id || null };
            }

            return payload;
        }

        return {
            ...payload,
            location_id: data.location_id || null,
            warranties: draftWarranties.value.map((warranty) => ({
                name: warranty.name,
                provider: warranty.provider,
                starts_at: warranty.starts_at,
                expires_at: warranty.expires_at,
                coverage_terms: warranty.coverage_terms,
                reminder_days_before: warranty.reminder_days_before,
                is_active: warranty.is_active,
                document_id: warranty.document_id,
            })),
            maintenance_tasks: draftMaintenanceTasks.value.map((task) => ({
                name: task.name,
                frequency: task.frequency,
                interval_value: task.interval_value,
                interval_unit: task.interval_unit,
                next_due_at: task.next_due_at,
                responsible_member_id: task.responsible_member_id,
                reminder_days_before: task.reminder_days_before,
                notes: task.notes,
                is_active: task.is_active,
            })),
            ...(draftRestockRule.value
                ? {
                      restock_rule: {
                          min_quantity: draftRestockRule.value.min_quantity,
                          target_quantity:
                              draftRestockRule.value.target_quantity,
                          warning_threshold:
                              draftRestockRule.value.warning_threshold,
                          default_shopping_list_id:
                              draftRestockRule.value.default_shopping_list_id,
                          alerts_enabled: draftRestockRule.value.alerts_enabled,
                          auto_add_to_shopping_list:
                              draftRestockRule.value.auto_add_to_shopping_list,
                      },
                  }
                : {}),
            relations: draftRelations.value.map((relation) => ({
                related_item_id: relation.related_item_id,
                type: relation.type,
                quantity: relation.quantity,
                replacement_interval_days: relation.replacement_interval_days,
                notes: relation.notes,
            })),
            linked_documents: draftLinkedDocuments.value.map((document) => ({
                linked_document_type: document.linked_document_type,
                linked_document_id: document.linked_document_id,
                kind: document.kind,
                title: document.title,
            })),
            photos: pendingPhotos.value.map((photo) => photo.file),
            documents: pendingDocuments.value.map((document) => document.file),
            document_meta: pendingDocuments.value.map((document) => ({
                kind: document.kind,
                title: document.title.trim() || null,
            })),
        };
    });
}

configureTransform();

function submit(): void {
    form.clearErrors();
    configureTransform();

    if (isEdit.value) {
        form.put(updateUrl.value, { preserveScroll: true });

        return;
    }

    form.post(storeUrl.value, { forceFormData: true, preserveScroll: true });
}

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

interface ErrorEntry {
    key: string;
    label: string;
    message: string;
}

function errorFieldLabel(field: string): string {
    const key = `inventory.form.errorFields.${field}`;

    return te(key) ? t(key) : field.replaceAll('_', ' ');
}

function errorGroupLabel(group: string): string {
    const key = `inventory.form.errorGroups.${group}`;

    return te(key) ? t(key) : errorFieldLabel(group);
}

function errorLabel(key: string): string {
    const parts = key.split('.');

    if (parts.length === 1) {
        return errorFieldLabel(key);
    }

    const group = errorGroupLabel(parts[0] ?? '');
    const maybeIndex = parts[1] ?? '';
    const hasIndex = /^\d+$/.test(maybeIndex);

    if (hasIndex) {
        const field = parts[2] ?? '';

        return field === ''
            ? `${group} #${Number(maybeIndex) + 1}`
            : `${group} #${Number(maybeIndex) + 1} · ${errorFieldLabel(field)}`;
    }

    return `${group} · ${errorFieldLabel(maybeIndex)}`;
}

const errorEntries = computed<ErrorEntry[]>(() =>
    Object.entries(errors.value)
        .filter(([, message]) => Boolean(message))
        .map(([key, message]) => ({
            key,
            label: errorLabel(key),
            message: String(message),
        })),
);

function errorsForPrefixes(prefixes: string[]): ErrorEntry[] {
    return errorEntries.value.filter((entry) =>
        prefixes.some(
            (prefix) =>
                entry.key === prefix || entry.key.startsWith(`${prefix}.`),
        ),
    );
}

function relationErrorsFor(mode: 'component' | 'consumable'): ErrorEntry[] {
    const types =
        mode === 'consumable'
            ? INVENTORY_CONSUMABLE_RELATION_TYPES
            : INVENTORY_COMPONENT_RELATION_TYPES;

    return errorEntries.value.filter((entry) => {
        if (!entry.key.startsWith('relations.')) {
            return false;
        }

        const index = Number(entry.key.split('.')[1]);

        if (Number.isInteger(index) && draftRelations.value[index]) {
            return (types as readonly string[]).includes(
                draftRelations.value[index].type,
            );
        }

        return true;
    });
}

onBeforeUnmount(() => {
    for (const photo of pendingPhotos.value) {
        URL.revokeObjectURL(photo.previewUrl);
    }
});
</script>

<template>
    <Head
        :title="
            isEdit
                ? t('inventory.form.editTitle', { name: item?.name ?? '' })
                : t('inventory.form.createTitle')
        "
    />

    <div class="flex flex-col">
        <header class="border-b border-border bg-background">
            <div
                class="mx-auto flex w-full max-w-content-max flex-col gap-3 px-4 py-4 sm:px-8"
            >
                <div class="flex items-start gap-3">
                    <Button variant="secondary" class="shrink-0" as-child>
                        <Link :href="cancelUrl" data-test="item-cancel">
                            <ArrowLeft aria-hidden="true" />
                            {{ t('inventory.form.cancel') }}
                        </Link>
                    </Button>
                    <div class="flex min-w-0 flex-col gap-1">
                        <nav
                            class="flex flex-wrap items-center gap-1 font-caption text-caption text-muted-foreground"
                        >
                            <Link
                                :href="inventoryUrl(household.id)"
                                class="hover:text-foreground"
                            >
                                {{ t('inventory.index.title') }}
                            </Link>
                            <span aria-hidden="true">/</span>
                            <template v-if="isEdit && item">
                                <Link
                                    :href="
                                        inventoryItemUrl(household.id, item.id)
                                    "
                                    class="max-w-[220px] truncate hover:text-foreground"
                                >
                                    {{ item.name }}
                                </Link>
                                <span aria-hidden="true">/</span>
                            </template>
                            <span class="text-foreground">
                                {{
                                    isEdit
                                        ? t('inventory.form.editBreadcrumb')
                                        : t('inventory.form.createBreadcrumb')
                                }}
                            </span>
                        </nav>
                        <h1
                            class="font-headline text-headline-md text-foreground"
                        >
                            {{
                                isEdit
                                    ? t('inventory.form.editTitle', {
                                          name: item?.name ?? '',
                                      })
                                    : t('inventory.form.createTitle')
                            }}
                        </h1>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('inventory.form.subtitle') }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="item && item.lifecycle_status === 'archived'"
                    class="rounded-md border border-warning/40 bg-warning/10 px-3 py-2.5 font-body text-body-sm text-foreground"
                >
                    {{ t('inventory.form.archivedBanner') }}
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-content-max flex-1 px-4 py-6 sm:px-8">
            <div class="grid grid-cols-12 items-start gap-6">
                <div class="col-span-8 flex flex-col gap-6">
                    <div
                        v-if="errorEntries.length > 0"
                        role="alert"
                        class="flex flex-col gap-2 rounded-lg border border-destructive/40 bg-destructive/10 p-4"
                    >
                        <p class="font-label text-label-md text-destructive">
                            {{ t('inventory.form.errorsSummaryTitle') }}
                        </p>
                        <ul class="flex list-disc flex-col gap-1 pl-5">
                            <li
                                v-for="entry in errorEntries"
                                :key="entry.key"
                                class="font-body text-body-sm text-destructive"
                            >
                                {{ entry.label }}: {{ entry.message }}
                            </li>
                        </ul>
                    </div>

                    <!-- Datos básicos -->
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.form.basicTitle') }}
                            </h2>
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.form.basicDescription') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-12 gap-4">
                            <div class="col-span-12 grid gap-1.5">
                                <Label for="item-name">
                                    {{ t('inventory.form.name') }} *
                                </Label>
                                <Input
                                    id="item-name"
                                    v-model="form.name"
                                    maxlength="255"
                                    :placeholder="
                                        t('inventory.form.namePlaceholder')
                                    "
                                    :aria-invalid="
                                        Boolean(form.errors.name) || undefined
                                    "
                                    @blur="form.validate('name')"
                                />
                                <InputError :message="form.errors.name" />
                            </div>

                            <div class="col-span-12 grid gap-1.5">
                                <Label for="item-description">
                                    {{ t('inventory.form.description') }}
                                </Label>
                                <Textarea
                                    id="item-description"
                                    v-model="form.description"
                                    rows="2"
                                    maxlength="5000"
                                    :placeholder="
                                        t(
                                            'inventory.form.descriptionPlaceholder',
                                        )
                                    "
                                />
                                <InputError
                                    :message="form.errors.description"
                                />
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-category">
                                    {{ t('inventory.form.category') }}
                                </Label>
                                <Select
                                    :model-value="form.category_id"
                                    @update:model-value="
                                        (value) =>
                                            onCategoryChange(String(value))
                                    "
                                >
                                    <SelectTrigger
                                        id="item-category"
                                        :aria-invalid="
                                            Boolean(form.errors.category_id) ||
                                            undefined
                                        "
                                    >
                                        <SelectValue
                                            :placeholder="
                                                t(
                                                    'inventory.form.categoryPlaceholder',
                                                )
                                            "
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="category in categories"
                                            :key="category.id"
                                            :value="category.id"
                                        >
                                            {{ category.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="form.errors.category_id"
                                />
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-condition">
                                    {{ t('inventory.form.condition') }}
                                </Label>
                                <Select
                                    :model-value="form.condition"
                                    @update:model-value="
                                        (value) => {
                                            form.condition = String(value);
                                            form.validate('condition');
                                        }
                                    "
                                >
                                    <SelectTrigger id="item-condition">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="condition in INVENTORY_CONDITIONS"
                                            :key="condition"
                                            :value="condition"
                                        >
                                            {{
                                                t(
                                                    `inventory.conditions.${condition}`,
                                                )
                                            }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.condition" />
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-quantity">
                                    {{ t('inventory.form.quantity') }}
                                </Label>
                                <Input
                                    id="item-quantity"
                                    v-model="form.quantity"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    :aria-invalid="
                                        Boolean(form.errors.quantity) ||
                                        undefined
                                    "
                                    @blur="form.validate('quantity')"
                                />
                                <InputError :message="form.errors.quantity" />
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-unit">
                                    {{ t('inventory.form.unit') }}
                                </Label>
                                <Select
                                    :model-value="form.unit"
                                    @update:model-value="
                                        (value) => {
                                            form.unit = String(value);
                                            form.validate('unit');
                                        }
                                    "
                                >
                                    <SelectTrigger id="item-unit">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="unit in INVENTORY_UNITS"
                                            :key="unit"
                                            :value="unit"
                                        >
                                            {{ t(`inventory.units.${unit}`) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.unit" />
                            </div>

                            <div class="col-span-12 grid gap-1.5">
                                <Label>{{
                                    t('inventory.form.location')
                                }}</Label>
                                <button
                                    type="button"
                                    class="flex h-10 items-center justify-between gap-2 rounded-md border border-input bg-background px-3 text-left font-body text-body-sm text-foreground hover:bg-secondary/40"
                                    data-test="item-location-button"
                                    @click="locationPickerOpen = true"
                                >
                                    <span
                                        class="flex min-w-0 items-center gap-2"
                                    >
                                        <MapPin
                                            class="size-4 shrink-0 text-primary"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate">
                                            {{ selectedLocationLabel }}
                                        </span>
                                    </span>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded bg-secondary px-2.5 py-1 font-label text-label-md text-primary"
                                    >
                                        <span>{{
                                            t('inventory.form.chooseLocation')
                                        }}</span>
                                    </span>
                                </button>
                                <InputError
                                    :message="form.errors.location_id"
                                />
                                <p
                                    v-if="hasMultipleLotLocations"
                                    class="font-caption text-caption text-muted-foreground"
                                    data-test="item-multi-location-hint"
                                >
                                    {{ t('inventory.form.multiLocationHint') }}
                                </p>
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-owner">
                                    {{ t('inventory.form.owner') }}
                                </Label>
                                <Select
                                    :model-value="ownerValue"
                                    @update:model-value="
                                        (value) => (ownerValue = String(value))
                                    "
                                >
                                    <SelectTrigger id="item-owner">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="household">
                                            {{
                                                t(
                                                    'inventory.form.ownerHousehold',
                                                )
                                            }}
                                        </SelectItem>
                                        <SelectItem
                                            v-for="member in members"
                                            :key="member.id"
                                            :value="member.id"
                                        >
                                            {{ member.user.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="form.errors.owner_member_id"
                                />
                            </div>

                            <div class="col-span-12 grid gap-1.5 sm:col-span-6">
                                <Label for="item-tags">
                                    {{ t('inventory.form.tags') }}
                                </Label>
                                <div
                                    class="flex min-h-10 flex-wrap items-center gap-1.5 rounded-md border border-input bg-background px-2 py-1.5"
                                >
                                    <Badge
                                        v-for="tag in form.tags"
                                        :key="tag"
                                        variant="secondary"
                                        class="gap-1"
                                    >
                                        <Tag
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        {{ tag }}
                                        <button
                                            type="button"
                                            class="rounded-full hover:text-destructive"
                                            :aria-label="
                                                t('inventory.form.removeTag', {
                                                    tag,
                                                })
                                            "
                                            @click="removeTag(tag)"
                                        >
                                            <X
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </Badge>
                                    <input
                                        id="item-tags"
                                        v-model="tagInput"
                                        class="min-w-24 flex-1 bg-transparent px-1 py-1 font-body text-body-sm text-foreground outline-none"
                                        :placeholder="
                                            t('inventory.form.tagsPlaceholder')
                                        "
                                        @keydown.enter.prevent="addTag"
                                        @blur="addTag"
                                    />
                                </div>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.form.tagsHint') }}
                                </p>
                            </div>

                            <div
                                class="col-span-12 flex flex-col gap-1.5 border-t border-border pt-4"
                            >
                                <Label for="item-barcode">
                                    {{ t('inventory.form.barcode') }}
                                </Label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <Barcode
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            id="item-barcode"
                                            v-model="form.barcode"
                                            maxlength="255"
                                            class="pl-9 font-code"
                                            :placeholder="
                                                t(
                                                    'inventory.form.barcodePlaceholder',
                                                )
                                            "
                                            :aria-invalid="
                                                Boolean(form.errors.barcode) ||
                                                undefined
                                            "
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        class="shrink-0"
                                        data-test="item-barcode-scan"
                                        @click="barcodeScanOpen = true"
                                    >
                                        <ScanLine aria-hidden="true" />
                                        {{ t('inventory.form.scan') }}
                                    </Button>
                                </div>
                                <p
                                    class="flex items-center gap-1.5 font-caption text-caption text-muted-foreground"
                                >
                                    <QrCode
                                        class="size-3.5 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                    <span>{{
                                        t('inventory.form.barcodeHint')
                                    }}</span>
                                </p>
                                <p
                                    v-if="item"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.form.internalCode') }}:
                                    <span class="font-code text-foreground">{{
                                        item.code
                                    }}</span>
                                </p>
                                <InputError :message="form.errors.barcode" />
                            </div>
                        </div>
                    </section>

                    <!-- Información adicional -->
                    <section
                        class="flex flex-col gap-5 rounded-lg border border-border bg-card p-4 sm:p-6"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-4"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.form.additionalTitle') }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.form.additionalDescription',
                                        )
                                    }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground"
                            >
                                {{
                                    t('inventory.form.activeBlocks', {
                                        count: activeBlocksCount,
                                    })
                                }}
                            </span>
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-primary/25 bg-secondary/60 px-4 py-3"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <Sparkles
                                    class="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                <span
                                    class="font-caption text-caption text-foreground"
                                >
                                    {{ t('inventory.form.suggestedForPrefix') }}
                                    <strong>{{
                                        selectedCategory?.name ??
                                        t('inventory.form.categoryFallback')
                                    }}</strong>:
                                    {{
                                        suggestedBlocks
                                            .map((key) => blockLabel(key))
                                            .join(', ')
                                    }}
                                </span>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="shrink-0"
                                :disabled="allSuggestedActive"
                                data-test="item-activate-suggested"
                                @click="activateSuggested"
                            >
                                {{ t('inventory.form.activateSuggested') }}
                            </Button>
                        </div>

                        <div class="flex flex-col gap-3">
                            <article
                                v-for="key in MAIN_BLOCK_KEYS.filter(
                                    (blockKey) => blockState[blockKey],
                                )"
                                :id="`block-${key}`"
                                :key="key"
                                class="overflow-hidden rounded-lg border border-border bg-background"
                            >
                                <div
                                    class="flex items-center justify-between gap-3 p-4"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-3"
                                    >
                                        <div
                                            class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                        >
                                            <component
                                                :is="blockIcon(key)"
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <h3
                                                    class="font-label text-label-md text-foreground"
                                                >
                                                    {{ blockLabel(key) }}
                                                </h3>
                                                <span
                                                    v-if="blockConfigured(key)"
                                                    class="rounded-full bg-accent px-2 py-0.5 font-caption text-caption text-accent-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.configuredBadge',
                                                        )
                                                    }}
                                                </span>
                                            </div>
                                            <p
                                                class="truncate font-caption text-caption text-muted-foreground"
                                            >
                                                {{ blockDescription(key) }}
                                            </p>
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        class="shrink-0"
                                        :data-test="`item-block-toggle-${key}`"
                                        @click="toggleBlock(key)"
                                    >
                                        {{ t('inventory.form.hideBlock') }}
                                    </Button>
                                </div>

                                <div
                                    class="flex flex-col gap-4 border-t border-border px-4 pt-3 pb-4"
                                >
                                    <!-- Technical -->
                                    <template v-if="key === 'technical'">
                                        <div
                                            class="grid grid-cols-1 gap-3 sm:grid-cols-3"
                                        >
                                            <div class="grid gap-1.5">
                                                <Label for="item-manufacturer">
                                                    {{
                                                        t(
                                                            'inventory.form.manufacturer',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-manufacturer"
                                                    v-model="form.manufacturer"
                                                    maxlength="255"
                                                    :placeholder="
                                                        t(
                                                            'inventory.form.manufacturerPlaceholder',
                                                        )
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors.manufacturer
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label for="item-model">
                                                    {{
                                                        t(
                                                            'inventory.form.model',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-model"
                                                    v-model="form.model"
                                                    maxlength="255"
                                                />
                                                <InputError
                                                    :message="form.errors.model"
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label for="item-serial">
                                                    {{
                                                        t(
                                                            'inventory.form.serialNumber',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-serial"
                                                    v-model="form.serial_number"
                                                    maxlength="255"
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .serial_number
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-manufacturer-ref"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.manufacturerRef',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-manufacturer-ref"
                                                    v-model="
                                                        form.manufacturer_ref
                                                    "
                                                    maxlength="255"
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .manufacturer_ref
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-manufactured-at"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.manufacturedAt',
                                                        )
                                                    }}
                                                </Label>
                                                <DatePicker
                                                    id="item-manufactured-at"
                                                    v-model="
                                                        form.manufactured_at
                                                    "
                                                    :aria-invalid="
                                                        Boolean(
                                                            form.errors
                                                                .manufactured_at,
                                                        ) || undefined
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .manufactured_at
                                                    "
                                                />
                                            </div>
                                            <div
                                                class="grid gap-1.5 sm:col-span-3"
                                            >
                                                <Label
                                                    for="item-manufacturer-url"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.manufacturerUrl',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-manufacturer-url"
                                                    v-model="
                                                        form.manufacturer_url
                                                    "
                                                    maxlength="255"
                                                    placeholder="https://"
                                                    @blur="
                                                        form.validate(
                                                            'manufacturer_url',
                                                        )
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .manufacturer_url
                                                    "
                                                />
                                            </div>
                                        </div>

                                        <div
                                            class="flex flex-col gap-2 border-t border-border pt-2"
                                        >
                                            <div
                                                class="flex items-center justify-between gap-2"
                                            >
                                                <Label>
                                                    {{
                                                        t(
                                                            'inventory.form.specsTitle',
                                                        )
                                                    }}
                                                </Label>
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    size="xs"
                                                    @click="
                                                        specsExpanded =
                                                            !specsExpanded
                                                    "
                                                >
                                                    <Plus aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'inventory.form.addSpec',
                                                        )
                                                    }}
                                                </Button>
                                            </div>
                                            <div
                                                v-if="specsExpanded"
                                                class="grid gap-2"
                                            >
                                                <div
                                                    v-for="(
                                                        spec, index
                                                    ) in form.specs"
                                                    :key="index"
                                                    class="grid grid-cols-12 items-center gap-2"
                                                >
                                                    <Input
                                                        v-model="spec.label"
                                                        maxlength="120"
                                                        class="col-span-5"
                                                        :placeholder="
                                                            t(
                                                                'inventory.form.specLabelPlaceholder',
                                                            )
                                                        "
                                                    />
                                                    <Input
                                                        v-model="spec.value"
                                                        maxlength="500"
                                                        class="col-span-6"
                                                        :placeholder="
                                                            t(
                                                                'inventory.form.specValuePlaceholder',
                                                            )
                                                        "
                                                    />
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        class="col-span-1"
                                                        :aria-label="
                                                            t(
                                                                'inventory.form.removeSpec',
                                                            )
                                                        "
                                                        @click="
                                                            removeSpec(index)
                                                        "
                                                    >
                                                        <Trash2
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                </div>
                                                <div
                                                    class="grid grid-cols-12 items-center gap-2"
                                                >
                                                    <Input
                                                        v-model="nextSpec.label"
                                                        maxlength="120"
                                                        class="col-span-5"
                                                        :placeholder="
                                                            t(
                                                                'inventory.form.specLabelPlaceholder',
                                                            )
                                                        "
                                                    />
                                                    <Input
                                                        v-model="nextSpec.value"
                                                        maxlength="500"
                                                        class="col-span-6"
                                                        :placeholder="
                                                            t(
                                                                'inventory.form.specValuePlaceholder',
                                                            )
                                                        "
                                                    />
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon-sm"
                                                        class="col-span-1"
                                                        :aria-label="
                                                            t(
                                                                'inventory.form.addSpec',
                                                            )
                                                        "
                                                        @click="addSpec"
                                                    >
                                                        <Plus
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                </div>
                                                <InputError
                                                    :message="form.errors.specs"
                                                />
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Acquisition -->
                                    <template v-if="key === 'acquisition'">
                                        <div
                                            class="grid grid-cols-1 gap-3 sm:grid-cols-3"
                                        >
                                            <div class="grid gap-1.5">
                                                <Label for="item-acquired-at">
                                                    {{
                                                        t(
                                                            'inventory.form.acquiredAt',
                                                        )
                                                    }}
                                                </Label>
                                                <DatePicker
                                                    id="item-acquired-at"
                                                    v-model="form.acquired_at"
                                                    :aria-invalid="
                                                        Boolean(
                                                            form.errors
                                                                .acquired_at,
                                                        ) || undefined
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors.acquired_at
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-purchase-price"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.purchasePrice',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-purchase-price"
                                                    v-model="
                                                        form.purchase_price_minor
                                                    "
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    @blur="
                                                        form.validate(
                                                            'purchase_price_minor',
                                                        )
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .purchase_price_minor
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label for="item-currency">
                                                    {{
                                                        t(
                                                            'inventory.form.currency',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-currency"
                                                    v-model="form.currency"
                                                    maxlength="3"
                                                    class="uppercase"
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors.currency
                                                    "
                                                />
                                            </div>
                                        </div>

                                        <div
                                            class="grid grid-cols-1 gap-3 sm:grid-cols-3"
                                        >
                                            <div class="grid gap-1.5">
                                                <Label for="item-supplier">
                                                    {{
                                                        t(
                                                            'inventory.form.supplier',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-supplier"
                                                    v-model="form.supplier"
                                                    maxlength="255"
                                                    :placeholder="
                                                        t(
                                                            'inventory.form.supplierPlaceholder',
                                                        )
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors.supplier
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-acquisition-method"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.acquisitionMethod',
                                                        )
                                                    }}
                                                </Label>
                                                <Select
                                                    :model-value="
                                                        form.acquisition_method ||
                                                        NONE_VALUE
                                                    "
                                                    @update:model-value="
                                                        (value) =>
                                                            (form.acquisition_method =
                                                                String(
                                                                    value,
                                                                ) === NONE_VALUE
                                                                    ? ''
                                                                    : String(
                                                                          value,
                                                                      ))
                                                    "
                                                >
                                                    <SelectTrigger
                                                        id="item-acquisition-method"
                                                    >
                                                        <SelectValue
                                                            :placeholder="
                                                                t(
                                                                    'inventory.form.notSpecified',
                                                                )
                                                            "
                                                        />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem
                                                            :value="NONE_VALUE"
                                                        >
                                                            {{
                                                                t(
                                                                    'inventory.form.notSpecified',
                                                                )
                                                            }}
                                                        </SelectItem>
                                                        <SelectItem
                                                            v-for="method in INVENTORY_ACQUISITION_METHODS"
                                                            :key="method"
                                                            :value="method"
                                                        >
                                                            {{
                                                                t(
                                                                    `inventory.acquisitionMethods.${method}`,
                                                                )
                                                            }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .acquisition_method
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-condition-acquisition"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.conditionAtAcquisition',
                                                        )
                                                    }}
                                                </Label>
                                                <Select
                                                    :model-value="
                                                        form.condition_at_acquisition ||
                                                        NONE_VALUE
                                                    "
                                                    @update:model-value="
                                                        (value) =>
                                                            (form.condition_at_acquisition =
                                                                String(
                                                                    value,
                                                                ) === NONE_VALUE
                                                                    ? ''
                                                                    : String(
                                                                          value,
                                                                      ))
                                                    "
                                                >
                                                    <SelectTrigger
                                                        id="item-condition-acquisition"
                                                    >
                                                        <SelectValue
                                                            :placeholder="
                                                                t(
                                                                    'inventory.form.notSpecified',
                                                                )
                                                            "
                                                        />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem
                                                            :value="NONE_VALUE"
                                                        >
                                                            {{
                                                                t(
                                                                    'inventory.form.notSpecified',
                                                                )
                                                            }}
                                                        </SelectItem>
                                                        <SelectItem
                                                            v-for="option in INVENTORY_CONDITION_AT_ACQUISITION"
                                                            :key="option"
                                                            :value="option"
                                                        >
                                                            {{
                                                                t(
                                                                    `inventory.conditionAtAcquisition.${option}`,
                                                                )
                                                            }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .condition_at_acquisition
                                                    "
                                                />
                                            </div>
                                        </div>

                                        <EconomicLinkPicker
                                            v-model="form.economic_link"
                                            :transactions="
                                                acquisitionTransactions
                                            "
                                            :currency="form.currency"
                                            :errors="errors"
                                            :label="
                                                t('inventory.form.economyLink')
                                            "
                                        />
                                    </template>

                                    <!-- Warranties -->
                                    <template v-if="key === 'warranties'">
                                        <ItemWarrantySection
                                            v-if="isEdit && item"
                                            :household-id="household.id"
                                            :item-id="item.id"
                                            :warranties="item.warranties"
                                            :documents="item.documents"
                                            :can-manage="
                                                can.manage_items &&
                                                item.permissions.can_edit
                                            "
                                        />
                                        <template v-else>
                                            <ul
                                                v-if="
                                                    draftWarranties.length > 0
                                                "
                                                class="flex flex-col gap-2"
                                            >
                                                <li
                                                    v-for="(
                                                        warranty, index
                                                    ) in draftWarranties"
                                                    :key="index"
                                                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-start sm:justify-between"
                                                >
                                                    <div class="min-w-0">
                                                        <div
                                                            class="flex flex-wrap items-center gap-2"
                                                        >
                                                            <p
                                                                class="font-label text-label-md text-foreground"
                                                            >
                                                                {{
                                                                    warranty.name
                                                                }}
                                                            </p>
                                                            <span
                                                                class="rounded-full px-2 py-0.5 font-caption text-caption"
                                                                :class="
                                                                    warranty.is_active
                                                                        ? 'bg-accent text-accent-foreground'
                                                                        : 'bg-secondary text-muted-foreground'
                                                                "
                                                            >
                                                                {{
                                                                    warranty.is_active
                                                                        ? t(
                                                                              'inventory.warrantyModal.active',
                                                                          )
                                                                        : t(
                                                                              'inventory.form.inactiveBadge',
                                                                          )
                                                                }}
                                                            </span>
                                                        </div>
                                                        <p
                                                            class="mt-0.5 font-caption text-caption text-muted-foreground"
                                                        >
                                                            <template
                                                                v-if="
                                                                    warranty.provider
                                                                "
                                                            >
                                                                {{
                                                                    warranty.provider
                                                                }}
                                                                ·
                                                            </template>
                                                            {{
                                                                warrantyDateRange(
                                                                    warranty,
                                                                )
                                                            }}
                                                            <template
                                                                v-if="
                                                                    warranty.reminder_days_before >
                                                                    0
                                                                "
                                                            >
                                                                ·
                                                                {{
                                                                    t(
                                                                        'inventory.form.reminderBefore',
                                                                        {
                                                                            days: warranty.reminder_days_before,
                                                                        },
                                                                    )
                                                                }}
                                                            </template>
                                                        </p>
                                                        <p
                                                            v-if="
                                                                warranty.coverage_terms
                                                            "
                                                            class="mt-1 font-body text-body-sm text-muted-foreground"
                                                        >
                                                            {{
                                                                warranty.coverage_terms
                                                            }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="flex shrink-0 items-center gap-1"
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.warrantySection.edit',
                                                                )
                                                            "
                                                            @click="
                                                                openWarrantyModal(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Pencil
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.warrantySection.delete',
                                                                )
                                                            "
                                                            @click="
                                                                removeDraftWarranty(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Trash2
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                    </div>
                                                </li>
                                            </ul>
                                            <p
                                                v-else
                                                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.warrantySection.empty',
                                                    )
                                                }}
                                            </p>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                size="sm"
                                                class="self-start"
                                                @click="openWarrantyModal()"
                                            >
                                                <Plus aria-hidden="true" />
                                                {{
                                                    t(
                                                        'inventory.warrantySection.add',
                                                    )
                                                }}
                                            </Button>
                                        </template>
                                        <ul
                                            v-if="
                                                errorsForPrefixes([
                                                    'warranties',
                                                ]).length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in errorsForPrefixes(
                                                    ['warranties'],
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>

                                    <!-- Installation -->
                                    <template v-if="key === 'installation'">
                                        <div
                                            class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                        >
                                            <div class="grid gap-1.5">
                                                <Label for="item-installed-at">
                                                    {{
                                                        t(
                                                            'inventory.form.installedAt',
                                                        )
                                                    }}
                                                </Label>
                                                <DatePicker
                                                    id="item-installed-at"
                                                    v-model="form.installed_at"
                                                    :aria-invalid="
                                                        Boolean(
                                                            form.errors
                                                                .installed_at,
                                                        ) || undefined
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors.installed_at
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-commissioned-at"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.commissionedAt',
                                                        )
                                                    }}
                                                </Label>
                                                <DatePicker
                                                    id="item-commissioned-at"
                                                    v-model="
                                                        form.commissioned_at
                                                    "
                                                    :min="
                                                        form.installed_at ||
                                                        undefined
                                                    "
                                                    :aria-invalid="
                                                        Boolean(
                                                            form.errors
                                                                .commissioned_at,
                                                        ) || undefined
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .commissioned_at
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-installer-name"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.installerName',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-installer-name"
                                                    v-model="
                                                        form.installer_name
                                                    "
                                                    maxlength="255"
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .installer_name
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-1.5">
                                                <Label
                                                    for="item-installation-cost"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.installationCost',
                                                        )
                                                    }}
                                                </Label>
                                                <Input
                                                    id="item-installation-cost"
                                                    v-model="
                                                        form.installation_cost_minor
                                                    "
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    @blur="
                                                        form.validate(
                                                            'installation_cost_minor',
                                                        )
                                                    "
                                                />
                                                <InputError
                                                    :message="
                                                        form.errors
                                                            .installation_cost_minor
                                                    "
                                                />
                                            </div>
                                        </div>
                                        <EconomicLinkPicker
                                            v-model="form.installation_link"
                                            :transactions="
                                                installationTransactions
                                            "
                                            :currency="form.currency"
                                            :errors="errors"
                                            field-name="installation_economic_transaction_id"
                                            new-expense-prefix="installation_new_expense"
                                            :label="
                                                t(
                                                    'inventory.form.installationEconomyLink',
                                                )
                                            "
                                        />
                                    </template>

                                    <!-- Documents -->
                                    <template v-if="key === 'documents'">
                                        <ItemDocumentsPanel
                                            v-if="isEdit && item"
                                            :household-id="household.id"
                                            :item-id="item.id"
                                            :documents="item.documents"
                                            :linkable-documents="
                                                linkable_documents ?? []
                                            "
                                            :can-manage="
                                                can.manage_items &&
                                                item.permissions
                                                    .can_manage_documents
                                            "
                                        />
                                        <template v-else>
                                            <input
                                                ref="pendingDocumentInput"
                                                type="file"
                                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                                multiple
                                                class="sr-only"
                                                @change="
                                                    onDocumentFilesSelected
                                                "
                                            />
                                            <div
                                                class="flex flex-col gap-3 rounded-lg border-2 border-dashed border-border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <button
                                                    type="button"
                                                    class="flex min-w-0 items-center gap-3 text-left"
                                                    @click="
                                                        pendingDocumentInput?.click()
                                                    "
                                                >
                                                    <span
                                                        class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                                    >
                                                        <UploadCloud
                                                            class="size-5"
                                                            aria-hidden="true"
                                                        />
                                                    </span>
                                                    <span class="min-w-0">
                                                        <span
                                                            class="block font-label text-label-md text-foreground"
                                                        >
                                                            {{
                                                                t(
                                                                    'inventory.form.documentsDropTitle',
                                                                )
                                                            }}
                                                        </span>
                                                        <span
                                                            class="block font-caption text-caption text-muted-foreground"
                                                        >
                                                            {{
                                                                t(
                                                                    'inventory.documents.uploadHint',
                                                                )
                                                            }}
                                                        </span>
                                                    </span>
                                                </button>
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    size="sm"
                                                    class="shrink-0"
                                                    @click="
                                                        linkDocumentModalOpen = true
                                                    "
                                                >
                                                    <Link2 aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'inventory.documents.linkExisting',
                                                        )
                                                    }}
                                                </Button>
                                            </div>

                                            <ul
                                                v-if="
                                                    pendingDocuments.length > 0
                                                "
                                                class="grid gap-2"
                                            >
                                                <li
                                                    v-for="(
                                                        document, index
                                                    ) in pendingDocuments"
                                                    :key="index"
                                                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-center"
                                                >
                                                    <span
                                                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                                    >
                                                        <FileText
                                                            class="size-4"
                                                            aria-hidden="true"
                                                        />
                                                    </span>
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="truncate font-label text-label-md text-foreground"
                                                        >
                                                            {{
                                                                document.file
                                                                    .name
                                                            }}
                                                        </p>
                                                        <p
                                                            class="font-caption text-caption text-muted-foreground"
                                                        >
                                                            {{
                                                                formatBytes(
                                                                    document
                                                                        .file
                                                                        .size,
                                                                )
                                                            }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="grid gap-2 sm:w-72 sm:grid-cols-2"
                                                    >
                                                        <Select
                                                            :model-value="
                                                                document.kind
                                                            "
                                                            @update:model-value="
                                                                (value) =>
                                                                    updatePendingDocumentKind(
                                                                        index,
                                                                        String(
                                                                            value,
                                                                        ),
                                                                    )
                                                            "
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <SelectItem
                                                                    v-for="kind in INVENTORY_DOCUMENT_KINDS"
                                                                    :key="kind"
                                                                    :value="
                                                                        kind
                                                                    "
                                                                >
                                                                    {{
                                                                        t(
                                                                            `inventory.documentKinds.${kind}`,
                                                                        )
                                                                    }}
                                                                </SelectItem>
                                                            </SelectContent>
                                                        </Select>
                                                        <Input
                                                            :model-value="
                                                                document.title
                                                            "
                                                            maxlength="255"
                                                            :placeholder="
                                                                t(
                                                                    'inventory.documents.titlePlaceholder',
                                                                )
                                                            "
                                                            @update:model-value="
                                                                (value) =>
                                                                    updatePendingDocumentTitle(
                                                                        index,
                                                                        String(
                                                                            value,
                                                                        ),
                                                                    )
                                                            "
                                                        />
                                                    </div>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        :aria-label="
                                                            t(
                                                                'inventory.documents.delete',
                                                            )
                                                        "
                                                        @click="
                                                            removePendingDocument(
                                                                index,
                                                            )
                                                        "
                                                    >
                                                        <Trash2
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                </li>
                                            </ul>

                                            <ul
                                                v-if="
                                                    draftLinkedDocuments.length >
                                                    0
                                                "
                                                class="grid gap-2 sm:grid-cols-2"
                                            >
                                                <li
                                                    v-for="(
                                                        document, index
                                                    ) in draftLinkedDocuments"
                                                    :key="`${document.linked_document_type}:${document.linked_document_id}`"
                                                    class="flex items-center gap-2 rounded-md border border-border bg-card p-3"
                                                >
                                                    <span
                                                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                                                    >
                                                        <FileText
                                                            class="size-4"
                                                            aria-hidden="true"
                                                        />
                                                    </span>
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="truncate font-label text-label-md text-foreground"
                                                        >
                                                            {{
                                                                linkedDocumentTitle(
                                                                    document,
                                                                )
                                                            }}
                                                        </p>
                                                        <p
                                                            class="truncate font-caption text-caption text-muted-foreground"
                                                        >
                                                            {{
                                                                t(
                                                                    `inventory.documentKinds.${document.kind}`,
                                                                )
                                                            }}
                                                            <template
                                                                v-if="
                                                                    linkedDocumentSubtitle(
                                                                        document,
                                                                    )
                                                                "
                                                            >
                                                                ·
                                                                {{
                                                                    linkedDocumentSubtitle(
                                                                        document,
                                                                    )
                                                                }}
                                                            </template>
                                                            ·
                                                            {{
                                                                t(
                                                                    'inventory.documents.linkedBadge',
                                                                )
                                                            }}
                                                        </p>
                                                    </div>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        :aria-label="
                                                            t(
                                                                'inventory.form.removeLinkedDocument',
                                                            )
                                                        "
                                                        @click="
                                                            removeDraftLinkedDocument(
                                                                index,
                                                            )
                                                        "
                                                    >
                                                        <Trash2
                                                            aria-hidden="true"
                                                        />
                                                    </Button>
                                                </li>
                                            </ul>

                                            <p
                                                v-if="
                                                    pendingDocuments.length ===
                                                        0 &&
                                                    draftLinkedDocuments.length ===
                                                        0
                                                "
                                                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.documents.empty',
                                                    )
                                                }}
                                            </p>
                                        </template>
                                        <InputError
                                            :message="
                                                documentLocalError ?? undefined
                                            "
                                        />
                                        <ul
                                            v-if="
                                                errorsForPrefixes([
                                                    'documents',
                                                    'document_meta',
                                                    'linked_documents',
                                                ]).length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in errorsForPrefixes(
                                                    [
                                                        'documents',
                                                        'document_meta',
                                                        'linked_documents',
                                                    ],
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>

                                    <!-- Maintenance -->
                                    <template v-if="key === 'maintenance'">
                                        <ItemMaintenanceSection
                                            v-if="isEdit && item"
                                            :household-id="household.id"
                                            :item-id="item.id"
                                            :tasks="item.maintenance_tasks"
                                            :logs="item.maintenance_logs"
                                            :members="members"
                                            :transactions="
                                                economic_transactions
                                            "
                                            :currency="item.currency ?? 'EUR'"
                                            :can-manage="
                                                can.manage_items &&
                                                item.permissions
                                                    .can_manage_maintenance
                                            "
                                            :can-complete="
                                                can.manage_items &&
                                                item.permissions
                                                    .can_manage_maintenance
                                            "
                                        />
                                        <template v-else>
                                            <ul
                                                v-if="
                                                    draftMaintenanceTasks.length >
                                                    0
                                                "
                                                class="flex flex-col gap-2"
                                            >
                                                <li
                                                    v-for="(
                                                        task, index
                                                    ) in draftMaintenanceTasks"
                                                    :key="index"
                                                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-start sm:justify-between"
                                                >
                                                    <div class="min-w-0">
                                                        <div
                                                            class="flex flex-wrap items-center gap-2"
                                                        >
                                                            <p
                                                                class="font-label text-label-md text-foreground"
                                                            >
                                                                {{ task.name }}
                                                            </p>
                                                            <span
                                                                class="rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                                            >
                                                                {{
                                                                    t(
                                                                        'inventory.form.configuredBadge',
                                                                    )
                                                                }}
                                                            </span>
                                                        </div>
                                                        <p
                                                            class="mt-0.5 font-caption text-caption text-muted-foreground"
                                                        >
                                                            {{
                                                                maintenanceFrequencyLabel(
                                                                    task,
                                                                )
                                                            }}
                                                            <template
                                                                v-if="
                                                                    task.next_due_at
                                                                "
                                                            >
                                                                ·
                                                                {{
                                                                    t(
                                                                        'inventory.maintenanceSection.nextDue',
                                                                        {
                                                                            date: formatDate(
                                                                                task.next_due_at,
                                                                                locale,
                                                                            ),
                                                                        },
                                                                    )
                                                                }}
                                                            </template>
                                                            ·
                                                            {{
                                                                memberLabel(
                                                                    task.responsible_member_id,
                                                                )
                                                            }}
                                                        </p>
                                                        <p
                                                            v-if="task.notes"
                                                            class="mt-1 font-body text-body-sm text-muted-foreground"
                                                        >
                                                            {{ task.notes }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="flex shrink-0 items-center gap-1"
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.maintenanceSection.editTask',
                                                                )
                                                            "
                                                            @click="
                                                                openMaintenanceModal(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Pencil
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.maintenanceSection.deleteTask',
                                                                )
                                                            "
                                                            @click="
                                                                removeDraftTask(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Trash2
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                    </div>
                                                </li>
                                            </ul>
                                            <p
                                                v-else
                                                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.maintenanceSection.emptyTasks',
                                                    )
                                                }}
                                            </p>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                size="sm"
                                                class="self-start"
                                                @click="openMaintenanceModal()"
                                            >
                                                <Plus aria-hidden="true" />
                                                {{
                                                    t(
                                                        'inventory.maintenanceSection.addTask',
                                                    )
                                                }}
                                            </Button>
                                        </template>
                                        <ul
                                            v-if="
                                                errorsForPrefixes([
                                                    'maintenance_tasks',
                                                ]).length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in errorsForPrefixes(
                                                    ['maintenance_tasks'],
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>

                                    <!-- Components -->
                                    <template v-if="key === 'components'">
                                        <ItemRelationsBlock
                                            v-if="isEdit && item"
                                            :household-id="household.id"
                                            :item-id="item.id"
                                            :relations="item.relations"
                                            :items="items"
                                            :categories="categories"
                                            :locations="locations"
                                            mode="component"
                                            :can-manage="can.manage_items"
                                        />
                                        <template v-else>
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    size="sm"
                                                    @click="
                                                        openRelationModal(
                                                            'component',
                                                        )
                                                    "
                                                >
                                                    <Link2 aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'inventory.relations.linkExisting',
                                                        )
                                                    }}
                                                </Button>
                                                <p
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.deferredCreateLinkedHint',
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                            <p
                                                v-if="
                                                    draftRelationsForMode(
                                                        'component',
                                                    ).length === 0
                                                "
                                                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.relations.emptyComponents',
                                                    )
                                                }}
                                            </p>
                                            <ul v-else class="grid gap-2">
                                                <li
                                                    v-for="{
                                                        relation,
                                                        index,
                                                    } in draftRelationsForMode(
                                                        'component',
                                                    )"
                                                    :key="index"
                                                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div class="min-w-0">
                                                        <div
                                                            class="flex flex-wrap items-center gap-2"
                                                        >
                                                            <p
                                                                class="font-label text-label-md text-foreground"
                                                            >
                                                                {{
                                                                    relationItem(
                                                                        relation.related_item_id,
                                                                    )?.name ??
                                                                    t(
                                                                        'inventory.relations.unknownItem',
                                                                    )
                                                                }}
                                                            </p>
                                                            <Badge
                                                                variant="secondary"
                                                            >
                                                                {{
                                                                    t(
                                                                        `inventory.relationTypes.${relation.type}`,
                                                                    )
                                                                }}
                                                            </Badge>
                                                        </div>
                                                        <p
                                                            class="mt-0.5 font-caption text-caption text-muted-foreground"
                                                        >
                                                            <template
                                                                v-if="
                                                                    relationItem(
                                                                        relation.related_item_id,
                                                                    )
                                                                "
                                                            >
                                                                {{
                                                                    relationItem(
                                                                        relation.related_item_id,
                                                                    )?.code
                                                                }}
                                                                ·
                                                            </template>
                                                            {{
                                                                formatQuantity(
                                                                    numberOf(
                                                                        relation.quantity,
                                                                    ),
                                                                )
                                                            }}
                                                            {{
                                                                t(
                                                                    'inventory.relations.unitsShort',
                                                                )
                                                            }}
                                                        </p>
                                                        <p
                                                            v-if="
                                                                relation.notes
                                                            "
                                                            class="mt-1 font-body text-body-sm text-muted-foreground"
                                                        >
                                                            {{ relation.notes }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="flex shrink-0 items-center gap-1"
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.relations.edit',
                                                                )
                                                            "
                                                            @click="
                                                                openRelationModal(
                                                                    'component',
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Pencil
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.relations.remove',
                                                                )
                                                            "
                                                            @click="
                                                                removeDraftRelation(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Trash2
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                    </div>
                                                </li>
                                            </ul>
                                        </template>
                                        <ul
                                            v-if="
                                                relationErrorsFor('component')
                                                    .length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in relationErrorsFor(
                                                    'component',
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>

                                    <!-- Consumables -->
                                    <template v-if="key === 'consumables'">
                                        <ItemRelationsBlock
                                            v-if="isEdit && item"
                                            :household-id="household.id"
                                            :item-id="item.id"
                                            :relations="item.relations"
                                            :items="items"
                                            :categories="categories"
                                            :locations="locations"
                                            mode="consumable"
                                            :can-manage="can.manage_items"
                                        />
                                        <template v-else>
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    size="sm"
                                                    @click="
                                                        openRelationModal(
                                                            'consumable',
                                                        )
                                                    "
                                                >
                                                    <Link2 aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'inventory.relations.linkExisting',
                                                        )
                                                    }}
                                                </Button>
                                                <p
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.form.deferredCreateLinkedHint',
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                            <p
                                                v-if="
                                                    draftRelationsForMode(
                                                        'consumable',
                                                    ).length === 0
                                                "
                                                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.relations.emptyConsumables',
                                                    )
                                                }}
                                            </p>
                                            <ul v-else class="grid gap-2">
                                                <li
                                                    v-for="{
                                                        relation,
                                                        index,
                                                    } in draftRelationsForMode(
                                                        'consumable',
                                                    )"
                                                    :key="index"
                                                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div class="min-w-0">
                                                        <div
                                                            class="flex flex-wrap items-center gap-2"
                                                        >
                                                            <p
                                                                class="font-label text-label-md text-foreground"
                                                            >
                                                                {{
                                                                    relationItem(
                                                                        relation.related_item_id,
                                                                    )?.name ??
                                                                    t(
                                                                        'inventory.relations.unknownItem',
                                                                    )
                                                                }}
                                                            </p>
                                                            <Badge
                                                                variant="secondary"
                                                            >
                                                                {{
                                                                    t(
                                                                        `inventory.relationTypes.${relation.type}`,
                                                                    )
                                                                }}
                                                            </Badge>
                                                        </div>
                                                        <p
                                                            class="mt-0.5 font-caption text-caption text-muted-foreground"
                                                        >
                                                            <template
                                                                v-if="
                                                                    relationItem(
                                                                        relation.related_item_id,
                                                                    )
                                                                "
                                                            >
                                                                {{
                                                                    t(
                                                                        'inventory.relations.available',
                                                                        {
                                                                            stock: formatQuantity(
                                                                                numberOf(
                                                                                    relationItem(
                                                                                        relation.related_item_id,
                                                                                    )
                                                                                        ?.total_stock,
                                                                                ),
                                                                            ),
                                                                        },
                                                                    )
                                                                }}
                                                                ·
                                                            </template>
                                                            {{
                                                                t(
                                                                    `inventory.relationTypes.${relation.type}`,
                                                                )
                                                            }}
                                                            <template
                                                                v-if="
                                                                    relation.replacement_interval_days
                                                                "
                                                            >
                                                                ·
                                                                {{
                                                                    t(
                                                                        'inventory.relations.replacementEvery',
                                                                        {
                                                                            days: relation.replacement_interval_days,
                                                                        },
                                                                    )
                                                                }}
                                                            </template>
                                                        </p>
                                                        <p
                                                            v-if="
                                                                relation.notes
                                                            "
                                                            class="mt-1 font-body text-body-sm text-muted-foreground"
                                                        >
                                                            {{ relation.notes }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="flex shrink-0 items-center gap-1"
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.relations.edit',
                                                                )
                                                            "
                                                            @click="
                                                                openRelationModal(
                                                                    'consumable',
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Pencil
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            :aria-label="
                                                                t(
                                                                    'inventory.relations.remove',
                                                                )
                                                            "
                                                            @click="
                                                                removeDraftRelation(
                                                                    index,
                                                                )
                                                            "
                                                        >
                                                            <Trash2
                                                                aria-hidden="true"
                                                            />
                                                        </Button>
                                                    </div>
                                                </li>
                                            </ul>
                                        </template>
                                        <ul
                                            v-if="
                                                relationErrorsFor('consumable')
                                                    .length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in relationErrorsFor(
                                                    'consumable',
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>

                                    <!-- Restock -->
                                    <template v-if="key === 'restock'">
                                        <template v-if="isEdit && item">
                                            <div
                                                v-if="restockRule"
                                                class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
                                            >
                                                <p
                                                    class="font-label text-label-md text-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.restockSummary.active',
                                                        )
                                                    }}
                                                </p>
                                                <p
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.restockSummary.summary',
                                                            {
                                                                min: numberOf(
                                                                    restockRule.min_quantity,
                                                                ),
                                                                target:
                                                                    restockRule.target_quantity !==
                                                                    null
                                                                        ? numberOf(
                                                                              restockRule.target_quantity,
                                                                          )
                                                                        : '—',
                                                                threshold:
                                                                    restockRule.warning_threshold !==
                                                                    null
                                                                        ? numberOf(
                                                                              restockRule.warning_threshold,
                                                                          )
                                                                        : '—',
                                                            },
                                                        )
                                                    }}
                                                    <template
                                                        v-if="
                                                            restockRule.default_shopping_list
                                                        "
                                                    >
                                                        ·
                                                        {{
                                                            restockRule
                                                                .default_shopping_list
                                                                .name
                                                        }}
                                                    </template>
                                                </p>
                                            </div>
                                            <p
                                                v-else
                                                class="rounded-md border border-border px-3 py-2.5 font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.restockSummary.inactive',
                                                    )
                                                }}
                                            </p>
                                            <div>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        !can.manage_items ||
                                                        !item.permissions
                                                            .can_edit
                                                    "
                                                    @click="
                                                        restockModalOpen = true
                                                    "
                                                >
                                                    {{
                                                        restockRule
                                                            ? t(
                                                                  'inventory.restockSummary.edit',
                                                              )
                                                            : t(
                                                                  'inventory.restockSummary.configure',
                                                              )
                                                    }}
                                                </Button>
                                            </div>
                                        </template>
                                        <template v-else>
                                            <div
                                                v-if="draftRestockRule"
                                                class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
                                            >
                                                <p
                                                    class="font-label text-label-md text-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.restockSummary.active',
                                                        )
                                                    }}
                                                </p>
                                                <p
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{ draftRestockSummary }}
                                                </p>
                                            </div>
                                            <p
                                                v-else
                                                class="rounded-md border border-border px-3 py-2.5 font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'inventory.restockSummary.inactive',
                                                    )
                                                }}
                                            </p>
                                            <div>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        !can.manage_items
                                                    "
                                                    @click="
                                                        restockModalOpen = true
                                                    "
                                                >
                                                    {{
                                                        draftRestockRule
                                                            ? t(
                                                                  'inventory.restockSummary.edit',
                                                              )
                                                            : t(
                                                                  'inventory.restockSummary.configure',
                                                              )
                                                    }}
                                                </Button>
                                            </div>
                                        </template>
                                        <ul
                                            v-if="
                                                errorsForPrefixes([
                                                    'restock_rule',
                                                ]).length > 0
                                            "
                                            class="flex flex-col gap-1"
                                        >
                                            <li
                                                v-for="entry in errorsForPrefixes(
                                                    ['restock_rule'],
                                                )"
                                                :key="entry.key"
                                                class="font-caption text-caption text-destructive"
                                            >
                                                {{ entry.label }}:
                                                {{ entry.message }}
                                            </li>
                                        </ul>
                                    </template>
                                </div>
                            </article>
                        </div>

                        <div
                            v-if="inactiveBlockKeys.length > 0"
                            class="flex flex-col gap-2 rounded-lg border border-dashed border-border bg-background p-4"
                        >
                            <p class="font-label text-label-md text-foreground">
                                {{ t('inventory.form.addBlockTitle') }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="key in inactiveBlockKeys"
                                    :key="key"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1.5 font-caption text-caption text-foreground transition-colors hover:bg-secondary"
                                    :data-test="`item-block-toggle-${key}`"
                                    @click="toggleBlock(key)"
                                >
                                    <Plus
                                        class="size-3.5 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ blockLabel(key) }}
                                </button>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="sticky top-4 col-span-4 flex flex-col gap-5">
                    <!-- Fotografías -->
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('inventory.form.blocks.photos.title') }}
                        </h2>
                        <ItemPhotosPanel
                            v-if="isEdit && item"
                            :household-id="household.id"
                            :item-id="item.id"
                            :photos="item.photos"
                            :can-manage="
                                can.manage_items && item.permissions.can_edit
                            "
                        />
                        <template v-else>
                            <input
                                ref="photoInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                class="sr-only"
                                data-test="item-photo-input"
                                @change="onPhotoFilesSelected"
                            />
                            <template v-if="pendingPhotos.length > 0">
                                <div
                                    class="relative overflow-hidden rounded-lg border border-border bg-secondary/30"
                                >
                                    <img
                                        :src="pendingPhotos[0]?.previewUrl"
                                        :alt="t('inventory.photos.photoAlt')"
                                        class="aspect-video w-full object-cover"
                                    />
                                    <Badge
                                        class="absolute top-2 left-2"
                                        variant="secondary"
                                    >
                                        {{ t('inventory.photos.primary') }}
                                    </Badge>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="icon-sm"
                                        class="absolute right-2 bottom-2"
                                        :aria-label="
                                            t('inventory.photos.delete')
                                        "
                                        @click="removePendingPhoto(0)"
                                    >
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                </div>
                                <div
                                    v-if="pendingPhotos.length > 1"
                                    class="grid grid-cols-3 gap-2"
                                >
                                    <div
                                        v-for="(
                                            photo, index
                                        ) in pendingPhotos.slice(1)"
                                        :key="photo.previewUrl"
                                        class="group relative overflow-hidden rounded-md border border-border bg-secondary/30"
                                    >
                                        <img
                                            :src="photo.previewUrl"
                                            :alt="
                                                t('inventory.photos.photoAlt')
                                            "
                                            class="aspect-square w-full object-cover"
                                        />
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            size="icon-sm"
                                            class="absolute right-1 bottom-1 opacity-0 transition-opacity group-hover:opacity-100"
                                            :aria-label="
                                                t('inventory.photos.delete')
                                            "
                                            @click="
                                                removePendingPhoto(index + 1)
                                            "
                                        >
                                            <Trash2 aria-hidden="true" />
                                        </Button>
                                    </div>
                                </div>
                            </template>
                            <button
                                type="button"
                                class="flex h-11 items-center justify-center gap-2 rounded-md border border-dashed border-border bg-background px-4 font-label text-label-md text-muted-foreground hover:bg-secondary"
                                data-test="item-photo-add"
                                @click="photoInput?.click()"
                            >
                                <Camera
                                    class="size-4 text-primary"
                                    aria-hidden="true"
                                />
                                <span>{{
                                    t('inventory.form.addPhotography')
                                }}</span>
                            </button>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.form.photosHint') }}
                            </p>
                            <InputError
                                :message="photoLocalError ?? undefined"
                            />
                            <ul
                                v-if="errorsForPrefixes(['photos']).length > 0"
                                class="flex flex-col gap-1"
                            >
                                <li
                                    v-for="entry in errorsForPrefixes([
                                        'photos',
                                    ])"
                                    :key="entry.key"
                                    class="font-caption text-caption text-destructive"
                                >
                                    {{ entry.label }}: {{ entry.message }}
                                </li>
                            </ul>
                        </template>
                    </section>

                    <!-- Inventario unificado -->
                    <section
                        class="flex flex-col gap-2.5 rounded-lg border border-border bg-card p-5"
                    >
                        <div class="flex items-center gap-2">
                            <Info
                                class="size-4 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <p class="font-label text-label-md text-foreground">
                                {{ t('inventory.form.unifiedTitle') }}
                            </p>
                        </div>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.form.unifiedDescription') }}
                        </p>
                    </section>

                    <!-- Actions -->
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                    >
                        <Button
                            type="button"
                            class="h-11 w-full"
                            :disabled="
                                form.processing ||
                                !can.manage_items ||
                                isArchived
                            "
                            data-test="item-save"
                            @click="submit"
                        >
                            <Check aria-hidden="true" />
                            {{
                                form.processing
                                    ? t('inventory.form.saving')
                                    : t('inventory.form.save')
                            }}
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            class="h-10 w-full"
                            as-child
                        >
                            <Link :href="cancelUrl">
                                {{ t('inventory.form.cancel') }}
                            </Link>
                        </Button>
                    </section>
                </aside>
            </div>
        </main>

        <BarcodeScanModal
            v-model:open="barcodeScanOpen"
            @scanned="onBarcodeScanned"
        />

        <ItemLocationPickerModal
            :open="locationPickerOpen"
            :locations="locations"
            :model-value="form.location_id || null"
            @update:open="locationPickerOpen = $event"
            @update:model-value="(value) => (form.location_id = value ?? '')"
        />

        <WarrantyModal
            v-if="!isEdit"
            v-model:open="warrantyModalOpen"
            :household-id="household.id"
            :item-id="item?.id ?? ''"
            :warranty="null"
            :documents="[]"
            draft
            :draft-value="editingWarrantyDraft"
            @draft-saved="onWarrantyDraftSaved"
        />

        <MaintenanceTaskModal
            v-if="!isEdit"
            v-model:open="maintenanceModalOpen"
            :household-id="household.id"
            :item-id="item?.id ?? ''"
            :task="null"
            :members="members"
            draft
            :draft-value="editingTaskDraft"
            @draft-saved="onMaintenanceDraftSaved"
        />

        <RelationLinkModal
            v-if="!isEdit"
            v-model:open="relationModalOpen"
            :household-id="household.id"
            :item-id="item?.id ?? null"
            :items="items"
            :mode="relationMode"
            draft
            :draft-value="editingRelationDraft"
            @draft-saved="onRelationDraftSaved"
        />

        <LinkExistingDocumentModal
            v-if="!isEdit"
            v-model:open="linkDocumentModalOpen"
            :household-id="household.id"
            :item-id="item?.id ?? null"
            :candidates="linkable_documents ?? []"
            :existing-keys="linkedDocumentKeys"
            draft
            @draft-selected="onLinkedDocumentSelected"
        />

        <RestockRuleModal
            v-model:open="restockModalOpen"
            :household-id="household.id"
            :item-id="item?.id ?? null"
            :rule="isEdit ? restockRule : null"
            :draft="!isEdit"
            :draft-value="!isEdit ? draftRestockRule : null"
            :shopping-lists="shopping_lists"
            :current-stock="restockModalStock"
            :unit-label="restockModalUnitLabel"
            @draft-saved="onRestockDraftSaved"
            @draft-deleted="draftRestockRule = null"
        />
    </div>
</template>
