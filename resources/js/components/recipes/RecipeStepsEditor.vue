<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CookingPot, Image as ImageIcon, Plus, Tag, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref, toRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import type {
    RecipeCookwareRow,
    RecipeIngredientRow,
    RecipeStepImageRow,
    RecipeStepRow,
    RecipeTimerRow,
    StepReferenceInsert,
    SubrecipeCatalogItem,
} from '@/components/recipes/recipeEditorTypes';
import {
    buildReferenceTargets,
    generateClientId,
    normalizeSearchText,
} from '@/components/recipes/recipeEditorTypes';
import {
    formatAmount,
    formatDuration,
} from '@/components/recipes/recipeFormat';
import RecipeSubrecipeModal from '@/components/recipes/RecipeSubrecipeModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    parseCooklangSegments,
    parseCookware,
    parseIngredients,
    parseTimers,
} from '@/composables/useCooklangParser';
import { store as storeStepImage } from '@/routes/recipes/steps/image';
import { destroy as destroyStepImageItem } from '@/routes/recipes/steps/images';

interface PreviewToken {
    kind:
        | 'text'
        | 'strong'
        | 'em'
        | 'ingredient'
        | 'cookware'
        | 'timer'
        | 'recipe';
    text: string;
    quantity?: number | null;
    unit?: string | null;
    durationSeconds?: number | null;
}

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        steps: RecipeStepRow[];
        ingredients: RecipeIngredientRow[];
        cookware: RecipeCookwareRow[];
        errors: Record<string, string>;
        sections: Array<{ client_id: string; name: string }>;
        validate: (field?: string) => void;
        subrecipeCatalog?: SubrecipeCatalogItem[];
        knownReferenceTargets?: Record<string, string>;
        recipeId?: string | null;
    }>(),
    {
        subrecipeCatalog: () => [],
        knownReferenceTargets: () => ({}),
        recipeId: null,
    },
);

const steps = toRef(props, 'steps');
const ingredients = toRef(props, 'ingredients');
const cookware = toRef(props, 'cookware');

const textareaRefs: Record<string, HTMLTextAreaElement | null> = {};
const lastSelections: Record<string, { start: number; end: number }> = {};
const uploadingStepIds = ref<Record<string, boolean>>({});
const photoErrors = ref<Record<string, string>>({});

function setTextareaRef(
    clientId: string,
    element: Element | { $el?: Element } | null,
): void {
    if (element instanceof HTMLTextAreaElement) {
        textareaRefs[clientId] = element;

        return;
    }

    const inner = (element as { $el?: unknown } | null)?.$el;

    textareaRefs[clientId] =
        inner instanceof HTMLTextAreaElement ? inner : null;
}

/* ------------------------------------------------------------------------ */
/* Cooklang text handling                                                    */
/* ------------------------------------------------------------------------ */

function buildIngredientToken(ingredient: {
    name: string;
    quantity?: number | null;
    quantity_text?: string | null;
    unit?: string | null;
    preparation?: string | null;
}): string {
    const quantity =
        ingredient.quantity_text ||
        (ingredient.quantity != null ? String(ingredient.quantity) : '');
    const unit = ingredient.unit ?? '';
    const quantityPart = quantity
        ? `{${quantity}${unit ? `%${unit}` : ''}}`
        : '{}';
    const preparation = ingredient.preparation
        ? `(${ingredient.preparation})`
        : '';

    return `@${ingredient.name}${quantityPart}${preparation}`;
}

function buildCookwareToken(cookwareItem: { name: string }): string {
    return `#${cookwareItem.name}{}`;
}

function buildTimerToken(
    name: string,
    quantity: number | string,
    unit: string,
): string {
    return name.trim() !== ''
        ? `~${name.trim()}{${quantity}%${unit}}`
        : `~{${quantity}%${unit}}`;
}

function setDescription(step: RecipeStepRow, value: string): void {
    step.description = value;
    syncStepFromText(step);
}

function syncStepReferences(step: RecipeStepRow): void {
    step.reference_recipe_ids = buildReferenceTargets(step.description, {
        catalog: props.subrecipeCatalog,
        knownPathTargets: props.knownReferenceTargets,
    });
}

function syncIngredientsFromText(step: RecipeStepRow): void {
    const detected = parseIngredients(step.description ?? '');
    const matchedIds: string[] = [];

    for (const ingredient of detected) {
        const recipeIngredient = props.ingredients.find(
            (candidate) =>
                candidate.name.toLowerCase() === ingredient.name.toLowerCase(),
        );

        if (
            recipeIngredient &&
            !matchedIds.includes(recipeIngredient.client_id)
        ) {
            matchedIds.push(recipeIngredient.client_id);
        }
    }

    step.ingredients = matchedIds;
}

function syncCookwareFromText(step: RecipeStepRow): void {
    const detected = parseCookware(step.description ?? '');
    const matchedIds: string[] = [];

    for (const item of detected) {
        const recipeCookware = props.cookware.find(
            (candidate) =>
                candidate.name.toLowerCase() === item.name.toLowerCase(),
        );

        if (recipeCookware && !matchedIds.includes(recipeCookware.client_id)) {
            matchedIds.push(recipeCookware.client_id);
        }
    }

    step.cookware = matchedIds;
}

function syncStepFromText(step: RecipeStepRow): void {
    syncStepReferences(step);
    syncIngredientsFromText(step);
    syncCookwareFromText(step);
}

function insertTextAt(
    step: RecipeStepRow,
    text: string,
    range?: { start: number; end: number } | null,
): void {
    const textarea = textareaRefs[step.client_id];
    const current = step.description ?? '';
    const start = range?.start ?? textarea?.selectionStart ?? current.length;
    const end = range?.end ?? textarea?.selectionEnd ?? start;

    setDescription(
        step,
        current.substring(0, start) + text + current.substring(end),
    );

    nextTick(() => {
        if (!textarea) {
            return;
        }

        textarea.focus();
        const position = start + text.length;
        textarea.selectionStart = textarea.selectionEnd = position;
    });
}

