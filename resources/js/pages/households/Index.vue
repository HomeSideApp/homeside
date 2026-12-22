<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { Plus, Settings, UserPlus } from '@lucide/vue';
import { ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import { householdIconComponent } from '@/components/households/householdIcons';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useHousehold } from '@/composables/useHousehold';
import { getFallbackColor } from '@/lib/avatarFallbackColors';
import { create, join, switchMethod } from '@/routes/households';
import type { HouseholdStats, HouseholdTagSummary } from '@/types';

const { t } = useI18n();
const { activeHousehold } = useHousehold();

defineProps<{
    households: Array<{
        id: string;
        name: string;
        description: string | null;
        color: string | null;
        icon: string | null;
        image_url: string | null;
        members_count: number;
        tags: HouseholdTagSummary[];
        stats: HouseholdStats;
        invite_code?: string;
        can_manage?: boolean;
        created_at: string;
    }>;
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [{ title: t('nav.households'), href: '/households' }],
    });
});

function enterHousehold(householdId: string): void {
    router.post(switchMethod(householdId).url);
}

function getInitial(name: string): string {
    return name.charAt(0).toUpperCase();
}

function householdColor(color: string | null, id: string): string {
    return color || getFallbackColor(id);
}

function coverTint(color: string | null, id: string): string {
    return `${householdColor(color, id)}1A`;
}

function expenseTotal(expensesTotal: number): string {
    return formatMoney(Math.round(expensesTotal * 100), 'EUR');
}

const joinForm = useForm('post', join.url(), { code: '' });
const joinError = ref<string | null>(null);

function submitJoinCode(): void {
    joinError.value = null;
    joinForm.clearErrors('code');

    if (!joinForm.code.trim()) {
        joinError.value = t('households.index.joinCodeRequired');

        return;
    }

    joinForm.post(join.url(), {
        preserveScroll: true,
        onError: (errors) => {
            joinError.value = errors.code
                ? t('households.index.joinInvalidCode')
                : null;
        },
        onSuccess: () => {
            joinForm.reset('code');
        },
    });
}
</script>

