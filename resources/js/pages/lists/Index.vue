<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    House,
    LockKeyhole,
    Plus,
    SearchX,
    ShoppingBasket,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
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
import { vCan } from '@/directives/can';
import {
    show as showHouseholdList,
    store as storeHouseholdList,
} from '@/routes/households/lists';
import {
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
}

interface ShoppingListSummary {
    id: string;
    name: string;
    created_at: string;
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

const { t } = useI18n();

const search = ref(props.filters.search);
const scope = ref<ListScope>(props.filters.scope);
const showCreateDialog = ref(false);

function createListUrl(): string {
    return form.scope === 'personal'
        ? storePersonalList.url()
        : storeHouseholdList.url(form.scope);
}

const form = useForm('post', createListUrl, {
    name: '',
    scope: '',
});

const writableHouseholds = computed(() =>
    props.households.filter((household) => household.can_write !== false),
);

const canCreate = computed(
    () => props.can.createPersonalList || writableHouseholds.value.length > 0,
);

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

function openCreateDialog(): void {
    form.clearErrors();
    form.name = '';

    const preferredHousehold =
        writableHouseholds.value.find(
            (household) =>
                household.id === props.activeHouseholdId ||
                household.id === props.filters.household,
        ) ?? writableHouseholds.value[0];

    form.scope = preferredHousehold ? preferredHousehold.id : 'personal';
    showCreateDialog.value = true;
}

function submitCreate(): void {
    form.post(createListUrl(), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateDialog.value = false;
            form.reset();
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

defineOptions({
    layout: { breadcrumbs: [{ title: 'Listas', href: '/lists' }] },
});
</script>

<template>
    <Head :title="t('lists.index.title')" />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-2.5">
                <Heading
                    variant="small"
                    :title="t('lists.index.title')"
                    :description="t('lists.index.description')"
                />
                <Badge variant="secondary" class="mt-0.5 shrink-0 tabular-nums">
                    {{
                        t('lists.index.results', {
                            count: filteredLists.length,
                        })
                    }}
                </Badge>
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
        </div>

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
                <p class="mt-1 font-body text-body-sm text-muted-foreground">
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
                            v-if="list.household?.image_url"
                            :src="list.household.image_url"
                            :alt="list.household.name"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center"
                        >
                            <div
                                class="flex size-14 items-center justify-center rounded-full border border-border bg-card text-foreground"
                            >
                                <LockKeyhole
                                    v-if="!list.household"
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
                                        ? list.household.name
                                        : t('lists.index.personalOwner')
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
                                t('lists.index.createdBy', {
                                    name: list.creator.name,
                                })
                            }}
                        </p>
                    </CardContent>
                </div>

                <CardFooter class="px-5 pt-2 pb-5">
                    <Button
                        v-can="'households.lists.show'"
                        :variant="list.household ? 'default' : 'secondary'"
                        class="w-full"
                        as-child
                    >
                        <Link :href="showList(list)">
                            {{ t('lists.index.view') }}
                            <ArrowRight aria-hidden="true" />
                        </Link>
                    </Button>
                </CardFooter>
            </Card>
        </div>
    </div>

    <Dialog v-model:open="showCreateDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ t('lists.index.modal.title') }}
                </DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submitCreate">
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
                    <Select v-model="form.scope">
                        <SelectTrigger id="new-list-scope" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem
                                    v-for="household in writableHouseholds"
                                    :key="household.id"
                                    :value="household.id"
                                >
                                    {{
                                        t('lists.index.modal.householdOption', {
                                            household: household.name,
                                        })
                                    }}
                                </SelectItem>
                                <SelectItem
                                    v-if="can.createPersonalList"
                                    value="personal"
                                >
                                    {{ t('lists.index.modal.personalOption') }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <DialogFooter class="gap-2 border-t border-border pt-3">
                    <Button
                        type="button"
                        variant="outline"
                        @click="showCreateDialog = false"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('lists.index.modal.submit') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
