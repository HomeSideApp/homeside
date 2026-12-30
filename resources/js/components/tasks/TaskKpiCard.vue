<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        value: number | string;
        icon?: Component;
        sub?: string | null;
        tone?: 'default' | 'warning' | 'danger' | 'success';
    }>(),
    {
        icon: undefined,
        sub: null,
        tone: 'default',
    },
);
</script>

<template>
    <article
        class="flex h-full flex-col justify-between gap-1 rounded-lg border border-border bg-card p-4"
    >
        <div class="flex items-start justify-between gap-2">
            <p class="font-caption text-caption text-muted-foreground">
                {{ label }}
            </p>
            <component
                :is="icon"
                v-if="icon"
                class="size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
        </div>
        <p
            class="font-headline text-headline-lg leading-none text-foreground tabular-nums"
            :class="{
                'text-destructive': tone === 'danger',
                'text-warning-foreground': tone === 'warning',
                'text-primary': tone === 'success',
            }"
        >
            {{ value }}
        </p>
        <p v-if="sub" class="font-caption text-caption text-muted-foreground">
            {{ sub }}
        </p>
    </article>
</template>
