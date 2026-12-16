<script setup lang="ts">
import { Play, Pause, RotateCcw, Timer } from '@lucide/vue';
import { ref, computed, onUnmounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        name?: string | null;
        durationSeconds: number;
        autoResetKey?: string | number;
    }>(),
    {
        name: null,
    },
);

const emit = defineEmits<{
    (e: 'start'): void;
    (e: 'pause'): void;
    (e: 'complete'): void;
    (e: 'reset'): void;
}>();

type TimerStatus = 'idle' | 'running' | 'paused' | 'completed';

const status = ref<TimerStatus>('idle');
const remaining = ref(props.durationSeconds);
let intervalId: ReturnType<typeof setInterval> | null = null;

const formattedTime = computed(() => {
    const total = remaining.value;
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const seconds = total % 60;

    if (hours > 0) {
        return `${hours}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    }

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});

function start() {
    if (remaining.value <= 0) {
        return;
    }

    status.value = 'running';
    emit('start');
    tick();
}

function pause() {
    status.value = 'paused';
    emit('pause');
    clearTimerInterval();
}

function resume() {
    if (remaining.value <= 0) {
        return;
    }

    status.value = 'running';
    emit('start');
    tick();
}

function reset() {
    clearTimerInterval();
    remaining.value = props.durationSeconds;
    status.value = 'idle';
    emit('reset');
}

function tick() {
    clearTimerInterval();
    intervalId = setInterval(() => {
        if (remaining.value > 0) {
            remaining.value--;
        }

        if (remaining.value <= 0) {
            clearTimerInterval();
            remaining.value = 0;
            status.value = 'completed';
            emit('complete');
            notifyComplete();
        }
    }, 1000);
}

function clearTimerInterval() {
    if (intervalId !== null) {
        clearInterval(intervalId);
        intervalId = null;
    }
}

function notifyComplete() {
    // Vibrate on mobile
    if ('vibrate' in navigator) {
        navigator.vibrate([200, 100, 200, 100, 200]);
    }

    // Play a subtle beep sound
    try {
        const audioCtx = new AudioContext();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();

        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        oscillator.frequency.value = 800;
        oscillator.type = 'sine';
        gainNode.gain.value = 0.3;

        oscillator.start();
        gainNode.gain.exponentialRampToValueAtTime(
            0.001,
            audioCtx.currentTime + 0.5,
        );
        oscillator.stop(audioCtx.currentTime + 0.5);
    } catch {
        // Audio not available
    }
}

// Auto-reset when the parent changes the key (e.g., navigating to a different step)
watch(
    () => props.autoResetKey,
    () => {
        reset();
    },
);

onUnmounted(() => {
    clearTimerInterval();
});
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="flex min-w-0 items-center gap-3">
            <div
                class="flex size-11 shrink-0 items-center justify-center rounded-md bg-accent text-accent-foreground"
            >
                <Timer class="size-5" aria-hidden="true" />
            </div>
            <div class="min-w-0">
                <span
                    class="block truncate font-caption text-caption text-muted-foreground"
                >
                    {{ name ?? t('recipes.timer.cooklangLabel') }}
                </span>
                <p
                    class="font-headline text-headline-sm text-foreground tabular-nums"
                >
                    {{ formattedTime }}
                </p>
                <span
                    v-if="status === 'completed'"
                    class="font-caption text-caption text-primary"
                >
                    {{ t('recipes.timer.completed') }}
                </span>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <Button
                v-if="status === 'idle'"
                type="button"
                size="default"
                @click="start"
            >
                <Play aria-hidden="true" />
                {{ t('recipes.timer.start') }}
            </Button>
            <Button
                v-else-if="status === 'running'"
                type="button"
                variant="secondary"
                @click="pause"
            >
                <Pause aria-hidden="true" />
                {{ t('recipes.timer.pause') }}
            </Button>
            <Button
                v-else-if="status === 'paused'"
                type="button"
                @click="resume"
            >
                <Play aria-hidden="true" />
                {{ t('recipes.timer.resume') }}
            </Button>
            <Button
                v-if="status !== 'idle'"
                type="button"
                variant="ghost"
                size="icon"
                :aria-label="t('recipes.timer.reset')"
                :title="t('recipes.timer.reset')"
                @click="reset"
            >
                <RotateCcw aria-hidden="true" />
            </Button>
        </div>
    </section>
</template>
