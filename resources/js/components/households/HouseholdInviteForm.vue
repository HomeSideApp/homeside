<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { lookup } from '@/routes/contacts';
import { invite } from '@/routes/households';
import type { HouseholdAccessProfile } from '@/types/household-access';

/**
 * Contact returned by the lookup endpoint used for the email autocomplete.
 */
type ContactOption = {
    id: string;
    display_name: string;
    avatar_url: string | null;
    emails: string[];
};

const props = defineProps<{
    householdId: string;
}>();

const { t } = useI18n();
const page = usePage();

const form = useForm('post', invite.url(props.householdId), {
    email: '',
    access_profile: 'member' as HouseholdAccessProfile,
    module_access: { ...page.props.householdAccessDefaults.member },
});

const results = ref<ContactOption[]>([]);
const showResults = ref(false);
let searchTimeout: ReturnType<typeof setTimeout> | undefined;

/**
 * Search the viewer's saved contacts matching the typed email.
 */
function searchContacts(): void {
    const needle = form.email.trim();

    if (needle.length < 2) {
        results.value = [];
        showResults.value = false;

        return;
    }

    fetch(
        lookup({
            query: {
                q: needle,
                by: 'email',
            },
        }).url,
        { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
    )
        .then((response) => (response.ok ? response.json() : { contacts: [] }))
        .then((payload: { contacts: ContactOption[] }) => {
            results.value = payload.contacts;
            showResults.value = payload.contacts.length > 0;
        });
}

/**
 * Debounced trigger for the contact email search and the live email check.
 */
function onEmailInput(): void {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        searchContacts();
        form.validate('email');
    }, 250);
}

/**
 * Close the contact suggestions and validate the typed email.
 */
function onEmailBlur(): void {
    showResults.value = false;
    form.validate('email');
}

/**
 * Fill the invitation email from a picked contact.
 */
function pick(contact: ContactOption): void {
    form.email = contact.emails[0] ?? contact.display_name;
    showResults.value = false;
    results.value = [];
}

function submit() {
    showResults.value = false;
    form.post(invite.url(props.householdId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('email');
            form.clearErrors();
        },
    });
}
</script>

<template>
    <form class="flex flex-col gap-1.5" @submit.prevent="submit">
        <div class="flex items-center gap-3">
            <div class="relative min-w-0 flex-1">
                <Input
                    id="invite-email"
                    v-model="form.email"
                    type="email"
                    autocomplete="off"
                    :aria-label="t('households.settings.inviteEmailLabel')"
                    :placeholder="
                        t('households.settings.inviteEmailPlaceholder')
                    "
                    :class="{ 'border-destructive': form.errors.email }"
                    @input="onEmailInput"
                    @blur="onEmailBlur"
                />
                <ul
                    v-if="showResults && results.length"
                    class="absolute top-full right-0 left-0 z-30 mt-1 max-h-48 overflow-auto rounded-md border border-border bg-popover shadow-sm"
                >
                    <li v-for="contact in results" :key="contact.id">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm hover:bg-accent"
                            @mousedown.prevent="pick(contact)"
                        >
                            <span class="font-medium">{{
                                contact.display_name
                            }}</span>
                            <span
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{ contact.emails[0] }}
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
            <Button type="submit" class="shrink-0" :disabled="form.processing">
                <Send aria-hidden="true" />
                {{ t('households.invite.submit') }}
            </Button>
        </div>
        <p v-if="form.errors.email" class="text-sm text-destructive">
            {{ form.errors.email }}
        </p>
        <p
            v-for="(error, key) in form.errors"
            v-show="key !== 'email'"
            :key="key"
            class="text-sm text-destructive"
        >
            {{ error }}
        </p>
    </form>
</template>