function wrapSelection(
    step: RecipeStepRow,
    before: string,
    after: string,
): void {
    const textarea = textareaRefs[step.client_id];
    const current = step.description ?? '';
    const start = textarea?.selectionStart ?? current.length;
    const end = textarea?.selectionEnd ?? start;
    const selected = current.substring(start, end);

    setDescription(
        step,
        current.substring(0, start) +
            before +
            selected +
            after +
            current.substring(end),
    );

    nextTick(() => {
        if (!textarea) {
            return;
        }

        textarea.focus();
        const position = start + before.length + selected.length;
        textarea.selectionStart = textarea.selectionEnd = position;
    });
}

/* ------------------------------------------------------------------------ */
/* Ingredient property sync (updates @references in step descriptions)       */
/* ------------------------------------------------------------------------ */

let isSyncingIngredients = false;

function snapshotIngredients(): Array<{
    name: string;
    quantity: number | null;
    quantity_text: string | null;
    unit: string | null;
    preparation: string | null;
}> {
    return props.ingredients.map((ingredient) => ({
        name: ingredient.name,
        quantity: ingredient.quantity ?? null,
        quantity_text: ingredient.quantity_text ?? null,
        unit: ingredient.unit ?? null,
        preparation: ingredient.preparation ?? null,
    }));
}

const prevIngredientSnapshot = ref(snapshotIngredients());

