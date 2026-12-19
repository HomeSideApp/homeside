import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

export interface Permission {
    id: string;
    route_name: string;
    group: string;
}

export interface PermissionTranslation {
    title: string;
    description: string;
}

/**
 * Translated permission catalogue (titles, descriptions and module labels).
 *
 * Route names and group keys contain dots, so they are read from the
 * `tm()` message maps and indexed by their literal value; dotted `t()`
 * lookups cannot resolve them. Missing translations fall back to the
 * route name, an empty description and the raw group key.
 */
export function usePermissionCatalog() {
    const { tm } = useI18n();

    const groupLabels = computed<Record<string, string>>(
        () => (tm('admin.permissions.groups') ?? {}) as Record<string, string>,
    );

    const permissionItems = computed<Record<string, PermissionTranslation>>(
        () =>
            (tm('admin.permissions.items') ?? {}) as Record<
                string,
                PermissionTranslation
            >,
    );

    function groupLabel(key: string): string {
        return groupLabels.value[key] || key;
    }

    function permissionTitle(routeName: string): string {
        return permissionItems.value[routeName]?.title || routeName;
    }

    function permissionDescription(routeName: string): string {
        return permissionItems.value[routeName]?.description || '';
    }

    return { groupLabel, permissionTitle, permissionDescription };
}
