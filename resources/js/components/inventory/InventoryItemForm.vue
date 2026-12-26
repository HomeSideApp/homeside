<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronUp,
    MapPin,
    Plus,
    Save,
    Sparkles,
    Tag,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import EconomicLinkPicker from '@/components/inventory/EconomicLinkPicker.vue';
import ItemDocumentsPanel from '@/components/inventory/ItemDocumentsPanel.vue';
import ItemLocationPickerModal from '@/components/inventory/ItemLocationPickerModal.vue';
import ItemMaintenanceSection from '@/components/inventory/ItemMaintenanceSection.vue';
import ItemPhotosPanel from '@/components/inventory/ItemPhotosPanel.vue';
import ItemRelationsBlock from '@/components/inventory/ItemRelationsBlock.vue';
import ItemWarrantySection from '@/components/inventory/ItemWarrantySection.vue';
import RestockRuleModal from '@/components/inventory/RestockRuleModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
    dateInputValue,
    INVENTORY_ACQUISITION_METHODS,
    INVENTORY_CONDITIONS,
    INVENTORY_CONDITION_AT_ACQUISITION,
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
    InventoryLocation,
    InventoryMember,
    InventoryShoppingList,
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

const { t } = useI18n();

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

const BLOCK_KEYS = [
    'technical',
    'acquisition',
    'warranties',
    'installation',
    'documents',
    'maintenance',
    'components',
    'consumables',
    'restock',
    'photos',
] as const;

type BlockKey = (typeof BLOCK_KEYS)[number];

const selectedCategory = computed(
    () =>
        props.categories.find((category) => category.id === form.category_id) ??
        null,
);

const suggestedKind = computed(() => selectedCategory.value?.kind ?? 'object');
const suggestedBlocks = computed<readonly string[]>(
    () =>
        INVENTORY_SUGGESTED_BLOCKS[suggestedKind.value] ?? [
            'technical',
            'acquisition',
        ],
);
const allSuggestedActive = computed(() =>
    suggestedBlocks.value.every((key) => blockState.value[key] === true),
);
const activeBlocksCount = computed(
    () => BLOCK_KEYS.filter((key) => blockState.value[key]).length,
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

function blockLabel(key: BlockKey): string {
    return t(`inventory.form.blocks.${key}.title`);
}

function blockDescription(key: BlockKey): string {
    return t(`inventory.form.blocks.${key}.description`);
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

        if (!isEdit.value || data.location_id !== initialLocationId.value) {
            return { ...payload, location_id: data.location_id || null };
        }

        return payload;
    });
}

configureTransform();

