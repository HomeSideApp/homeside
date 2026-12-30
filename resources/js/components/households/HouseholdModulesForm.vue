<script setup lang="ts">
import {
    AlertCircle,
    Boxes,
    ChefHat,
    ListChecks,
    Receipt,
    ShoppingCart,
} from '@lucide/vue';
import { computed, toRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import type { HouseholdModule } from '@/types';

type WarningData = {
    module: string;
    module_label: string;
    missing_dependency: string;
    missing_dependency_label: string;
    message: string;
    severity: string;
    affected_features: string[];
};

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        form: {
            modules: Record<string, boolean>;
        };
        modules: HouseholdModule[];
        description?: string;
        readonly?: boolean;
        /** Precognition hook owned by the page that submits the form. */
        validate: (field?: string) => void;
    }>(),
    {
        description: undefined,
        readonly: false,
    },
);

const form = toRef(props, 'form');

const moduleIconMap: Record<string, any> = {
    ShoppingCart,
    ChefHat,
    Receipt,
    Boxes,
    ListChecks,
};

function getModuleIcon(icon: string) {
    return moduleIconMap[icon] || ShoppingCart;
}

function toggleModule(module: string, value: boolean) {
    form.value.modules = { ...form.value.modules, [module]: value };
    props.validate(`modules.${module}`);
}

const activeCount = computed(
    () => Object.values(form.value.modules).filter((enabled) => enabled).length,
);

const currentWarnings = computed(() => {
    const modules = form.value.modules;

    const depMap: Record<
        string,
        Record<string, { warning: string; severity: string }>
    > = {
        recipes: {
            shopping_lists: {
                warning: 'households.modules.missingShoppingLists',
                severity: 'info',
            },
        },
        economy: {
            shopping_lists: {
                warning: 'households.modules.missingShoppingListsEconomy',
                severity: 'info',
            },
            recipes: {
                warning: 'households.modules.missingRecipes',
                severity: 'info',
            },
        },
        inventory: {
            shopping_lists: {
                warning: 'households.modules.missingShoppingListsInventory',
                severity: 'info',
            },
            economy: {
                warning: 'households.modules.missingEconomyInventory',
                severity: 'info',
            },
        },
    };

    const warnings: WarningData[] = [];

    for (const [moduleName, deps] of Object.entries(depMap)) {
        if (!modules[moduleName]) {
            continue;
        }

        for (const [depName, depInfo] of Object.entries(deps)) {
            if (!modules[depName]) {
                const moduleConfig = props.modules.find(
                    (m) => m.module === moduleName,
                );
                const depConfig = props.modules.find(
                    (m) => m.module === depName,
                );
                warnings.push({
                    module: moduleName,
                    module_label: moduleConfig?.label || moduleName,
                    missing_dependency: depName,
                    missing_dependency_label: depConfig?.label || depName,
                    message: depInfo.warning,
                    severity: depInfo.severity,
                    affected_features: [],
                });
            }
        }
    }

    return warnings;
});
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <CardTitle>{{ t('households.modules.title') }}</CardTitle>
                    <CardDescription>
                        {{ description ?? t('households.modules.description') }}
                    </CardDescription>
                </div>
                <Badge variant="secondary" class="shrink-0 tabular-nums">
                    {{
                        t('households.modules.activeCount', {
                            count: activeCount,
                        })
                    }}
                </Badge>
            </div>
        </CardHeader>
        <CardContent class="grid gap-4">
            <div class="flex flex-col divide-y divide-border">
                <div
                    v-for="mod in modules"
                    :key="mod.module"
                    class="flex items-center justify-between gap-3 py-3.5 first:pt-0 last:pb-0"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                        >
                            <component
                                :is="getModuleIcon(mod.icon)"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </div>
                        <div class="min-w-0">
                            <p class="font-label text-label-md text-foreground">
                                {{ t(mod.label) }}
                            </p>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t(mod.description) }}
                            </p>
                        </div>
                    </div>
                    <Badge
                        v-if="readonly"
                        :variant="
                            form.modules[mod.module] ? 'secondary' : 'outline'
                        "
                        class="shrink-0"
                    >
                        {{
                            form.modules[mod.module]
                                ? t('households.modules.enabled')
                                : t('households.modules.disabled')
                        }}
                    </Badge>
                    <Switch
                        v-else
                        :checked="form.modules[mod.module]"
                        :aria-label="`${t('households.modules.toggle')}: ${t(mod.label)}`"
                        @update:checked="
                            (val: boolean) => toggleModule(mod.module, val)
                        "
                    />
                </div>
            </div>

            <!-- Warnings when toggling modules -->
            <Alert
                v-if="!readonly && currentWarnings.length > 0"
                class="border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
            >
                <AlertCircle class="h-4 w-4" />
                <AlertDescription>
                    <div class="font-medium">
                        {{ t('households.settings.dependencyWarnings') }}
                    </div>
                    <ul class="mt-1 list-inside list-disc text-sm">
                        <li v-for="(warning, i) in currentWarnings" :key="i">
                            {{ t(warning.message) }}
                        </li>
                    </ul>
                </AlertDescription>
            </Alert>
        </CardContent>
    </Card>
</template>
