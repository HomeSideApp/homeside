<script setup lang="ts">
import { Plus, Search, UserRound, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TaskFormOptions, TaskNewContactDraft } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        contacts: TaskFormOptions['contacts'];
        newContact: TaskNewContactDraft | null;
        errors?: Record<string, string | undefined>;
    }>(),
    {
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
    'update:newContact': [value: TaskNewContactDraft | null];
}>();

const { t } = useI18n();
const query = ref('');
const modalOpen = ref(false);
const localError = ref<string | null>(null);
const draft = ref<TaskNewContactDraft>({
    display_name: '',
    type: '',
    email: '',
    phone: '',
});

const selectedContact = computed(
    () =>
        props.contacts.find((contact) => contact.id === props.modelValue) ??
        null,
);

const filteredContacts = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return props.contacts;
    }

    return props.contacts.filter((contact) => {
        const haystack = `${contact.name} ${contact.type ?? ''} ${contact.email ?? ''} ${contact.phone ?? ''}`;

        return haystack.toLowerCase().includes(term);
    });
});

function selectContact(contactId: string): void {
    emit('update:modelValue', contactId);
    emit('update:newContact', null);
}

function clearSelection(): void {
    emit('update:modelValue', null);
    emit('update:newContact', null);
}

function openCreate(): void {
    draft.value = { display_name: '', type: '', email: '', phone: '' };
    localError.value = null;
    modalOpen.value = true;
}

function saveContact(): void {
    const name = draft.value.display_name.trim();

    if (name === '') {
        localError.value = t('tasks.form.errorFields.new_professional_contact');

        return;
    }

    emit('update:modelValue', null);
    emit('update:newContact', {
        display_name: name,
        type: draft.value.type.trim(),
        email: draft.value.email.trim(),
        phone: draft.value.phone.trim(),
    });
    modalOpen.value = false;
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <div
            v-if="selectedContact"
            class="flex items-center justify-between gap-3 rounded-md border border-border bg-secondary/30 px-3 py-2.5"
        >
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                    aria-hidden="true"
                >
                    <UserRound class="size-4" />
                </span>
                <div class="min-w-0">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ selectedContact.name }}
                    </p>
                    <p
                        v-if="selectedContact.type || selectedContact.phone"
                        class="truncate font-caption text-caption text-muted-foreground"
                    >
                        {{
                            [selectedContact.type, selectedContact.phone]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="xs"
                    @click="clearSelection"
                >
                    {{ t('tasks.form.professional.change') }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('tasks.form.professional.remove')"
                    @click="clearSelection"
                >
                    <X aria-hidden="true" />
                </Button>
            </div>
        </div>

        <div
            v-else-if="newContact"
            class="flex items-center justify-between gap-3 rounded-md border border-dashed border-primary/50 bg-secondary/30 px-3 py-2.5"
        >
            <div class="min-w-0">
                <p class="truncate font-label text-label-md text-foreground">
                    {{ newContact.display_name }}
                </p>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.form.professional.pendingDraft') }}
                </p>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                :aria-label="t('tasks.form.professional.remove')"
                @click="clearSelection"
            >
                <X aria-hidden="true" />
            </Button>
        </div>

        <div v-else class="relative">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="query"
                type="search"
                class="pl-9"
                :placeholder="t('tasks.form.professional.searchPlaceholder')"
            />
        </div>

        <div
            v-if="!selectedContact && !newContact"
            class="max-h-48 overflow-y-auto rounded-md border border-border"
        >
            <p
                v-if="filteredContacts.length === 0"
                class="px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.form.professional.empty') }}
            </p>
            <div v-else class="divide-y divide-border">
                <button
                    v-for="contact in filteredContacts"
                    :key="contact.id"
                    type="button"
                    class="flex w-full items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-secondary/50"
                    @click="selectContact(contact.id)"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-secondary font-caption text-caption text-secondary-foreground"
                        aria-hidden="true"
                    >
                        {{ contact.name.slice(0, 1).toUpperCase() }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-label text-label-md text-foreground"
                        >
                            {{ contact.name }}
                        </span>
                        <span
                            v-if="contact.type || contact.phone"
                            class="block truncate font-caption text-caption text-muted-foreground"
                        >
                            {{
                                [contact.type, contact.phone]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                    </span>
                </button>
            </div>
        </div>

        <div v-if="!selectedContact" class="flex">
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                {{ t('tasks.form.professional.newContact') }}
            </Button>
        </div>

        <p
            v-if="
                errors.professional_contact_id ||
                errors.new_professional_contact
            "
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{
                errors.professional_contact_id ??
                errors.new_professional_contact
            }}
        </p>

        <p
            v-if="errors['new_professional_contact.display_name']"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ errors['new_professional_contact.display_name'] }}
        </p>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('tasks.form.professional.newContactTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('tasks.form.professional.newContactDescription') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-3">
                    <div class="grid gap-1.5">
                        <Label for="new-contact-name">
                            {{ t('tasks.form.professional.contactName') }} *
                        </Label>
                        <Input
                            id="new-contact-name"
                            v-model="draft.display_name"
                            maxlength="255"
                            :placeholder="
                                t(
                                    'tasks.form.professional.contactNamePlaceholder',
                                )
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="new-contact-type">
                            {{ t('tasks.form.professional.contactType') }}
                        </Label>
                        <Input
                            id="new-contact-type"
                            v-model="draft.type"
                            maxlength="50"
                            :placeholder="
                                t(
                                    'tasks.form.professional.contactTypePlaceholder',
                                )
                            "
                        />
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="new-contact-email">
                                {{ t('tasks.form.professional.contactEmail') }}
                            </Label>
                            <Input
                                id="new-contact-email"
                                v-model="draft.email"
                                type="email"
                                maxlength="255"
                                :placeholder="
                                    t(
                                        'tasks.form.professional.contactEmailPlaceholder',
                                    )
                                "
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="new-contact-phone">
                                {{ t('tasks.form.professional.contactPhone') }}
                            </Label>
                            <Input
                                id="new-contact-phone"
                                v-model="draft.phone"
                                maxlength="50"
                                :placeholder="
                                    t(
                                        'tasks.form.professional.contactPhonePlaceholder',
                                    )
                                "
                            />
                        </div>
                    </div>
                    <p
                        v-if="localError"
                        class="font-body text-body-sm text-destructive"
                        role="alert"
                    >
                        {{ localError }}
                    </p>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="modalOpen = false"
                    >
                        {{ t('tasks.form.professional.cancel') }}
                    </Button>
                    <Button type="button" @click="saveContact">
                        {{ t('tasks.form.professional.saveContact') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