function escapeRegex(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

watch(
    () => props.ingredients,
    () => {
        if (isSyncingIngredients) {
            return;
        }

        const newSnapshot = snapshotIngredients();
        const oldSnapshot = prevIngredientSnapshot.value;

        for (let index = 0; index < newSnapshot.length; index++) {
            const newValue = newSnapshot[index];
            const oldValue = oldSnapshot[index];

            if (!oldValue || !newValue) {
                continue;
            }

            if (
                newValue.name === oldValue.name &&
                newValue.quantity === oldValue.quantity &&
                newValue.quantity_text === oldValue.quantity_text &&
                newValue.unit === oldValue.unit &&
                newValue.preparation === oldValue.preparation
            ) {
                continue;
            }

            const oldName = oldValue.name;

            if (!oldName) {
                continue;
            }

            isSyncingIngredients = true;
            const newReference = buildIngredientToken({
                ...newValue,
                name: newValue.name || oldName,
            });

            for (const step of props.steps) {
                if (!step.description) {
                    continue;
                }

                const text = step.description;
                const regex = new RegExp(
                    `@${escapeRegex(oldName)}(?:\\{[^}]*\\})?(?:\\([^)]*\\))?`,
                    'gi',
                );
                const match = regex.exec(text);

                if (!match) {
                    continue;
                }

                step.description =
                    text.substring(0, match.index) +
                    newReference +
                    text.substring(match.index + match[0].length);
            }

            isSyncingIngredients = false;
        }

        prevIngredientSnapshot.value = newSnapshot;
    },
    { deep: true },
);

/* ------------------------------------------------------------------------ */
/* Step CRUD                                                                 */
/* ------------------------------------------------------------------------ */

function addStep(): void {
    steps.value.push({
        client_id: generateClientId(),
        description: '',
        image_path: null,
        image_url: null,
        images: [],
        section_id: null,
        order: steps.value.length + 1,
        ingredients: [],
        cookware: [],
        reference_recipe_ids: {},
        timers: [],
    });
}

function removeStep(index: number): void {
    const step = steps.value[index];

    for (const image of step?.images ?? []) {
        if (image.preview_url?.startsWith('blob:')) {
            URL.revokeObjectURL(image.preview_url);
        }
    }

    steps.value.splice(index, 1);
}

function getStepError(index: number, field: string): string | undefined {
    return props.errors[`steps.${index}.${field}`];
}

function getTimerError(
    stepIndex: number,
    timerIndex: number,
    field: string,
): string | undefined {
    return props.errors[`steps.${stepIndex}.timers.${timerIndex}.${field}`];
}

/* ------------------------------------------------------------------------ */
/* Subrecipe modal integration                                               */
/* ------------------------------------------------------------------------ */

const subrecipeModalOpen = ref(false);
const activeSubrecipeStepId = ref<string | null>(null);
const savedSelection = ref<{ start: number; end: number } | null>(null);

function rememberSelection(step: RecipeStepRow): void {
    const textarea = textareaRefs[step.client_id];

    if (textarea) {
        lastSelections[step.client_id] = {
            start: textarea.selectionStart,
            end: textarea.selectionEnd,
        };
    }
}

function openSubrecipeModal(step: RecipeStepRow): void {
    savedSelection.value = lastSelections[step.client_id] ?? {
        start: step.description.length,
        end: step.description.length,
    };
    activeSubrecipeStepId.value = step.client_id;
    subrecipeModalOpen.value = true;
}

function handleSubrecipeInsert(payload: StepReferenceInsert): void {
    const step = steps.value.find(
        (candidate) => candidate.client_id === activeSubrecipeStepId.value,
    );

    if (!step) {
        return;
    }

    const current = step.description ?? '';
    const start = savedSelection.value?.start ?? current.length;
    const leadingSpace =
        start > 0 && start <= current.length && !/\s/.test(current[start - 1])
            ? ' '
            : '';

    insertTextAt(step, `${leadingSpace}${payload.text} `, savedSelection.value);
    syncStepReferences(step);
}

/* ------------------------------------------------------------------------ */
/* Toolbar insert popovers and dialogs                                       */
/* ------------------------------------------------------------------------ */

const ingredientPopoverStepId = ref<string | null>(null);
const ingredientSearch = ref('');
const newIngredientDialogOpen = ref(false);
const newIngredientStepId = ref<string | null>(null);
const newIngredientName = ref('');
const newIngredientQuantity = ref<string | number>('');
const newIngredientUnit = ref('');
const newIngredientPreparation = ref('');

const cookwarePopoverStepId = ref<string | null>(null);
const cookwareSearch = ref('');
const newCookwareDialogOpen = ref(false);
const newCookwareStepId = ref<string | null>(null);
const newCookwareName = ref('');
const newCookwareType = ref('tool');

const timerDialogOpen = ref(false);
const timerDialogStepId = ref<string | null>(null);
const timerDialogName = ref('');
const timerDialogQuantity = ref<string | number>('');
const timerDialogUnit = ref<'seconds' | 'minutes' | 'hours'>('minutes');

const filteredRecipeIngredients = computed(() => {
    const query = normalizeSearchText(ingredientSearch.value.trim());

    if (!query) {
        return props.ingredients;
    }

    return props.ingredients.filter((ingredient) =>
        normalizeSearchText(ingredient.name).includes(query),
    );
});

const filteredRecipeCookware = computed(() => {
    const query = normalizeSearchText(cookwareSearch.value.trim());

    if (!query) {
        return props.cookware;
    }

    return props.cookware.filter((item) =>
        normalizeSearchText(item.name).includes(query),
    );
});

function insertExistingIngredient(
    step: RecipeStepRow,
    ingredient: RecipeIngredientRow,
): void {
    insertTextAt(step, `${buildIngredientToken(ingredient)} `);
    ingredientPopoverStepId.value = null;
    ingredientSearch.value = '';
}

function openNewIngredientDialog(step: RecipeStepRow): void {
    newIngredientStepId.value = step.client_id;
    newIngredientName.value = '';
    newIngredientQuantity.value = '';
    newIngredientUnit.value = '';
    newIngredientPreparation.value = '';
    ingredientPopoverStepId.value = null;
    newIngredientDialogOpen.value = true;
}

function insertNewIngredient(): void {
    const name = newIngredientName.value.trim();
    const step = steps.value.find(
        (candidate) => candidate.client_id === newIngredientStepId.value,
    );

    if (!name || !step) {
        return;
    }

    const quantity =
        newIngredientQuantity.value !== '' &&
        !Number.isNaN(Number(newIngredientQuantity.value))
            ? Number(newIngredientQuantity.value)
            : null;
    const unit = newIngredientUnit.value.trim() || null;
    const preparation = newIngredientPreparation.value.trim() || null;

    if (!props.ingredients.some((item) => item.name === name)) {
        ingredients.value.push({
            client_id: generateClientId(),
            name,
            product_id: null,
            quantity,
            quantity_text: null,
            unit,
            preparation,
            notes: null,
            optional: false,
            order: ingredients.value.length + 1,
            section_id: null,
        });
    }

    insertTextAt(
        step,
        `${buildIngredientToken({ name, quantity, unit, preparation })} `,
    );
    newIngredientDialogOpen.value = false;
}

function insertExistingCookware(
    step: RecipeStepRow,
    item: RecipeCookwareRow,
): void {
    insertTextAt(step, `${buildCookwareToken(item)} `);
    cookwarePopoverStepId.value = null;
    cookwareSearch.value = '';
}

function openNewCookwareDialog(step: RecipeStepRow): void {
    newCookwareStepId.value = step.client_id;
    newCookwareName.value = '';
    newCookwareType.value = 'tool';
    cookwarePopoverStepId.value = null;
    newCookwareDialogOpen.value = true;
}

function insertNewCookware(): void {
    const name = newCookwareName.value.trim();
    const step = steps.value.find(
        (candidate) => candidate.client_id === newCookwareStepId.value,
    );

    if (!name || !step) {
        return;
    }

    if (!props.cookware.some((item) => item.name === name)) {
        cookware.value.push({
            client_id: generateClientId(),
            name,
            type: newCookwareType.value || 'tool',
            quantity: null,
            quantity_text: null,
            unit: null,
            section_id: null,
            order: cookware.value.length + 1,
        });
    }

    insertTextAt(step, `${buildCookwareToken({ name })} `);
    newCookwareDialogOpen.value = false;
}

function openTimerDialog(step: RecipeStepRow): void {
    timerDialogStepId.value = step.client_id;
    timerDialogName.value = '';
    timerDialogQuantity.value = '';
    timerDialogUnit.value = 'minutes';
    timerDialogOpen.value = true;
}

function insertTimerFromDialog(): void {
    const quantity = Number(timerDialogQuantity.value);
    const step = steps.value.find(
        (candidate) => candidate.client_id === timerDialogStepId.value,
    );

    if (!step || !Number.isFinite(quantity) || quantity <= 0) {
        return;
    }

    const unit = timerDialogUnit.value;
    const name = timerDialogName.value.trim();
    const seconds =
        quantity * (unit === 'hours' ? 3600 : unit === 'seconds' ? 1 : 60);

    step.timers.push({
        client_id: generateClientId(),
        name: name || t('recipes.cooklangEditor.timer'),
        duration_seconds: seconds,
        duration_unit: unit,
        order: step.timers.length + 1,
    });

    insertTextAt(
        step,
        `${buildTimerToken(name, timerDialogQuantity.value, unit)} `,
    );
    timerDialogOpen.value = false;
}

/* ------------------------------------------------------------------------ */
/* Timers                                                                    */
/* ------------------------------------------------------------------------ */

function addTimer(step: RecipeStepRow): void {
    step.timers.push({
        client_id: generateClientId(),
        name: '',
        duration_seconds: null,
        duration_unit: 'minutes',
        order: step.timers.length + 1,
    });
}

function removeTimer(step: RecipeStepRow, timerIndex: number): void {
    step.timers.splice(timerIndex, 1);
}

function removeTimerFromText(step: RecipeStepRow, timerIndex: number): void {
    const text = step.description;
    const reference = parseTimers(text)[timerIndex];

    if (!reference) {
        return;
    }

    const afterText = text.substring(reference.end);
    const spaceToRemove = afterText.startsWith(' ') ? 1 : 0;

    setDescription(
        step,
        text.substring(0, reference.start) +
            text.substring(reference.end + spaceToRemove),
    );
}

function convertSecondsToUnit(
    seconds: number,
    unit: 'seconds' | 'minutes' | 'hours',
): number {
    if (unit === 'hours') {
        return Math.round(seconds / 3600);
    }

    if (unit === 'minutes') {
        return Math.round(seconds / 60);
    }

    return seconds;
}

function convertUnitToSeconds(
    value: number,
    unit: 'seconds' | 'minutes' | 'hours',
): number {
    if (unit === 'hours') {
        return value * 3600;
    }

    if (unit === 'minutes') {
        return value * 60;
    }

    return value;
}

function getTimerDisplayValue(timer: RecipeTimerRow): number {
    const seconds = timer.duration_seconds || 0;
    const unit = timer.duration_unit || 'seconds';

    return convertSecondsToUnit(seconds, unit);
}

function syncTimerToText(step: RecipeStepRow, timerIndex: number): void {
    const timer = step.timers[timerIndex];

    if (!timer) {
        return;
    }

    const text = step.description;
    const reference = parseTimers(text)[timerIndex];

    if (!reference) {
        return;
    }

    const name = timer.name || '';
    const displayValue = getTimerDisplayValue(timer);
    const unit = timer.duration_unit || 'seconds';
    const unitCooklang =
        displayValue === 1 && unit.endsWith('s') ? unit.slice(0, -1) : unit;
    const duration = `${displayValue}%${unitCooklang}`;
    const newReference = name ? `~${name}{${duration}}` : `~{${duration}}`;

    setDescription(
        step,
        text.substring(0, reference.start) +
            newReference +
            text.substring(reference.end),
    );
}

function onTimerValueChange(
    step: RecipeStepRow,
    timerIndex: number,
    newValue: string | number,
): void {
    const timer = step.timers[timerIndex];

    if (!timer) {
        return;
    }

    const numeric = newValue ? Number(newValue) : 0;
    const unit = timer.duration_unit || 'seconds';

    timer.duration_seconds = convertUnitToSeconds(numeric, unit);
    syncTimerToText(step, timerIndex);
}

function onTimerUnitChange(
    step: RecipeStepRow,
    timerIndex: number,
    newUnit: string,
): void {
    const timer = step.timers[timerIndex];

    if (!timer) {
        return;
    }

    const oldValue = getTimerDisplayValue(timer);
    const oldUnit = timer.duration_unit || 'seconds';
    const seconds = convertUnitToSeconds(oldValue, oldUnit);

    timer.duration_unit = newUnit as 'seconds' | 'minutes' | 'hours';
    timer.duration_seconds = seconds;
    syncTimerToText(step, timerIndex);
}

/* ------------------------------------------------------------------------ */
/* Step photos                                                               */
/* ------------------------------------------------------------------------ */

function imagePreviewUrl(image: RecipeStepImageRow): string | null {
    return image.preview_url ?? image.image_url ?? null;
}

function stepPhotoName(image: RecipeStepImageRow): string {
    if (image.file?.name) {
        return image.file.name;
    }

    const fromPath = image.image_path?.split('/').pop();

    if (fromPath) {
        return fromPath;
    }

    return image.image_url?.split('/').pop() ?? 'foto';
}

function reorderStepImages(step: RecipeStepRow): void {
    step.images.forEach((image, index) => {
        image.order = index;
    });
}

function mapSavedStepImages(images: any[] | undefined): RecipeStepImageRow[] {
    return (images ?? []).map((image, index) => ({
        client_id: image.id ?? generateClientId(),
        id: image.id,
        image_path: null,
        image_url: image.image_url ?? null,
        order: image.order ?? index,
    }));
}

function syncStepImagesFromPage(
    step: RecipeStepRow,
    page: { props?: Record<string, any> },
): boolean {
    const savedRecipe = page?.props?.recipe;
    const savedStep = (savedRecipe?.steps ?? []).find(
        (candidate: any) => candidate.id === step.id,
    );

    if (!savedStep) {
        return false;
    }

    step.image_path = savedStep.image_path ?? null;
    step.image_url = savedStep.image_url ?? null;
    step.images = mapSavedStepImages(savedStep.images);

    return true;
}

function removeLocalStepImage(
    step: RecipeStepRow,
    image: RecipeStepImageRow,
): void {
    if (image.preview_url?.startsWith('blob:')) {
        URL.revokeObjectURL(image.preview_url);
    }

    step.images = step.images.filter(
        (candidate) => candidate.client_id !== image.client_id,
    );
    reorderStepImages(step);
    step.image_path = step.images[0]?.image_path ?? null;
    step.image_url = step.images[0]?.image_url ?? null;
}

function onPhotosSelected(step: RecipeStepRow, event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);

    input.value = '';

    if (files.length === 0) {
        return;
    }

    photoErrors.value[step.client_id] = '';

    if (step.id && props.recipeId) {
        uploadStepPhotos(step, files);

        return;
    }

    for (const file of files) {
        step.images.push({
            client_id: generateClientId(),
            image_path: null,
            image_url: null,
            order: step.images.length,
            file,
            preview_url: URL.createObjectURL(file),
        });
    }
}

