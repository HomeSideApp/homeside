<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookUser,
    ClipboardList,
    CookingPot,
    PiggyBank,
    Plus,
    Settings,
    Sparkles,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useHousehold } from '@/composables/useHousehold';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { index as personalEconomyIndex } from '@/routes/economy/me';
import { edit as householdSettingsEdit } from '@/routes/households/settings';
import { edit as profileEdit } from '@/routes/profile';
import {
    create as createRecipe,
    index as recipesIndex,
} from '@/routes/recipes';

const props = defineProps<{
    canLists: boolean;
    canRecipes: boolean;
    hasPersonalEconomy: boolean;
}>();

const { t } = useI18n();
const { householdUrl, activeHousehold } = useHousehold();
const listRoutes = useShoppingListRoutes(
    computed(() =>
        props.canLists ? (activeHousehold.value?.id ?? null) : null,
    ),
);
const householdSettingsUrl = computed(() =>
    activeHousehold.value
        ? householdSettingsEdit.url(activeHousehold.value.id)
        : null,
);

const quickLinkClass =
    'inline-flex h-10 items-center gap-2 rounded-md bg-secondary px-3 font-caption text-caption text-secondary-foreground transition-colors hover:bg-muted';
</script>

<template>
    <section
        v-if="
            canLists ||
            canRecipes ||
            hasPersonalEconomy ||
            activeHousehold !== null
        "
        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
    >
        <h2 class="font-title text-title-md text-foreground">
            {{ t('dashboard.quickAccess.title') }}
        </h2>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <template v-if="canLists">
                <Link
                    v-can="'households.lists.index'"
                    :href="listRoutes.index()"
                    :class="quickLinkClass"
                >
                    <ClipboardList class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ t('dashboard.viewLists') }}</span>
                </Link>
                <Link
                    v-can="'households.lists.create'"
                    :href="listRoutes.index()"
                    :class="quickLinkClass"
                >
                    <Plus class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        t('dashboard.createList')
                    }}</span>
                </Link>
            </template>

            <template v-if="canRecipes">
                <Link
                    v-if="activeHousehold"
                    :href="householdUrl('/recipes')"
                    :class="quickLinkClass"
                >
                    <CookingPot class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">
                        {{ t('dashboard.viewHouseholdRecipes') }}
                    </span>
                </Link>
                <Link :href="recipesIndex.url()" :class="quickLinkClass">
                    <BookUser class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        t('dashboard.myCookbook')
                    }}</span>
                </Link>
                <Link
                    v-can="'recipes.create'"
                    :href="createRecipe.url()"
                    :class="quickLinkClass"
                >
                    <Plus class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        t('dashboard.createRecipe')
                    }}</span>
                </Link>
            </template>

            <Link
                v-if="hasPersonalEconomy"
                :href="personalEconomyIndex.url()"
                :class="quickLinkClass"
            >
                <PiggyBank class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">{{ t('dashboard.viewMyEconomy') }}</span>
            </Link>

            <Link
                v-if="householdSettingsUrl"
                v-can="'households.edit'"
                :href="householdSettingsUrl"
                :class="quickLinkClass"
            >
                <Settings class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">
                    {{ t('dashboard.quickAccess.householdSettings') }}
                </span>
            </Link>

            <Link
                v-if="householdSettingsUrl"
                v-can="'households.edit'"
                :href="householdSettingsUrl"
                :class="quickLinkClass"
            >
                <UserPlus class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">
                    {{ t('dashboard.quickAccess.inviteMember') }}
                </span>
            </Link>

            <Link :href="profileEdit.url()" :class="quickLinkClass">
                <Sparkles class="size-4 shrink-0" aria-hidden="true" />
                <span class="truncate">
                    {{ t('dashboard.quickAccess.privacyAi') }}
                </span>
            </Link>
        </div>
    </section>
</template>
