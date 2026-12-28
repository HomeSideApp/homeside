<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineOptions({
    inheritAttrs: false,
});

const { t } = useI18n();
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center gap-6 bg-background px-8 py-12"
    >
        <Link :href="home()" class="flex items-center gap-3">
            <AppLogoIcon class="size-10 shrink-0 object-contain" />
            <span class="font-headline text-headline-sm text-primary">
                HomeSide
            </span>
        </Link>

        <main class="w-full max-w-md">
            <section
                class="flex flex-col gap-6 rounded-xl border border-border bg-card p-8 text-card-foreground"
            >
                <slot />
            </section>
        </main>

        <footer class="text-center">
            <p class="font-caption text-caption text-muted-foreground">
                {{ t('auth.footer') }}
            </p>
        </footer>
    </div>
</template>
