<script setup lang="ts">
import { Check, ChevronDown, Search, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

export interface MultiSelectOption {
    value: string;
    label: string;
    description?: string | null;
    group?: string | null;
    disabled?: boolean;
}

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        modelValue: string[];
        options: MultiSelectOption[];
        placeholder?: string;
        searchPlaceholder?: string;
        emptyText?: string;
        clearLabel?: string;
        disabled?: boolean;
        invalid?: boolean;
        id?: string;
    }>(),
    {
        placeholder: undefined,
        searchPlaceholder: undefined,
        emptyText: undefined,
        clearLabel: undefined,
        disabled: false,
        invalid: false,
        id: undefined,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

const open = ref(false);
const query = ref('');
const root = ref<HTMLElement | null>(null);

const selectedOptions = computed(() =>
    props.modelValue
        .map((value) => props.options.find((option) => option.value === value))
        .filter((option): option is MultiSelectOption => Boolean(option)),
);

const filteredOptions = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return props.options;
    }

    return props.options.filter(
        (option) =>
            option.label.toLowerCase().includes(term) ||
            (option.description ?? '').toLowerCase().includes(term),
    );
});

const groupedOptions = computed(() => {
    const groups: Array<{ name: string | null; options: MultiSelectOption[] }> =
        [];

    for (const option of filteredOptions.value) {
        const name = option.group ?? null;
        const existing = groups.find((group) => group.name === name);

        if (existing) {
            existing.options.push(option);
        } else {
            groups.push({ name, options: [option] });
        }
    }

    return groups;
});

const resolvedPlaceholder = computed(
    () => props.placeholder ?? t('common.multiSelect.placeholder'),
);
const resolvedSearchPlaceholder = computed(
    () =>
        props.searchPlaceholder ?? t('common.multiSelect.searchPlaceholder'),
);
const resolvedEmptyText = computed(
    () => props.emptyText ?? t('common.multiSelect.empty'),
);
const resolvedClearLabel = computed(
    () => props.clearLabel ?? t('common.multiSelect.clear'),
);

function toggleOpen(): void {
    if (props.disabled) {
        return;
    }

    open.value = !open.value;

    if (!open.value) {
        query.value = '';
    }
}

function toggleOption(option: MultiSelectOption): void {
    if (option.disabled) {
        return;
    }

    const next = props.modelValue.includes(option.value)
        ? props.modelValue.filter((value) => value !== option.value)
        : [...props.modelValue, option.value];

    emit('update:modelValue', next);
}

function removeValue(value: string, event?: Event): void {
    event?.stopPropagation();
    emit(
        'update:modelValue',
        props.modelValue.filter((item) => item !== value),
    );
}

function clearAll(): void {
    emit('update:modelValue', []);
    query.value = '';
}

function onDocumentPointerDown(event: PointerEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) {
        open.value = false;
        query.value = '';
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open.value) {
        // Close only the dropdown: stop the event before it reaches the
        // enclosing dialog's Escape listener (registered on window).
        event.preventDefault();
        event.stopPropagation();
        open.value = false;
        query.value = '';
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onDocumentPointerDown);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative w-full">
        <div
            :id="id"
            role="combobox"
            tabindex="0"
            aria-haspopup="listbox"
            :aria-expanded="open"
            :aria-invalid="invalid || undefined"
            :aria-disabled="disabled || undefined"
            class="flex min-h-10 w-full cursor-pointer items-center justify-between gap-2 rounded-md border border-input bg-background px-2.5 py-1.5 text-left font-body text-body-sm text-foreground hover:bg-secondary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive"
            :class="disabled ? 'cursor-not-allowed opacity-60' : ''"
            @click="toggleOpen"
            @keydown.enter.prevent="toggleOpen"
            @keydown.space.prevent="toggleOpen"
        >
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
                <span
                    v-for="option in selectedOptions"
                    :key="option.value"
                    class="inline-flex items-center gap-1 rounded-md bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
                >
                    <span>{{ option.label }}</span>
                    <button
                        v-if="!disabled"
                        type="button"
                        :aria-label="
                            t('common.multiSelect.remove', {
                                label: option.label,
                            })
                        "
                        class="inline-flex items-center justify-center text-muted-foreground hover:text-foreground"
                        @click="removeValue(option.value, $event)"
                    >
                        <X class="size-3" aria-hidden="true" />
                    </button>
                </span>
                <span
                    v-if="selectedOptions.length === 0"
                    class="truncate text-muted-foreground"
                >
                    {{ resolvedPlaceholder }}
                </span>
            </div>
            <ChevronDown
                class="size-4 shrink-0 text-muted-foreground transition-transform duration-150"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </div>

        <div
            v-if="open"
            role="listbox"
            aria-multiselectable="true"
            class="absolute inset-x-0 top-full z-30 mt-1 overflow-hidden rounded-lg border border-border bg-card shadow-lg"
        >
            <div class="border-b border-border bg-card p-2">
                <div class="relative flex items-center">
                    <Search
                        class="pointer-events-none absolute left-2.5 size-3.5 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <input
                        v-model="query"
                        type="text"
                        :placeholder="resolvedSearchPlaceholder"
                        class="h-8 w-full rounded-md border border-input bg-background pr-3 pl-8 font-body text-body-sm text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                        @click.stop
                    />
                </div>
            </div>

            <div class="max-h-48 overflow-y-auto py-1">
                <template v-if="filteredOptions.length > 0">
                    <template
                        v-for="group in groupedOptions"
                        :key="group.name ?? '__ungrouped'"
                    >
                        <p
                            v-if="group.name"
                            class="px-3 py-1 font-caption text-caption text-muted-foreground"
                        >
                            {{ group.name }}
                        </p>
                        <button
                            v-for="option in group.options"
                            :key="option.value"
                            type="button"
                            role="option"
                            :aria-selected="
                                modelValue.includes(option.value)
                            "
                            :disabled="option.disabled"
                            class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left font-body text-body-sm hover:bg-secondary/50 disabled:cursor-not-allowed disabled:opacity-60"
                            :class="
                                modelValue.includes(option.value)
                                    ? 'bg-secondary/60 text-primary'
                                    : 'text-foreground'
                            "
                            @click.stop="toggleOption(option)"
                        >
                            <span class="min-w-0">
                                <span class="block truncate">
                                    {{ option.label }}
                                </span>
                                <span
                                    v-if="option.description"
                                    class="block truncate font-caption text-caption text-muted-foreground"
                                >
                                    {{ option.description }}
                                </span>
                            </span>
                            <Check
                                v-if="modelValue.includes(option.value)"
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                        </button>
                    </template>
                </template>
                <p
                    v-else
                    class="px-3 py-2 font-body text-body-sm text-muted-foreground"
                >
                    {{ resolvedEmptyText }}
                </p>
            </div>

            <div
                v-if="selectedOptions.length > 0"
                class="flex items-center justify-between gap-2 border-t border-border px-3 py-2 font-caption text-caption text-muted-foreground"
            >
                <span>
                    {{
                        t('common.multiSelect.selectedCount', {
                            count: selectedOptions.length,
                        })
                    }}
                </span>
                <button
                    type="button"
                    class="font-caption text-caption text-foreground hover:underline"
                    @click.stop="clearAll"
                >
                    {{ resolvedClearLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
