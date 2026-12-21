<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    House,
    LockKeyhole,
    Pencil,
    Plus,
    SearchX,
    ShoppingBasket,
    Sparkles,
    TentTree,
    Trash2,
    Utensils,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import SearchInput from '@/components/SearchInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { vCan } from '@/directives/can';
import {
    show as showHouseholdList,
    store as storeHouseholdList,
} from '@/routes/households/lists';
import {
    index as listsIndex,
    show as showPersonalList,
    store as storePersonalList,
} from '@/routes/lists';

type ListScope = 'all' | 'personal' | 'household';

interface HouseholdSummary {
    id: string;
    name: string;
    color: string | null;
    image_url: string | null;
    can_write?: boolean;
    members_count?: number;
}

const LIST_ICONS = [
    { name: 'shopping-basket', component: ShoppingBasket },
    { name: 'home', component: House },
    { name: 'tent-tree', component: TentTree },
    { name: 'lock', component: LockKeyhole },
    { name: 'utensils', component: Utensils },
    { name: 'sparkles', component: Sparkles },
];

interface ShoppingListSummary {
    id: string;
    name: string;
    description?: string | null;
    icon?: string | null;
    cover_image_url?: string | null;
    created_at: string;
    updated_at?: string | null;
    items_count: number;
    pending_items_count: number;
    creator: { id: string; name: string };
    household: HouseholdSummary | null;
}

const props = defineProps<{
    lists: ShoppingListSummary[];
    households: HouseholdSummary[];
    activeHouseholdId: string | null;
    can: { createPersonalList: boolean };
    filters: {
        search: string;
        scope: ListScope;
        household: string | null;
    };
}>();

const { t, locale } = useI18n();
const page = usePage();

const ALL_HOUSEHOLDS = 'all';

const search = ref(props.filters.search);
const scope = ref<ListScope>(props.filters.scope);
const showDialog = ref(false);
const editingList = ref<ShoppingListSummary | null>(null);
const showDeleteDialog = ref(false);
const isDeleting = ref(false);

const isEditMode = computed(() => editingList.value !== null);

const currentUserId = computed(() => String(page.props.auth.user?.id ?? ''));

const selectedHousehold = computed(
    () => props.filters.household ?? ALL_HOUSEHOLDS,
);

const selectedHouseholdLabel = computed(
    () =>
        props.households.find(
            (household) => household.id === props.filters.household,
        )?.name ?? t('lists.index.filters.allHouseholds'),
);

function updateHouseholdFilter(value: unknown): void {
    if (typeof value !== 'string' || value === selectedHousehold.value) {
        return;
    }

    const query: Record<string, string> = {};

    if (search.value) {
        query.search = search.value;
    }

    if (scope.value !== 'all') {
        query.scope = scope.value;
    }

    if (value !== ALL_HOUSEHOLDS) {
        query.household = value;
    }

    router.get(listsIndex.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function createListUrl(): string {
    return form.scope === 'personal'
        ? storePersonalList.url()
        : storeHouseholdList.url(form.scope);
}

const form = useForm('post', createListUrl, {
    name: '',
    description: '',
    icon: '',
    scope: '',
    cover_image: null as File | null,
    remove_cover: false,
});

const coverPreview = ref<string | null>(null);

function onCoverChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.cover_image = file;
    form.remove_cover = false;

    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    coverPreview.value = file
        ? URL.createObjectURL(file)
        : (editingList.value?.cover_image_url ?? null);
}

function clearCover(): void {
    form.cover_image = null;

    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    coverPreview.value = null;
}

function removeCover(): void {
    form.remove_cover = true;
    clearCover();
}

const writableHouseholds = computed(() =>
    props.households.filter((household) => household.can_write !== false),
);

const canCreate = computed(
    () => props.can.createPersonalList || writableHouseholds.value.length > 0,
);

const scopeOptions = computed<Array<{ value: string; label: string }>>(() => {
    const editing = editingList.value;

    if (editing) {
        return [
            {
                value: editing.household?.id ?? 'personal',
                label: editing.household
                    ? t('lists.index.modal.householdOption', {
                          household: editing.household.name,
                      })
                    : t('lists.index.modal.personalOption'),
            },
        ];
    }

    const options = writableHouseholds.value.map((household) => ({
        value: household.id,
        label: t('lists.index.modal.householdOption', {
            household: household.name,
        }),
    }));

    if (props.can.createPersonalList) {
        options.push({
            value: 'personal',
            label: t('lists.index.modal.personalOption'),
        });
    }

    return options;
});

const scopeTabs = computed<Array<{ value: ListScope; label: string }>>(() => [
    { value: 'all', label: t('lists.index.filters.allScopes') },
    { value: 'household', label: t('lists.index.filters.household') },
    { value: 'personal', label: t('lists.index.filters.personal') },
]);

const filteredLists = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.lists.filter((list) => {
        const matchesScope =
            scope.value === 'all' ||
            (scope.value === 'personal' ? !list.household : !!list.household);

        if (!matchesScope) {
            return false;
        }

        if (!query) {
            return true;
        }

        const haystack = [
            list.name,
            list.household?.name ?? '',
            list.creator.name,
        ]
            .join(' ')
            .toLowerCase();

        return haystack.includes(query);
    });
});

