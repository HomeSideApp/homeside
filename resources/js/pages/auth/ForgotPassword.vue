<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowLeft, MailCheck } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthShellLayout from '@/layouts/auth/AuthShellLayout.vue';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: AuthShellLayout,
});

const { t } = useI18n();

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="t('auth.forgotPassword.title')" />

    <header class="flex flex-col gap-1.5 text-center">
        <h1 class="font-headline text-headline-sm text-balance text-foreground">
            {{ t('auth.forgotPassword.title') }}
        </h1>
        <p class="font-body text-body-sm text-pretty text-muted-foreground">
            {{ t('auth.forgotPassword.description') }}
        </p>
    </header>

    <div
        v-if="status"
        role="status"
        class="flex items-start gap-2.5 rounded-lg border border-border bg-accent/40 p-3.5"
    >
        <MailCheck
            class="mt-0.5 size-4 shrink-0 text-primary"
            aria-hidden="true"
        />
        <p class="font-body text-body-sm text-foreground">{{ status }}</p>
    </div>

    <Form
        v-bind="email.form()"
        v-slot="{ errors, processing, validate }"
        class="flex flex-col gap-4"
    >
        <div class="grid gap-2">
            <Label for="email">{{ t('auth.email') }}</Label>
            <Input
                id="email"
                type="email"
                name="email"
                autocomplete="off"
                autofocus
                placeholder="ana@hogar.es"
                class="bg-card dark:bg-background"
                @blur="validate"
            />
            <InputError :message="errors.email" />
        </div>

        <Button
            class="w-full"
            :disabled="processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.forgotPassword.submit') }}
        </Button>
    </Form>

    <div class="border-t border-border pt-1 text-center">
        <TextLink
            :href="login()"
            class="inline-flex items-center justify-center gap-1.5 pt-3 font-body text-body-sm text-muted-foreground! decoration-transparent! hover:text-primary!"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            <span>{{ t('auth.backToSignIn') }}</span>
        </TextLink>
    </div>
</template>
