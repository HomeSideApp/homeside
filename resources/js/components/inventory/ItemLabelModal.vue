<script setup lang="ts">
import { Check, Copy, Printer } from '@lucide/vue';
import { ref, watch } from 'vue';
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
import type { InventoryItemDetail, InventoryQr } from '@/types';

const props = defineProps<{
    open: boolean;
    item: InventoryItemDetail;
    qr: InventoryQr;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();
const copiedPayload = ref(false);
const copiedBarcode = ref(false);

watch(
    () => props.open,
    (open) => {
        if (open) {
            copiedPayload.value = false;
            copiedBarcode.value = false;
        }
    },
);

function close(): void {
    emit('update:open', false);
}

async function copyPayload(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.qr.payload);
        copiedPayload.value = true;
        window.setTimeout(() => {
            copiedPayload.value = false;
        }, 1800);
    } catch {
        copiedPayload.value = false;
    }
}

async function copyBarcode(): Promise<void> {
    if (!props.item.barcode) {
        return;
    }

    try {
        await navigator.clipboard.writeText(props.item.barcode);
        copiedBarcode.value = true;
        window.setTimeout(() => {
            copiedBarcode.value = false;
        }, 1800);
    } catch {
        copiedBarcode.value = false;
    }
}

function printLabel(): void {
    window.print();
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.itemLabel.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.itemLabel.printHint') }}
                </DialogDescription>
            </DialogHeader>

            <div class="flex flex-col items-center gap-3">
                <div
                    class="flex w-full flex-col items-center gap-3 rounded-lg border border-border bg-card p-5"
                >
                    <img
                        :src="qr.url"
                        :alt="qr.code"
                        class="size-44 rounded-md border border-border bg-white p-2"
                    />
                    <div class="text-center">
                        <p class="font-title text-title-md text-foreground">
                            {{ item.name }}
                        </p>
                        <p class="font-mono text-body-sm text-muted-foreground">
                            {{ qr.code }}
                        </p>
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ qr.payload }}
                    </p>
                </div>
            </div>

            <div class="grid gap-2">
                <div
                    class="flex items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                >
                    <span
                        class="min-w-0 truncate font-mono text-caption text-muted-foreground"
                    >
                        {{ qr.payload }}
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        @click="copyPayload"
                    >
                        <Check v-if="copiedPayload" aria-hidden="true" />
                        <Copy v-else aria-hidden="true" />
                        {{
                            copiedPayload
                                ? t('inventory.itemLabel.copied')
                                : t('inventory.itemLabel.copyPayload')
                        }}
                    </Button>
                </div>

                <div
                    v-if="item.barcode"
                    class="flex items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                >
                    <span
                        class="min-w-0 truncate font-mono text-caption text-muted-foreground"
                    >
                        {{ t('inventory.itemLabel.ean') }}: {{ item.barcode }}
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        @click="copyBarcode"
                    >
                        <Check v-if="copiedBarcode" aria-hidden="true" />
                        <Copy v-else aria-hidden="true" />
                        {{
                            copiedBarcode
                                ? t('inventory.itemLabel.copied')
                                : t('inventory.itemLabel.copyBarcode')
                        }}
                    </Button>
                </div>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="close">
                    {{ t('common.actions.close') }}
                </Button>
                <Button type="button" @click="printLabel">
                    <Printer aria-hidden="true" />
                    {{ t('inventory.itemLabel.print') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Teleport to="body">
        <div
            v-if="open"
            class="print-item-label hidden print:block"
            aria-hidden="true"
        >
            <div
                class="flex w-[70mm] flex-col items-center gap-2 border border-black p-4 text-center text-black"
            >
                <img :src="qr.url" :alt="qr.code" class="size-40" />
                <p class="text-base font-semibold">{{ item.name }}</p>
                <p class="font-mono text-sm">{{ qr.code }}</p>
                <p v-if="item.barcode" class="font-mono text-[10px]">
                    {{ item.barcode }}
                </p>
                <p class="font-mono text-[10px]">{{ qr.payload }}</p>
                <p class="text-[10px] font-semibold uppercase">HomeSide</p>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
@media print {
    :global(body *) {
        visibility: hidden;
    }

    .print-item-label,
    .print-item-label * {
        visibility: visible;
    }

    .print-item-label {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
}
</style>
