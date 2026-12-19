<script setup lang="ts">
import type { CollapsibleContentProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { CollapsibleContent } from "reka-ui"
import { computed } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<
    CollapsibleContentProps & {
      variant?: "default" | "plain"
      class?: HTMLAttributes["class"]
    }
  >(),
  {
    variant: "default",
  },
)

const delegatedProps = computed(() => {
  const { variant: _variant, class: _class, ...delegated } = props
  return delegated
})

const variantClasses: Record<"default" | "plain", string> = {
  default: "mt-2 ml-4 flex flex-col gap-1 border-l border-border pl-3",
  plain: "",
}
</script>

<template>
  <CollapsibleContent
    data-slot="collapsible-content"
    v-bind="delegatedProps"
    :class="cn(variantClasses[props.variant], props.class)"
  >
    <slot />
  </CollapsibleContent>
</template>
