<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<{
    value?: number
    class?: HTMLAttributes["class"]
  }>(),
  {
    value: 0,
  },
)

const clampedValue = computed(() => Math.min(100, Math.max(0, props.value)))
</script>

<template>
  <div
    data-slot="progress"
    role="progressbar"
    aria-valuemin="0"
    aria-valuemax="100"
    :aria-valuenow="clampedValue"
    :class="
      cn(
        'w-full h-2 rounded-full bg-secondary overflow-hidden',
        props.class,
      )
    "
  >
    <div
      data-slot="progress-indicator"
      class="h-full rounded-full bg-primary"
      :style="{ width: `${clampedValue}%` }"
    />
  </div>
</template>
