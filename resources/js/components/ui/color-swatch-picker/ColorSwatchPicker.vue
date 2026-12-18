<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { Check } from "@lucide/vue"
import { cn } from "@/lib/utils"

type ColorSwatchOption = {
  value: string
  label?: string
}

const props = withDefaults(
  defineProps<{
    modelValue?: string
    options: readonly ColorSwatchOption[]
    class?: HTMLAttributes["class"]
  }>(),
  {
    modelValue: "",
  },
)

const emit = defineEmits<{
  (e: "update:modelValue", value: string): void
}>()

function isSelected(value: string): boolean {
  return props.modelValue.toUpperCase() === value.toUpperCase()
}
</script>

<template>
  <div
    data-slot="color-swatch-picker"
    role="radiogroup"
    :class="cn('flex flex-wrap items-center gap-2', props.class)"
  >
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      role="radio"
      :aria-label="option.label ?? option.value"
      :aria-checked="isSelected(option.value)"
      :style="{ backgroundColor: option.value }"
      :class="
        cn(
          'inline-flex h-7 w-7 items-center justify-center rounded-md transition-transform hover:scale-105',
          isSelected(option.value)
            ? 'ring-2 ring-ring ring-offset-2 ring-offset-card'
            : '',
        )
      "
      @click="emit('update:modelValue', option.value)"
    >
      <Check
        v-if="isSelected(option.value)"
        class="w-4 h-4 text-white drop-shadow-sm"
        aria-hidden="true"
      />
    </button>
  </div>
</template>
