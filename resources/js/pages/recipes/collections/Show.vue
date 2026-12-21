<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpen,
    Clock,
    FolderPlus,
    Pencil,
    Utensils,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import CollectionCard from '@/components/recipes/CollectionCard.vue';
import CollectionFormModal from '@/components/recipes/CollectionFormModal.vue';
import type {
    CollectionCardData,
    CollectionOption,
} from '@/components/recipes/collectionTypes';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show as recipeShow } from '@/routes/recipes';
import {
    destroy,
    index as collectionsIndex,
    show as collectionShow,
} from '@/routes/recipes/collections';

interface CollectionDetail {
    id: string;
    name: string;
    path: string;
    parent_id: string | null;
    icon: string | null;
    cover_image_url: string | null;
}

interface BreadcrumbItem {
    id: string;
    name: string;
}

interface RecipeCardData {
    id: string;
    name: string;
    description: string | null;
    cover_image_url: string | null;
    difficulty: string | null;
    total_time_seconds: number | null;
    ingredients_count: number;
}

const props = withDefaults(
    defineProps<{
        collection: CollectionDetail;
        breadcrumbs: BreadcrumbItem[];
        subcollections: CollectionCardData[];
        recipes: RecipeCardData[];
        collections?: CollectionOption[];
    }>(),
    {
        collections: () => [],
    },
);

const { t } = useI18n();

const modalOpen = ref(false);
const editingCollection = ref<CollectionOption | null>(null);
const presetParentId = ref<string | null>(null);
const deleting = ref<CollectionCardData | null>(null);
const isDeleting = ref(false);

const backHref = computed(() =>
    props.collection.parent_id
        ? collectionShow(props.collection.parent_id).url
        : collectionsIndex().url,
);

const modalCollectionOptions = computed<CollectionOption[]>(() => {
    if (props.collections.length > 0) {
        return props.collections;
    }

    const options = new Map<string, CollectionOption>();

    props.breadcrumbs.forEach((crumb, index) => {
        const path = props.breadcrumbs
            .slice(0, index + 1)
            .map((item) => item.name)
            .join('/');

        options.set(crumb.id, {
            id: crumb.id,
            name: crumb.name,
            path,
            parent_id: index === 0 ? null : props.breadcrumbs[index - 1].id,
        });
    });

    options.set(props.collection.id, {
        ...props.collection,
    });

    for (const subcollection of props.subcollections) {
        options.set(subcollection.id, {
            id: subcollection.id,
            name: subcollection.name,
            path: subcollection.path,
            parent_id: subcollection.parent_id,
            icon: subcollection.icon,
            cover_image_url: subcollection.cover_image_url,
        });
    }

    return [...options.values()];
});

function getDifficultyLabel(difficulty: string | null): string {
    switch (difficulty) {
        case 'easy':
            return t('recipes.householdIndex.difficulty.easy');
        case 'medium':
            return t('recipes.householdIndex.difficulty.medium');
        case 'hard':
            return t('recipes.householdIndex.difficulty.hard');
        case 'expert':
            return t('recipes.householdIndex.difficulty.expert');
        default:
            return difficulty ?? '';
    }
}

function formatDuration(seconds: number | null): string {
    if (!seconds) {
        return '';
    }

    if (seconds < 60) {
        return `${seconds}s`;
    }

    const minutes = Math.round(seconds / 60);

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;

        return remainingMinutes
            ? `${hours}h ${remainingMinutes}min`
            : `${hours}h`;
    }

    return `${minutes} min`;
}

function openCreate(parentId: string | null = null): void {
    editingCollection.value = null;
    presetParentId.value = parentId;
    modalOpen.value = true;
}

function openEdit(collection: CollectionOption): void {
    editingCollection.value = collection;
    presetParentId.value = null;
    modalOpen.value = true;
}

function onModalOpenChange(open: boolean): void {
    modalOpen.value = open;

    if (!open) {
        editingCollection.value = null;
        presetParentId.value = null;
    }
}

function askDelete(collection: CollectionCardData): void {
    deleting.value = collection;
}

function confirmDelete(): void {
    if (!deleting.value || isDeleting.value) {
        return;
    }

    isDeleting.value = true;

    router.delete(destroy(deleting.value).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Recetas', href: '/recipes' },
            { title: 'Colecciones', href: '/recipes/collections' },
        ],
    },
});
</script>

