<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<{
    class?: HTMLAttributes["class"]
    variant?: "inset" | "dashed"
  }>(),
  {
    variant: "inset",
  },
)

const variantClasses: Record<"inset" | "dashed", string> = {
  inset: "gap-4 rounded-md bg-secondary px-6 py-8",
  dashed: "gap-2 rounded-lg border border-dashed border-border bg-card p-4",
}
</script>

<template>
  <div
    data-slot="empty"
    :class="cn(
      'flex min-w-0 flex-1 flex-col items-center justify-center text-balance text-center',
      variantClasses[props.variant],
      props.class,
    )"
  >
    <slot />
  </div>
</template>