<template>
    <Head :title="t('households.index.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('households.index.title') }}
                </h1>
                <span class="font-body text-body-sm text-muted-foreground">
                    {{
                        t('households.index.count', {
                            count: households.length,
                        })
                    }}
                </span>
            </div>

            <Button v-can="'households.create'" as-child class="shrink-0">
                <Link :href="create.url()">
                    <Plus aria-hidden="true" />
                    {{ t('households.index.newHousehold') }}
                </Link>
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <section class="grid items-stretch gap-6 md:grid-cols-2">
                <Card
                    v-for="h in households"
                    :key="h.id"
                    class="justify-between gap-0 overflow-hidden py-0"
                    :class="
                        activeHousehold?.id === h.id
                            ? 'border-2 border-primary'
                            : 'border-border'
                    "
                >
                    <div class="flex flex-col">
                        <div
                            class="relative h-40 w-full overflow-hidden bg-secondary"
                        >
                            <img
                                v-if="h.image_url"
                                :src="h.image_url"
                                :alt="h.name"
                                class="h-full w-full object-cover"
                            />
                            <div
                                v-else-if="h.icon"
                                class="flex h-full w-full items-center justify-center"
                                :style="{
                                    backgroundColor: coverTint(h.color, h.id),
                                }"
                            >
                                <div
                                    class="flex size-14 items-center justify-center rounded-2xl text-white shadow-sm"
                                    :style="{
                                        backgroundColor: householdColor(
                                            h.color,
                                            h.id,
                                        ),
                                    }"
                                >
                                    <component
                                        :is="householdIconComponent(h.icon)"
                                        class="size-7"
                                        aria-hidden="true"
                                    />
                                </div>
                            </div>
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-5xl font-bold text-white"
                                :style="{
                                    backgroundColor: householdColor(
                                        h.color,
                                        h.id,
                                    ),
                                }"
                            >
                                {{ getInitial(h.name) }}
                            </div>
                            <div
                                v-if="activeHousehold?.id === h.id"
                                class="absolute top-3 right-3"
                            >
                                <Badge variant="accent" class="shadow-sm">
                                    <span
                                        class="size-2 rounded-full bg-primary"
                                        aria-hidden="true"
                                    />
                                    {{ t('households.index.active') }}
                                </Badge>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4 p-6">
                            <header class="flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="size-3 shrink-0 rounded-full"
                                        :style="{
                                            backgroundColor: householdColor(
                                                h.color,
                                                h.id,
                                            ),
                                        }"
                                        :title="t('households.form.color')"
                                        aria-hidden="true"
                                    />
                                    <h2
                                        class="font-title text-title-md text-foreground"
                                    >
                                        {{ h.name }}
                                    </h2>
                                </div>
                                <p
                                    v-if="h.description"
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{ h.description }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('households.index.membersCount', {
                                            count: h.members_count,
                                        })
                                    }}
                                </p>
                            </header>

                            <div
                                v-if="h.tags?.length"
                                class="flex flex-wrap gap-1.5"
                            >
                                <Badge
                                    v-for="tag in h.tags"
                                    :key="tag.id"
                                    variant="secondary"
                                    class="px-2.5 py-0.5 font-caption text-caption"
                                >
                                    {{ tag.name }}
                                </Badge>
                            </div>

                            <div
                                class="grid grid-cols-3 gap-3 rounded-md bg-secondary p-4"
                            >
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('households.index.stats.shopping')
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            t(
                                                'households.index.stats.shoppingItems',
                                                {
                                                    count: h.stats
                                                        .shopping_items,
                                                },
                                            )
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('households.index.stats.recipes')
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{ h.stats.recipes }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('households.index.stats.expenses')
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            expenseTotal(h.stats.expenses_total)
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer
                        class="flex items-center justify-end gap-2 border-t border-border px-6 pt-3 pb-6"
                    >
                        <Button
                            v-if="h.can_manage"
                            variant="secondary"
                            as-child
                        >
                            <Link
                                :href="`/households/${h.id}/settings/edit#invitations`"
                            >
                                <UserPlus aria-hidden="true" />
                                {{ t('households.index.invite') }}
                            </Link>
                        </Button>
                        <Button v-if="h.can_manage" variant="outline" as-child>
                            <Link :href="`/households/${h.id}/settings/edit`">
                                <Settings aria-hidden="true" />
                                {{ t('households.index.settings') }}
                            </Link>
                        </Button>
                        <Button v-else variant="outline" as-child>
                            <Link :href="`/households/${h.id}`">
                                {{ t('households.index.details') }}
                            </Link>
                        </Button>
                        <Button
                            v-if="activeHousehold?.id !== h.id"
                            @click="enterHousehold(h.id)"
                        >
                            {{ t('households.index.activate') }}
                        </Button>
                    </footer>
                </Card>
            </section>

            <section
                class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
            >
                <div class="flex flex-col gap-1">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('households.index.joinTitle') }}
                    </h2>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{ t('households.index.joinDescription') }}
                    </p>
                </div>
                <form
                    class="flex w-full flex-col gap-1.5 sm:w-80 sm:shrink-0"
                    @submit.prevent="submitJoinCode"
                >
                    <div class="flex items-center gap-2">
                        <Input
                            v-model="joinForm.code"
                            :aria-label="t('households.index.joinCodeLabel')"
                            :placeholder="
                                t('households.index.joinCodePlaceholder')
                            "
                            class="flex-1 font-code text-code uppercase"
                            :aria-invalid="
                                Boolean(joinError || joinForm.errors.code)
                            "
                            autocomplete="off"
                        />
                        <Button
                            type="submit"
                            variant="secondary"
                            class="shrink-0"
                            :disabled="joinForm.processing"
                        >
                            {{ t('households.index.joinSubmit') }}
                        </Button>
                    </div>
                    <InputError :message="joinError || joinForm.errors.code" />
                </form>
            </section>
        </main>
    </div>
</template>
