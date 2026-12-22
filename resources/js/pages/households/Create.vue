<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Loader2 } from '@lucide/vue';
import { ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import HouseholdModulesForm from '@/components/households/HouseholdModulesForm.vue';
import HouseholdSettingsForm from '@/components/households/HouseholdSettingsForm.vue';
import HouseholdTagsForm from '@/components/households/HouseholdTagsForm.vue';
import { Button } from '@/components/ui/button';
import type { HouseholdModule, HouseholdTag } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    modules: HouseholdModule[];
    tags: HouseholdTag[];
    available_tags: HouseholdTag[];
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('nav.households'), href: '/households' },
            {
                title: t('households.create.title'),
                href: '/households/create',
            },
        ],
    });
});

const form = useForm('post', '/households', {
    name: '',
    description: '',
    color: '',
    icon: 'home',
    image: null as File | null,
    tags: [] as string[],
    modules: Object.fromEntries(
        props.modules.map((m) => [m.module, m.enabled]),
    ) as Record<string, boolean>,
});

const imagePreview = ref<string | null>(null);
const imageRemoved = ref(false);

/**
 * Hand the form's precognition hook to the child fields, which only know the
 * field name as a string.
 */
function validateField(field?: string): void {
    if (field) {
        form.validate(field as never);

        return;
    }

    form.validate();
}

function submit() {
    form.transform((data) => {
        const payload: Record<string, any> = {
            name: data.name,
            description: data.description,
            color: data.color || null,
            icon: data.icon || null,
            modules: data.modules,
            tags: data.tags,
        };

        if (data.image) {
            payload.image = data.image;
        } else if (imageRemoved.value) {
            payload.remove_image = true;
        }

        return payload;
    });

    form.post('/households', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('households.create.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child>
                    <Link
                        href="/households"
                        :aria-label="t('common.actions.back')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col">
                    <nav
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link href="/households" class="hover:text-foreground">
                            {{ t('nav.households') }}
                        </Link>
                        <span>/</span>
                        <span class="truncate text-foreground">
                            {{ t('households.create.title') }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('households.create.title') }}
                    </h1>
                </div>
            </div>

            <div
                class="flex shrink-0 items-center gap-3 rounded-md bg-secondary px-3 py-2"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="flex size-6 items-center justify-center rounded-full bg-primary font-label text-caption text-primary-foreground"
                    >
                        1
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ t('households.create.stepConfig') }}
                    </span>
                </div>
                <div class="h-px w-6 bg-border" />
                <div class="flex items-center gap-2">
                    <span
                        class="flex size-6 items-center justify-center rounded-full bg-muted font-label text-caption text-muted-foreground"
                    >
                        2
                    </span>
                    <span
                        class="font-label text-label-md text-muted-foreground"
                    >
                        {{ t('households.create.stepAI') }}
                    </span>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <HouseholdSettingsForm
                    :form="form"
                    :image-preview="imagePreview"
                    :image-removed="imageRemoved"
                    :card-title="t('households.create.newHousehold')"
                    :show-active-badge="false"
                    :validate="validateField"
                    :validate-files="form.validateFiles"
                    @update:image-preview="(val) => (imagePreview = val)"
                    @update:image-removed="(val) => (imageRemoved = val)"
                />

                <HouseholdModulesForm
                    :form="form"
                    :modules="modules"
                    :validate="validateField"
                />

                <HouseholdTagsForm
                    :form="form"
                    :available-tags="available_tags"
                    :validate="validateField"
                />

                <div class="flex items-center justify-end gap-3">
                    <Button variant="outline" as-child>
                        <Link href="/households">
                            {{ t('common.actions.cancel') }}
                        </Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        <Loader2
                            v-if="form.processing"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ t('households.create.submit') }}
                        <ArrowRight
                            v-if="!form.processing"
                            aria-hidden="true"
                        />
                    </Button>
                </div>
            </form>
        </main>
    </div>
</template>
