<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Pencil, Plus, ShieldCheck, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import WarrantyModal from '@/components/inventory/WarrantyModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDate, inventoryItemUrl } from '@/lib/inventory';
import type { InventoryDocument, InventoryWarranty } from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        itemId: string;
        warranties: InventoryWarranty[];
        documents?: InventoryDocument[];
        canManage?: boolean;
    }>(),
    {
        documents: () => [],
        canManage: true,
    },
);

const emit = defineEmits<{
    saved: [];
}>();

const { t, locale } = useI18n();

const modalOpen = ref(false);
const editingWarranty = ref<InventoryWarranty | null>(null);
const pendingDelete = ref<InventoryWarranty | null>(null);
const deleting = ref(false);

const activeCount = computed(
    () => props.warranties.filter((warranty) => warranty.is_active).length,
);

function openCreate(): void {
    editingWarranty.value = null;
    modalOpen.value = true;
}

function openEdit(warranty: InventoryWarranty): void {
    editingWarranty.value = warranty;
    modalOpen.value = true;
}

function statusVariant(
    status: string,
): 'secondary' | 'warning' | 'destructive' | 'outline' {
    switch (status) {
        case 'expired':
            return 'destructive';
        case 'expiring_soon':
            return 'warning';
        case 'inactive':
            return 'outline';
        default:
            return 'secondary';
    }
}

function confirmDelete(): void {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `warranties/${pendingDelete.value.id}`,
        ),
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
            onFinish: () => {
                deleting.value = false;
                pendingDelete.value = null;
            },
        },
    );
}

function dateRange(warranty: InventoryWarranty): string {
    const starts = formatDate(warranty.starts_at, locale.value);
    const expires = formatDate(warranty.expires_at, locale.value);

    if (starts && expires) {
        return `${starts} – ${expires}`;
    }

    if (expires) {
        return t('inventory.warrantySection.expiresOnly', { date: expires });
    }

    if (starts) {
        return t('inventory.warrantySection.startsOnly', { date: starts });
    }

    return '';
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="font-label text-label-md text-foreground">
                    {{ t('inventory.warrantySection.title') }}
                </p>
                <p class="font-caption text-caption text-muted-foreground">
                    {{
                        t('inventory.warrantySection.count', {
                            active: activeCount,
                            total: warranties.length,
                        })
                    }}
                </p>
            </div>
            <Button
                v-if="canManage"
                type="button"
                variant="outline"
                size="sm"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                {{ t('inventory.warrantySection.add') }}
            </Button>
        </div>

        <p
            v-if="warranties.length === 0"
            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('inventory.warrantySection.empty') }}
        </p>

        <ul v-else class="grid gap-2">
            <li
                v-for="warranty in warranties"
                :key="warranty.id"
                class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                    >
                        <ShieldCheck class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-label text-label-md text-foreground">
                                {{ warranty.name }}
                            </p>
                            <Badge :variant="statusVariant(warranty.status)">
                                {{ warranty.status_label }}
                            </Badge>
                        </div>
                        <p
                            class="mt-0.5 font-caption text-caption text-muted-foreground"
                        >
                            <template v-if="warranty.provider">
                                {{ warranty.provider }}
                            </template>
                            <template
                                v-if="
                                    warranty.provider &&
                                    dateRange(warranty) !== ''
                                "
                            >
                                ·
                            </template>
                            {{ dateRange(warranty) }}
                        </p>
                        <p
                            v-if="warranty.coverage_terms"
                            class="mt-1 font-body text-body-sm text-muted-foreground"
                        >
                            {{ warranty.coverage_terms }}
                        </p>
                        <p
                            v-if="warranty.document"
                            class="mt-1 font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.warrantySection.document') }}:
                            {{ warranty.document.title }}
                        </p>
                    </div>
                </div>
                <div v-if="canManage" class="flex shrink-0 items-center gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('inventory.warrantySection.edit')"
                        @click="openEdit(warranty)"
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('inventory.warrantySection.delete')"
                        @click="pendingDelete = warranty"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
            </li>
        </ul>

        <WarrantyModal
            v-if="canManage"
            v-model:open="modalOpen"
            :household-id="householdId"
            :item-id="itemId"
            :warranty="editingWarranty"
            :documents="documents"
            @saved="emit('saved')"
        />

        <Dialog
            :open="pendingDelete !== null"
            @update:open="(open) => !open && (pendingDelete = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.warrantySection.deleteTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            t('inventory.warrantySection.deleteDescription', {
                                name: pendingDelete?.name ?? '',
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="deleting"
                        @click="pendingDelete = null"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDelete"
                    >
                        {{ t('inventory.warrantySection.deleteConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
