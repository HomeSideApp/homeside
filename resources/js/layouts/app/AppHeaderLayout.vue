<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="header">
        <div class="relative">
            <AppHeader :breadcrumbs="breadcrumbs" />
            <div class="absolute top-1/2 right-4 -translate-y-1/2">
                <NotificationBell />
            </div>
        </div>
        <AppContent variant="header">
            <slot />
        </AppContent>
        <Toaster position="top-right" />
    </AppShell>
</template>
