<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthShellLayout from '@/layouts/auth/AuthShellLayout.vue';
import { redirect as googleRedirect } from '@/routes/google';
import { store } from '@/routes/login';
import { email } from '@/routes/password';

defineOptions({
    layout: AuthShellLayout,
});

const { t } = useI18n();
const page = usePage();
const pageGoogleError = computed(
    () => (page.props.errors as Record<string, string>)?.google,
);

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="t('auth.login.head')" />

    <header class="flex flex-col gap-1.5 text-center">
        <h1 class="font-headline text-headline-sm text-balance text-foreground">
            {{ t('auth.login.title') }}
        </h1>
        <p class="font-body text-body-sm text-pretty text-muted-foreground">
            {{ t('auth.login.description') }}
        </p>
    </header>

    <div
        v-if="status"
        role="status"
        class="flex items-start gap-2.5 rounded-lg border border-border bg-accent/40 p-3.5"
    >
        <p class="font-body text-body-sm text-foreground">{{ status }}</p>
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing, validate }"
        class="flex flex-col gap-4"
    >
        <div class="grid gap-2">
            <Label for="email">{{ t('auth.email') }}</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                autofocus
                :tabindex="1"
                autocomplete="email"
                placeholder="ana@hogar.es"
                class="bg-card dark:bg-background"
                @blur="validate"
            />
            <InputError
                :message="errors.email"
                role="alert"
                data-test="login-error"
            />
        </div>

        <div class="grid gap-1.5">
            <div class="flex items-center justify-between gap-2">
                <Label for="password">{{ t('auth.password') }}</Label>
                <TextLink
                    :href="email.url()"
                    :tabindex="3"
                    class="font-caption text-caption text-primary! decoration-transparent!"
                >
                    {{ t('auth.login.forgotPassword') }}
                </TextLink>
            </div>

            <PasswordInput
                id="password"
                name="password"
                required
                :tabindex="2"
                autocomplete="current-password"
                :placeholder="t('auth.login.passwordPlaceholder')"
                class="bg-card dark:bg-background"
                @blur="validate"
            />
            <InputError :message="errors.password" />
        </div>

        <div class="flex items-center justify-between">
            <Label for="remember" class="gap-2.5 pt-0.5">
                <Checkbox id="remember" name="remember" :tabindex="4" />
                <span class="font-body text-body-sm text-foreground">
                    {{ t('auth.login.remember') }}
                </span>
            </Label>
        </div>

        <Button
            type="submit"
            class="mt-1 w-full"
            :tabindex="5"
            :disabled="processing"
            data-test="login-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.login.submit') }}
        </Button>
    </Form>

    <div class="flex flex-col gap-2 pt-1 text-center">
        <div class="flex items-center justify-between gap-3">
            <TextLink
                href="/forgot-otp"
                :tabindex="6"
                class="font-caption text-caption text-muted-foreground! decoration-transparent! hover:text-primary!"
            >
                {{ t('auth.login.forgotOtp') }}
            </TextLink>

            <TextLink
                href="/auth/enrolment/resend"
                :tabindex="7"
                class="font-caption text-caption text-muted-foreground! decoration-transparent! hover:text-primary!"
                data-test="login-resend-enrolment"
            >
                {{ t('auth.login.noEnrolmentLink') }}
            </TextLink>
        </div>
    </div>

    <div class="relative flex items-center justify-center">
        <div class="w-full border-t border-border"></div>
        <span
            class="shrink-0 bg-card px-3 font-caption text-caption text-muted-foreground"
        >
            {{ t('auth.orContinueWith') }}
        </span>
        <div class="w-full border-t border-border"></div>
    </div>

    <div class="flex flex-col items-center gap-2">
        <Button variant="outline" class="w-full" as-child>
            <a
                :href="googleRedirect().url"
                :aria-label="t('auth.login.google')"
                :title="t('auth.login.google')"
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
                <span>{{ t('auth.login.google') }}</span>
            </a>
        </Button>
        <InputError v-if="pageGoogleError" :message="pageGoogleError" />
    </div>
</template>
