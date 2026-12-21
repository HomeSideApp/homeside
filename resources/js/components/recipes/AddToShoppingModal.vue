<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Check,
    CircleCheck,
    Link2,
    LoaderCircle,
    ShoppingBasket,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    formatAmount,
    formatQuantity,
} from '@/components/recipes/recipeFormat';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { store as storeHouseholdList } from '@/routes/households/lists';
import {
    preview as householdPreview,
    confirm as householdConfirm,
} from '@/routes/households/recipes/add-to-shopping';
import { store as storePersonalList } from '@/routes/lists';
import {
    preview as personalPreview,
    confirm as personalConfirm,
} from '@/routes/recipes/add-to-shopping';

type PreviewStatus =
    'in_list' | 'unit_mismatch' | 'not_in_list' | 'new_product';

interface ShoppingListTarget {
    id: string;
    name: string;
    scope: 'household' | 'personal';
    scope_label: string;
    household_id: string | null;
    household_name: string | null;
    items_count: number;
}

interface PreviewItem {
    key: string | null;
    ingredient_id: string | null;
    product_id: string | null;
    product_name: string | null;
    custom_name: string | null;
    name: string;
    recipe_quantity: number | null;
    recipe_unit: string | null;
    recipe_quantity_text: string | null;
    status: PreviewStatus;
    existing_item_id: string | null;
    existing_quantity: number | null;
    existing_unit: string | null;
    default_final_quantity: number | null;
    default_final_unit: string | null;
    source_recipe_id: string | null;
    source_recipe_name: string | null;
    source_scale: string | null;
    optional: boolean;
}

interface PreviewSummary {
    in_list: number;
    unit_mismatch: number;
    not_in_list: number;
    new_product: number;
    subrecipe: number;
}

interface PreviewResponse {
    recipe: {
        id: string;
        name: string;
        servings: number | null;
        target_servings: number;
        products_count: number;
    };
    target_servings: number;
    lists: ShoppingListTarget[];
    selected_list_id: string | null;
    items: PreviewItem[];
    summary: PreviewSummary;
}

interface DraftRow extends PreviewItem {
    uid: string;
    included: boolean;
    final_quantity: number | string;
    final_unit: string;
}

interface SummaryChip {
    key: string;
    label: string;
    class: string;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        recipeId: string;
        householdId?: string | null;
        recipeServings?: number | null;
    }>(),
    {
        householdId: null,
        recipeServings: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();

const UNIT_OPTIONS = [
    'g',
    'kg',
    'ml',
    'l',
    'ud',
    'paquetes',
    'manojos',
    'botes',
];

const lists = ref<ShoppingListTarget[]>([]);
const selectedListId = ref<string | null>(null);
const rows = ref<DraftRow[]>([]);
const summary = ref<PreviewSummary | null>(null);
const targetServings = ref(1);

const loading = ref(false);
const loadingRows = ref(false);
const confirming = ref(false);
const errorMessage = ref<string | null>(null);

const showNewListForm = ref(false);
const newListName = ref('');
const creatingList = ref(false);
const createListError = ref<string | null>(null);

const selectedList = computed(
    () => lists.value.find((list) => list.id === selectedListId.value) ?? null,
);

const includedCount = computed(
    () => rows.value.filter((row) => row.included).length,
);

const canConfirm = computed(
    () =>
        !confirming.value &&
        !loading.value &&
        !loadingRows.value &&
        selectedListId.value !== null &&
        includedCount.value > 0,
);

const summaryChips = computed<SummaryChip[]>(() => {
    const data = summary.value;

    if (!data) {
        return [];
    }

    const chips: SummaryChip[] = [
        {
            key: 'inList',
            label: t('recipes.addToShopping.summary.inList', {
                count: data.in_list + data.unit_mismatch,
            }),
            class: 'bg-accent text-accent-foreground',
        },
    ];

    if (data.unit_mismatch > 0) {
        chips.push({
            key: 'unitMismatch',
            label: t('recipes.addToShopping.summary.unitMismatch', {
                count: data.unit_mismatch,
            }),
            class: 'border border-border bg-secondary text-foreground',
        });
    }

    chips.push({
        key: 'toAdd',
        label: t('recipes.addToShopping.summary.toAdd', {
            count: data.not_in_list,
        }),
        class: 'bg-secondary text-secondary-foreground',
    });

    if (data.subrecipe > 0) {
        chips.push({
            key: 'subrecipe',
            label: t('recipes.addToShopping.summary.subrecipe', {
                count: data.subrecipe,
            }),
            class: 'border border-primary/20 bg-primary/10 text-primary',
        });
    }

    if (data.new_product > 0) {
        chips.push({
            key: 'newProduct',
            label: t('recipes.addToShopping.summary.newProduct', {
                count: data.new_product,
            }),
            class: 'border border-border bg-secondary text-foreground',
        });
    }

    return chips;
});

function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(
        new RegExp(
            `(?:^|; )${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}=([^;]+)`,
        ),
    );

    return match ? decodeURIComponent(match[1]) : null;
}