function togglePersonalOnly(): void {
    scope.value = scope.value === 'personal' ? 'all' : 'personal';
}

function resetFilters(): void {
    search.value = '';
    scope.value = 'all';
}

function closeDialog(): void {
    showDialog.value = false;
    editingList.value = null;
    form.reset();
    clearCover();
}

function onDialogOpenChange(open: boolean): void {
    if (open) {
        showDialog.value = true;

        return;
    }

    closeDialog();
}

function openCreateDialog(): void {
    form.clearErrors();
    form.name = '';
    form.description = '';
    form.icon = '';
    form.cover_image = null;
    form.remove_cover = false;
    clearCover();
    editingList.value = null;

    const preferredHousehold =
        writableHouseholds.value.find(
            (household) =>
                household.id === props.activeHouseholdId ||
                household.id === props.filters.household,
        ) ?? writableHouseholds.value[0];

    form.scope = preferredHousehold ? preferredHousehold.id : 'personal';
    showDialog.value = true;
}

function openEditDialog(list: ShoppingListSummary): void {
    form.clearErrors();
    form.name = list.name;
    form.description = list.description ?? '';
    form.icon = list.icon ?? '';
    form.scope = list.household?.id ?? 'personal';
    form.cover_image = null;
    form.remove_cover = false;
    clearCover();
    coverPreview.value = list.cover_image_url ?? null;
    editingList.value = list;
    showDialog.value = true;
}

function submit(): void {
    form.clearErrors();

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
        },
    };

    if (editingList.value) {
        const list = editingList.value;

        // Multipart PUT: PHP only parses multipart bodies on POST, so the
        // update travels as POST with `_method=put` (same pattern as items).
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            routesForList(list).update(list.id),
            options,
        );

        return;
    }

    form.transform((data) => data).post(createListUrl(), options);
}

function routesForList(list: ShoppingListSummary) {
    return useShoppingListRoutes(list.household?.id ?? null);
}

function confirmDelete(): void {
    const list = editingList.value;

    if (list === null || isDeleting.value) {
        return;
    }

    isDeleting.value = true;

    router.delete(routesForList(list).destroy(list.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
            closeDialog();
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}

function showList(list: ShoppingListSummary): string {
    return list.household
        ? showHouseholdList.url({
              household: list.household.id,
              list: list.id,
          })
        : showPersonalList.url(list.id);
}

function checkedItemsCount(list: ShoppingListSummary): number {
    return Math.max(list.items_count - list.pending_items_count, 0);
}

function listIconComponent(icon?: string | null) {
    return LIST_ICONS.find((option) => option.name === icon)?.component ?? null;
}

function dayStart(date: Date): number {
    return new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    ).getTime();
}

function updatedLabel(updatedAt: string): string {
    const date = new Date(updatedAt);
    const now = new Date();
    const day = dayStart(date);

    if (day === dayStart(now)) {
        return t('lists.index.updatedToday');
    }

    const yesterday = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate() - 1,
    );

    if (day === dayStart(yesterday)) {
        return t('lists.index.updatedYesterday');
    }

    return new Intl.DateTimeFormat(locale.value, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);
}

function personalCreatorName(list: ShoppingListSummary): string {
    return String(list.creator.id) === currentUserId.value
        ? t('lists.index.you')
        : list.creator.name;
}

defineOptions({
    layout: { breadcrumbs: [{ title: 'Listas', href: '/lists' }] },
});
</script>

