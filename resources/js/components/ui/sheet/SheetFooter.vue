<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{ class?: HTMLAttributes["class"] }>()
</script>

<template>
  <div
    data-slot="sheet-footer"
    :class="cn('mt-auto flex items-center justify-end gap-2 border-t border-border p-4 pt-2', props.class)"
  >
    <slot />
  </div>
</template>
