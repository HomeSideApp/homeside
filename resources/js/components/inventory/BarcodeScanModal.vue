<script setup lang="ts">
import { Camera, CameraOff, ScanLine } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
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

type DetectedBarcode = { rawValue: string };
type BarcodeDetectorLike = {
    detect(source: CanvasImageSource): Promise<DetectedBarcode[]>;
};

type WindowWithBarcodeDetector = Window & {
    BarcodeDetector?: new (options?: {
        formats?: string[];
    }) => BarcodeDetectorLike;
};

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    scanned: [code: string];
}>();

const { t } = useI18n();

const manualCode = ref('');
const localError = ref<string | null>(null);
const cameraMessage = ref<string | null>(null);
const cameraActive = ref(false);
const videoRef = ref<HTMLVideoElement | null>(null);

let stream: MediaStream | null = null;
let detector: BarcodeDetectorLike | null = null;
let rafId: number | null = null;
let detectionHandled = false;

function stopCamera(): void {
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
    }

    if (stream) {
        for (const track of stream.getTracks()) {
            track.stop();
        }

        stream = null;
    }

    if (videoRef.value) {
        videoRef.value.srcObject = null;
    }

    cameraActive.value = false;
    detector = null;
}

function supported(): boolean {
    return (
        typeof window !== 'undefined' &&
        'BarcodeDetector' in window &&
        typeof navigator !== 'undefined' &&
        !!navigator.mediaDevices?.getUserMedia
    );
}

async function detectLoop(): Promise<void> {
    if (!detector || !videoRef.value || !stream || detectionHandled) {
        return;
    }

    try {
        if (videoRef.value.readyState >= 2) {
            const codes = await detector.detect(videoRef.value);
            const code = codes[0]?.rawValue?.trim();

            if (code) {
                detectionHandled = true;
                manualCode.value = code;
                stopCamera();
                submitCode();

                return;
            }
        }
    } catch {
        // A failed frame is retried on the next animation frame.
    }

    if (stream && !detectionHandled) {
        rafId = window.requestAnimationFrame(() => {
            void detectLoop();
        });
    }
}

async function startCamera(): Promise<void> {
    stopCamera();
    cameraMessage.value = null;
    detectionHandled = false;

    if (!supported()) {
        cameraMessage.value = t('inventory.barcodeScan.cameraUnsupported');

        return;
    }

    try {
        const detectorCtor = (window as WindowWithBarcodeDetector)
            .BarcodeDetector;

        if (!detectorCtor) {
            cameraMessage.value = t('inventory.barcodeScan.cameraUnsupported');

            return;
        }

        detector = new detectorCtor({
            formats: [
                'ean_13',
                'ean_8',
                'upc_a',
                'upc_e',
                'code_128',
                'qr_code',
            ],
        });
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });

        if (!props.open) {
            stopCamera();

            return;
        }

        if (videoRef.value) {
            videoRef.value.srcObject = stream;
            await videoRef.value.play();
        }

        cameraActive.value = true;
        void detectLoop();
    } catch {
        stopCamera();
        cameraMessage.value = t('inventory.barcodeScan.cameraError');
    }
}

function submitCode(): void {
    const code = manualCode.value.trim();

    if (code === '') {
        localError.value = t('inventory.barcodeScan.codeRequired');

        return;
    }

    localError.value = null;
    stopCamera();
    emit('scanned', code);
    emit('update:open', false);
}

function close(): void {
    stopCamera();
    emit('update:open', false);
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            manualCode.value = '';
            localError.value = null;
            cameraMessage.value = null;
            void startCamera();

            return;
        }

        stopCamera();
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    stopCamera();
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    t('inventory.barcodeScan.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.barcodeScan.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-3">
                <div
                    class="relative flex aspect-video w-full items-center justify-center overflow-hidden rounded-md border border-border bg-secondary/50"
                >
                    <video
                        v-show="cameraActive"
                        ref="videoRef"
                        class="h-full w-full object-cover"
                        :aria-label="t('inventory.barcodeScan.cameraPreview')"
                        muted
                        playsinline
                        autoplay
                    />
                    <div
                        v-if="!cameraActive"
                        class="flex flex-col items-center gap-2 px-4 text-center"
                    >
                        <CameraOff
                            v-if="cameraMessage"
                            class="size-6 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Camera
                            v-else
                            class="size-6 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <p
                            class="max-w-xs font-body text-body-sm text-muted-foreground"
                        >
                            {{
                                cameraMessage ??
                                t('inventory.barcodeScan.cameraStarting')
                            }}
                        </p>
                    </div>
                </div>
                <p
                    v-if="cameraActive"
                    class="font-caption text-caption text-muted-foreground"
                >
                    {{ t('inventory.barcodeScan.cameraActive') }}
                </p>

                <div class="grid gap-1.5">
                    <Label for="barcode-scan-manual-code">
                        {{ t('inventory.barcodeScan.manualLabel') }}
                    </Label>
                    <div class="flex gap-2">
                        <Input
                            id="barcode-scan-manual-code"
                            v-model="manualCode"
                            :placeholder="
                                t('inventory.barcodeScan.manualPlaceholder')
                            "
                            @keydown.enter.prevent="submitCode"
                        />
                        <Button type="button" @click="submitCode">
                            <ScanLine aria-hidden="true" />
                            {{ t('inventory.barcodeScan.useCode') }}
                        </Button>
                    </div>
                </div>

                <InputError :message="localError ?? undefined" />
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="close">
                    {{ t('inventory.barcodeScan.close') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