function postJson(url: string, body: unknown): Promise<Response> {
    const token = readCookie('XSRF-TOKEN');

    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify(body),
    });
}

function previewUrl(): string {
    return props.householdId
        ? householdPreview.url({
              household: props.householdId,
              recipe: props.recipeId,
          })
        : personalPreview.url(props.recipeId);
}

function confirmUrl(): string {
    return props.householdId
        ? householdConfirm.url({
              household: props.householdId,
              recipe: props.recipeId,
          })
        : personalConfirm.url(props.recipeId);
}

function listStoreUrl(): string {
    const scope =
        selectedList.value?.scope ??
        (props.householdId ? 'household' : 'personal');

    return scope === 'household' && props.householdId
        ? storeHouseholdList.url(props.householdId)
        : storePersonalList.url();
}

function roundQuantity(value: number): number {
    return Number(value.toFixed(2));
}

function normalizeQuantity(value: number | string | null): number | null {
    if (value === null || value === '') {
        return null;
    }

    const numeric = Number(value);

    return Number.isFinite(numeric) ? numeric : null;
}

async function loadPreview(
    listId: string | null,
    initial = false,
): Promise<void> {
    if (initial) {
        loading.value = true;
    } else {
        loadingRows.value = true;
    }

    errorMessage.value = null;

    try {
        const response = await postJson(previewUrl(), {
            list_id: listId,
            target_servings: targetServings.value,
        });

        if (!response.ok) {
            errorMessage.value = t('recipes.addToShopping.loadError');

            return;
        }

        const data = (await response.json()) as PreviewResponse;

        lists.value = data.lists ?? [];
        summary.value = data.summary ?? null;
        targetServings.value = data.target_servings ?? targetServings.value;
        selectedListId.value = data.selected_list_id ?? listId ?? null;
        rows.value = (data.items ?? []).map((item, index): DraftRow => ({
            ...item,
            uid: item.key ?? `${index}-${item.name}`,
            included: true,
            final_quantity:
                item.default_final_quantity ?? item.recipe_quantity ?? '',
            final_unit: item.default_final_unit ?? item.recipe_unit ?? '',
        }));

        if (!selectedListId.value && lists.value.length > 0 && initial) {
            await loadPreview(lists.value[0].id);
        }
    } catch {
        errorMessage.value = t('recipes.addToShopping.loadError');
    } finally {
        if (initial) {
            loading.value = false;
        }

        loadingRows.value = false;
    }
}

async function initialize(): Promise<void> {
    lists.value = [];
    rows.value = [];
    summary.value = null;
    selectedListId.value = null;
    errorMessage.value = null;
    createListError.value = null;
    showNewListForm.value = false;
    newListName.value = '';
    targetServings.value = Math.max(
        1,
        Math.round(Number(props.recipeServings) || 1),
    );

    await loadPreview(null, true);
}

function onOpenChange(value: boolean): void {
    if (!value) {
        emit('update:open', false);
    }
}

function close(): void {
    emit('update:open', false);
}

function retry(): void {
    void loadPreview(selectedListId.value, lists.value.length === 0);
}

function selectList(listId: string): void {
    if (listId === selectedListId.value || loadingRows.value) {
        return;
    }

    selectedListId.value = listId;
    rows.value = [];
    summary.value = null;
    void loadPreview(listId);
}

function toggleNewListForm(): void {
    showNewListForm.value = !showNewListForm.value;
    createListError.value = null;

    if (!showNewListForm.value) {
        newListName.value = '';
    }
}