<template>
    <Head :title="collection.name" />

    <div class="flex flex-col">
        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <Button
                        variant="outline"
                        as-child
                        class="h-9 shrink-0 px-3"
                    >
                        <Link :href="backHref">
                            <ArrowLeft aria-hidden="true" />
                            <span>{{ t('common.actions.back') }}</span>
                        </Link>
                    </Button>
                    <div class="min-w-0">
                        <nav
                            :aria-label="
                                t('recipes.collections.breadcrumbAria')
                            "
                            class="flex flex-wrap items-center gap-1.5 font-caption text-caption text-muted-foreground"
                        >
                            <Link
                                :href="collectionsIndex().url"
                                class="transition-colors hover:text-foreground"
                            >
                                {{ t('recipes.collections.title') }}
                            </Link>
                            <template
                                v-for="crumb in breadcrumbs"
                                :key="crumb.id"
                            >
                                <span aria-hidden="true">›</span>
                                <Link
                                    :href="collectionShow(crumb.id).url"
                                    class="transition-colors hover:text-foreground"
                                >
                                    {{ crumb.name }}
                                </Link>
                            </template>
                            <span aria-hidden="true">›</span>
                            <span class="font-medium text-foreground">
                                {{ collection.name }}
                            </span>
                        </nav>
                        <h1
                            class="mt-0.5 truncate font-title text-title-md text-foreground"
                        >
                            {{ collection.name }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="h-9 px-3.5"
                        @click="openCreate(collection.id)"
                    >
                        <FolderPlus aria-hidden="true" />
                        {{ t('recipes.collections.newSubcollection') }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        class="h-9 px-3.5"
                        @click="openEdit(collection)"
                    >
                        <Pencil aria-hidden="true" />
                        {{ t('common.actions.edit') }}
                    </Button>
                </div>
            </div>

            <section
                v-if="subcollections.length > 0"
                class="flex flex-col gap-3"
            >
                <div class="flex items-center justify-between">
                    <h2
                        class="font-label text-label-md tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('recipes.collections.subcollections') }}
                    </h2>
                    <span
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{ subcollections.length }}
                    </span>
                </div>
                <div
                    class="grid grid-cols-1 items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <CollectionCard
                        v-for="subcollection in subcollections"
                        :key="subcollection.id"
                        :collection="subcollection"
                        @edit="openEdit"
                        @remove="askDelete"
                    />
                </div>
            </section>

            <section v-if="recipes.length > 0" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2
                        class="font-label text-label-md tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('recipes.collections.recipes') }}
                    </h2>
                    <span
                        class="font-caption text-caption text-muted-foreground tabular-nums"
                    >
                        {{ recipes.length }}
                    </span>
                </div>
                <div
                    class="grid grid-cols-1 items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="recipe in recipes"
                        :key="recipe.id"
                        :href="recipeShow(recipe).url"
                        class="flex h-full flex-col justify-between overflow-hidden rounded-lg border border-border bg-card text-card-foreground transition-colors hover:bg-secondary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div>
                            <img
                                v-if="recipe.cover_image_url"
                                :src="recipe.cover_image_url"
                                :alt="recipe.name"
                                class="h-44 w-full object-cover"
                            />
                            <div
                                v-else
                                class="flex h-44 w-full items-center justify-center bg-secondary text-muted-foreground"
                            >
                                <UtensilsCrossed
                                    class="h-8 w-8"
                                    aria-hidden="true"
                                />
                            </div>
                            <div class="flex flex-col gap-2 p-5">
                                <header
                                    class="flex items-start justify-between gap-2"
                                >
                                    <h3
                                        class="font-title text-title-md text-card-foreground"
                                    >
                                        {{ recipe.name }}
                                    </h3>
                                    <Badge
                                        v-if="recipe.difficulty"
                                        variant="secondary"
                                        class="shrink-0"
                                        :class="
                                            recipe.difficulty === 'easy'
                                                ? 'bg-accent text-accent-foreground'
                                                : 'bg-secondary text-secondary-foreground'
                                        "
                                    >
                                        {{
                                            getDifficultyLabel(
                                                recipe.difficulty,
                                            )
                                        }}
                                    </Badge>
                                </header>
                                <p
                                    v-if="recipe.description"
                                    class="font-body text-body-sm text-pretty text-muted-foreground"
                                >
                                    {{ recipe.description }}
                                </p>
                            </div>
                        </div>
                        <footer
                            class="flex items-center gap-4 border-t border-border px-5 py-3 text-muted-foreground"
                        >
                            <span
                                v-if="recipe.total_time_seconds"
                                class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
                            >
                                <Clock class="h-4 w-4" aria-hidden="true" />
                                {{ formatDuration(recipe.total_time_seconds) }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 font-caption text-caption tabular-nums"
                            >
                                <Utensils class="h-4 w-4" aria-hidden="true" />
                                {{
                                    t('recipes.collections.ingredientCount', {
                                        count: recipe.ingredients_count,
                                    })
                                }}
                            </span>
                        </footer>
                    </Link>
                </div>
            </section>

            <div
                v-if="subcollections.length === 0 && recipes.length === 0"
                class="flex flex-col items-center gap-3 rounded-xl border-2 border-dashed border-border bg-card/50 p-10 text-center"
            >
                <div
                    class="flex h-11 w-11 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <BookOpen class="h-5 w-5" aria-hidden="true" />
                </div>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('recipes.collections.emptyCollectionTitle') }}
                    </h2>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{
                            t('recipes.collections.emptyCollectionDescription')
                        }}
                    </p>
                </div>
                <Button
                    type="button"
                    class="h-9 px-4"
                    @click="openCreate(collection.id)"
                >
                    <FolderPlus aria-hidden="true" />
                    {{ t('recipes.collections.createSubcollection') }}
                </Button>
            </div>
        </main>
    </div>

    <CollectionFormModal
        :open="modalOpen"
        :collection="editingCollection"
        :preset-parent-id="presetParentId"
        :collections="modalCollectionOptions"
        @update:open="onModalOpenChange"
    />

    <ConfirmDialog
        :open="deleting !== null"
        :title="t('recipes.collections.deleteDialogTitle')"
        :description="t('recipes.collections.deleteDialogDescription')"
        :processing="isDeleting"
        @update:open="
            (open) => {
                if (!open) deleting = null;
            }
        "
        @confirm="confirmDelete"
    />
</template>