<template>
    <Head :title="t('lists.index.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('lists.index.title') }}
                    </h1>
                    <Badge
                        variant="secondary"
                        class="shrink-0 py-0.5 tabular-nums"
                    >
                        {{
                            t('lists.index.results', {
                                count: filteredLists.length,
                            })
                        }}
                    </Badge>
                </div>
                <p
                    class="font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('lists.index.description') }}
                </p>
            </div>

            <div class="flex shrink-0 flex-nowrap items-center gap-2.5">
                <Button
                    type="button"
                    variant="outline"
                    :aria-pressed="scope === 'personal'"
                    :class="
                        scope === 'personal'
                            ? 'border-primary bg-secondary'
                            : ''
                    "
                    @click="togglePersonalOnly"
                >
                    <LockKeyhole aria-hidden="true" />
                    {{ t('lists.index.onlyPersonal') }}
                </Button>
                <Button
                    v-if="canCreate"
                    type="button"
                    @click="openCreateDialog"
                >
                    <Plus aria-hidden="true" />
                    {{ t('lists.index.newList') }}
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <Card class="gap-0 py-5">
                <CardContent
                    class="flex flex-col gap-4 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 flex-1">
                        <SearchInput
                            v-model="search"
                            always-open
                            input-class="w-full"
                            :placeholder="
                                t('lists.index.filters.searchPlaceholder')
                            "
                        />
                    </div>

                    <div
                        class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                        role="tablist"
                        :aria-label="t('lists.index.filters.typeLabel')"
                    >
                        <button
                            v-for="tab in scopeTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="scope === tab.value"
                            class="rounded-sm px-3 py-1.5 font-caption text-caption"
                            :class="
                                scope === tab.value
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="scope = tab.value"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <Select
                        :model-value="selectedHousehold"
                        @update:model-value="updateHouseholdFilter"
                    >
                        <SelectTrigger class="h-10 w-52 shrink-0 bg-card">
                            <SelectValue
                                :placeholder="selectedHouseholdLabel"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ALL_HOUSEHOLDS">
                                {{ t('lists.index.filters.allHouseholds') }}
                            </SelectItem>
                            <SelectItem
                                v-for="household in households"
                                :key="household.id"
                                :value="household.id"
                            >
                                {{ household.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </CardContent>
            </Card>

            <Empty v-if="lists.length === 0" class="border">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <ShoppingBasket />
                    </EmptyMedia>
                    <EmptyTitle>{{ t('lists.index.emptyTitle') }}</EmptyTitle>
                    <EmptyDescription>
                        {{ t('lists.index.emptyDescription') }}
                    </EmptyDescription>
                </EmptyHeader>
            </Empty>

            <section
                v-else-if="filteredLists.length === 0"
                class="flex flex-col items-center gap-3 rounded-lg border border-border bg-card p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <SearchX class="size-5" aria-hidden="true" />
                </div>
                <div>
                    <p class="font-label text-label-md text-foreground">
                        {{ t('lists.index.noMatchesTitle') }}
                    </p>
                    <p
                        class="mt-1 font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('lists.index.noMatchesDescription') }}
                    </p>
                </div>
                <Button type="button" variant="secondary" @click="resetFilters">
                    {{ t('lists.index.resetFilters') }}
                </Button>
            </section>

            <div
                v-else
                class="grid items-stretch gap-5 sm:grid-cols-2 xl:grid-cols-3"
            >
                <Card
                    v-for="list in filteredLists"
                    :key="list.id"
                    class="justify-between gap-0 overflow-hidden py-0 transition-colors hover:border-primary"
                >
                    <div>
                        <div
                            class="relative h-32 w-full overflow-hidden bg-secondary"
                        >
                            <img
                                v-if="list.cover_image_url"
                                :src="list.cover_image_url"
                                :alt="list.name"
                                class="size-full object-cover"
                            />
                            <div
                                v-else
                                class="flex size-full items-center justify-center"
                            >
                                <div
                                    class="flex size-14 items-center justify-center rounded-full border border-border bg-card text-foreground"
                                >
                                    <component
                                        :is="listIconComponent(list.icon)"
                                        v-if="listIconComponent(list.icon)"
                                        class="size-7"
                                        aria-hidden="true"
                                    />
                                    <LockKeyhole
                                        v-else-if="!list.household"
                                        class="size-7"
                                        aria-hidden="true"
                                    />
                                    <ShoppingBasket
                                        v-else
                                        class="size-7"
                                        aria-hidden="true"
                                    />
                                </div>
                            </div>
                            <Badge
                                variant="secondary"
                                class="absolute top-3 right-3 gap-1.5 bg-card text-foreground shadow-sm"
                            >
                                <LockKeyhole
                                    v-if="!list.household"
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <House
                                    v-else
                                    class="size-3.5 text-primary"
                                    aria-hidden="true"
                                />
                                {{
                                    list.household
                                        ? t('lists.household')
                                        : t('lists.index.personalBadge')
                                }}
                            </Badge>
                        </div>

                        <CardHeader class="gap-3 p-5 pb-0">
                            <div class="min-w-0">
                                <CardTitle class="truncate">
                                    {{ list.name }}
                                </CardTitle>
                                <CardDescription class="truncate">
                                    {{
                                        list.household
                                            ? `${list.household.name} · ${list.creator.name}`
                                            : t('lists.index.personalSubtitle')
                                    }}
                                </CardDescription>
                            </div>
                        </CardHeader>

                        <CardContent class="flex flex-col gap-3 p-5 pt-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge
                                    variant="secondary"
                                    class="gap-1.5 px-2.5 py-1"
                                    :class="
                                        list.pending_items_count > 0
                                            ? 'bg-accent text-accent-foreground'
                                            : 'bg-secondary text-secondary-foreground'
                                    "
                                >
                                    <ShoppingBasket
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {{
                                        t('lists.index.pendingCount', {
                                            count: list.pending_items_count,
                                        })
                                    }}
                                </Badge>
                                <Badge
                                    v-if="checkedItemsCount(list) > 0"
                                    variant="secondary"
                                    class="px-2.5 py-1"
                                >
                                    {{
                                        t('lists.index.inCart', {
                                            count: checkedItemsCount(list),
                                        })
                                    }}
                                </Badge>
                            </div>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    list.household
                                        ? t('lists.index.updatedMembers', {
                                              updated: updatedLabel(
                                                  list.updated_at ??
                                                      list.created_at,
                                              ),
                                              count:
                                                  list.household
                                                      .members_count ?? 0,
                                          })
                                        : t('lists.index.privateCaption', {
                                              name: personalCreatorName(list),
                                          })
                                }}
                            </p>
                        </CardContent>
                    </div>

                    <CardFooter class="gap-2 px-5 pt-2 pb-5">
                        <Button
                            v-can="'households.lists.show'"
                            variant="default"
                            class="flex-1"
                            as-child
                        >
                            <Link :href="showList(list)">
                                {{ t('lists.index.view') }}
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :aria-label="t('lists.show.edit')"
                            @click="openEditDialog(list)"
                        >
                            <Pencil aria-hidden="true" />
                        </Button>
                    </CardFooter>
                </Card>
            </div>
        </main>
    </div>

    <Dialog :open="showDialog" @update:open="onDialogOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditMode
                            ? t('lists.index.modal.editTitle')
                            : t('lists.index.modal.title')
                    }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="flex flex-col gap-1.5">
                    <Label for="new-list-name">
                        {{ t('lists.index.modal.name') }}
                    </Label>
                    <Input
                        id="new-list-name"
                        v-model="form.name"
                        required
                        :placeholder="t('lists.index.modal.namePlaceholder')"
                        @blur="form.validate('name')"
                        @input="form.validate('name')"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="new-list-scope">
                        {{ t('lists.index.modal.shareWith') }}
                    </Label>
                    <Select v-model="form.scope" :disabled="isEditMode">
                        <SelectTrigger
                            id="new-list-scope"
                            class="w-full"
                            :disabled="isEditMode"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="option in scopeOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="new-list-description">
                        {{ t('lists.index.modal.description') }}
                    </Label>
                    <Input
                        id="new-list-description"
                        v-model="form.description"
                        :placeholder="
                            t('lists.index.modal.descriptionPlaceholder')
                        "
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="new-list-cover">
                        {{ t('lists.index.modal.cover') }}
                    </Label>
                    <img
                        v-if="coverPreview"
                        :src="coverPreview"
                        alt=""
                        class="h-24 w-full rounded-md object-cover"
                    />
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="outline" as-child>
                            <label for="new-list-cover" class="cursor-pointer">
                                {{
                                    coverPreview
                                        ? t('lists.index.modal.coverChange')
                                        : t('lists.index.modal.coverChoose')
                                }}
                            </label>
                        </Button>
                        <Button
                            v-if="coverPreview"
                            type="button"
                            variant="ghost"
                            @click="removeCover"
                        >
                            {{ t('lists.index.modal.coverRemove') }}
                        </Button>
                        <input
                            id="new-list-cover"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="onCoverChange"
                        />
                    </div>
                    <InputError :message="form.errors.cover_image" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label>{{ t('lists.index.modal.icon') }}</Label>
                    <div class="grid grid-cols-6 gap-2">
                        <button
                            v-for="icon in LIST_ICONS"
                            :key="icon.name"
                            type="button"
                            class="flex h-10 items-center justify-center rounded-md border transition-colors"
                            :class="
                                form.icon === icon.name
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-secondary hover:bg-muted'
                            "
                            :aria-label="icon.name"
                            :aria-pressed="form.icon === icon.name"
                            @click="
                                form.icon =
                                    form.icon === icon.name ? '' : icon.name
                            "
                        >
                            <component
                                :is="icon.component"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                    <InputError :message="form.errors.icon" />
                </div>

                <DialogFooter class="gap-2 border-t border-border pt-3">
                    <Button
                        v-if="isEditMode"
                        type="button"
                        variant="destructive"
                        class="mr-auto"
                        :disabled="isDeleting"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                        {{ t('common.actions.delete') }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="closeDialog"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{
                            isEditMode
                                ? t('lists.index.modal.editSubmit')
                                : t('lists.index.modal.submit')
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('lists.edit.deleteTitle')"
        :description="
            t('lists.edit.deleteDescription', {
                name: editingList?.name ?? '',
            })
        "
        :processing="isDeleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
