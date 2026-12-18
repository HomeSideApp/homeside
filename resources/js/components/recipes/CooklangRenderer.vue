<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Clock, BookOpen } from '@lucide/vue';
import { computed } from 'vue';
import {
    hasCooklangSyntax,
    parseCooklangSegments,
} from '@/composables/useCooklangParser';
import { show } from '@/routes/recipes';

interface RecipeIngredient {
    id: string;
    name: string;
    quantity: number | null;
    unit: string | null;
    preparation: string | null;
}

interface RecipeCookware {
    id: string;
    name: string;
}

interface RecipeTimer {
    id: string;
    name: string | null;
    duration_seconds: number;
}

interface RecipeReference {
    path: string;
    referenced_recipe: { id: string; name: string } | null;
}

const props = defineProps<{
    text: string;
    ingredients?: RecipeIngredient[];
    cookware?: RecipeCookware[];
    timers?: RecipeTimer[];
    references?: RecipeReference[];
}>();

interface TextSegment {
    type:
        | 'text'
        | 'ingredient'
        | 'cookware'
        | 'timer'
        | 'recipe'
        | 'section'
        | 'note';
    content: string;
    quantity?: number | null;
    unit?: string | null;
    preparation?: string | null;
    durationSeconds?: number | null;
}

function resolvedRecipe(path: string): RecipeReference['referenced_recipe'] {
    return (
        props.references?.find((reference) => reference.path === path)
            ?.referenced_recipe ?? null
    );
}

const segments = computed<TextSegment[]>(() => {
    if (!props.text) {
        return [];
    }

    // If no Cooklang syntax, return as plain text
    if (!hasCooklangSyntax(props.text)) {
        return [{ type: 'text', content: props.text }];
    }

    const result: TextSegment[] = [];
    const lines = props.text.split('\n');

    for (const line of lines) {
        const trimmed = line.trim();

        // Section header: = Name or == Name ==
        const sectionMatch = trimmed.match(/^={1,2}\s+(.+?)\s+=\s*$/);

        if (sectionMatch) {
            result.push({ type: 'section', content: sectionMatch[1] });
            continue;
        }

        // Note block: > text
        const noteMatch = trimmed.match(/^>\s*(.+)$/);

        if (noteMatch) {
            result.push({ type: 'note', content: noteMatch[1] });
            continue;
        }

        // Cooklang comment: -- text
        if (trimmed.startsWith('--')) {
            result.push({ type: 'text', content: trimmed });
            continue;
        }

        // Parse the line for inline references
        result.push(...parseLine(trimmed));
    }

    return result;
});

function parseLine(text: string): TextSegment[] {
    return parseCooklangSegments(text).map((segment) => ({
        type: segment.type,
        content:
            segment.type === 'timer' && !segment.content
                ? (segment.durationRaw ?? '')
                : segment.content,
        quantity: segment.quantity,
        unit: segment.unit,
        preparation: segment.preparation,
        durationSeconds: segment.durationSeconds,
    }));
}

function formatDuration(seconds: number): string {
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;

    if (h > 0) {
        return `${h}h ${m > 0 ? m + 'min' : ''}`;
    }

    if (m > 0) {
        return `${m}min${s > 0 ? ' ' + s + 's' : ''}`;
    }

    return `${s}s`;
}

function formatQuantity(quantity: number | null, unit: string | null): string {
    if (quantity === null) {
        return '';
    }

    const qty = quantity % 1 === 0 ? quantity.toString() : quantity.toFixed(1);

    return unit ? `${qty} ${unit}` : qty;
}
</script>

<template>
    <div class="cooklang-renderer whitespace-pre-line">
        <template v-for="(segment, idx) in segments" :key="idx">
            <!-- Section header -->
            <p
                v-if="segment.type === 'section'"
                class="mt-4 font-title text-title-md text-foreground"
            >
                {{ segment.content }}
            </p>

            <!-- Note block -->
            <blockquote
                v-else-if="segment.type === 'note'"
                class="border-l-4 border-muted-foreground/30 pl-4 font-body text-body-sm text-muted-foreground italic"
            >
                {{ segment.content }}
            </blockquote>

            <!-- Ingredient chip -->
            <span
                v-else-if="segment.type === 'ingredient'"
                class="mx-0.5 inline-flex items-baseline gap-1 rounded-xs bg-accent px-1.5 py-0.5 font-label text-body-sm text-accent-foreground"
            >
                {{ segment.content }}
                <span
                    v-if="segment.quantity != null"
                    class="font-normal opacity-90"
                >
                    {{
                        formatQuantity(
                            segment.quantity ?? null,
                            segment.unit ?? null,
                        )
                    }}
                </span>
                <span v-if="segment.preparation" class="font-normal opacity-75">
                    ({{ segment.preparation }})
                </span>
            </span>

            <!-- Cookware chip -->
            <span
                v-else-if="segment.type === 'cookware'"
                class="mx-0.5 inline-flex items-baseline gap-1 rounded-xs bg-secondary px-1.5 py-0.5 font-label text-body-sm text-secondary-foreground"
            >
                {{ segment.content }}
                <span
                    v-if="segment.quantity != null"
                    class="font-normal opacity-75"
                >
                    {{
                        formatQuantity(
                            segment.quantity ?? null,
                            segment.unit ?? null,
                        )
                    }}
                </span>
            </span>

            <!-- Timer chip -->
            <span
                v-else-if="segment.type === 'timer'"
                class="mx-0.5 inline-flex items-center gap-1 rounded-xs bg-secondary px-1.5 py-0.5 font-label text-body-sm text-secondary-foreground"
            >
                <Clock class="size-3.5" aria-hidden="true" />
                <span v-if="segment.content && segment.durationSeconds != null">
                    {{ segment.content }}:
                    {{ formatDuration(segment.durationSeconds ?? 0) }}
                </span>
                <span v-else-if="segment.durationSeconds != null">
                    {{ formatDuration(segment.durationSeconds ?? 0) }}
                </span>
            </span>

            <!-- Referenced recipe chip -->
            <span
                v-else-if="segment.type === 'recipe'"
                class="mx-0.5 inline-flex items-center gap-1 rounded-xs border border-primary/40 px-1.5 py-0.5 font-label text-body-sm text-primary"
            >
                <Link
                    v-if="resolvedRecipe(segment.content)"
                    :href="show(resolvedRecipe(segment.content)!.id).url"
                    class="inline-flex items-center gap-1 hover:underline"
                >
                    <BookOpen class="size-3.5" aria-hidden="true" />
                    {{ resolvedRecipe(segment.content)!.name }}
                    <span
                        v-if="segment.quantity != null"
                        class="font-normal opacity-75"
                    >
                        ×
                        {{
                            formatQuantity(
                                segment.quantity ?? null,
                                segment.unit ?? null,
                            )
                        }}
                    </span>
                </Link>
                <span v-else class="inline-flex items-center gap-1">
                    <BookOpen class="size-3.5" aria-hidden="true" />
                    {{ segment.content.replace(/^\.\//, '') }}
                </span>
            </span>

            <!-- Plain text -->
            <span v-else>{{ segment.content }}</span>
        </template>
    </div>
</template>
