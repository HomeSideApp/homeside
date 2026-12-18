<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { Check } from "@lucide/vue"
import { cn } from "@/lib/utils"

type StatusBadgeTone = "success" | "pending" | "urgent" | "neutral"

const props = withDefaults(
  defineProps<{
    tone?: StatusBadgeTone
    class?: HTMLAttributes["class"]
  }>(),
  {
    tone: "neutral",
  },
)

const toneClasses: Record<StatusBadgeTone, string> = {
  success: "bg-accent text-accent-foreground",
  pending:
    "bg-warning/20 text-warning-foreground dark:bg-secondary dark:text-foreground dark:border dark:border-border",
  urgent: "bg-destructive text-destructive-foreground",
  neutral: "bg-secondary text-secondary-foreground",
}
</script>

<template>
  <span
    data-slot="status-badge"
    :data-tone="tone"
    :class="
      cn(
        'inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-caption text-caption',
        toneClasses[tone],
        props.class,
      )
    "
  >
    <Check v-if="tone === 'success'" class="w-3 h-3" aria-hidden="true" />
    <span
      v-else-if="tone === 'pending'"
      class="w-2 h-2 rounded-full bg-warning"
      aria-hidden="true"
    />
    <span
      v-else-if="tone === 'neutral'"
      class="w-2 h-2 rounded-full bg-primary"
      aria-hidden="true"
    />
    <slot />
  </span>
</template>
