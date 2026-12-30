<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Bot,
    BookUser,
    Boxes,
    ClipboardList,
    ContactRound,
    CookingPot,
    CreditCard,
    FileText,
    FolderTree,
    Landmark,
    KeyRound,
    Languages,
    LayoutGrid,
    ListChecks,
    MessageSquare,
    Package,
    PiggyBank,
    PackageSearch,
    ShieldCheck,
    Server,
    ShoppingCart,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/AppLogo.vue';
import HouseholdSwitcher from '@/components/households/HouseholdSwitcher.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useHousehold } from '@/composables/useHousehold';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';
import { dashboard as dashboardRoute } from '@/routes';
import {
    users as adminUsersIndex,
    roles as adminRolesIndex,
    planes as adminPlanesIndex,
} from '@/routes/admin';
import { translations as adminTranslationsIndex } from '@/routes/admin';
import {
    settings as adminRegistrationSettingsIndex,
    index as adminRegistrationsIndex,
} from '@/routes/admin/registrations';
import { index as contactsIndex } from '@/routes/contacts';
import { index as contactSourcesIndex } from '@/routes/contacts/sources';
import { index as personalEconomyIndex } from '@/routes/economy/me';
import { index as personalAccountsIndex } from '@/routes/economy/me/accounts';
import { index as paymentMethodsIndex } from '@/routes/economy/me/payment-methods';
import { index as householdEconomyIndex } from '@/routes/households/economy';
import { index as jobsMonitorIndex } from '@/routes/jobs-monitor';
import { index as recipeCollectionsIndex } from '@/routes/recipes/collections';
import type { NavItem } from '@/types';

const { t } = useI18n();
const { householdUrl, activeHousehold } = useHousehold();
const listRoutes = useShoppingListRoutes(
    computed(() => activeHousehold.value?.id ?? null),
);

// Package-provided navigation, consumed from the shared `saas` Inertia prop.
// The commercial package owns these entries; when it is absent the prop is
// undefined, both lists stay empty and no SaaS entry renders.
type SaasNavItemProp = {
    title?: string;
    href?: string;
    permission?: string | null;
    icon?: string | null;
};

type SaasProps = {
    navItems?: SaasNavItemProp[];
    adminNavItems?: SaasNavItemProp[];
};

const page = usePage();

/**
 * Effective plan features for the signed-in user, or `null` when the install has
 * no entitlement system (self-hosted) or nobody is signed in.
 *
 * `null` is the compatibility guarantee: no filtering happens, the sidebar shows
 * exactly what it showed before plans existed. A map, even an empty one, is
 * authoritative.
 */
const entitlementFeatures = computed<Record<string, boolean> | null>(() => {
    const entitlement = (page.props as Record<string, unknown>).entitlement;

    if (!entitlement || typeof entitlement !== 'object') {
        return null;
    }

    const features = (entitlement as { features?: unknown }).features;

    return features && typeof features === 'object'
        ? (features as Record<string, boolean>)
        : null;
});

/**
 * Whether the plan enables the feature an item is gated on.
 *
 * Untagged items are always visible. When a feature map is shared, a missing key
 * hides the item just like an explicit `false`: the map is authoritative.
 */
function isFeatureEnabled(feature: NavItem['feature']): boolean {
    if (!feature) {
        return true;
    }

    const features = entitlementFeatures.value;

    if (!features) {
        return true;
    }

    return features[feature] === true;
}

/**
 * Drop items the plan does not include, recursively, including a parent whose
 * children were all removed (an empty submenu links nowhere).
 */
function filterByFeature(items: NavItem[]): NavItem[] {
    return items.reduce<NavItem[]>((visible, item) => {
        if (!isFeatureEnabled(item.feature)) {
            return visible;
        }

        if (!item.children) {
            visible.push(item);

            return visible;
        }

        const children = filterByFeature(item.children);

        if (children.length > 0) {
            visible.push({ ...item, children });
        }

        return visible;
    }, []);
}

const saasProps = computed<SaasProps>(() => {
    const saas = (page.props as Record<string, unknown>).saas;

    return saas && typeof saas === 'object' ? (saas as SaasProps) : {};
});

const saasIconMap: Record<string, LucideIcon> = {
    Activity,
    BookUser,
    Bot,
    ClipboardList,
    CreditCard,
    FileText,
    KeyRound,
    LayoutGrid,
    Package,
    PiggyBank,
    Server,
    ShieldCheck,
    ShoppingCart,
    Tags,
    Users,
    Wallet,
};