function uploadStepPhotos(step: RecipeStepRow, files: File[]): void {
    if (!step.id || !props.recipeId || files.length === 0) {
        return;
    }

    const [file, ...rest] = files;

    uploadingStepIds.value[step.client_id] = true;

    router.post(
        storeStepImage.url([props.recipeId, step.id]),
        { image: file },
        {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                syncStepImagesFromPage(step, page);
            },
            onError: (errors) => {
                photoErrors.value[step.client_id] =
                    Object.values(errors)[0] ??
                    t('recipes.stepsEditor.photoUploadError');
            },
            onFinish: () => {
                if (rest.length > 0) {
                    uploadStepPhotos(step, rest);

                    return;
                }

                uploadingStepIds.value[step.client_id] = false;
            },
        },
    );
}

function removeStepPhoto(step: RecipeStepRow, image: RecipeStepImageRow): void {
    photoErrors.value[step.client_id] = '';

    if (step.id && props.recipeId && image.id) {
        uploadingStepIds.value[step.client_id] = true;

        router.delete(
            destroyStepImageItem.url([props.recipeId, step.id, image.id]),
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    if (!syncStepImagesFromPage(step, page)) {
                        removeLocalStepImage(step, image);
                    }
                },
                onError: (errors) => {
                    photoErrors.value[step.client_id] =
                        Object.values(errors)[0] ??
                        t('recipes.stepsEditor.photoUploadError');
                },
                onFinish: () => {
                    uploadingStepIds.value[step.client_id] = false;
                },
            },
        );

        return;
    }

    removeLocalStepImage(step, image);
}

/* ------------------------------------------------------------------------ */
/* Step text preview                                                         */
/* ------------------------------------------------------------------------ */

