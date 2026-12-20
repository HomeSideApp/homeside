import {
    Activity,
    BookOpen,
    House,
    Languages,
    ListChecks,
    Package,
    Settings,
    ShieldAlert,
    Sparkles,
    User,
    Users,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';

export interface RoleIconOption {
    key: string;
    icon: Component;
    labelKey: string;
}

export const ROLE_ICONS: RoleIconOption[] = [
    { key: 'shield', icon: ShieldAlert, labelKey: 'admin.roles.icons.shield' },
    { key: 'package', icon: Package, labelKey: 'admin.roles.icons.package' },
    {
        key: 'languages',
        icon: Languages,
        labelKey: 'admin.roles.icons.languages',
    },
    { key: 'activity', icon: Activity, labelKey: 'admin.roles.icons.activity' },
    { key: 'user', icon: User, labelKey: 'admin.roles.icons.user' },
    { key: 'users', icon: Users, labelKey: 'admin.roles.icons.users' },
    { key: 'home', icon: House, labelKey: 'admin.roles.icons.home' },
    { key: 'wallet', icon: Wallet, labelKey: 'admin.roles.icons.wallet' },
    {
        key: 'book-open',
        icon: BookOpen,
        labelKey: 'admin.roles.icons.book-open',
    },
    {
        key: 'list-checks',
        icon: ListChecks,
        labelKey: 'admin.roles.icons.list-checks',
    },
    { key: 'settings', icon: Settings, labelKey: 'admin.roles.icons.settings' },
    {
        key: 'sparkles',
        icon: Sparkles,
        labelKey: 'admin.roles.icons.sparkles',
    },
];

export function roleIconComponent(
    icon: string | null | undefined,
    roleName: string,
): Component {
    const stored = ROLE_ICONS.find((option) => option.key === icon);

    if (stored) {
        return stored.icon;
    }

    const name = roleName.toLowerCase();

    if (name.includes('admin') || name.includes('administrador')) {
        return ShieldAlert;
    }

    if (
        name.includes('catálogo') ||
        name.includes('catalogo') ||
        name.includes('catalog')
    ) {
        return Package;
    }

    if (name.includes('traduc') || name.includes('translat')) {
        return Languages;
    }

    if (
        name.includes('técnico') ||
        name.includes('tecnico') ||
        name.includes('operador')
    ) {
        return Activity;
    }

    return User;
}