function submit(): void {
    form.clearErrors();
    configureTransform();

    const options = {
        preserveScroll: true,
    };

    if (isEdit.value) {
        form.put(updateUrl.value, options);

        return;
    }

    form.post(storeUrl.value, options);
}

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);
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
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:px-8"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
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
                        <span>/</span>
                        <span class="text-foreground">
                            {{
                                isEdit
                                    ? t('inventory.form.editBreadcrumb')
                                    : t('inventory.form.createBreadcrumb')
                            }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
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
                <div class="flex shrink-0 items-center gap-2">
                    <Button type="button" variant="outline" as-child>
                        <Link :href="cancelUrl">
                            {{ t('inventory.form.cancel') }}
                        </Link>
                    </Button>
                    <Button
                        type="button"
                        :disabled="
                            form.processing || !can.manage_items || isArchived
                        "
                        data-test="item-save"
                        @click="submit"
                    >
                        <Save aria-hidden="true" />
                        {{
                            form.processing
                                ? t('inventory.form.saving')
                                : t('inventory.form.save')
                        }}
                    </Button>
                </div>
            </div>

            <div
                v-if="item && item.lifecycle_status === 'archived'"
                class="rounded-md border border-warning/40 bg-warning/10 px-3 py-2.5 font-body text-body-sm text-foreground"
            >
                {{ t('inventory.form.archivedBanner') }}
            </div>
        </header>

        <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
            <!-- Datos básicos -->
            <section
                class="flex flex-col gap-5 rounded-lg border border-border bg-card p-4 sm:p-5"
            >
                <div>
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('inventory.form.basicTitle') }}
                    </h2>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.form.basicDescription') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="item-name">
                            {{ t('inventory.form.name') }} *
                        </Label>
                        <Input
                            id="item-name"
                            v-model="form.name"
                            maxlength="255"
                            :placeholder="t('inventory.form.namePlaceholder')"
                            :aria-invalid="
                                Boolean(form.errors.name) || undefined
                            "
                            @blur="form.validate('name')"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="item-category">
                            {{ t('inventory.form.category') }} *
                        </Label>
                        <Select
                            :model-value="form.category_id"
                            @update:model-value="
                                (value) => onCategoryChange(String(value))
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
                                        t('inventory.form.categoryPlaceholder')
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
                        <InputError :message="form.errors.category_id" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="item-description">
                        {{ t('inventory.form.description') }}
                    </Label>
                    <Textarea
                        id="item-description"
                        v-model="form.description"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('inventory.form.descriptionPlaceholder')
                        "
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="grid gap-1.5">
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
                                    {{ t(`inventory.conditions.${condition}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.condition" />
                    </div>
                    <div class="grid gap-1.5">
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
                                Boolean(form.errors.quantity) || undefined
                            "
                            @blur="form.validate('quantity')"
                        />
                        <InputError :message="form.errors.quantity" />
                    </div>
                    <div class="grid gap-1.5">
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
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label>{{ t('inventory.form.location') }}</Label>
                        <button
                            type="button"
                            class="flex items-center justify-between gap-2 rounded-md border border-border bg-background px-3 py-2 text-left font-body text-body-sm text-foreground hover:bg-secondary/40"
                            data-test="item-location-button"
                            @click="locationPickerOpen = true"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <MapPin
                                    class="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span class="truncate">
                                    {{ selectedLocationLabel }}
                                </span>
                            </span>
                            <span
                                class="shrink-0 font-caption text-caption text-primary"
                            >
                                {{ t('inventory.form.chooseLocation') }}
                            </span>
                        </button>
                        <InputError :message="form.errors.location_id" />
                        <p
                            v-if="hasMultipleLotLocations"
                            class="font-caption text-caption text-muted-foreground"
                            data-test="item-multi-location-hint"
                        >
                            {{ t('inventory.form.multiLocationHint') }}
                        </p>
                    </div>
                    <div class="grid gap-1.5">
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
                                    {{ t('inventory.form.ownerHousehold') }}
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
                        <InputError :message="form.errors.owner_member_id" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="item-tags">
                        {{ t('inventory.form.tags') }}
                    </Label>
                    <div
                        class="flex min-h-10 flex-wrap items-center gap-1.5 rounded-md border border-border bg-background px-2 py-1.5"
                    >
                        <Badge
                            v-for="tag in form.tags"
                            :key="tag"
                            variant="secondary"
                            class="gap-1"
                        >
                            <Tag class="size-3" aria-hidden="true" />
                            {{ tag }}
                            <button
                                type="button"
                                class="rounded-full hover:text-destructive"
                                :aria-label="
                                    t('inventory.form.removeTag', { tag })
                                "
                                @click="removeTag(tag)"
                            >
                                <X class="size-3" aria-hidden="true" />
                            </button>
                        </Badge>
                        <input
                            id="item-tags"
                            v-model="tagInput"
                            class="min-w-24 flex-1 bg-transparent px-1 py-1 font-body text-body-sm text-foreground outline-none"
                            :placeholder="t('inventory.form.tagsPlaceholder')"
                            @keydown.enter.prevent="addTag"
                            @blur="addTag"
                        />
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.form.tagsHint') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="item-barcode">
                            {{ t('inventory.form.barcode') }}
                        </Label>
                        <Input
                            id="item-barcode"
                            v-model="form.barcode"
                            maxlength="255"
                            :placeholder="
                                t('inventory.form.barcodePlaceholder')
                            "
                        />
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.form.barcodeHint') }}
                        </p>
                        <InputError :message="form.errors.barcode" />
                    </div>
                    <div
                        v-if="item"
                        class="flex flex-col justify-center gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2"
                    >
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.form.internalCode') }}
                        </p>
                        <p class="font-mono text-body-sm text-foreground">
                            {{ item.code }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Información adicional -->
            <section class="flex flex-col gap-4">
                <div
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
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
                                {{ t('inventory.form.additionalDescription') }}
                            </p>
                        </div>
                        <span
                            class="rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground"
                        >
                            {{
                                t('inventory.form.activeBlocks', {
                                    count: activeBlocksCount,
                                })
                            }}
                        </span>
                    </div>

                    <div
                        class="flex flex-col gap-2 rounded-md border border-primary/20 bg-primary/5 p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-0.5">
                            <p class="font-label text-label-md text-foreground">
                                {{
                                    t('inventory.form.suggestedFor', {
                                        category:
                                            selectedCategory?.name ??
                                            t(
                                                'inventory.form.categoryFallback',
                                            ),
                                    })
                                }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    suggestedBlocks
                                        .map((key) =>
                                            blockLabel(key as BlockKey),
                                        )
                                        .join(', ')
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="allSuggestedActive"
                            @click="activateSuggested"
                        >
                            <Sparkles aria-hidden="true" />
                            {{ t('inventory.form.activateSuggested') }}
                        </Button>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <button
                            v-for="key in BLOCK_KEYS"
                            :key="key"
                            type="button"
                            class="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-left transition-colors"
                            :class="
                                blockState[key]
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-secondary/40'
                            "
                            :data-test="`item-block-toggle-${key}`"
                            @click="toggleBlock(key)"
                        >
                            <span class="min-w-0">
                                <span
                                    class="block truncate font-label text-label-md text-foreground"
                                >
                                    {{ blockLabel(key) }}
                                </span>
                                <span
                                    class="block truncate font-caption text-caption text-muted-foreground"
                                >
                                    {{ blockDescription(key) }}
                                </span>
                            </span>
                            <ChevronUp
                                v-if="blockState[key]"
                                class="size-4 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <ChevronDown
                                v-else
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                </div>

                <!-- Información técnica -->
                <section
                    v-if="blockState.technical"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.form.blocks.technical.title') }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.technical.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('technical')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="item-manufacturer">
                                {{ t('inventory.form.manufacturer') }}
                            </Label>
                            <Input
                                id="item-manufacturer"
                                v-model="form.manufacturer"
                                maxlength="255"
                                :placeholder="
                                    t('inventory.form.manufacturerPlaceholder')
                                "
                            />
                            <InputError :message="form.errors.manufacturer" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-model">
                                {{ t('inventory.form.model') }}
                            </Label>
                            <Input
                                id="item-model"
                                v-model="form.model"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.model" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-serial">
                                {{ t('inventory.form.serialNumber') }}
                            </Label>
                            <Input
                                id="item-serial"
                                v-model="form.serial_number"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.serial_number" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-manufacturer-ref">
                                {{ t('inventory.form.manufacturerRef') }}
                            </Label>
                            <Input
                                id="item-manufacturer-ref"
                                v-model="form.manufacturer_ref"
                                maxlength="255"
                            />
                            <InputError
                                :message="form.errors.manufacturer_ref"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-manufactured-at">
                                {{ t('inventory.form.manufacturedAt') }}
                            </Label>
                            <Input
                                id="item-manufactured-at"
                                v-model="form.manufactured_at"
                                type="date"
                            />
                            <InputError
                                :message="form.errors.manufactured_at"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-manufacturer-url">
                                {{ t('inventory.form.manufacturerUrl') }}
                            </Label>
                            <Input
                                id="item-manufacturer-url"
                                v-model="form.manufacturer_url"
                                maxlength="255"
                                placeholder="https://"
                                @blur="form.validate('manufacturer_url')"
                            />
                            <InputError
                                :message="form.errors.manufacturer_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label>
                                {{ t('inventory.form.specsTitle') }}
                            </Label>
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                @click="specsExpanded = !specsExpanded"
                            >
                                {{
                                    specsExpanded
                                        ? t('inventory.form.hideBlock')
                                        : t('inventory.form.showBlock')
                                }}
                            </Button>
                        </div>
                        <div v-if="specsExpanded" class="grid gap-2">
                            <div
                                v-for="(spec, index) in form.specs"
                                :key="index"
                                class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_1fr_auto]"
                            >
                                <Input
                                    v-model="spec.label"
                                    maxlength="120"
                                    :placeholder="
                                        t('inventory.form.specLabelPlaceholder')
                                    "
                                />
                                <Input
                                    v-model="spec.value"
                                    maxlength="500"
                                    :placeholder="
                                        t('inventory.form.specValuePlaceholder')
                                    "
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="t('inventory.form.removeSpec')"
                                    @click="removeSpec(index)"
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            </div>
                            <div
                                class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_1fr_auto]"
                            >
                                <Input
                                    v-model="nextSpec.label"
                                    maxlength="120"
                                    :placeholder="
                                        t('inventory.form.specLabelPlaceholder')
                                    "
                                />
                                <Input
                                    v-model="nextSpec.value"
                                    maxlength="500"
                                    :placeholder="
                                        t('inventory.form.specValuePlaceholder')
                                    "
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="addSpec"
                                >
                                    <Plus aria-hidden="true" />
                                    {{ t('inventory.form.addSpec') }}
                                </Button>
                            </div>
                            <InputError :message="form.errors.specs" />
                        </div>
                    </div>
                </section>

                <!-- Adquisición -->
                <section
                    v-if="blockState.acquisition"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('inventory.form.blocks.acquisition.title')
                                }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.acquisition.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('acquisition')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label for="item-acquired-at">
                                {{ t('inventory.form.acquiredAt') }}
                            </Label>
                            <Input
                                id="item-acquired-at"
                                v-model="form.acquired_at"
                                type="date"
                            />
                            <InputError :message="form.errors.acquired_at" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-purchase-price">
                                {{ t('inventory.form.purchasePrice') }}
                            </Label>
                            <Input
                                id="item-purchase-price"
                                v-model="form.purchase_price_minor"
                                type="number"
                                min="0"
                                step="0.01"
                                @blur="form.validate('purchase_price_minor')"
                            />
                            <InputError
                                :message="form.errors.purchase_price_minor"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-currency">
                                {{ t('inventory.form.currency') }}
                            </Label>
                            <Input
                                id="item-currency"
                                v-model="form.currency"
                                maxlength="3"
                                class="uppercase"
                            />
                            <InputError :message="form.errors.currency" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label for="item-supplier">
                                {{ t('inventory.form.supplier') }}
                            </Label>
                            <Input
                                id="item-supplier"
                                v-model="form.supplier"
                                maxlength="255"
                                :placeholder="
                                    t('inventory.form.supplierPlaceholder')
                                "
                            />
                            <InputError :message="form.errors.supplier" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-acquisition-method">
                                {{ t('inventory.form.acquisitionMethod') }}
                            </Label>
                            <Select
                                :model-value="
                                    form.acquisition_method || NONE_VALUE
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.acquisition_method =
                                            String(value) === NONE_VALUE
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="item-acquisition-method">
                                    <SelectValue
                                        :placeholder="
                                            t('inventory.form.notSpecified')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="NONE_VALUE">
                                        {{ t('inventory.form.notSpecified') }}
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
                                :message="form.errors.acquisition_method"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-condition-acquisition">
                                {{ t('inventory.form.conditionAtAcquisition') }}
                            </Label>
                            <Select
                                :model-value="
                                    form.condition_at_acquisition || NONE_VALUE
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.condition_at_acquisition =
                                            String(value) === NONE_VALUE
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="item-condition-acquisition">
                                    <SelectValue
                                        :placeholder="
                                            t('inventory.form.notSpecified')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="NONE_VALUE">
                                        {{ t('inventory.form.notSpecified') }}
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
                                :message="form.errors.condition_at_acquisition"
                            />
                        </div>
                    </div>

                    <EconomicLinkPicker
                        v-model="form.economic_link"
                        :transactions="acquisitionTransactions"
                        :currency="form.currency"
                        :errors="errors"
                        :label="t('inventory.form.economyLink')"
                    />
                </section>

                <!-- Garantías -->
                <section
                    v-if="blockState.warranties"
                    class="rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <p
                        v-if="!item"
                        class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.form.saveFirstBlock') }}
                    </p>
                    <ItemWarrantySection
                        v-else
                        :household-id="household.id"
                        :item-id="item.id"
                        :warranties="item.warranties"
                        :documents="item.documents"
                        :can-manage="
                            can.manage_items && item.permissions.can_edit
                        "
                    />
                </section>

                <!-- Instalación -->
                <section
                    v-if="blockState.installation"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.installation.title',
                                    )
                                }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.installation.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('installation')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="item-installed-at">
                                {{ t('inventory.form.installedAt') }}
                            </Label>
                            <Input
                                id="item-installed-at"
                                v-model="form.installed_at"
                                type="date"
                            />
                            <InputError :message="form.errors.installed_at" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-commissioned-at">
                                {{ t('inventory.form.commissionedAt') }}
                            </Label>
                            <Input
                                id="item-commissioned-at"
                                v-model="form.commissioned_at"
                                type="date"
                            />
                            <InputError
                                :message="form.errors.commissioned_at"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-installer-name">
                                {{ t('inventory.form.installerName') }}
                            </Label>
                            <Input
                                id="item-installer-name"
                                v-model="form.installer_name"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.installer_name" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="item-installation-cost">
                                {{ t('inventory.form.installationCost') }}
                            </Label>
                            <Input
                                id="item-installation-cost"
                                v-model="form.installation_cost_minor"
                                type="number"
                                min="0"
                                step="0.01"
                                @blur="form.validate('installation_cost_minor')"
                            />
                            <InputError
                                :message="form.errors.installation_cost_minor"
                            />
                        </div>
                    </div>

                    <EconomicLinkPicker
                        v-model="form.installation_link"
                        :transactions="installationTransactions"
                        :currency="form.currency"
                        :errors="errors"
                        field-name="installation_economic_transaction_id"
                        new-expense-prefix="installation_new_expense"
                        :label="t('inventory.form.installationEconomyLink')"
                    />
                </section>

                <!-- Documentación -->
                <section
                    v-if="blockState.documents"
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.form.blocks.documents.title') }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.documents.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('documents')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <p
                        v-if="!item"
                        class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.form.saveFirstBlock') }}
                    </p>
                    <ItemDocumentsPanel
                        v-else
                        :household-id="household.id"
                        :item-id="item.id"
                        :documents="item.documents"
                        :linkable-documents="linkable_documents ?? []"
                        :can-manage="
                            can.manage_items &&
                            item.permissions.can_manage_documents
                        "
                    />
                </section>

                <!-- Mantenimiento -->
                <section
                    v-if="blockState.maintenance"
                    class="rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="mb-4 flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('inventory.form.blocks.maintenance.title')
                                }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.maintenance.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('maintenance')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <p
                        v-if="!item"
                        class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.form.saveFirstBlock') }}
                    </p>
                    <ItemMaintenanceSection
                        v-else
                        :household-id="household.id"
                        :item-id="item.id"
                        :tasks="item.maintenance_tasks"
                        :logs="item.maintenance_logs"
                        :members="members"
                        :transactions="economic_transactions"
                        :currency="item.currency ?? 'EUR'"
                        :can-manage="
                            can.manage_items &&
                            item.permissions.can_manage_maintenance
                        "
                        :can-complete="
                            can.manage_items &&
                            item.permissions.can_manage_maintenance
                        "
                    />
                </section>

                <!-- Componentes -->
                <section
                    v-if="blockState.components"
                    class="rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="mb-2 flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('inventory.form.blocks.components.title')
                                }}
                            </h3>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('components')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>
                    <ItemRelationsBlock
                        :household-id="household.id"
                        :item-id="item?.id ?? null"
                        :relations="item?.relations ?? []"
                        :items="items"
                        :categories="categories"
                        :locations="locations"
                        mode="component"
                        :can-manage="can.manage_items"
                    />
                </section>

                <!-- Consumibles -->
                <section
                    v-if="blockState.consumables"
                    class="rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="mb-2 flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t('inventory.form.blocks.consumables.title')
                                }}
                            </h3>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('consumables')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>
                    <ItemRelationsBlock
                        :household-id="household.id"
                        :item-id="item?.id ?? null"
                        :relations="item?.relations ?? []"
                        :items="items"
                        :categories="categories"
                        :locations="locations"
                        mode="consumable"
                        :can-manage="can.manage_items"
                    />
                </section>

                <!-- Reposición -->
                <section
                    v-if="blockState.restock"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.form.blocks.restock.title') }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.restock.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('restock')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <p
                        v-if="!item"
                        class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.form.saveFirstBlock') }}
                    </p>
                    <template v-else>
                        <div
                            v-if="restockRule"
                            class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
                        >
                            <p class="font-label text-label-md text-foreground">
                                {{ t('inventory.restockSummary.active') }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('inventory.restockSummary.summary', {
                                        min: numberOf(restockRule.min_quantity),
                                        target:
                                            restockRule.target_quantity !== null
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
                                    })
                                }}
                                <template
                                    v-if="restockRule.default_shopping_list"
                                >
                                    ·
                                    {{ restockRule.default_shopping_list.name }}
                                </template>
                            </p>
                        </div>
                        <p
                            v-else
                            class="rounded-md border border-border px-3 py-2.5 font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.restockSummary.inactive') }}
                        </p>
                        <div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="
                                    !can.manage_items ||
                                    !item.permissions.can_edit
                                "
                                @click="restockModalOpen = true"
                            >
                                {{
                                    restockRule
                                        ? t('inventory.restockSummary.edit')
                                        : t(
                                              'inventory.restockSummary.configure',
                                          )
                                }}
                            </Button>
                        </div>
                    </template>
                </section>

                <!-- Fotografías -->
                <section
                    v-if="blockState.photos"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.form.blocks.photos.title') }}
                            </h3>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.form.blocks.photos.description',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="xs"
                            @click="toggleBlock('photos')"
                        >
                            {{ t('inventory.form.hideBlock') }}
                        </Button>
                    </div>

                    <p
                        v-if="!item"
                        class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('inventory.form.saveFirstBlock') }}
                    </p>
                    <ItemPhotosPanel
                        v-else
                        :household-id="household.id"
                        :item-id="item.id"
                        :photos="item.photos"
                        :can-manage="
                            can.manage_items && item.permissions.can_edit
                        "
                    />
                </section>
            </section>

            <!-- Inventario unificado -->
            <section
                class="flex flex-col gap-1 rounded-lg border border-border bg-secondary/30 p-4"
            >
                <p class="font-label text-label-md text-foreground">
                    {{ t('inventory.form.unifiedTitle') }}
                </p>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ t('inventory.form.unifiedDescription') }}
                </p>
            </section>

            <div class="flex flex-wrap items-center justify-end gap-2 pb-4">
                <Button type="button" variant="outline" as-child>
                    <Link :href="cancelUrl">
                        {{ t('inventory.form.cancel') }}
                    </Link>
                </Button>
                <Button
                    type="button"
                    :disabled="
                        form.processing || !can.manage_items || isArchived
                    "
                    @click="submit"
                >
                    <Save aria-hidden="true" />
                    {{
                        form.processing
                            ? t('inventory.form.saving')
                            : t('inventory.form.save')
                    }}
                </Button>
            </div>
        </div>

        <ItemLocationPickerModal
            :open="locationPickerOpen"
            :locations="locations"
            :model-value="form.location_id || null"
            @update:open="locationPickerOpen = $event"
            @update:model-value="(value) => (form.location_id = value ?? '')"
        />

        <RestockRuleModal
            v-if="item"
            v-model:open="restockModalOpen"
            :household-id="household.id"
            :item-id="item.id"
            :rule="restockRule"
            :shopping-lists="shopping_lists"
            :current-stock="availableBulk"
            :unit-label="item.unit_label"
        />
    </div>
</template>
