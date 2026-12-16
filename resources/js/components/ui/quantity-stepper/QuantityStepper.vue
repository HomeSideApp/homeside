<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { Minus, Plus } from "@lucide/vue"
import { useI18n } from "vue-i18n"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<{
    modelValue: number
    min?: number
    max?: number
    step?: number
    class?: HTMLAttributes["class"]
  }>(),
  {
    min: 1,
    step: 1,
  },
)

const emit = defineEmits<{
  (e: "update:modelValue", value: number): void
}>()

const { t } = useI18n()

const canDecrease = computed(() => props.modelValue > props.min)
const canIncrease = computed(
  () => props.max === undefined || props.modelValue < props.max,
)

function clamp(value: number): number {
  const upper = props.max ?? Number.POSITIVE_INFINITY

  return Math.min(upper, Math.max(props.min, value))
}

function decrease(): void {
  if (!canDecrease.value) {
    return
  }

  emit("update:modelValue", clamp(props.modelValue - props.step))
}

function increase(): void {
  if (!canIncrease.value) {
    return
  }

  emit("update:modelValue", clamp(props.modelValue + props.step))
}
</script>

<template>
  <div
    data-slot="quantity-stepper"
    :class="
      cn(
        'inline-flex items-center rounded-md border border-border bg-background',
        props.class,
      )
    "
  >
    <button
      type="button"
      class="inline-flex h-9 w-9 items-center justify-center rounded-l-md hover:bg-secondary disabled:cursor-not-allowed disabled:opacity-40"
      :disabled="!canDecrease"
      :aria-label="t('common.quantityStepper.decrease')"
      @click="decrease"
    >
      <Minus class="size-4" aria-hidden="true" />
    </button>
    <span
      class="w-9 text-center font-label text-label-md tabular-nums"
      aria-live="polite"
    >
      {{ modelValue }}
    </span>
    <button
      type="button"
      class="inline-flex h-9 w-9 items-center justify-center rounded-r-md hover:bg-secondary disabled:cursor-not-allowed disabled:opacity-40"
      :disabled="!canIncrease"
      :aria-label="t('common.quantityStepper.increase')"
      @click="increase"
    >
      <Plus class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