async function createList(): Promise<void> {
    const name = newListName.value.trim();

    if (!name) {
        createListError.value = t('recipes.addToShopping.newList.nameRequired');

        return;
    }

    creatingList.value = true;
    createListError.value = null;

    try {
        const response = await postJson(listStoreUrl(), { name });

        if (!response.ok) {
            const payload = (await response.json().catch(() => null)) as {
                message?: string;
                errors?: Record<string, string[]>;
            } | null;

            createListError.value =
                payload?.errors?.name?.[0] ??
                payload?.message ??
                t('recipes.addToShopping.newList.createError');

            return;
        }

        const segments = new URL(response.url, window.location.origin).pathname
            .split('/')
            .filter(Boolean);
        const newListId = segments[segments.length - 1] ?? null;

        if (!newListId) {
            createListError.value = t(
                'recipes.addToShopping.newList.createError',
            );

            return;
        }

        newListName.value = '';
        showNewListForm.value = false;
        selectedListId.value = newListId;
        await loadPreview(newListId);
    } catch {
        createListError.value = t('recipes.addToShopping.newList.createError');
    } finally {
        creatingList.value = false;
    }
}

function setRowIncluded(row: DraftRow, value: boolean | 'indeterminate'): void {
    row.included = value === true;
}

function unitOptions(row: DraftRow): string[] {
    const values = [
        row.final_unit,
        row.recipe_unit,
        row.existing_unit,
        ...UNIT_OPTIONS,
    ].filter(
        (value): value is string =>
            typeof value === 'string' && value.trim() !== '',
    );

    return [...new Set(values)];
}

function applyQuickAction(
    row: DraftRow,
    quantity: number | null,
    unit: string | null,
): void {
    row.included = true;
    row.final_quantity = quantity ?? '';
    row.final_unit = unit ?? '';
}

function sumRow(row: DraftRow): void {
    const existing = Number(row.existing_quantity ?? 0);
    const recipe = Number(row.recipe_quantity ?? 0);

    applyQuickAction(
        row,
        roundQuantity(existing + recipe),
        row.existing_unit ?? row.recipe_unit,
    );
}

function addOneUnit(row: DraftRow): void {
    const quantity = roundQuantity(Number(row.existing_quantity ?? 0) + 1);

    applyQuickAction(row, quantity, row.existing_unit ?? row.recipe_unit);
}

function useRecipeAmount(row: DraftRow): void {
    applyQuickAction(row, row.recipe_quantity, row.recipe_unit);
}

function confirm(): void {
    if (!canConfirm.value || !selectedListId.value) {
        return;
    }

    errorMessage.value = null;
    confirming.value = true;

    router.post(
        confirmUrl(),
        {
            list_id: selectedListId.value,
            target_servings: targetServings.value,
            rows: rows.value.map((row) => ({
                product_id: row.product_id,
                custom_name: row.custom_name,
                name: row.name,
                final_quantity: normalizeQuantity(row.final_quantity),
                unit: row.final_unit || row.recipe_unit || null,
                include: row.included,
                recipe_quantity: row.recipe_quantity,
                recipe_unit: row.recipe_unit,
                source_recipe_id: row.source_recipe_id,
            })),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                emit('update:open', false);
            },
            onError: (errors) => {
                errorMessage.value =
                    Object.values(errors)[0] ??
                    t('recipes.addToShopping.confirmError');
            },
            onFinish: () => {
                confirming.value = false;
            },
        },
    );
}

watch(
    () => [props.open, props.recipeId] as const,
    ([open]) => {
        if (open) {
            void initialize();
        }
    },
    { immediate: true },
);
</script>

