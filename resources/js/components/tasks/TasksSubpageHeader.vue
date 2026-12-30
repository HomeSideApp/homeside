<script setup lang="ts">
import { Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { watchEffect } from 'vue';
import type { TaskBreadcrumb } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        breadcrumbs: TaskBreadcrumb[];
        backHref: string;
        backLabel: string;
        title: string;
        subtitle?: string | null;
        headerClass?: string;
    }>(),
    {
        subtitle: null,
        headerClass: '',
    },
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: props.breadcrumbs.map((crumb) => ({
            title: crumb.title,
            href: crumb.href ?? '#',
        })),
    });
});
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:px-8"
            :class="headerClass"
        >
            <div class="flex flex-col gap-2">
                <Link
                    :href="backHref"
                    class="inline-flex w-fit items-center gap-1.5 font-label text-label-md text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    {{ backLabel }}
                </Link>
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="flex min-w-0 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1
                                class="font-headline text-headline-lg text-foreground"
                            >
                                {{ title }}
                            </h1>
                            <slot name="badge" />
                        </div>
                        <p
                            v-if="subtitle"
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-1 flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <slot />
        </main>
    </div>
</template>
