<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <thead
    data-slot="table-header"
    :class="
      cn(
        '[&_tr]:border-b [&_tr]:border-border bg-secondary/50 font-caption text-caption text-muted-foreground',
        props.class,
      )
    "
  >
    <slot />
  </thead>
</template>
