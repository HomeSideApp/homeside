<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowLeft, Send } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthShellLayout from '@/layouts/auth/AuthShellLayout.vue';
import { login } from '@/routes';

/**
 * The single page behind both ways of asking for an enrolment link again.
 *
 * - `expired`: the visitor opened a genuine enrolment link that had already
 *   expired. There is nothing to type — the token itself identifies the account
 *   — so the page offers one button and never shows an email address. Showing
 *   it would turn a shared link into a disclosure.
 * - `request`: the visitor has no link at all and identifies the account by
 *   email. The response to that form is the same whether or not the account
 *   exists, so this page never reports anything but "we sent it if it applies".
 */
const props = defineProps<{
    mode: 'expired' | 'request';
    resendUrl?: string | null;
    requestUrl?: string | null;
    status?: string | null;
}>();

defineOptions({
    layout: AuthShellLayout,
});

const { t } = useI18n();

const title = computed(() =>
    props.mode === 'expired'
        ? t('auth.resendEnrolment.expiredTitle')
        : t('auth.resendEnrolment.requestTitle'),
);

const description = computed(() =>
    props.mode === 'expired'
        ? t('auth.resendEnrolment.expiredDescription')
        : t('auth.resendEnrolment.requestDescription'),
);
</script>

<template>
    <Head :title="title" />

    <header class="flex flex-col gap-1.5 text-center">
        <h1 class="font-headline text-headline-sm text-balance text-foreground">
            {{ title }}
        </h1>
        <p class="font-body text-body-sm text-pretty text-muted-foreground">
            {{ description }}
        </p>
    </header>

    <div
        v-if="status"
        role="status"
        class="flex items-start gap-2.5 rounded-lg border border-border bg-accent/40 p-3.5"
        data-test="resend-enrolment-status"
    >
        <Send class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
        <p class="font-body text-body-sm text-foreground">{{ status }}</p>
    </div>

    <div v-if="mode === 'expired'" class="flex flex-col gap-4">
        <p
            class="font-body text-body-sm text-muted-foreground"
            data-test="resend-enrolment-expired"
        >
            {{ t('auth.resendEnrolment.expiredBody') }}
        </p>

        <Form
            v-if="resendUrl"
            :action="resendUrl"
            method="POST"
            v-slot="{ processing }"
            class="flex flex-col gap-4"
        >
            <Button
                type="submit"
                class="w-full"
                :disabled="processing"
                data-test="resend-enrolment-submit"
            >
                <Spinner v-if="processing" />
                {{ t('auth.resendEnrolment.resend') }}
            </Button>
        </Form>
    </div>

    <Form
        v-if="mode === 'request' && requestUrl"
        :action="requestUrl"
        method="POST"
        v-slot="{ errors, processing }"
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
                autocomplete="email"
                placeholder="ana@hogar.es"
                class="bg-card dark:bg-background"
            />
            <InputError :message="errors.email" />
        </div>

        <Button
            class="w-full"
            :disabled="processing"
            data-test="resend-enrolment-request-submit"
        >
            <Spinner v-if="processing" />
            {{ t('auth.resendEnrolment.submit') }}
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
