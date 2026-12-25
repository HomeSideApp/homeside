<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Camera, CameraOff, Search } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { inventoryUrl } from '@/lib/inventory';

type DetectedBarcode = { rawValue: string };
type BarcodeDetectorLike = {
    detect(source: CanvasImageSource): Promise<DetectedBarcode[]>;
};

type WindowWithBarcodeDetector = Window & {
    BarcodeDetector?: new (options?: {
        formats?: string[];
    }) => BarcodeDetectorLike;
};

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        error?: string | null;
    }>(),
    {
        error: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();

const manualCode = ref('');
const localError = ref<string | null>(null);
const cameraMessage = ref<string | null>(null);
const cameraActive = ref(false);
const scanning = ref(false);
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
        cameraMessage.value = t('inventory.scanner.cameraUnsupported');

        return;
    }

    try {
        const detectorCtor = (window as WindowWithBarcodeDetector)
            .BarcodeDetector;

        if (!detectorCtor) {
            cameraMessage.value = t('inventory.scanner.cameraUnsupported');

            return;
        }

        detector = new detectorCtor({
            formats: ['qr_code', 'ean_13', 'code_128'],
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
        cameraMessage.value = t('inventory.scanner.cameraError');
    }
}

function submitCode(): void {
    const code = manualCode.value.trim();

    if (code === '') {
        localError.value = t('inventory.scanner.codeRequired');

        return;
    }

    localError.value = null;
    scanning.value = true;
    stopCamera();

    router.get(
        inventoryUrl(props.householdId, 'scan'),
        { code },
        {
            onFinish: () => {
                scanning.value = false;
            },
        },
    );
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
                <DialogTitle>{{ t('inventory.scanner.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.scanner.description') }}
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
                        :aria-label="t('inventory.scanner.cameraPreview')"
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
                                t('inventory.scanner.cameraStarting')
                            }}
                        </p>
                    </div>
                </div>
                <p
                    v-if="cameraActive"
                    class="font-caption text-caption text-muted-foreground"
                >
                    {{ t('inventory.scanner.cameraActive') }}
                </p>

                <div class="grid gap-1.5">
                    <Label for="scanner-manual-code">
                        {{ t('inventory.scanner.manualLabel') }}
                    </Label>
                    <div class="flex gap-2">
                        <Input
                            id="scanner-manual-code"
                            v-model="manualCode"
                            :placeholder="
                                t('inventory.scanner.manualPlaceholder')
                            "
                            @keydown.enter.prevent="submitCode"
                        />
                        <Button
                            type="button"
                            :disabled="scanning"
                            @click="submitCode"
                        >
                            <Search aria-hidden="true" />
                            {{ t('inventory.scanner.search') }}
                        </Button>
                    </div>
                </div>

                <InputError :message="localError ?? undefined" />
                <Alert v-if="error" variant="destructive">
                    <AlertDescription>{{ error }}</AlertDescription>
                </Alert>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="close">
                    {{ t('inventory.scanner.close') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