function parseInlineMarkdown(text: string): PreviewToken[] {
    const tokens: PreviewToken[] = [];
    const pattern = /\*\*(.+?)\*\*|\*(.+?)\*/g;
    let lastIndex = 0;
    let match: RegExpExecArray | null;

    while ((match = pattern.exec(text)) !== null) {
        if (match.index > lastIndex) {
            tokens.push({
                kind: 'text',
                text: text.substring(lastIndex, match.index),
            });
        }

        if (match[1] !== undefined) {
            tokens.push({ kind: 'strong', text: match[1] });
        } else if (match[2] !== undefined) {
            tokens.push({ kind: 'em', text: match[2] });
        }

        lastIndex = match.index + match[0].length;
    }

    if (lastIndex < text.length) {
        tokens.push({ kind: 'text', text: text.substring(lastIndex) });
    }

    return tokens;
}

function previewLine(line: string): PreviewToken[] {
    if (line === '') {
        return [{ kind: 'text', text: '' }];
    }

    const tokens: PreviewToken[] = [];

    for (const segment of parseCooklangSegments(line)) {
        if (segment.type === 'text') {
            tokens.push(...parseInlineMarkdown(segment.content));

            continue;
        }

        if (segment.type === 'timer') {
            tokens.push({
                kind: 'timer',
                text: segment.content ?? '',
                durationSeconds: segment.durationSeconds ?? null,
            });

            continue;
        }

        tokens.push({
            kind: segment.type,
            text: segment.content,
            quantity: segment.quantity ?? null,
            unit: segment.unit ?? null,
        });
    }

    return tokens;
}

function previewLines(description: string): PreviewToken[][] {
    if (!description) {
        return [];
    }

    return description.split('\n').map((line) => previewLine(line));
}

function ingredientPreviewLabel(token: PreviewToken): string {
    const amount = formatAmount(token.quantity, token.unit);

    return amount ? `${amount} ${token.text}` : token.text;
}

/* ------------------------------------------------------------------------ */
/* Referenced chips                                                          */
/* ------------------------------------------------------------------------ */

function referencedIngredientNames(step: RecipeStepRow): string[] {
    return [
        ...new Set(
            parseIngredients(step.description ?? '').map((item) => item.name),
        ),
    ];
}

