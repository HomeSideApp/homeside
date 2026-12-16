<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Check, Plus, Trash2 } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { ref, toRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Combobox,
    ComboboxAnchor,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useHousehold } from '@/composables/useHousehold';

interface Product {
    id: string;
    name: string;
    is_personal?: boolean;
}

interface RecipeIngredient {
    client_id: string;
    id?: string;
    name: string;
    product_id: string | null;
    quantity: number | null;
    quantity_text: string | null;
    unit: string | null;
    preparation: string | null;
    notes: string | null;
    optional: boolean;
    order: number | null;
    section_id: string | null;
}

const { t } = useI18n();
const { householdUrl } = useHousehold();

const props = defineProps<{
    ingredients: RecipeIngredient[];
    products: Product[];
    errors: Record<string, string>;
    sections: Array<{ client_id: string; name: string }>;
    validate: (field?: string) => void;
}>();

const ingredients = toRef(props, 'ingredients');

const searchQueries = ref<Record<string, string>>({});
const creatingProducts = ref<Record<string, boolean>>({});
const allProducts = ref<Product[]>([...props.products]);
const page = usePage();

// Watch for new products arriving via flash data
watch(
    () =>
        (page.props.flash as Record<string, unknown>)?.newProduct as
            Product | undefined,
    (newProduct) => {
        if (
            newProduct &&
            !allProducts.value.find((p) => p.id === newProduct.id)
        ) {
            allProducts.value.push(newProduct);
        }
    },
);

function generateClientId(): string {
    return crypto.randomUUID();
}

function addIngredient() {
    ingredients.value.push({
        client_id: generateClientId(),
        name: '',
        product_id: null,
        quantity: null,
        quantity_text: null,
        unit: null,
        preparation: null,
        notes: null,
        optional: false,
        order: ingredients.value.length + 1,
        section_id: null,
    });
}

function removeIngredient(index: number) {
    ingredients.value.splice(index, 1);
}

function getIngredientError(index: number, field: string): string | undefined {
    return props.errors[`ingredients.${index}.${field}`];
}

/** Filter products based on search query for a specific ingredient */
function filteredProducts(clientId: string): Product[] {
    const query = searchQueries.value[clientId]?.toLowerCase() ?? '';

    if (query.length === 0) {
        return allProducts.value;
    }

    return allProducts.value.filter((p) =>
        p.name.toLowerCase().includes(query),
    );
}

/** Handle product selection from combobox */
function selectProduct(ingredient: RecipeIngredient, product: Product | null) {
    ingredient.product_id = product?.id ?? null;

    if (product) {
        ingredient.name = product.name;
        searchQueries.value[ingredient.client_id] = product.name;
    }

    props.validate(
        `ingredients.${props.ingredients.indexOf(ingredient)}.product_id`,
    );
    props.validate(`ingredients.${props.ingredients.indexOf(ingredient)}.name`);
}

/** Create a personal product using Inertia */
function createPersonalProduct(ingredient: RecipeIngredient) {
    const query = searchQueries.value[ingredient.client_id];

    if (!query || query.length < 1) {
        return;
    }

    creatingProducts.value[ingredient.client_id] = true;

    const form = useForm({ name: query });

    form.post(householdUrl('/personal-products'), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            creatingProducts.value[ingredient.client_id] = false;
        },
        onError: () => {
            creatingProducts.value[ingredient.client_id] = false;
        },
    });
}

