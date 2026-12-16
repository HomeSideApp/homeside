<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed, ref, watch } from "vue"
import { Minus, Plus } from "@lucide/vue"
import { useI18n } from "vue-i18n"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<{
    modelValue: number
    min?: number
    max?: number
    step?: number
    editable?: boolean
    class?: HTMLAttributes["class"]
  }>(),
  {
    min: 1,
    step: 1,
    editable: false,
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

function precisionOf(value: number): number {
  const [, decimals = ""] = String(value).split(".")

  return decimals.length
}

const stepPrecision = computed(() => precisionOf(props.step))

function roundToPrecision(value: number): number {
  const factor = 10 ** stepPrecision.value

  return Math.round(value * factor) / factor
}

function formatValue(value: number): string {
  return String(roundToPrecision(value))
}

function parseTypedValue(raw: string): number | null {
  const normalized = raw.trim().replace(",", ".")

  if (normalized === "") {
    return null
  }

  const parsed = Number(normalized)

  return Number.isFinite(parsed) ? parsed : null
}

const inputValue = ref(formatValue(props.modelValue))

watch(
  () => props.modelValue,
  (value) => {
    if (parseTypedValue(inputValue.value) !== value) {
      inputValue.value = formatValue(value)
    }
  },
)

function commitTypedValue(): void {
  const parsed = parseTypedValue(inputValue.value)

  if (parsed === null) {
    inputValue.value = formatValue(props.modelValue)

    return
  }

  const next = clamp(roundToPrecision(parsed))

  inputValue.value = formatValue(next)

  if (next !== props.modelValue) {
    emit("update:modelValue", next)
  }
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
    <input
      v-if="editable"
      v-model="inputValue"
      type="text"
      inputmode="decimal"
      class="w-12 bg-transparent border-0 p-0 text-center font-label text-label-md tabular-nums outline-none focus-visible:ring-0"
      @blur="commitTypedValue"
      @change="commitTypedValue"
      @keydown.enter.prevent="commitTypedValue"
    />
    <span
      v-else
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
