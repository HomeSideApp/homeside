<script setup lang="ts">
import { Head, Form } from '@inertiajs/vue3';
import { UserCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthShellLayout from '@/layouts/auth/AuthShellLayout.vue';

const props = defineProps<{
    token: string;
    email: string;
    name: string;
    storeUrl: string;
    /**
     * 'invitation' = single email invite, 'link' = reusable household invite
     * link (address step), 'link-confirm' = the page the mailed confirmation
     * link opens: the address is already proven, so it is read-only here.
     */
    mode?: 'invitation' | 'link' | 'link-confirm';
    householdName?: string;
    /** Signed Google start URL; absent on the invite link surfaces and when Google is off. */
    googleUrl?: string | null;
}>();

defineOptions({
    layout: AuthShellLayout,
});

/**
 * Real name of the invited user, prefilled with the fallback (their email).
 */
const displayName = ref(props.name);

/**
 * Email of the registrant, editable only in invite link mode.
 */
const email = ref(props.email);

const isLinkMode = computed(() => props.mode === 'link');

/**
 * The mailed-confirmation page: the address was proven by the link, so it is
 * shown (and submitted) as-is and only the name and the password are typed.
 */
const isConfirmMode = computed(() => props.mode === 'link-confirm');

const isHouseholdMode = computed(() => isLinkMode.value || isConfirmMode.value);

const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.setPassword.title')" />

    <header class="flex flex-col gap-2 text-center">
        <h1 class="font-headline text-headline-sm text-balance text-foreground">
            {{ t('auth.setPassword.title') }}
        </h1>
        <p class="font-body text-body-sm text-pretty text-muted-foreground">
            {{ t('auth.setPassword.description') }}
        </p>

        <div
            v-if="!isLinkMode"
            class="mt-1 inline-flex items-center justify-center gap-2 self-center rounded-full bg-secondary px-3 py-1"
        >
            <UserCheck
                class="size-3.5 shrink-0 text-primary"
                aria-hidden="true"
            />
            <span class="font-caption text-caption text-secondary-foreground">
                {{ t('auth.setPassword.invitation', { email }) }}
            </span>
        </div>
        <div
            v-else
            class="mt-1 inline-flex items-center justify-center gap-2 self-center rounded-full bg-secondary px-3 py-1"
        >
            <span class="font-caption text-caption text-secondary-foreground">
                {{
                    t('auth.setPassword.linkGreeting', {
                        household: householdName ?? '',
                    })
                }}
            </span>
        </div>
    </header>

    <Form
        :action="storeUrl"
        method="POST"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-4"
    >
        <input type="hidden" name="token" :value="token" />
        <!-- The signed page continues to own the address: it is submitted, but
             it can never be edited into a different one. -->
        <input v-if="isConfirmMode" type="hidden" name="email" :value="email" />

        <div class="grid gap-2">
            <Label
                for="email"
                :class="isLinkMode ? undefined : 'text-muted-foreground'"
            >
                {{ t('auth.email') }}
            </Label>
            <Input
                v-if="isLinkMode"
                id="email"
                name="email"
                type="email"
                v-model="email"
                required
                autocomplete="email"
                placeholder="ana@hogar.es"
                class="bg-card dark:bg-background"
            />
            <Input
                v-else
                id="email"
                type="email"
                :model-value="email"
                disabled
                class="bg-muted text-muted-foreground"
            />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="name">{{ t('auth.setPassword.nameLabel') }}</Label>
            <Input
                id="name"
                name="name"
                type="text"
                v-model="displayName"
                :required="isHouseholdMode"
                :autocomplete="isHouseholdMode ? 'name' : 'off'"
                :placeholder="t('auth.setPassword.namePlaceholder')"
                class="bg-card dark:bg-background"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-1.5">
            <Label for="password">{{ t('auth.password') }}</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="new-password"
                :placeholder="t('auth.passwordMinimum')"
                class="bg-card dark:bg-background"
            />
            <InputError :message="errors.password" />
        </div>

        <div class="grid gap-1.5">
            <Label for="password_confirmation">{{
                t('auth.confirmPassword')
            }}</Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                :placeholder="t('auth.passwordRepeat')"
                class="bg-card dark:bg-background"
            />
            <InputError :message="errors.password_confirmation" />
        </div>

        <Button type="submit" class="mt-1 w-full" :disabled="processing">
            <Spinner v-if="processing" />
            {{ t('auth.setPassword.submit') }}
        </Button>
    </Form>

    <div v-if="googleUrl" class="flex flex-col gap-6">
        <div class="relative flex items-center justify-center">
            <div class="w-full border-t border-border"></div>
            <span
                class="shrink-0 bg-card px-3 font-caption text-caption text-muted-foreground"
            >
                {{ t('auth.orContinueWith') }}
            </span>
            <div class="w-full border-t border-border"></div>
        </div>

        <Button variant="outline" class="w-full" as-child>
            <a
                :href="googleUrl"
                :aria-label="t('auth.setPassword.google')"
                :title="t('auth.setPassword.google')"
            >
                <svg
                    class="size-4 shrink-0"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        fill="#4285f4"
                        d="M21.6 12.227c0-.709-.064-1.391-.182-2.045H12v3.868h5.382a4.6 4.6 0 0 1-1.995 3.018v2.509h3.232c1.891-1.741 2.981-4.305 2.981-7.35Z"
                    />
                    <path
                        fill="#34a853"
                        d="M12 22c2.7 0 4.968-.895 6.623-2.423l-3.232-2.509c-.895.6-2.041.955-3.391.955-2.605 0-4.809-1.759-5.6-4.123H3.059v2.591A10 10 0 0 0 12 22Z"
                    />
                    <path
                        fill="#fbbc05"
                        d="M6.4 13.9A6.01 6.01 0 0 1 6.086 12c0-.659.114-1.3.314-1.9V7.509H3.059A10 10 0 0 0 2 12c0 1.614.386 3.141 1.059 4.491L6.4 13.9Z"
                    />
                    <path
                        fill="#ea4335"
                        d="M12 5.977c1.468 0 2.786.505 3.823 1.496l2.868-2.868C16.964 2.991 14.695 2 12 2a10 10 0 0 0-8.941 5.509L6.4 10.1c.791-2.364 2.995-4.123 5.6-4.123Z"
                    />
                </svg>
                <span>{{ t('auth.setPassword.google') }}</span>
            </a>
        </Button>
    </div>
</template>
