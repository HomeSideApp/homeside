<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { collectionIconComponent } from '@/components/recipes/collectionIcons';
import type { CollectionCardData } from '@/components/recipes/collectionTypes';
import { show as showCollection } from '@/routes/recipes/collections';

const props = defineProps<{
    collection: CollectionCardData;
}>();

const emit = defineEmits<{
    edit: [collection: CollectionCardData];
    remove: [collection: CollectionCardData];
}>();

const { t } = useI18n();

const iconComponent = computed(() =>
    collectionIconComponent(props.collection.icon),
);

const countsLine = computed(() => {
    const parts: string[] = [];
    const subcollections = props.collection.children_count ?? 0;
    const recipes = props.collection.recipes_count ?? 0;

    if (subcollections > 0) {
        parts.push(
            t('recipes.collections.subcollectionCount', {
                count: subcollections,
            }),
        );
    }

    if (recipes > 0) {
        parts.push(
            t('recipes.collections.recipeCount', {
                count: recipes,
            }),
        );
    }

    return parts.join(' · ');
});
</script>

<template>
    <article
        class="flex flex-col justify-between overflow-hidden rounded-lg border border-border bg-card transition-colors hover:border-primary"
    >
        <div>
            <Link
                :href="showCollection(collection).url"
                class="block"
                :aria-label="collection.name"
            >
                <div
                    v-if="collection.cover_image_url"
                    class="relative h-32 w-full overflow-hidden bg-secondary"
                >
                    <img
                        :src="collection.cover_image_url"
                        :alt="collection.name"
                        class="h-full w-full object-cover"
                    />
                    <div
                        class="absolute top-3 left-3 flex h-8 w-8 items-center justify-center rounded-full border border-border bg-card/90 text-primary shadow-sm backdrop-blur-sm"
                    >
                        <component
                            :is="iconComponent"
                            class="h-4 w-4"
                            aria-hidden="true"
                        />
                    </div>
                </div>
                <div
                    v-else
                    class="flex h-32 w-full items-center justify-center bg-secondary"
                >
                    <div
                        class="flex h-14 w-14 items-center justify-center rounded-full border border-border bg-card text-primary"
                    >
                        <component
                            :is="iconComponent"
                            class="h-7 w-7"
                            aria-hidden="true"
                        />
                    </div>
                </div>
            </Link>
            <div class="flex flex-col gap-1 p-5">
                <h2 class="truncate font-title text-title-md text-foreground">
                    <Link
                        :href="showCollection(collection).url"
                        class="hover:underline"
                    >
                        {{ collection.name }}
                    </Link>
                </h2>
                <p
                    v-if="countsLine"
                    class="truncate font-caption text-caption text-muted-foreground"
                >
                    {{ countsLine }}
                </p>
            </div>
        </div>
        <div
            class="flex items-center justify-between gap-2 border-t border-border px-5 pt-3 pb-4"
        >
            <Link
                :href="showCollection(collection).url"
                class="font-body text-body-sm text-muted-foreground transition-colors hover:text-foreground"
            >
                {{ t('recipes.collections.openCollection') }}
            </Link>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                    :aria-label="`${t('common.actions.edit')}: ${collection.name}`"
                    :title="t('common.actions.edit')"
                    @click="emit('edit', collection)"
                >
                    <Pencil class="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                    :aria-label="`${t('common.actions.delete')}: ${collection.name}`"
                    :title="t('common.actions.delete')"
                    @click="emit('remove', collection)"
                >
                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>
        </div>
    </article>
</template>
