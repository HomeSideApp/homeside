<script setup lang="ts">
import type { AvatarFallbackProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import type { AvatarFallbackVariants } from "."
import { reactiveOmit } from "@vueuse/core"
import { AvatarFallback } from "reka-ui"
import { cn } from "@/lib/utils"
import { avatarFallbackVariants } from "."
import { useAvatarSize } from "./context"

const props = defineProps<AvatarFallbackProps & {
  class?: HTMLAttributes["class"]
  tone?: AvatarFallbackVariants["tone"]
}>()

const delegatedProps = reactiveOmit(props, "class", "tone")
const avatarSize = useAvatarSize()
</script>

<template>
  <AvatarFallback
    data-slot="avatar-fallback"
    v-bind="delegatedProps"
    :class="cn(avatarFallbackVariants({ tone, size: avatarSize }), props.class)"
  >
    <slot />
  </AvatarFallback>
</template>
