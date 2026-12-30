<script setup lang="ts">
import { Inbox } from '@lucide/vue';
import type { Component } from 'vue';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';

withDefaults(
    defineProps<{
        title: string;
        description?: string | null;
        icon?: Component;
    }>(),
    {
        description: null,
        icon: undefined,
    },
);
</script>

<template>
    <Empty variant="dashed">
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <component :is="icon ?? Inbox" class="size-4" />
            </EmptyMedia>
            <EmptyTitle>{{ title }}</EmptyTitle>
            <EmptyDescription v-if="description">
                {{ description }}
            </EmptyDescription>
        </EmptyHeader>
        <EmptyContent v-if="$slots.default">
            <div class="flex flex-wrap justify-center gap-2">
                <slot />
            </div>
        </EmptyContent>
    </Empty>
</template>
