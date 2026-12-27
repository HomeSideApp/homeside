<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, UserPlus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    formatQuantity,
    inventoryUrl,
    numberOf,
    todayIso,
} from '@/lib/inventory';
import type { InventoryItem, InventoryPersonalContact } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        loanableItems: InventoryItem[];
        contacts: InventoryPersonalContact[];
        preselectItemId?: string | null;
    }>(),
    {
        preselectItemId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    created: [];
}>();

const { t } = useI18n();

const borrowerMode = ref<'contact' | 'text' | 'new'>('contact');
const itemId = ref('');
const contactId = ref('');
const contactQuery = ref('');
const borrowerName = ref('');
const newContact = ref<{ name: string; phone: string; email: string } | null>(
    null,
);
const quickContactOpen = ref(false);
const quickName = ref('');
const quickPhone = ref('');
const quickEmail = ref('');
const localError = ref<string | null>(null);

const form = useForm({
    quantity: '1',
    loaned_at: '',
    expected_return_at: '',
    notes: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        borrowerMode.value = 'contact';
        contactId.value = '';
        contactQuery.value = '';
        borrowerName.value = '';
        newContact.value = null;
        localError.value = null;
        form.quantity = '1';
        form.loaned_at = todayIso();
        form.expected_return_at = '';
        form.notes = '';
        itemId.value =
            props.preselectItemId ?? props.loanableItems[0]?.id ?? '';
    },
    { immediate: true },
);

const selectedItem = computed(
    () => props.loanableItems.find((item) => item.id === itemId.value) ?? null,
);

const availableQuantity = computed(() =>
    selectedItem.value
        ? Math.max(0, numberOf(selectedItem.value.available_quantity))
        : 0,
);

const filteredContacts = computed(() => {
    const term = contactQuery.value.trim().toLowerCase();

    if (term === '') {
        return props.contacts;
    }

    return props.contacts.filter(
        (contact) =>
            contact.name.toLowerCase().includes(term) ||
            (contact.email ?? '').toLowerCase().includes(term) ||
            (contact.phone ?? '').toLowerCase().includes(term),
    );
});

const recentContacts = computed(() => props.contacts.slice(0, 4));

function itemLabel(item: InventoryItem): string {
    const location =
        item.primary_location?.name ?? t('inventory.show.noLocation');

    return `${item.name} (${location} · ${formatQuantity(numberOf(item.available_quantity))} ${item.unit_label})`;
}

function openQuickContact(): void {
    quickName.value = '';
    quickPhone.value = '';
    quickEmail.value = '';
    quickContactOpen.value = true;
}

