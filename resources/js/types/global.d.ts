import type { AppLocale, Auth } from '@/types/auth';
import type { HouseholdAccessDefaults } from '@/types/household-access';
import type { AppNotificationsPayload } from '@/types/notifications';

type Localization = {
    locale: AppLocale;
    fallbackLocale: AppLocale;
    supportedLocales: Array<{
        code: AppLocale;
        language: string;
        region: string;
        label: string;
        direction: 'ltr' | 'rtl';
    }>;
};

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            householdAccessDefaults: HouseholdAccessDefaults;
            auth: Auth;
            localization: Localization;
            sidebarOpen: boolean;
            // Plan feature flags shared by HandleInertiaRequests. `null` means no
            // entitlement system applies (self-hosted install), so nothing is filtered.
            entitlement: {
                features: Record<string, boolean> | null;
            };
            notifications?: AppNotificationsPayload;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