function referencedCookwareNames(step: RecipeStepRow): string[] {
    return [
        ...new Set(
            parseCookware(step.description ?? '').map((item) => item.name),
        ),
    ];
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div
            v-if="steps.length === 0"
            class="rounded-md border border-dashed border-border p-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.stepsEditor.empty') }}
        </div>

        <div v-else class="flex flex-col gap-4">
            <article
                v-for="(step, index) in steps"
                :key="step.client_id"
                class="flex flex-col gap-3 rounded-md border border-border bg-background p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-primary">{{
                        t('recipes.stepsEditor.stepN', { index: index + 1 })
                    }}</span>
                    <div class="flex items-center gap-2">
                        <select
                            :id="`step-section-${index}`"
                            :value="step.section_id ?? ''"
                            :aria-label="t('recipes.stepsEditor.section')"
                            class="h-8 rounded-md border border-input bg-card px-2 font-caption text-caption text-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                            @change="
                                (event: Event) => {
                                    step.section_id =
                                        (event.target as HTMLSelectElement)
                                            .value || null;
                                }
                            "
                        >
                            <option value="">
                                {{ t('recipes.stepsEditor.noSection') }}
                            </option>
                            <option
                                v-for="section in sections"
                                :key="section.client_id"
                                :value="section.client_id"
                            >
                                {{ section.name }}
                            </option>
                        </select>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            class="text-muted-foreground hover:text-destructive"
                            :aria-label="t('recipes.stepsEditor.removeStep')"
                            @click="removeStep(index)"
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                </div>

                <div
                    class="overflow-hidden rounded-md border border-input bg-card focus-within:border-ring focus-within:ring-2 focus-within:ring-ring"
                >
                    <div
                        role="toolbar"
                        :aria-label="t('recipes.stepsEditor.toolbarAria')"
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-secondary/40 px-2.5 py-1.5"
                    >
                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-xs font-headline text-body-sm font-bold text-foreground hover:bg-secondary"
                                :aria-label="t('recipes.stepsEditor.bold')"
                                @click="wrapSelection(step, '**', '**')"
                            >
                                B
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-xs font-body text-body-sm text-foreground italic hover:bg-secondary"
                                :aria-label="t('recipes.stepsEditor.italic')"
                                @click="wrapSelection(step, '*', '*')"
                            >
                                I
                            </button>
                            <span
                                class="mx-1 h-4 w-px bg-border"
                                aria-hidden="true"
                            />

                            <Popover
                                :open="
                                    ingredientPopoverStepId === step.client_id
                                "
                                @update:open="
                                    (open: boolean) => {
                                        ingredientPopoverStepId = open
                                            ? step.client_id
                                            : null;
                                    }
                                "
                            >
                                <PopoverTrigger as-child>
                                    <button
                                        type="button"
                                        class="inline-flex h-7 items-center gap-1 rounded-xs bg-accent px-2 font-caption text-caption text-accent-foreground hover:opacity-90"
                                    >
                                        <Tag
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        @ Ingrediente
                                    </button>
                                </PopoverTrigger>
                                <PopoverContent align="start" class="w-64 p-2">
                                    <div class="flex flex-col gap-2">
                                        <Input
                                            v-model="ingredientSearch"
                                            class="h-8"
                                            :placeholder="
                                                t(
                                                    'recipes.stepsEditor.searchIngredient',
                                                )
                                            "
                                            :aria-label="
                                                t(
                                                    'recipes.stepsEditor.searchIngredient',
                                                )
                                            "
                                        />
                                        <div
                                            class="flex max-h-56 flex-col gap-0.5 overflow-y-auto"
                                        >
                                            <p
                                                v-if="
                                                    filteredRecipeIngredients.length ===
                                                    0
                                                "
                                                class="px-2 py-3 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t(
                                                        'recipes.ingredientsEditor.noProductsFound',
                                                    )
                                                }}
                                            </p>
                                            <button
                                                v-for="ingredient in filteredRecipeIngredients"
                                                :key="ingredient.client_id"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left font-body text-body-sm text-foreground hover:bg-secondary"
                                                @click="
                                                    insertExistingIngredient(
                                                        step,
                                                        ingredient,
                                                    )
                                                "
                                            >
                                                <span class="truncate">{{
                                                    ingredient.name
                                                }}</span>
                                                <span
                                                    v-if="
                                                        ingredient.quantity !=
                                                        null
                                                    "
                                                    class="shrink-0 font-caption text-caption text-muted-foreground"
                                                    >{{
                                                        formatAmount(
                                                            ingredient.quantity,
                                                            ingredient.unit,
                                                        )
                                                    }}</span
                                                >
                                            </button>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="justify-start"
                                            @click="
                                                openNewIngredientDialog(step)
                                            "
                                        >
                                            <Plus aria-hidden="true" />
                                            {{
                                                t(
                                                    'recipes.cooklangEditor.newIngredient',
                                                )
                                            }}
                                        </Button>
                                    </div>
                                </PopoverContent>
                            </Popover>

                            <Popover
                                :open="cookwarePopoverStepId === step.client_id"
                                @update:open="
                                    (open: boolean) => {
                                        cookwarePopoverStepId = open
                                            ? step.client_id
                                            : null;
                                    }
                                "
                            >
                                <PopoverTrigger as-child>
                                    <button
                                        type="button"
                                        class="inline-flex h-7 items-center gap-1 rounded-xs bg-secondary px-2 font-caption text-caption text-secondary-foreground hover:bg-muted"
                                    >
                                        <CookingPot
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        # Menaje
                                    </button>
                                </PopoverTrigger>
                                <PopoverContent align="start" class="w-64 p-2">
                                    <div class="flex flex-col gap-2">
                                        <Input
                                            v-model="cookwareSearch"
                                            class="h-8"
                                            :placeholder="
                                                t(
                                                    'recipes.stepsEditor.searchCookware',
                                                )
                                            "
                                            :aria-label="
                                                t(
                                                    'recipes.stepsEditor.searchCookware',
                                                )
                                            "
                                        />
                                        <div
                                            class="flex max-h-56 flex-col gap-0.5 overflow-y-auto"
                                        >
                                            <p
                                                v-if="
                                                    filteredRecipeCookware.length ===
                                                    0
                                                "
                                                class="px-2 py-3 text-center font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    t('recipes.form.noCookware')
                                                }}
                                            </p>
                                            <button
                                                v-for="item in filteredRecipeCookware"
                                                :key="item.client_id"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left font-body text-body-sm text-foreground hover:bg-secondary"
                                                @click="
                                                    insertExistingCookware(
                                                        step,
                                                        item,
                                                    )
                                                "
                                            >
                                                <span class="truncate">{{
                                                    item.name
                                                }}</span>
                                            </button>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="justify-start"
                                            @click="openNewCookwareDialog(step)"
                                        >
                                            <Plus aria-hidden="true" />
                                            {{
                                                t(
                                                    'recipes.cooklangEditor.newCookware',
                                                )
                                            }}
                                        </Button>
                                    </div>
                                </PopoverContent>
                            </Popover>

                            <button
                                type="button"
                                class="inline-flex h-7 items-center gap-1 rounded-xs bg-secondary px-2 font-caption text-caption text-secondary-foreground hover:bg-muted"
                                @click="openTimerDialog(step)"
                            >
                                <span aria-hidden="true">~</span>
                                Tiempo
                            </button>
                        </div>

                        <span
                            class="font-caption text-caption text-muted-foreground"
                            >{{ t('recipes.stepsEditor.cooklangFormat') }}</span
                        >
                    </div>

                    <textarea
                        :id="`step-description-${index}`"
                        :ref="
                            (element) => setTextareaRef(step.client_id, element)
                        "
                        :value="step.description"
                        :aria-label="t('recipes.stepsEditor.description')"
                        :placeholder="
                            t('recipes.stepsEditor.descriptionPlaceholder')
                        "
                        rows="3"
                        class="min-h-[110px] w-full resize-y border-0 bg-card px-3 py-2 font-code text-code text-foreground focus:ring-0 focus:outline-none"
                        @input="
                            (event: Event) =>
                                setDescription(
                                    step,
                                    (event.target as HTMLTextAreaElement).value,
                                )
                        "
                        @focus="rememberSelection(step)"
                        @blur="rememberSelection(step)"
                        @click="rememberSelection(step)"
                        @keyup="rememberSelection(step)"
                    />

                    <div
                        v-if="previewLines(step.description).length > 0"
                        aria-live="polite"
                        class="border-t border-border bg-background/70 px-3 py-2 font-body text-body-sm leading-relaxed text-foreground"
                    >
                        <div
                            v-for="(line, lineIndex) in previewLines(
                                step.description,
                            )"
                            :key="lineIndex"
                        >
                            <template
                                v-for="(token, tokenIndex) in line"
                                :key="tokenIndex"
                            >
                                <strong
                                    v-if="token.kind === 'strong'"
                                    class="font-semibold"
                                    >{{ token.text }}</strong
                                >
                                <em
                                    v-else-if="token.kind === 'em'"
                                    class="italic"
                                    >{{ token.text }}</em
                                >
                                <span
                                    v-else-if="token.kind === 'ingredient'"
                                    class="rounded-xs bg-accent px-1.5 py-0.5 font-label text-caption text-accent-foreground"
                                    >{{ ingredientPreviewLabel(token) }}</span
                                >
                                <span
                                    v-else-if="token.kind === 'cookware'"
                                    class="rounded-xs bg-secondary px-1.5 py-0.5 font-label text-caption text-secondary-foreground"
                                    >{{ token.text }}</span
                                >
                                <span
                                    v-else-if="token.kind === 'timer'"
                                    class="rounded-xs bg-secondary px-1.5 py-0.5 font-label text-caption text-secondary-foreground"
                                    >{{ token.text ? `${token.text}: ` : ''
                                    }}{{
                                        token.durationSeconds != null
                                            ? formatDuration(
                                                  token.durationSeconds,
                                              )
                                            : ''
                                    }}</span
                                >
                                <span
                                    v-else-if="token.kind === 'recipe'"
                                    class="rounded-xs border border-primary/25 bg-primary/15 px-1.5 py-0.5 font-label text-caption text-primary"
                                    >@{{ token.text
                                    }}<template v-if="token.quantity != null">
                                        ·
                                        {{
                                            formatAmount(
                                                token.quantity,
                                                token.unit,
                                            )
                                        }}</template
                                    ></span
                                >
                                <span v-else>{{ token.text }}</span>
                            </template>
                        </div>
                    </div>
                </div>

                <InputError :message="getStepError(index, 'description')" />

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <Badge
                            v-for="name in referencedIngredientNames(step)"
                            :key="`ing-${name}`"
                            variant="accent"
                        >
                            @{{ name }}
                        </Badge>
                        <Badge
                            v-for="name in referencedCookwareNames(step)"
                            :key="`cw-${name}`"
                            variant="secondary"
                        >
                            #{{ name }}
                        </Badge>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <Button
                            :id="`step-recipe-reference-${index}`"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 px-2.5 font-caption text-caption"
                            @click="openSubrecipeModal(step)"
                        >
                            + {{ t('recipes.stepsEditor.addSubrecipe') }}
                        </Button>
                        <label
                            class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-md border border-border bg-card px-2.5 font-caption text-caption text-foreground hover:bg-secondary"
                            :class="
                                uploadingStepIds[step.client_id]
                                    ? 'pointer-events-none opacity-50'
                                    : ''
                            "
                        >
                            <ImageIcon
                                class="size-3.5 text-primary"
                                aria-hidden="true"
                            />
                            <span>{{ t('recipes.stepsEditor.addPhoto') }}</span>
                            <input
                                type="file"
                                accept="image/*"
                                multiple
                                class="sr-only"
                                :disabled="
                                    Boolean(uploadingStepIds[step.client_id])
                                "
                                :aria-label="
                                    t('recipes.stepsEditor.addPhotoAria')
                                "
                                @change="
                                    (event: Event) =>
                                        onPhotosSelected(step, event)
                                "
                            />
                        </label>
                    </div>
                </div>

                <div
                    v-if="
                        step.images.length > 0 ||
                        uploadingStepIds[step.client_id]
                    "
                    class="flex flex-col gap-2 rounded-md border border-border bg-secondary p-2"
                >
                    <div
                        v-if="step.images.length > 0"
                        class="flex flex-wrap gap-2"
                    >
                        <div
                            v-for="(image, imageIndex) in step.images"
                            :key="image.client_id"
                            class="flex w-24 flex-col gap-1"
                        >
                            <div
                                class="relative h-16 w-24 overflow-hidden rounded-xs border border-border bg-card"
                            >
                                <img
                                    v-if="imagePreviewUrl(image)"
                                    :src="imagePreviewUrl(image) ?? undefined"
                                    :alt="t('recipes.stepsEditor.photoStored')"
                                    class="h-full w-full object-cover"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="absolute top-0.5 right-0.5 h-6 w-6 rounded-full bg-background/80 text-muted-foreground hover:text-destructive"
                                    :disabled="
                                        Boolean(
                                            uploadingStepIds[step.client_id],
                                        )
                                    "
                                    :aria-label="
                                        t('recipes.stepsEditor.removePhotoN', {
                                            index: imageIndex + 1,
                                        })
                                    "
                                    @click="removeStepPhoto(step, image)"
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </div>
                            <p
                                class="truncate font-caption text-caption text-muted-foreground"
                                :title="stepPhotoName(image)"
                            >
                                {{
                                    image.file
                                        ? t('recipes.stepsEditor.photoPending')
                                        : stepPhotoName(image)
                                }}
                            </p>
                        </div>
                    </div>
                    <p
                        v-if="uploadingStepIds[step.client_id]"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('recipes.stepsEditor.uploadingPhoto') }}
                    </p>
                </div>
                <InputError :message="photoErrors[step.client_id]" />

                <div
                    class="flex flex-col gap-2 rounded-md border border-border bg-card p-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('recipes.stepsEditor.timersTitle') }}
                        </span>
                        <button
                            type="button"
                            class="font-caption text-caption text-primary hover:underline"
                            @click="addTimer(step)"
                        >
                            {{ t('recipes.stepsEditor.addTimer') }}
                        </button>
                    </div>

                    <div
                        v-if="step.timers.length > 0"
                        class="flex flex-col gap-2"
                    >
                        <div
                            v-for="(timer, timerIndex) in step.timers"
                            :key="timer.client_id"
                            class="grid grid-cols-12 items-start gap-2"
                        >
                            <div
                                class="col-span-12 flex flex-col gap-1 sm:col-span-5"
                            >
                                <Input
                                    :id="`timer-name-${index}-${timerIndex}`"
                                    v-model="timer.name"
                                    class="h-8"
                                    :placeholder="
                                        t(
                                            'recipes.stepsEditor.timerNamePlaceholder',
                                        )
                                    "
                                    :aria-label="
                                        t('recipes.stepsEditor.timerName')
                                    "
                                    @update:model-value="
                                        syncTimerToText(step, timerIndex)
                                    "
                                />
                                <InputError
                                    :message="
                                        getTimerError(index, timerIndex, 'name')
                                    "
                                />
                            </div>
                            <div
                                class="col-span-6 flex flex-col gap-1 sm:col-span-3"
                            >
                                <Input
                                    :id="`timer-duration-${index}-${timerIndex}`"
                                    :model-value="getTimerDisplayValue(timer)"
                                    class="h-8 px-2 tabular-nums"
                                    type="number"
                                    min="1"
                                    placeholder="0"
                                    :aria-label="
                                        t('recipes.stepsEditor.timerDuration')
                                    "
                                    @update:model-value="
                                        (value: string | number) =>
                                            onTimerValueChange(
                                                step,
                                                timerIndex,
                                                value,
                                            )
                                    "
                                />
                                <InputError
                                    :message="
                                        getTimerError(
                                            index,
                                            timerIndex,
                                            'duration_seconds',
                                        )
                                    "
                                />
                            </div>
                            <div
                                class="col-span-5 flex flex-col gap-1 sm:col-span-3"
                            >
                                <select
                                    :id="`timer-unit-${index}-${timerIndex}`"
                                    :value="timer.duration_unit"
                                    :aria-label="
                                        t('recipes.stepsEditor.timerUnit')
                                    "
                                    class="h-8 rounded-md border border-input bg-card px-2 font-caption text-caption text-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                                    @change="
                                        (event: Event) =>
                                            onTimerUnitChange(
                                                step,
                                                timerIndex,
                                                (
                                                    event.target as HTMLSelectElement
                                                ).value,
                                            )
                                    "
                                >
                                    <option value="seconds">
                                        {{ t('recipes.stepsEditor.seconds') }}
                                    </option>
                                    <option value="minutes">
                                        {{ t('recipes.stepsEditor.minutes') }}
                                    </option>
                                    <option value="hours">
                                        {{ t('recipes.stepsEditor.hours') }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-span-1 flex justify-end">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-muted-foreground hover:text-destructive"
                                    :aria-label="
                                        t('recipes.stepsEditor.removeTimer')
                                    "
                                    @click="
                                        removeTimerFromText(step, timerIndex);
                                        removeTimer(step, timerIndex);
                                    "
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <Button type="button" class="self-start" @click="addStep">
            <Plus aria-hidden="true" />
            {{ t('recipes.stepsEditor.add') }}
        </Button>

        <RecipeSubrecipeModal
            v-model:open="subrecipeModalOpen"
            :catalog="props.subrecipeCatalog"
            :recipe-id="props.recipeId"
            @insert="handleSubrecipeInsert"
        />

        <Dialog v-model:open="newIngredientDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{
                        t('recipes.cooklangEditor.newIngredient')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('recipes.cooklangEditor.newIngredientDescription')
                    }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-2">
                    <div class="grid gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="new-step-ingredient-name"
                            >{{
                                t('recipes.cooklangEditor.ingredientName')
                            }}</label
                        >
                        <Input
                            id="new-step-ingredient-name"
                            v-model="newIngredientName"
                            :placeholder="
                                t(
                                    'recipes.cooklangEditor.ingredientNamePlaceholder',
                                )
                            "
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <label
                                class="font-label text-label-md text-foreground"
                                for="new-step-ingredient-quantity"
                                >{{
                                    t('recipes.cooklangEditor.quantity')
                                }}</label
                            >
                            <Input
                                id="new-step-ingredient-quantity"
                                v-model="newIngredientQuantity"
                                type="number"
                                step="0.5"
                                placeholder="200"
                            />
                        </div>
                        <div class="grid gap-2">
                            <label
                                class="font-label text-label-md text-foreground"
                                for="new-step-ingredient-unit"
                                >{{ t('recipes.cooklangEditor.unit') }}</label
                            >
                            <Input
                                id="new-step-ingredient-unit"
                                v-model="newIngredientUnit"
                                :placeholder="
                                    t('recipes.cooklangEditor.unitPlaceholder')
                                "
                            />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="new-step-ingredient-preparation"
                            >{{
                                t('recipes.cooklangEditor.preparation')
                            }}</label
                        >
                        <Input
                            id="new-step-ingredient-preparation"
                            v-model="newIngredientPreparation"
                            :placeholder="
                                t(
                                    'recipes.cooklangEditor.preparationPlaceholder',
                                )
                            "
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="newIngredientDialogOpen = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="!newIngredientName.trim()"
                        @click="insertNewIngredient"
                    >
                        {{ t('recipes.cooklangEditor.insert') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="newCookwareDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{
                        t('recipes.cooklangEditor.newCookware')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('recipes.cooklangEditor.newIngredientDescription')
                    }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-2">
                    <div class="grid gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="new-step-cookware-name"
                            >{{
                                t('recipes.cooklangEditor.cookwareName')
                            }}</label
                        >
                        <Input
                            id="new-step-cookware-name"
                            v-model="newCookwareName"
                            :placeholder="
                                t(
                                    'recipes.cooklangEditor.cookwareNamePlaceholder',
                                )
                            "
                        />
                    </div>
                    <div class="grid gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="new-step-cookware-type"
                            >{{ t('recipes.cooklangEditor.type') }}</label
                        >
                        <select
                            id="new-step-cookware-type"
                            v-model="newCookwareType"
                            class="h-9 rounded-md border border-input bg-card px-2 font-body text-body-sm text-foreground"
                        >
                            <option value="tool">
                                {{ t('recipes.cooklangEditor.tool') }}
                            </option>
                            <option value="supply">
                                {{ t('recipes.cooklangEditor.material') }}
                            </option>
                        </select>
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="newCookwareDialogOpen = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="!newCookwareName.trim()"
                        @click="insertNewCookware"
                    >
                        {{ t('recipes.cooklangEditor.insert') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="timerDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{
                        t('recipes.cooklangEditor.timer')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('recipes.cooklangEditor.timerDescription')
                    }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-2">
                    <div class="grid gap-2">
                        <label
                            class="font-label text-label-md text-foreground"
                            for="new-step-timer-name"
                            >{{ t('recipes.cooklangEditor.timerName') }}</label
                        >
                        <Input
                            id="new-step-timer-name"
                            v-model="timerDialogName"
                            :placeholder="
                                t('recipes.cooklangEditor.timerNamePlaceholder')
                            "
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <label
                                class="font-label text-label-md text-foreground"
                                for="new-step-timer-quantity"
                                >{{
                                    t('recipes.cooklangEditor.duration')
                                }}</label
                            >
                            <Input
                                id="new-step-timer-quantity"
                                v-model="timerDialogQuantity"
                                type="number"
                                min="1"
                                placeholder="5"
                            />
                        </div>
                        <div class="grid gap-2">
                            <label
                                class="font-label text-label-md text-foreground"
                                for="new-step-timer-unit"
                                >{{ t('recipes.cooklangEditor.unit') }}</label
                            >
                            <select
                                id="new-step-timer-unit"
                                v-model="timerDialogUnit"
                                class="h-9 rounded-md border border-input bg-card px-2 font-body text-body-sm text-foreground"
                            >
                                <option value="seconds">
                                    {{ t('recipes.stepsEditor.seconds') }}
                                </option>
                                <option value="minutes">
                                    {{ t('recipes.stepsEditor.minutes') }}
                                </option>
                                <option value="hours">
                                    {{ t('recipes.stepsEditor.hours') }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="timerDialogOpen = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="timerDialogQuantity === ''"
                        @click="insertTimerFromDialog"
                    >
                        {{ t('recipes.cooklangEditor.insert') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
