<script setup lang="ts">
import type { CollapsibleTriggerProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { ChevronDown } from "@lucide/vue"
import { CollapsibleTrigger } from "reka-ui"
import { computed } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<
    CollapsibleTriggerProps & {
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
  default:
    "flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left font-label text-label-md text-foreground hover:bg-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring [&[data-state=open]>svg]:rotate-180",
  plain: "",
}
</script>

<template>
  <CollapsibleTrigger
    data-slot="collapsible-trigger"
    v-bind="delegatedProps"
    :class="cn(variantClasses[props.variant], props.class)"
  >
    <slot />
    <slot v-if="variant === 'default'" name="chevron">
      <ChevronDown
        class="size-4 shrink-0 text-muted-foreground transition-transform duration-150"
        aria-hidden="true"
      />
    </slot>
  </CollapsibleTrigger>
</template>
