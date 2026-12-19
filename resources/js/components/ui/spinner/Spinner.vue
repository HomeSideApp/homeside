<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import type { SpinnerVariants } from "."
import { Loader2Icon } from "@lucide/vue"
import { cn } from "@/lib/utils"
import { spinnerVariants } from "."

const props = defineProps<{
  class?: HTMLAttributes["class"]
  size?: SpinnerVariants["size"]
}>()
</script>

<template>
  <Loader2Icon
    role="status"
    aria-label="Loading"
    :class="cn(spinnerVariants({ size }), props.class)"
  />
</template>
