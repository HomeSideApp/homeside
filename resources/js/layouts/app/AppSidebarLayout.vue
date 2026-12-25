<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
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
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <div class="relative">
                <AppSidebarHeader :breadcrumbs="breadcrumbs" />
                <div class="absolute top-1/2 right-4 -translate-y-1/2">
                    <NotificationBell />
                </div>
            </div>
            <slot />
        </AppContent>
        <Toaster position="top-right" />
    </AppShell>
</template>
