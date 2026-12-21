<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FolderPlus, Plus, RotateCcw, Search } from '@lucide/vue';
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
import { Input } from '@/components/ui/input';
import { destroy } from '@/routes/recipes/collections';

const props = defineProps<{
    collections: CollectionCardData[];
}>();

const { t } = useI18n();

const search = ref('');
const modalOpen = ref(false);
const editingCollection = ref<CollectionOption | null>(null);
const presetParentId = ref<string | null>(null);
const deleting = ref<CollectionCardData | null>(null);
const isDeleting = ref(false);

const isSearching = computed(() => search.value.trim().length > 0);

const visibleCollections = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) {
        return props.collections.filter(
            (collection) => collection.parent_id === null,
        );
    }

    return props.collections.filter((collection) =>
        collection.name.toLowerCase().includes(query),
    );
});

const countLabel = computed(() =>
    isSearching.value
        ? t('recipes.collections.resultCount', {
              count: visibleCollections.value.length,
          })
        : t('recipes.collections.collectionCount', {
              count: visibleCollections.value.length,
          }),
);

function openCreate(parentId: string | null = null): void {
    editingCollection.value = null;
    presetParentId.value = parentId;
    modalOpen.value = true;
}

function openEdit(collection: CollectionCardData): void {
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
    <Head :title="t('recipes.collections.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('recipes.collections.title') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{ countLabel }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('recipes.collections.description') }}
                </p>
            </div>

            <Button type="button" class="shrink-0" @click="openCreate()">
                <Plus aria-hidden="true" />
                {{ t('recipes.collections.newCollection') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 pb-24 sm:px-8"
        >
            <section
                aria-label="Buscar colecciones"
                class="flex items-center justify-between gap-4"
            >
                <label class="relative flex max-w-md flex-1 items-center">
                    <span class="sr-only">{{
                        t('recipes.collections.searchLabel')
                    }}</span>
                    <Search
                        class="pointer-events-none absolute left-3 h-4 w-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-10"
                        :placeholder="
                            t('recipes.collections.searchPlaceholder')
                        "
                    />
                </label>
            </section>

            <div
                v-if="props.collections.length === 0"
                class="flex flex-col items-center gap-3 rounded-xl border-2 border-dashed border-border bg-card/50 p-12 text-center"
            >
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <FolderPlus class="h-6 w-6" aria-hidden="true" />
                </div>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('recipes.collections.emptyTitle') }}
                    </h2>
                    <p
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ t('recipes.collections.emptyDescription') }}
                    </p>
                </div>
                <Button type="button" class="mt-1" @click="openCreate()">
                    <Plus aria-hidden="true" />
                    {{ t('recipes.collections.createCollection') }}
                </Button>
            </div>

            <div
                v-else-if="visibleCollections.length === 0"
                class="flex flex-col items-center gap-3 rounded-xl border-2 border-dashed border-border bg-card/50 p-12 text-center"
            >
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <FolderPlus class="h-6 w-6" aria-hidden="true" />
                </div>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('recipes.collections.noResultsTitle') }}
                    </h2>
                    <p
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ t('recipes.collections.noResultsDescription') }}
                    </p>
                </div>
                <Button type="button" class="mt-1" @click="search = ''">
                    <RotateCcw aria-hidden="true" />
                    {{ t('recipes.collections.clearSearch') }}
                </Button>
            </div>

            <section
                v-else
                aria-label="Listado de colecciones"
                class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                <CollectionCard
                    v-for="collection in visibleCollections"
                    :key="collection.id"
                    :collection="collection"
                    @edit="openEdit"
                    @remove="askDelete"
                />
            </section>
        </main>
    </div>

    <CollectionFormModal
        :open="modalOpen"
        :collection="editingCollection"
        :preset-parent-id="presetParentId"
        :collections="collections"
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