function saveQuickContact(): void {
    if (quickName.value.trim() === '') {
        return;
    }

    newContact.value = {
        name: quickName.value.trim(),
        phone: quickPhone.value.trim(),
        email: quickEmail.value.trim(),
    };
    borrowerMode.value = 'new';
    quickContactOpen.value = false;
}

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    localError.value = null;

    if (itemId.value === '') {
        localError.value = t('inventory.loans.create.itemRequired');

        return;
    }

    const quantity = Number(form.quantity || 0);

    if (quantity <= 0) {
        localError.value = t('inventory.loans.create.quantityRequired');

        return;
    }

    if (quantity > availableQuantity.value + 0.0001) {
        localError.value = t('inventory.loans.create.quantityExceeds', {
            available: formatQuantity(availableQuantity.value),
        });

        return;
    }

    if (borrowerMode.value === 'contact' && contactId.value === '') {
        localError.value = t('inventory.loans.create.contactRequired');

        return;
    }

    if (borrowerMode.value === 'text' && borrowerName.value.trim() === '') {
        localError.value = t('inventory.loans.create.borrowerRequired');

        return;
    }

    if (
        borrowerMode.value === 'new' &&
        (newContact.value === null || newContact.value.name === '')
    ) {
        localError.value = t('inventory.loans.create.newContactRequired');

        return;
    }

    form.clearErrors();
    form.transform(() => ({
        inventory_item_id: itemId.value,
        quantity,
        contact_id:
            borrowerMode.value === 'contact' ? contactId.value || null : null,
        borrower_name:
            borrowerMode.value === 'text' ? borrowerName.value.trim() : null,
        new_contact:
            borrowerMode.value === 'new' && newContact.value
                ? {
                      name: newContact.value.name,
                      phone: newContact.value.phone || null,
                      email: newContact.value.email || null,
                  }
                : null,
        loaned_at: form.loaned_at || null,
        expected_return_at: form.expected_return_at || null,
        notes: form.notes.trim() || null,
    })).post(inventoryUrl(props.householdId, 'loans'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('created');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>
                    {{ t('inventory.loans.create.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.loans.create.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="loan-item">
                        {{ t('inventory.loans.create.item') }} *
                    </Label>
                    <Select
                        :model-value="itemId"
                        @update:model-value="
                            (value) => {
                                itemId = String(value);
                                localError = null;
                            }
                        "
                    >
                        <SelectTrigger id="loan-item">
                            <SelectValue
                                :placeholder="
                                    t('inventory.loans.create.itemPlaceholder')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="item in loanableItems"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ itemLabel(item) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.inventory_item_id" />
                </div>

                <div class="flex flex-col gap-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Label
                            >{{ t('inventory.loans.create.borrower') }} *</Label
                        >
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 font-caption text-caption transition-colors"
                                :class="
                                    borrowerMode === 'contact'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border text-muted-foreground hover:bg-secondary'
                                "
                                @click="borrowerMode = 'contact'"
                            >
                                {{ t('inventory.loans.create.modeContact') }}
                            </button>
                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 font-caption text-caption transition-colors"
                                :class="
                                    borrowerMode === 'text'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border text-muted-foreground hover:bg-secondary'
                                "
                                @click="borrowerMode = 'text'"
                            >
                                {{ t('inventory.loans.create.modeText') }}
                            </button>
                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 font-caption text-caption transition-colors"
                                :class="
                                    borrowerMode === 'new'
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border text-muted-foreground hover:bg-secondary'
                                "
                                @click="
                                    () => {
                                        if (newContact) {
                                            borrowerMode = 'new';
                                        } else {
                                            openQuickContact();
                                        }
                                    }
                                "
                            >
                                {{ t('inventory.loans.create.modeNew') }}
                            </button>
                        </div>
                    </div>

                    <template v-if="borrowerMode === 'contact'">
                        <div class="grid gap-2">
                            <Input
                                v-model="contactQuery"
                                :placeholder="
                                    t(
                                        'inventory.loans.create.contactSearchPlaceholder',
                                    )
                                "
                            />
                            <Select
                                :model-value="contactId"
                                @update:model-value="
                                    (value) => {
                                        contactId = String(value);
                                        localError = null;
                                    }
                                "
                            >
                                <SelectTrigger>
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'inventory.loans.create.contactPlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="contact in filteredContacts"
                                        :key="contact.id"
                                        :value="contact.id"
                                    >
                                        {{ contact.name }}
                                        <template v-if="contact.phone">
                                            · {{ contact.phone }}
                                        </template>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <div
                                v-if="recentContacts.length > 0"
                                class="flex flex-wrap items-center gap-1.5"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.loans.create.recent') }}
                                </span>
                                <button
                                    v-for="contact in recentContacts"
                                    :key="contact.id"
                                    type="button"
                                    class="rounded-full border border-border px-2.5 py-0.5 font-caption text-caption hover:bg-secondary"
                                    @click="contactId = contact.id"
                                >
                                    {{ contact.name }}
                                </button>
                            </div>
                        </div>
                        <InputError :message="errors.contact_id" />
                    </template>

                    <template v-else-if="borrowerMode === 'text'">
                        <Input
                            v-model="borrowerName"
                            maxlength="255"
                            :placeholder="
                                t('inventory.loans.create.borrowerPlaceholder')
                            "
                        />
                        <InputError :message="errors.borrower_name" />
                    </template>

                    <template v-else>
                        <div
                            v-if="newContact"
                            class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                        >
                            <div class="min-w-0">
                                <p
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ newContact.name }}
                                </p>
                                <p
                                    class="truncate font-caption text-caption text-muted-foreground"
                                >
                                    {{ newContact.phone || newContact.email }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                @click="openQuickContact"
                            >
                                {{ t('inventory.loans.create.editContact') }}
                            </Button>
                        </div>
                        <Button
                            v-else
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openQuickContact"
                        >
                            <UserPlus aria-hidden="true" />
                            {{ t('inventory.loans.create.newContactButton') }}
                        </Button>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.loans.create.newContactHint') }}
                        </p>
                        <InputError :message="errors.new_contact" />
                    </template>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="grid gap-1.5">
                        <Label for="loan-quantity">
                            {{ t('inventory.loans.create.quantity') }} *
                        </Label>
                        <Input
                            id="loan-quantity"
                            v-model="form.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            :max="availableQuantity || undefined"
                        />
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                t('inventory.loans.create.available', {
                                    available:
                                        formatQuantity(availableQuantity),
                                    unit: selectedItem?.unit_label ?? '',
                                })
                            }}
                        </p>
                        <InputError :message="errors.quantity" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="loan-loaned-at">
                            {{ t('inventory.loans.create.loanedAt') }}
                        </Label>
                        <DatePicker
                            id="loan-loaned-at"
                            v-model="form.loaned_at"
                            :aria-invalid="
                                Boolean(form.errors.loaned_at) || undefined
                            "
                        />
                        <InputError :message="errors.loaned_at" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="loan-expected-return">
                            {{ t('inventory.loans.create.expectedReturnAt') }}
                        </Label>
                        <DatePicker
                            id="loan-expected-return"
                            v-model="form.expected_return_at"
                            :min="form.loaned_at || undefined"
                            :aria-invalid="
                                Boolean(form.errors.expected_return_at) ||
                                undefined
                            "
                        />
                        <InputError :message="errors.expected_return_at" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="loan-notes">
                        {{ t('inventory.loans.create.notes') }}
                    </Label>
                    <Textarea
                        id="loan-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <InputError
                    :message="localError ?? errors.item ?? errors.form ?? ''"
                />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    data-test="loan-submit"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.loans.create.saving')
                            : t('inventory.loans.create.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="quickContactOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ t('inventory.loans.quickContact.title') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.loans.quickContact.description') }}
                </DialogDescription>
            </DialogHeader>
            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="quick-contact-name">
                        {{ t('inventory.loans.quickContact.name') }} *
                    </Label>
                    <Input
                        id="quick-contact-name"
                        v-model="quickName"
                        maxlength="255"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="quick-contact-phone">
                        {{ t('inventory.loans.quickContact.phoneOrEmail') }}
                    </Label>
                    <Input
                        id="quick-contact-phone"
                        v-model="quickPhone"
                        maxlength="50"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="quick-contact-email">
                        {{ t('inventory.loans.quickContact.email') }}
                    </Label>
                    <Input
                        id="quick-contact-email"
                        v-model="quickEmail"
                        type="email"
                        maxlength="255"
                    />
                </div>
            </div>
            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="quickContactOpen = false"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="quickName.trim() === ''"
                    @click="saveQuickContact"
                >
                    <Plus aria-hidden="true" />
                    {{ t('inventory.loans.quickContact.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