<template>
    <Dialog :open="open" @update:open="onOpenChange">
        <DialogContent
            class="flex max-h-[90vh] w-full flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
        >
            <DialogHeader
                class="flex flex-row items-start justify-between gap-4 border-b border-border bg-card px-6 py-4 text-left"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <ShoppingBasket class="size-4" aria-hidden="true" />
                    </span>
                    <div class="flex min-w-0 flex-col gap-1">
                        <DialogTitle
                            class="font-title text-title-md text-foreground"
                        >
                            {{ t('recipes.addToShopping.title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.addToShopping.description') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="flex flex-col gap-5 overflow-y-auto p-6">
                <div
                    v-if="errorMessage"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 font-body text-body-sm text-destructive"
                >
                    <span>{{ errorMessage }}</span>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="retry"
                    >
                        {{ t('recipes.addToShopping.retry') }}
                    </Button>
                </div>

                <div
                    v-if="loading"
                    class="flex flex-col items-center justify-center gap-2 py-10 text-muted-foreground"
                >
                    <LoaderCircle
                        class="size-5 animate-spin"
                        aria-hidden="true"
                    />
                    <span class="font-body text-body-sm">
                        {{ t('recipes.addToShopping.loading') }}
                    </span>
                </div>

                <template v-else>
                    <section class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('recipes.addToShopping.stepOne') }}
                            </span>
                            <button
                                type="button"
                                class="font-caption text-caption text-primary hover:underline"
                                @click="toggleNewListForm"
                            >
                                {{ t('recipes.addToShopping.newList.trigger') }}
                            </button>
                        </div>

                        <div
                            v-if="lists.length > 0"
                            class="grid grid-cols-1 gap-2.5 sm:grid-cols-3"
                        >
                            <button
                                v-for="list in lists"
                                :key="list.id"
                                type="button"
                                :aria-pressed="selectedListId === list.id"
                                :disabled="loadingRows"
                                class="flex flex-col gap-1 rounded-lg border p-3 text-left transition-colors disabled:cursor-wait"
                                :class="
                                    selectedListId === list.id
                                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                                        : 'border-border bg-background hover:bg-secondary/50'
                                "
                                @click="selectList(list.id)"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="truncate font-label text-label-md text-foreground"
                                    >
                                        {{ list.name }}
                                    </span>
                                    <CircleCheck
                                        v-if="selectedListId === list.id"
                                        class="size-4 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                </div>
                                <span
                                    class="font-caption text-caption text-muted-foreground tabular-nums"
                                >
                                    {{ list.scope_label }} ·
                                    {{
                                        t('recipes.list.products', {
                                            count: list.items_count,
                                        })
                                    }}
                                </span>
                            </button>
                        </div>

                        <div
                            v-if="showNewListForm"
                            class="flex flex-col gap-2 rounded-lg border border-border bg-background p-3"
                        >
                            <div class="flex items-center gap-2.5">
                                <Input
                                    v-model="newListName"
                                    type="text"
                                    class="h-9 flex-1"
                                    :placeholder="
                                        t(
                                            'recipes.addToShopping.newList.placeholder',
                                        )
                                    "
                                    :aria-label="
                                        t(
                                            'recipes.addToShopping.newList.placeholder',
                                        )
                                    "
                                />
                                <Button
                                    type="button"
                                    size="sm"
                                    class="h-9 shrink-0"
                                    :disabled="creatingList"
                                    @click="createList"
                                >
                                    <LoaderCircle
                                        v-if="creatingList"
                                        class="size-4 animate-spin"
                                        aria-hidden="true"
                                    />
                                    {{
                                        t(
                                            'recipes.addToShopping.newList.submit',
                                        )
                                    }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="h-9 shrink-0"
                                    :disabled="creatingList"
                                    @click="toggleNewListForm"
                                >
                                    {{
                                        t(
                                            'recipes.addToShopping.newList.cancel',
                                        )
                                    }}
                                </Button>
                            </div>
                            <p
                                v-if="createListError"
                                class="font-caption text-caption text-destructive"
                            >
                                {{ createListError }}
                            </p>
                        </div>
                    </section>

                    <section class="flex flex-col gap-3">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('recipes.addToShopping.stepTwo') }}
                            </span>
                            <div
                                v-if="summaryChips.length > 0"
                                class="flex flex-wrap items-center gap-1.5"
                            >
                                <span
                                    v-for="chip in summaryChips"
                                    :key="chip.key"
                                    class="rounded-full px-2 py-0.5 font-caption text-caption tabular-nums"
                                    :class="chip.class"
                                >
                                    {{ chip.label }}
                                </span>
                            </div>
                        </div>

                        <div
                            v-if="loadingRows"
                            class="flex items-center justify-center gap-2 rounded-lg border border-border bg-background py-8 text-muted-foreground"
                        >
                            <LoaderCircle
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <span class="font-body text-body-sm">
                                {{ t('recipes.addToShopping.loading') }}
                            </span>
                        </div>

                        <div
                            v-else-if="!errorMessage && lists.length === 0"
                            class="rounded-lg border border-dashed border-border bg-background p-5 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.addToShopping.noLists') }}
                        </div>

                        <div
                            v-else-if="!errorMessage && rows.length === 0"
                            class="rounded-lg border border-dashed border-border bg-background p-5 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.addToShopping.noProducts') }}
                        </div>

                        <div
                            v-else
                            class="divide-y divide-border rounded-lg border border-border bg-background"
                        >
                            <div
                                v-for="row in rows"
                                :key="row.uid"
                                class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                                :class="
                                    row.source_recipe_name
                                        ? 'bg-primary/[0.03]'
                                        : ''
                                "
                            >
                                <div
                                    class="flex min-w-0 flex-1 items-start gap-3"
                                >
                                    <Checkbox
                                        :model-value="row.included"
                                        class="mt-1"
                                        :aria-label="
                                            t(
                                                'recipes.addToShopping.includeProduct',
                                                { name: row.name },
                                            )
                                        "
                                        @update:model-value="
                                            (value) =>
                                                setRowIncluded(row, value)
                                        "
                                    />
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="font-label text-label-md text-foreground"
                                            >
                                                {{ row.name }}
                                            </span>
                                            <span
                                                v-if="row.source_recipe_name"
                                                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-primary/20 bg-primary/10 px-2 py-0.5 font-caption text-caption text-primary"
                                            >
                                                <Link2
                                                    class="size-3 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.subrecipe',
                                                        {
                                                            name: row.source_recipe_name,
                                                        },
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-if="row.optional"
                                                class="font-caption text-caption text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.optional',
                                                    )
                                                }}
                                            </span>

                                            <span
                                                v-if="row.status === 'in_list'"
                                                class="inline-flex shrink-0 items-center rounded-full bg-accent px-2 py-0.5 font-caption text-caption text-accent-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.status.inList',
                                                        {
                                                            amount: formatAmount(
                                                                row.existing_quantity,
                                                                row.existing_unit,
                                                            ),
                                                        },
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-else-if="
                                                    row.status ===
                                                    'unit_mismatch'
                                                "
                                                class="inline-flex shrink-0 items-center rounded-full border border-border bg-secondary px-2 py-0.5 font-caption text-caption text-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.status.unitMismatch',
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-else-if="
                                                    row.status === 'new_product'
                                                "
                                                class="inline-flex shrink-0 items-center rounded-full border border-border bg-secondary px-2 py-0.5 font-caption text-caption text-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.status.newProduct',
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex shrink-0 items-center rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.status.notInList',
                                                    )
                                                }}
                                            </span>
                                        </div>

                                        <div
                                            v-if="row.status === 'in_list'"
                                            class="flex flex-wrap items-center gap-2 font-caption text-caption text-muted-foreground tabular-nums"
                                        >
                                            <span>
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.inListExisting',
                                                    )
                                                }}
                                                <strong class="text-foreground">
                                                    {{
                                                        formatAmount(
                                                            row.existing_quantity,
                                                            row.existing_unit,
                                                        )
                                                    }}
                                                </strong>
                                            </span>
                                            <span>
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.recipeAdds',
                                                    )
                                                }}
                                                <strong class="text-primary">
                                                    {{
                                                        formatAmount(
                                                            row.recipe_quantity,
                                                            row.recipe_unit,
                                                        )
                                                    }}
                                                </strong>
                                            </span>
                                            <button
                                                type="button"
                                                class="text-primary hover:underline"
                                                @click="sumRow(row)"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.actions.sum',
                                                        {
                                                            amount: formatAmount(
                                                                roundQuantity(
                                                                    Number(
                                                                        row.existing_quantity ??
                                                                            0,
                                                                    ) +
                                                                        Number(
                                                                            row.recipe_quantity ??
                                                                                0,
                                                                        ),
                                                                ),
                                                                row.recipe_unit ??
                                                                    row.existing_unit,
                                                            ),
                                                        },
                                                    )
                                                }}
                                            </button>
                                        </div>

                                        <div
                                            v-else-if="
                                                row.status === 'unit_mismatch'
                                            "
                                            class="flex flex-wrap items-center gap-x-2.5 gap-y-1 font-caption text-caption text-muted-foreground tabular-nums"
                                        >
                                            <span>
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.inListExisting',
                                                    )
                                                }}
                                                <strong class="text-foreground">
                                                    {{
                                                        formatAmount(
                                                            row.existing_quantity,
                                                            row.existing_unit,
                                                        )
                                                    }}
                                                </strong>
                                            </span>
                                            <span>
                                                {{
                                                    t(
                                                        'recipes.addToShopping.detail.recipeAsks',
                                                    )
                                                }}
                                                <strong class="text-primary">
                                                    {{
                                                        formatAmount(
                                                            row.recipe_quantity,
                                                            row.recipe_unit,
                                                        )
                                                    }}
                                                </strong>
                                            </span>
                                            <button
                                                type="button"
                                                class="text-primary hover:underline"
                                                @click="addOneUnit(row)"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.actions.addOne',
                                                        {
                                                            unit:
                                                                row.existing_unit ??
                                                                '',
                                                            quantity:
                                                                formatQuantity(
                                                                    roundQuantity(
                                                                        Number(
                                                                            row.existing_quantity ??
                                                                                0,
                                                                        ) + 1,
                                                                    ),
                                                                ),
                                                        },
                                                    )
                                                }}
                                            </button>
                                            <button
                                                type="button"
                                                class="text-primary hover:underline"
                                                @click="useRecipeAmount(row)"
                                            >
                                                {{
                                                    t(
                                                        'recipes.addToShopping.actions.useRecipe',
                                                        {
                                                            amount: formatAmount(
                                                                row.recipe_quantity,
                                                                row.recipe_unit,
                                                            ),
                                                        },
                                                    )
                                                }}
                                            </button>
                                        </div>

                                        <p
                                            v-else-if="
                                                row.status === 'new_product'
                                            "
                                            class="font-caption text-caption text-muted-foreground tabular-nums"
                                        >
                                            {{
                                                t(
                                                    'recipes.addToShopping.detail.newProductPrefix',
                                                )
                                            }}
                                            <strong class="text-foreground">
                                                {{
                                                    formatAmount(
                                                        row.recipe_quantity,
                                                        row.recipe_unit,
                                                    )
                                                }}
                                            </strong>
                                        </p>

                                        <p
                                            v-else
                                            class="font-caption text-caption text-muted-foreground tabular-nums"
                                        >
                                            {{
                                                t(
                                                    'recipes.addToShopping.detail.notInListPrefix',
                                                )
                                            }}
                                            <strong class="text-foreground">
                                                {{
                                                    formatAmount(
                                                        row.recipe_quantity,
                                                        row.recipe_unit,
                                                    )
                                                }}
                                            </strong>
                                        </p>
                                    </div>
                                </div>

                                <div
                                    class="flex shrink-0 items-center gap-1.5 self-end sm:self-auto"
                                >
                                    <span
                                        class="mr-0.5 font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            row.status === 'in_list' ||
                                            row.status === 'unit_mismatch'
                                                ? t(
                                                      'recipes.addToShopping.finalLabel',
                                                  )
                                                : t(
                                                      'recipes.addToShopping.quantityLabel',
                                                  )
                                        }}
                                    </span>
                                    <Input
                                        v-model="row.final_quantity"
                                        type="number"
                                        min="0.1"
                                        step="any"
                                        class="h-8 w-20 px-2 text-right tabular-nums"
                                        :aria-label="
                                            t(
                                                'recipes.addToShopping.finalQuantityAria',
                                                { name: row.name },
                                            )
                                        "
                                    />
                                    <select
                                        v-model="row.final_unit"
                                        class="h-8 rounded-md border border-input bg-card pr-7 pl-2 font-caption text-caption text-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                                        :aria-label="
                                            t(
                                                'recipes.addToShopping.unitAria',
                                                { name: row.name },
                                            )
                                        "
                                    >
                                        <option
                                            v-for="unit in unitOptions(row)"
                                            :key="unit"
                                            :value="unit"
                                        >
                                            {{ unit }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </section>
                </template>
            </div>

            <footer
                class="flex shrink-0 flex-col-reverse gap-3 border-t border-border bg-card px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <span
                    class="font-caption text-caption text-muted-foreground tabular-nums"
                >
                    {{
                        includedCount > 0
                            ? t('recipes.addToShopping.footerSummary', {
                                  count: includedCount,
                                  list: selectedList?.name ?? '',
                              })
                            : t('recipes.addToShopping.footerSelectAtLeastOne')
                    }}
                </span>
                <div class="flex items-center justify-end gap-2.5">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="confirming"
                        @click="close"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="!canConfirm"
                        @click="confirm"
                    >
                        <LoaderCircle
                            v-if="confirming"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        <Check v-else class="size-4" aria-hidden="true" />
                        {{ t('recipes.addToShopping.confirm') }}
                    </Button>
                </div>
            </footer>
        </DialogContent>
    </Dialog>
</template>