function toSaasNavItems(items: SaasNavItemProp[] | undefined): NavItem[] {
    if (!Array.isArray(items)) {
        return [];
    }

    return items.map((item): NavItem => ({
        title: item.title ?? '',
        href: item.href ?? '#',
        icon: (item.icon ? saasIconMap[item.icon] : undefined) ?? Activity,
        ...(item.permission ? { permission: item.permission } : {}),
    }));
}

const saasNavItems = computed<NavItem[]>(() =>
    toSaasNavItems(saasProps.value.navItems),
);
const saasAdminNavItems = computed<NavItem[]>(() =>
    toSaasNavItems(saasProps.value.adminNavItems),
);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('sidebar.dashboard'),
        href: dashboardRoute(),
        icon: LayoutGrid,
    },
    {
        title: t('sidebar.shoppingLists'),
        href: listRoutes.index(),
        icon: ClipboardList,
        permission: 'lists.index',
        feature: 'lists',
    },
    {
        title: 'Recetas',
        href: '#',
        icon: CookingPot,
        feature: 'recipes',
        children: [
            {
                title: 'Mi Cookbook',
                href: '/recipes',
                icon: BookUser,
                feature: 'recipes',
            },
            {
                title: 'Colecciones',
                href: recipeCollectionsIndex(),
                icon: FolderTree,
                feature: 'recipes',
            },
            {
                title: t('sidebar.householdRecipes'),
                href: householdUrl('/recipes'),
                icon: CookingPot,
                permission: 'households.recipes.index',
                module: 'recipes',
                feature: 'recipes',
            },
        ],
    },
    {
        title: t('sidebar.contacts'),
        href: '#',
        icon: ContactRound,
        permission: ['contacts.view', 'contacts.sources.view'],
        children: [
            {
                title: t('sidebar.contactBook'),
                href: contactsIndex(),
                icon: BookUser,
                permission: 'contacts.view',
            },
            {
                title: t('sidebar.contactSources'),
                href: contactSourcesIndex(),
                icon: Server,
                permission: 'contacts.sources.view',
            },
        ],
    },
    {
        title: t('sidebar.economy'),
        href: '#',
        icon: Wallet,
        feature: 'economy',
        children: [
            {
                title: t('sidebar.myEconomy'),
                href: personalEconomyIndex(),
                icon: PiggyBank,
                permission: ['economy.me.index', 'economy.me.show'],
                feature: 'economy',
            },
            {
                title: t('sidebar.myAccounts'),
                href: personalAccountsIndex(),
                icon: Landmark,
                permission: ['economy.me.accounts.index'],
                feature: 'economy',
            },
            {
                title: t('sidebar.paymentMethods'),
                href: paymentMethodsIndex(),
                icon: CreditCard,
                permission: ['economy.me.payment-methods.index'],
                feature: 'economy',
            },
            {
                title: t('sidebar.importTicket'),
                href: '/economy/me/imports/create',
                icon: FileText,
                permission: ['economy.me.create'],
                feature: 'economy',
            },
            ...(activeHousehold.value
                ? [
                      {
                          title: t('sidebar.householdEconomy'),
                          href: householdEconomyIndex(activeHousehold.value.id),
                          icon: Wallet,
                          permission: [
                              'households.economy.index',
                              'households.economy.show',
                          ],
                          module: 'economy',
                          feature: 'economy' as const,
                      },
                      {
                          title: t('sidebar.householdAccounts'),
                          href: `/households/${activeHousehold.value.id}/economy/accounts`,
                          icon: Landmark,
                          permission: ['households.economy.accounts.index'],
                          module: 'economy',
                          feature: 'economy' as const,
                      },
                      {
                          title: t('sidebar.householdSettle'),
                          href: `/households/${activeHousehold.value.id}/economy/settle`,
                          icon: ClipboardList,
                          permission: ['households.economy.settle.index'],
                          module: 'economy',
                          feature: 'economy' as const,
                      },
                      {
                          title: t('sidebar.importTicket'),
                          href: `/households/${activeHousehold.value.id}/economy/imports/create`,
                          icon: FileText,
                          permission: [
                              'economy.create',
                              'households.economy.imports.store',
                          ],
                          module: 'economy',
                          feature: 'economy' as const,
                      },
                  ]
                : []),
        ],
    },
    ...(activeHousehold.value
        ? [
              {
                  title: t('sidebar.inventory'),
                  href: `/households/${activeHousehold.value.id}/inventory`,
                  icon: Boxes,
                  permission: 'households.inventory.index',
                  module: 'inventory',
              },
              {
                  title: t('sidebar.tasks'),
                  href: `/households/${activeHousehold.value.id}/tasks`,
                  icon: ListChecks,
                  permission: 'households.tasks.index',
                  module: 'tasks',
              },
              {
                  title: t('sidebar.assistant'),
                  href: '/assistant',
                  icon: MessageSquare,
                  feature: 'ai_assistant' as const,
              },
              {
                  title: t('sidebar.aiConfig'),
                  href: householdUrl('/settings/ai'),
                  icon: Bot,
                  permission: 'households.ai-providers.index',
              },
          ]
        : []),
    ...saasNavItems.value,
    {
        title: t('sidebar.admin'),
        href: '#',
        icon: ShieldCheck,
        permission: [
            'admin.users',
            'admin.roles',
            'admin.categories',
            'admin.products',
            'admin.ai-providers',
            'admin.translations',
            'admin.registrations.manage-settings',
            'admin.registrations.view',
            'admin.inventory-categories.index',
            'admin.saas.billing.view',
            'admin.saas.plans.manage',
            'admin.saas.grants.manage',
            'admin.saas.promotions.manage',
            'jobs-monitor.index',
        ],
        children: [
            {
                title: t('sidebar.translations'),
                href: adminTranslationsIndex(),
                icon: Languages,
                permission: 'admin.translations',
            },
            {
                title: t('sidebar.inventoryCategories'),
                href: '/admin/inventory-categories',
                icon: PackageSearch,
                permission: 'admin.inventory-categories.index',
            },
            {
                title: t('sidebar.registrations'),
                href: adminRegistrationsIndex(),
                icon: ClipboardList,
                permission: 'admin.registrations.view',
            },
            {
                title: t('sidebar.registrationSettings'),
                href: adminRegistrationSettingsIndex(),
                icon: ShieldCheck,
                permission: 'admin.registrations.manage-settings',
            },
            ...(saasAdminNavItems.value.length > 0
                ? [
                      {
                          title: t('sidebar.saasAdmin'),
                          href: '#',
                          icon: ShieldCheck,
                          permission: [
                              'admin.saas.billing.view',
                              'admin.saas.plans.manage',
                              'admin.saas.grants.manage',
                              'admin.saas.promotions.manage',
                          ],
                          children: saasAdminNavItems.value,
                      },
                  ]
                : []),
            {
                title: 'Job Monitoring',
                href: jobsMonitorIndex(),
                icon: Activity,
                permission: 'jobs-monitor.index',
            },
            {
                title: t('sidebar.permissions'),
                href: '#',
                icon: KeyRound,
                permission: ['admin.users', 'admin.roles'],
                children: [
                    {
                        title: t('sidebar.users'),
                        href: adminUsersIndex(),
                        icon: Users,
                        permission: 'admin.users',
                    },
                    {
                        title: t('sidebar.roles'),
                        href: adminRolesIndex(),
                        icon: ShieldCheck,
                        permission: 'admin.roles',
                    },
                ],
            },
            {
                title: t('sidebar.products'),
                href: '#',
                icon: Package,
                permission: ['admin.categories', 'admin.products'],
                children: [
                    {
                        title: t('sidebar.categories'),
                        href: '/admin/categories',
                        icon: Tags,
                        permission: 'admin.categories',
                    },
                    {
                        title: t('sidebar.products'),
                        href: '/admin/products',
                        icon: ShoppingCart,
                        permission: 'admin.products',
                    },
                    {
                        title: t('sidebar.personalProducts'),
                        href: '/admin/personal-products',
                        icon: Users,
                        permission: 'admin.products',
                    },
                ],
            },
            {
                title: t('sidebar.globalAi'),
                href: '/admin/ai-providers',
                icon: Bot,
                permission: 'admin.ai-providers',
            },
            {
                title: t('sidebar.aiUsage'),
                href: '/admin/ai-usage',
                icon: FileText,
                permission: 'admin.ai-usage',
            },
            {
                title: t('sidebar.planes'),
                href: adminPlanesIndex(),
                icon: CreditCard,
                permission: 'admin.users',
            },
        ],
    },
]);

/**
 * The navigation the plans allow. Applied here, before NavMain/NavMenuItem
 * filter by permission and module, so a plan-gated parent and its children are
 * removed together.
 */
const visibleMainNavItems = computed<NavItem[]>(() =>
    filterByFeature(mainNavItems.value),
);

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardRoute()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="visibleMainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <HouseholdSwitcher />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