/** Get the display name for a product */
function getProductDisplayName(productId: string | null): string {
    if (!productId) {
        return '';
    }

    const product = allProducts.value.find((p) => p.id === productId);

    return product?.name ?? '';
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div
            v-if="ingredients.length === 0"
            class="rounded-md border border-dashed border-border p-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.ingredientsEditor.empty') }}
        </div>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="(ingredient, index) in ingredients"
                :key="ingredient.client_id"
                class="flex flex-col gap-2 rounded-md border border-border bg-background p-3"
            >
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('recipes.ingredientsEditor.ingredientN', {
                                index: index + 1,
                            })
                        }}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        class="text-muted-foreground hover:text-destructive"
                        :aria-label="t('recipes.ingredientsEditor.remove')"
                        @click="removeIngredient(index)"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>

                <div class="grid grid-cols-12 items-start gap-2">
                    <div class="col-span-12 flex flex-col gap-1 sm:col-span-4">
                        <Input
                            :id="`ingredient-name-${index}`"
                            v-model="ingredient.name"
                            class="h-9"
                            :placeholder="
                                t('recipes.ingredientsEditor.namePlaceholder')
                            "
                            :aria-label="t('recipes.ingredientsEditor.name')"
                            @blur="validate(`ingredients.${index}.name`)"
                            @input="validate(`ingredients.${index}.name`)"
                        />
                        <InputError
                            :message="getIngredientError(index, 'name')"
                        />
                    </div>

                    <div class="col-span-12 flex flex-col gap-1 sm:col-span-4">
                        <Combobox
                            :model-value="ingredient.product_id ?? undefined"
                            @update:model-value="
                                (val: AcceptableValue) => {
                                    const product = allProducts.find(
                                        (p) => p.id === val,
                                    );
                                    selectProduct(ingredient, product ?? null);
                                }
                            "
                        >
                            <ComboboxAnchor
                                class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-2.5 py-2 text-body-sm transition-[color,box-shadow] outline-none focus-within:border-ring focus-within:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <ComboboxInput
                                    :aria-label="
                                        t('recipes.ingredientsEditor.product')
                                    "
                                    :placeholder="
                                        t(
                                            'recipes.ingredientsEditor.selectProduct',
                                        )
                                    "
                                    :model-value="
                                        searchQueries[ingredient.client_id] ??
                                        (ingredient.product_id
                                            ? getProductDisplayName(
                                                  ingredient.product_id,
                                              )
                                            : '')
                                    "
                                    @input="
                                        (e: Event) => {
                                            const target =
                                                e.target as HTMLInputElement;
                                            searchQueries[
                                                ingredient.client_id
                                            ] = target.value;
                                        }
                                    "
                                    class="w-full bg-transparent outline-none placeholder:text-muted-foreground"
                                />
                            </ComboboxAnchor>
                            <ComboboxList
                                class="w-[var(--reka-combobox-trigger-width)]"
                            >
                                <ComboboxEmpty>
                                    <div
                                        class="flex flex-col items-start gap-2 p-2"
                                    >
                                        <span
                                            class="font-body text-body-sm text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'recipes.ingredientsEditor.noProductsFound',
                                                )
                                            }}
                                        </span>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="
                                                creatingProducts[
                                                    ingredient.client_id
                                                ] ||
                                                !(
                                                    searchQueries[
                                                        ingredient.client_id
                                                    ]?.length > 0
                                                )
                                            "
                                            @click="
                                                createPersonalProduct(
                                                    ingredient,
                                                )
                                            "
                                        >
                                            <Plus aria-hidden="true" />
                                            {{
                                                t(
                                                    'recipes.ingredientsEditor.createPersonalProduct',
                                                    {
                                                        name: searchQueries[
                                                            ingredient.client_id
                                                        ],
                                                    },
                                                )
                                            }}
                                        </Button>
                                    </div>
                                </ComboboxEmpty>
                                <ComboboxItem
                                    v-for="product in filteredProducts(
                                        ingredient.client_id,
                                    )"
                                    :key="product.id"
                                    :value="product.id"
                                    class="text-left"
                                >
                                    <Check
                                        v-if="
                                            ingredient.product_id === product.id
                                        "
                                        class="mr-2 h-4 w-4 shrink-0"
                                    />
                                    <span class="flex-1">{{
                                        product.name
                                    }}</span>
                                    <span
                                        v-if="product.is_personal"
                                        class="font-caption text-caption text-muted-foreground"
                                        >(personal)</span
                                    >
                                </ComboboxItem>
                            </ComboboxList>
                        </Combobox>
                        <InputError
                            :message="getIngredientError(index, 'product_id')"
                        />
                    </div>

                    <div class="col-span-6 flex flex-col gap-1 sm:col-span-2">
                        <Input
                            :id="`ingredient-quantity-${index}`"
                            :model-value="ingredient.quantity ?? undefined"
                            class="h-9 px-2 tabular-nums"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="0"
                            :aria-label="
                                t('recipes.ingredientsEditor.quantity')
                            "
                            @update:model-value="
                                (val: string | number) => {
                                    ingredient.quantity = val
                                        ? Number(val)
                                        : null;
                                    validate(`ingredients.${index}.quantity`);
                                }
                            "
                            @blur="validate(`ingredients.${index}.quantity`)"
                        />
                        <InputError
                            :message="getIngredientError(index, 'quantity')"
                        />
                    </div>

                    <div class="col-span-6 flex flex-col gap-1 sm:col-span-2">
                        <Input
                            :id="`ingredient-unit-${index}`"
                            :model-value="ingredient.unit ?? undefined"
                            class="h-9 px-2"
                            :placeholder="
                                t('recipes.ingredientsEditor.unitPlaceholder')
                            "
                            :aria-label="t('recipes.ingredientsEditor.unit')"
                            @update:model-value="
                                (val: string | number) => {
                                    ingredient.unit = val ? String(val) : null;
                                    validate(`ingredients.${index}.unit`);
                                }
                            "
                            @blur="validate(`ingredients.${index}.unit`)"
                        />
                        <InputError
                            :message="getIngredientError(index, 'unit')"
                        />
                    </div>

                    <div class="col-span-12 flex flex-col gap-1 sm:col-span-4">
                        <Input
                            :id="`ingredient-preparation-${index}`"
                            :model-value="ingredient.preparation ?? undefined"
                            class="h-9"
                            :placeholder="
                                t(
                                    'recipes.ingredientsEditor.preparationPlaceholder',
                                )
                            "
                            :aria-label="
                                t('recipes.ingredientsEditor.preparation')
                            "
                            @update:model-value="
                                (val: string | number) => {
                                    ingredient.preparation = val
                                        ? String(val)
                                        : null;
                                    validate(
                                        `ingredients.${index}.preparation`,
                                    );
                                }
                            "
                            @blur="validate(`ingredients.${index}.preparation`)"
                        />
                        <InputError
                            :message="getIngredientError(index, 'preparation')"
                        />
                    </div>

                    <div class="col-span-12 flex flex-col gap-1 sm:col-span-3">
                        <Input
                            :id="`ingredient-notes-${index}`"
                            :model-value="ingredient.notes ?? undefined"
                            class="h-9"
                            :placeholder="
                                t('recipes.ingredientsEditor.notesPlaceholder')
                            "
                            :aria-label="t('recipes.ingredientsEditor.notes')"
                            @update:model-value="
                                (val: string | number) => {
                                    ingredient.notes = val ? String(val) : null;
                                    validate(`ingredients.${index}.notes`);
                                }
                            "
                            @blur="validate(`ingredients.${index}.notes`)"
                        />
                        <InputError
                            :message="getIngredientError(index, 'notes')"
                        />
                    </div>

                    <div
                        v-if="sections.length > 0"
                        class="col-span-12 flex flex-col gap-1 sm:col-span-3"
                    >
                        <Select
                            :model-value="ingredient.section_id ?? '__none__'"
                            @update:model-value="
                                (val: AcceptableValue) => {
                                    ingredient.section_id =
                                        val === '__none__' ? null : String(val);
                                    validate(`ingredients.${index}.section_id`);
                                }
                            "
                        >
                            <SelectTrigger
                                class="h-9 w-full px-2"
                                :aria-label="
                                    t('recipes.ingredientsEditor.section')
                                "
                            >
                                <SelectValue
                                    :placeholder="
                                        t('recipes.ingredientsEditor.noSection')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__none__">{{
                                    t('recipes.ingredientsEditor.noSection')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="section in sections"
                                    :key="section.client_id"
                                    :value="section.client_id"
                                >
                                    {{ section.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="getIngredientError(index, 'section_id')"
                        />
                    </div>

                    <div
                        class="col-span-12 flex items-center gap-2 pt-1 sm:col-span-2"
                    >
                        <Checkbox
                            :id="`ingredient-optional-${index}`"
                            class="size-4"
                            :checked="ingredient.optional"
                            @update:checked="
                                (val: boolean) => {
                                    ingredient.optional = val;
                                    validate(`ingredients.${index}.optional`);
                                }
                            "
                        />
                        <label
                            :for="`ingredient-optional-${index}`"
                            class="font-caption text-caption text-foreground"
                            >{{
                                t('recipes.ingredientsEditor.optional')
                            }}</label
                        >
                    </div>
                </div>
            </div>
        </div>

        <Button
            type="button"
            variant="secondary"
            size="sm"
            class="self-start"
            @click="addIngredient"
        >
            <Plus aria-hidden="true" />
            {{ t('recipes.ingredientsEditor.add') }}
        </Button>
    </div>
</template>
