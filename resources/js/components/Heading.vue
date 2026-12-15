<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <h2
            :class="
                variant === 'small'
                    ? 'mb-0.5 font-title text-title-md text-foreground'
                    : 'font-headline text-headline-lg text-foreground'
            "
        >
            {{ title }}
        </h2>
        <p
            v-if="description"
            class="font-body text-body-sm text-muted-foreground"
        >
            {{ description }}
        </p>
    </header>
</template>
