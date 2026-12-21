<script setup lang="ts">
import { AlertTriangle, BookOpen, CornerDownLeft, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type {
    StepReferenceInsert,
    SubrecipeCatalogItem,
} from '@/components/recipes/recipeEditorTypes';
import {
    formatAmount,
    formatQuantity,
} from '@/components/recipes/recipeFormat';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type ScalingMode = 'factor' | 'servings' | 'yield';

const props = withDefaults(
    defineProps<{
        open: boolean;
        catalog: SubrecipeCatalogItem[];
        recipeId?: string | null;
    }>(),
    {
        recipeId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    insert: [value: StepReferenceInsert];
}>();

const { t } = useI18n();

const search = ref('');
const selectedId = ref<string | null>(null);
const mode = ref<ScalingMode>('factor');
const factorInput = ref<string | number>('1');
const servingsInput = ref<string | number>('1');
const yieldAmountInput = ref<string | number>('');
const yieldUnitInput = ref('');

const selected = computed<SubrecipeCatalogItem | null>(
    () => props.catalog.find((item) => item.id === selectedId.value) ?? null,
);

const filteredCatalog = computed<SubrecipeCatalogItem[]>(() => {
    const query = search.value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();

    if (!query) {
        return props.catalog;
    }

    return props.catalog.filter((item) =>
        [item.name, item.path, item.label, item.yield_text ?? '']
            .join(' ')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .includes(query),
    );
});

function parseNumeric(
    value: string | number | null | undefined,
): number | null {
    if (value === '' || value === null || value === undefined) {
        return null;
    }

    const numeric = Number(String(value).replace(',', '.'));

    return Number.isFinite(numeric) ? numeric : null;
}

function resetForRecipe(item: SubrecipeCatalogItem): void {
    mode.value = 'factor';
    factorInput.value = '1';
    servingsInput.value = item.servings ?? 1;
    const firstYield = item.yields[0];
    yieldAmountInput.value = firstYield
        ? formatQuantity(firstYield.amount)
        : '';
    yieldUnitInput.value = firstYield?.unit ?? '';
}

function selectRecipe(id: string): void {
    selectedId.value = id;
    const item = props.catalog.find((candidate) => candidate.id === id);

    if (item) {
        resetForRecipe(item);
    }
}

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        search.value = '';
        const first = props.catalog[0];

        if (first) {
            selectRecipe(first.id);
        } else {
            selectedId.value = null;
        }
    },
);

const referenceQuantity = computed<number | null>(() => {
    if (!selected.value) {
        return null;
    }

    if (mode.value === 'factor') {
        const value = parseNumeric(factorInput.value);

        return value !== null && value > 0 ? value : null;
    }

    if (mode.value === 'servings') {
        const value = parseNumeric(servingsInput.value);

        return value !== null && value > 0 ? value : null;
    }

    const value = parseNumeric(yieldAmountInput.value);

    return value !== null && value > 0 ? value : null;
});

const referenceUnit = computed<string | null>(() => {
    if (mode.value === 'servings') {
        return 'servings';
    }

    if (mode.value === 'yield') {
        const unit = yieldUnitInput.value.trim();

        return unit !== '' ? unit : null;
    }

    return null;
});

const referenceText = computed<string>(() => {
    const item = selected.value;

    if (!item || referenceQuantity.value === null) {
        return '';
    }

    const quantity = formatQuantity(referenceQuantity.value);
    const unitPart = referenceUnit.value ? `%${referenceUnit.value}` : '';

    return `@${item.path}{${quantity}${unitPart}}`;
});

const factorValue = computed<number>(() => {
    const item = selected.value;
    const quantity = referenceQuantity.value;

    if (!item || quantity === null) {
        return 0;
    }

    if (mode.value === 'factor') {
        return quantity;
    }

    if (mode.value === 'servings') {
        const base = item.servings && item.servings > 0 ? item.servings : 1;

        return quantity / base;
    }

    const unit = referenceUnit.value?.toLowerCase() ?? '';
    const matchedYield = item.yields.find(
        (option) => option.unit.toLowerCase() === unit,
    );

    if (!matchedYield || matchedYield.amount <= 0) {
        return 0;
    }

    return quantity / matchedYield.amount;
});

