<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ClipboardList, CookingPot, Receipt, Scale } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import type {
    HouseholdEconomyOverview,
    PersonalEconomyOverview,
} from '@/components/dashboard/types';
import { Card } from '@/components/ui/card';
import { index as personalEconomyIndex } from '@/routes/economy/me';
import { index as householdEconomyIndex } from '@/routes/households/economy';
import { index as householdRecipesIndex } from '@/routes/households/recipes';
import { index as listsIndex } from '@/routes/lists';
import { index as recipesIndex } from '@/routes/recipes';

const props = defineProps<{
    householdId: string | null;
    pendingItemsCount: number | null;
    activeListsCount: number | null;
    recipesCount: number | null;
    householdEconomy?: HouseholdEconomyOverview;
    personalEconomy?: PersonalEconomyOverview;
    showLists: boolean;
    showRecipes: boolean;
    showHouseholdEconomy: boolean;
    showPersonalEconomy: boolean;
}>();

const { t } = useI18n();

type StatCard = {
    key: string;
    label: string;
    value: string;
    detail?: string;
    icon: Component;
    href: string;
    accent?: boolean;
    valueClass?: string;
};

/**
 * Build the four balanced summary tiles from the data available to the viewer.
 *
 * Each tile is independent: a user without economy or recipe permissions still gets the
 * shopping list summary instead of empty placeholders.
 */
const cards = computed<StatCard[]>(() => {
    const items: StatCard[] = [];

    if (props.showLists && props.pendingItemsCount !== null) {
        items.push({
            key: 'lists',
            label: t('dashboard.stats.shoppingList'),
            value: t('dashboard.stats.itemsCount', {
                count: props.pendingItemsCount,
            }),
            detail: t('dashboard.stats.activeLists', {
                count: props.activeListsCount ?? 0,
            }),
            icon: ClipboardList,
            href: listsIndex.url(),
        });
    }

    const showHousehold =
        props.showHouseholdEconomy && props.householdEconomy !== undefined;
    const showPersonal =
        props.showPersonalEconomy && props.personalEconomy !== undefined;

    if (showHousehold && props.householdEconomy) {
        const currency = props.householdEconomy.currency;

        items.push({
            key: 'expenses',
            label: t('dashboard.stats.expensesThisMonth'),
            value: formatMoney(
                props.householdEconomy.totals.expenses_minor,
                currency,
            ),
            detail: t('dashboard.stats.myShare', {
                amount: formatMoney(
                    props.householdEconomy.totals.personal_expenses_minor,
                    currency,
                ),
            }),
            icon: Receipt,
            href: props.householdId
                ? householdEconomyIndex.url(props.householdId)
                : personalEconomyIndex.url(),
        });
    } else if (showPersonal && props.personalEconomy) {
        const currency = props.personalEconomy.currency;

        items.push({
            key: 'expenses',
            label: t('dashboard.stats.expensesThisMonth'),
            value: formatMoney(
                props.personalEconomy.totals.personal_total_minor,
                currency,
            ),
            detail: t('dashboard.stats.ownSpending', {
                amount: formatMoney(
                    props.personalEconomy.totals.own_minor,
                    currency,
                ),
            }),
            icon: Receipt,
            href: personalEconomyIndex.url(),
        });
    }

    if (props.showRecipes && props.recipesCount !== null) {
        items.push({
            key: 'recipes',
            label: t('dashboard.stats.recipeBook'),
            value: t('dashboard.stats.recipesCount', {
                count: props.recipesCount,
            }),
            detail: props.householdId
                ? t('dashboard.stats.recipesHouseholdDetail')
                : t('dashboard.stats.recipesPersonalDetail'),
            icon: CookingPot,
            href: props.householdId
                ? householdRecipesIndex.url(props.householdId)
                : recipesIndex.url(),
        });
    }

    if (showHousehold && props.householdEconomy) {
        const balance = props.householdEconomy.totals.balance_minor;

        items.push({
            key: 'balance',
            label: t('dashboard.stats.householdBalance'),
            value: formatMoney(balance, props.householdEconomy.currency),
            detail: t('dashboard.stats.balanceDetail'),
            icon: Scale,
            href: props.householdId
                ? householdEconomyIndex.url(props.householdId)
                : personalEconomyIndex.url(),
            accent: true,
            valueClass: balance < 0 ? 'text-destructive' : 'text-primary',
        });
    }

    return items;
});
</script>

<template>
    <section v-if="cards.length" class="flex flex-col gap-3">
        <h2 class="font-title text-title-md text-foreground">
            {{ t('dashboard.stats.title') }}
        </h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card
                v-for="card in cards"
                :key="card.key"
                class="gap-0 p-0 transition-colors hover:bg-secondary"
            >
                <Link
                    :href="card.href"
                    class="flex h-full flex-col justify-between gap-3 p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="font-label text-label-md text-muted-foreground"
                        >
                            {{ card.label }}
                        </span>
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-md"
                            :class="
                                card.accent
                                    ? 'bg-accent text-accent-foreground'
                                    : 'bg-secondary text-secondary-foreground'
                            "
                        >
                            <component :is="card.icon" class="size-4" />
                        </span>
                    </div>
                    <div>
                        <p
                            class="font-headline text-headline-sm text-foreground tabular-nums"
                            :class="card.valueClass"
                        >
                            {{ card.value }}
                        </p>
                        <p
                            v-if="card.detail"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ card.detail }}
                        </p>
                    </div>
                </Link>
            </Card>
        </div>
    </section>
</template>
