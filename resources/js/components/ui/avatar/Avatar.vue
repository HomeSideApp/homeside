<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import type { AvatarVariants } from "."
import type { AvatarSize } from "./context"
import { AvatarRoot } from "reka-ui"
import { computed, provide } from "vue"
import { cn } from "@/lib/utils"
import { avatarVariants } from "."
import { avatarSizeKey } from "./context"

const props = withDefaults(defineProps<{
  class?: HTMLAttributes["class"]
  size?: AvatarVariants["size"]
}>(), {
  size: "sm",
})

provide(avatarSizeKey, computed<AvatarSize>(() => props.size ?? "sm"))
</script>

<template>
  <AvatarRoot
    data-slot="avatar"
    :class="cn(avatarVariants({ size }), props.class)"
  >
    <slot />
  </AvatarRoot>
</template>