const validationError = computed<string | null>(() => {
    const item = selected.value;

    if (!item) {
        return t('recipes.subrecipeModal.errorNoSelection');
    }

    if (referenceQuantity.value === null) {
        return t('recipes.subrecipeModal.errorQuantity');
    }

    if (mode.value === 'yield') {
        const unit = referenceUnit.value?.toLowerCase() ?? '';

        if (unit === '') {
            return t('recipes.subrecipeModal.errorYield');
        }

        if (
            item.yields.length > 0 &&
            !item.yields.some((option) => option.unit.toLowerCase() === unit)
        ) {
            return t('recipes.subrecipeModal.errorYield');
        }
    }

    return null;
});

const canInsert = computed<boolean>(
    () => selected.value !== null && validationError.value === null,
);

const factorLabel = computed<string>(() =>
    factorValue.value > 0 ? `×${factorValue.value.toFixed(2)}` : '×—',
);

const helpText = computed<string>(() => {
    if (mode.value === 'factor') {
        return t('recipes.subrecipeModal.helpFactor');
    }

    if (mode.value === 'servings') {
        return t('recipes.subrecipeModal.helpServings');
    }

    return t('recipes.subrecipeModal.helpYield');
});

function chooseYield(amount: number, unit: string): void {
    yieldAmountInput.value = formatQuantity(amount);
    yieldUnitInput.value = unit;
}

