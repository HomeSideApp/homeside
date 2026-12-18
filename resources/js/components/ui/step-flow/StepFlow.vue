<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<{
    steps: string[]
    current?: number
    class?: HTMLAttributes["class"]
  }>(),
  {
    current: 0,
  },
)

const emit = defineEmits<{
  (e: "select", index: number): void
}>()

const gridStyle = computed(() => ({
  gridTemplateColumns: `repeat(${props.steps.length || 1}, minmax(0, 1fr))`,
}))
</script>

<template>
  <div
    data-slot="step-flow"
    :class="cn('grid gap-1.5', props.class)"
    :style="gridStyle"
  >
    <button
      v-for="(step, index) in steps"
      :key="`${index}-${step}`"
      type="button"
      :aria-current="index === current ? 'step' : undefined"
      :class="
        cn(
          'h-8 px-1 rounded-md flex items-center justify-center font-caption text-caption whitespace-nowrap transition-colors',
          index === current
            ? 'bg-primary text-primary-foreground'
            : 'bg-secondary text-secondary-foreground hover:bg-muted',
        )
      "
      @click="emit('select', index)"
    >
      {{ step }}
    </button>
  </div>
</template>
