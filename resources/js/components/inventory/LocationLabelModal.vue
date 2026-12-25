<script setup lang="ts">
import { Check, Copy, Printer } from '@lucide/vue';
import { ref } from 'vue';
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
import type { InventoryQr } from '@/types';

const props = defineProps<{
    open: boolean;
    name: string;
    qr: InventoryQr;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();
const copied = ref(false);

function close(): void {
    emit('update:open', false);
}

async function copyPayload(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.qr.payload);
        copied.value = true;
        window.setTimeout(() => {
            copied.value = false;
        }, 1800);
    } catch {
        copied.value = false;
    }
}

function printLabel(): void {
    window.print();
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.label.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.label.printHint') }}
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
                            {{ name }}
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
                        <Check v-if="copied" aria-hidden="true" />
                        <Copy v-else aria-hidden="true" />
                        {{
                            copied
                                ? t('inventory.label.copied')
                                : t('inventory.label.copy')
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
                    {{ t('inventory.label.print') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Teleport to="body">
        <div
            v-if="open"
            class="print-location-label hidden print:block"
            aria-hidden="true"
        >
            <div
                class="flex w-[70mm] flex-col items-center gap-2 border border-black p-4 text-center text-black"
            >
                <img :src="qr.url" :alt="qr.code" class="size-40" />
                <p class="text-base font-semibold">{{ name }}</p>
                <p class="font-mono text-sm">{{ qr.code }}</p>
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

    .print-location-label,
    .print-location-label * {
        visibility: visible;
    }

    .print-location-label {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
}
</style>