function insert(): void {
    const item = selected.value;

    if (!item || !canInsert.value || referenceQuantity.value === null) {
        return;
    }

    emit('insert', {
        text: referenceText.value,
        recipeId: item.id,
        path: item.path,
        quantity: referenceQuantity.value,
        unit: referenceUnit.value,
    });
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex max-h-[90vh] w-full flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
        >
            <div
                class="flex shrink-0 items-start justify-between gap-4 border-b border-border bg-card px-6 py-4"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <BookOpen class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <DialogTitle
                            class="font-title text-title-md text-foreground"
                        >
                            {{ t('recipes.subrecipeModal.title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.subrecipeModal.descriptionBefore') }}
                            <code class="font-code text-code text-foreground"
                                >@./ruta{cantidad}</code
                            >{{ t('recipes.subrecipeModal.descriptionAfter') }}
                        </DialogDescription>
                    </div>
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-5 overflow-y-auto p-6 sm:grid-cols-12"
            >
                <div class="flex min-w-0 flex-col gap-3 sm:col-span-5">
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            class="h-9 bg-background pl-9"
                            :placeholder="
                                t('recipes.subrecipeModal.searchPlaceholder')
                            "
                            :aria-label="
                                t('recipes.subrecipeModal.searchPlaceholder')
                            "
                        />
                    </div>

                    <div
                        role="listbox"
                        :aria-label="t('recipes.subrecipeModal.listAria')"
                        class="flex max-h-[340px] flex-col gap-2 overflow-y-auto pr-1"
                    >
                        <p
                            v-if="catalog.length === 0"
                            class="rounded-md border border-dashed border-border p-3 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.subrecipeModal.empty') }}
                        </p>
                        <p
                            v-else-if="filteredCatalog.length === 0"
                            class="rounded-md border border-dashed border-border p-3 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('recipes.subrecipeModal.noResults') }}
                        </p>
                        <button
                            v-for="item in filteredCatalog"
                            :key="item.id"
                            type="button"
                            role="option"
                            :aria-selected="selectedId === item.id"
                            class="flex flex-col gap-1 rounded-lg border p-3 text-left transition-colors"
                            :class="
                                selectedId === item.id
                                    ? 'border-primary bg-card'
                                    : 'border-border bg-background hover:bg-secondary/40'
                            "
                            @click="selectRecipe(item.id)"
                        >
                            <span
                                class="font-label text-label-md text-foreground"
                                >{{ item.name }}</span
                            >
                            <span
                                class="truncate font-code text-code text-muted-foreground"
                                >{{ item.path }}</span
                            >
                            <span class="flex flex-wrap items-center gap-1.5">
                                <Badge variant="secondary">
                                    {{
                                        item.servings !== null
                                            ? t(
                                                  'recipes.subrecipeModal.servings',
                                                  { count: item.servings },
                                              )
                                            : '—'
                                    }}
                                </Badge>
                                <Badge
                                    v-for="option in item.yields"
                                    :key="`${option.amount}-${option.unit}`"
                                    variant="accent"
                                >
                                    {{
                                        t('recipes.subrecipeModal.yieldChip', {
                                            amount: formatAmount(
                                                option.amount,
                                                option.unit,
                                            ),
                                        })
                                    }}
                                </Badge>
                                <Badge
                                    v-if="item.yields.length === 0"
                                    variant="outline"
                                >
                                    {{ t('recipes.subrecipeModal.noYield') }}
                                </Badge>
                                <Badge v-if="item.is_shared" variant="outline">
                                    {{ t('recipes.subrecipeModal.shared') }}
                                </Badge>
                            </span>
                        </button>
                    </div>
                </div>

                <div
                    class="flex min-w-0 flex-col gap-4 rounded-lg border border-border bg-background p-4 sm:col-span-7"
                >
                    <div
                        v-if="selected"
                        class="flex flex-col gap-1.5 border-b border-border pb-3"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span
                                class="min-w-0 font-label text-label-md text-foreground"
                                >{{ selected.name }}</span
                            >
                            <span
                                class="shrink-0 truncate font-code text-code text-muted-foreground"
                                >{{ selected.path }}</span
                            >
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-1.5 font-caption text-caption text-muted-foreground"
                        >
                            <span>
                                {{
                                    selected.servings !== null
                                        ? t(
                                              'recipes.subrecipeModal.servingsLabel',
                                              { count: selected.servings },
                                          )
                                        : t('recipes.subrecipeModal.noServings')
                                }}
                            </span>
                            <span v-if="selected.yield_text">
                                · yield: {{ selected.yield_text }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <span
                            class="font-label text-label-md text-foreground"
                            >{{ t('recipes.subrecipeModal.modeLabel') }}</span
                        >
                        <div
                            class="grid grid-cols-3 gap-1.5 rounded-lg border border-border bg-secondary/70 p-1"
                        >
                            <button
                                type="button"
                                class="h-8 rounded-md px-2 font-caption text-caption transition-colors"
                                :class="
                                    mode === 'factor'
                                        ? 'bg-card text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                :aria-pressed="mode === 'factor'"
                                @click="mode = 'factor'"
                            >
                                {{ t('recipes.subrecipeModal.modeFactor') }}
                            </button>
                            <button
                                type="button"
                                class="h-8 rounded-md px-2 font-caption text-caption transition-colors"
                                :class="
                                    mode === 'servings'
                                        ? 'bg-card text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                :aria-pressed="mode === 'servings'"
                                @click="mode = 'servings'"
                            >
                                {{ t('recipes.subrecipeModal.modeServings') }}
                            </button>
                            <button
                                type="button"
                                class="h-8 rounded-md px-2 font-caption text-caption transition-colors"
                                :class="
                                    mode === 'yield'
                                        ? 'bg-card text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                :aria-pressed="mode === 'yield'"
                                @click="mode = 'yield'"
                            >
                                {{ t('recipes.subrecipeModal.modeYield') }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <div
                            v-if="mode === 'factor'"
                            class="flex flex-col gap-1"
                        >
                            <label
                                class="font-caption text-caption text-muted-foreground"
                                for="subrecipe-factor-input"
                                >{{
                                    t('recipes.subrecipeModal.factorLabel')
                                }}</label
                            >
                            <Input
                                id="subrecipe-factor-input"
                                v-model="factorInput"
                                class="h-9 bg-card tabular-nums"
                                type="number"
                                min="0.01"
                                step="0.25"
                            />
                        </div>

                        <div
                            v-else-if="mode === 'servings'"
                            class="flex flex-col gap-1"
                        >
                            <label
                                class="font-caption text-caption text-muted-foreground"
                                for="subrecipe-servings-input"
                                >{{
                                    t('recipes.subrecipeModal.servingsInput')
                                }}</label
                            >
                            <Input
                                id="subrecipe-servings-input"
                                v-model="servingsInput"
                                class="h-9 bg-card tabular-nums"
                                type="number"
                                min="0.01"
                                step="1"
                            />
                        </div>

                        <template v-else>
                            <div class="flex items-end gap-2">
                                <div class="flex flex-1 flex-col gap-1">
                                    <label
                                        class="font-caption text-caption text-muted-foreground"
                                        for="subrecipe-yield-amount"
                                        >{{
                                            t(
                                                'recipes.subrecipeModal.amountLabel',
                                            )
                                        }}</label
                                    >
                                    <Input
                                        id="subrecipe-yield-amount"
                                        v-model="yieldAmountInput"
                                        class="h-9 bg-card tabular-nums"
                                        type="number"
                                        min="0.01"
                                        step="any"
                                    />
                                </div>
                                <div class="flex w-32 flex-col gap-1">
                                    <label
                                        class="font-caption text-caption text-muted-foreground"
                                        for="subrecipe-yield-unit"
                                        >{{
                                            t(
                                                'recipes.subrecipeModal.unitLabel',
                                            )
                                        }}</label
                                    >
                                    <Input
                                        id="subrecipe-yield-unit"
                                        v-model="yieldUnitInput"
                                        class="h-9 bg-card font-code text-code"
                                        :placeholder="
                                            t(
                                                'recipes.subrecipeModal.unitPlaceholder',
                                            )
                                        "
                                    />
                                </div>
                            </div>
                            <div
                                v-if="selected && selected.yields.length > 0"
                                class="flex flex-wrap items-center gap-1.5"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                    >{{
                                        t('recipes.subrecipeModal.yieldsLabel')
                                    }}</span
                                >
                                <button
                                    v-for="option in selected.yields"
                                    :key="`pick-${option.amount}-${option.unit}`"
                                    type="button"
                                    class="rounded-full px-2.5 py-0.5 font-caption text-caption transition-colors"
                                    :class="
                                        yieldUnitInput.toLowerCase() ===
                                        option.unit.toLowerCase()
                                            ? 'bg-accent text-accent-foreground'
                                            : 'bg-secondary text-secondary-foreground hover:bg-muted'
                                    "
                                    @click="
                                        chooseYield(option.amount, option.unit)
                                    "
                                >
                                    {{
                                        formatAmount(option.amount, option.unit)
                                    }}
                                </button>
                            </div>
                        </template>

                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ helpText }}
                        </p>
                    </div>

                    <div
                        v-if="validationError"
                        role="alert"
                        class="flex items-start gap-2 rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2.5 text-destructive"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="font-caption text-caption">{{
                            validationError
                        }}</span>
                    </div>

                    <div
                        class="mt-auto flex flex-col gap-1.5 rounded-md border border-border bg-card p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-caption text-caption text-muted-foreground"
                                >{{
                                    t('recipes.subrecipeModal.previewLabel')
                                }}</span
                            >
                            <Badge variant="accent" class="tabular-nums">
                                {{ factorLabel }}
                            </Badge>
                        </div>
                        <code
                            class="font-code text-code break-all text-foreground"
                            >{{
                                referenceText ||
                                t('recipes.subrecipeModal.previewEmpty')
                            }}</code
                        >
                    </div>
                </div>
            </div>

            <div
                class="flex shrink-0 items-center justify-end gap-2.5 border-t border-border bg-card px-6 py-4"
            >
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button type="button" :disabled="!canInsert" @click="insert">
                    <CornerDownLeft aria-hidden="true" />
                    {{ t('recipes.subrecipeModal.insert') }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
