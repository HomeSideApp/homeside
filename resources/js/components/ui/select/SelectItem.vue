<script setup lang="ts">
import type { SelectItemProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { Check } from "@lucide/vue"
import { reactiveOmit } from "@vueuse/core"
import {
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  useForwardProps,
} from "reka-ui"
import { cn } from "@/lib/utils"

const props = defineProps<SelectItemProps & { class?: HTMLAttributes["class"] }>()

const delegatedProps = reactiveOmit(props, "class")

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <SelectItem
    data-slot="select-item"
    v-bind="forwardedProps"
    :class="
      cn(
        'relative flex w-full cursor-default items-center justify-between gap-2 rounded-sm px-3 py-2 text-left font-body text-body-sm outline-hidden select-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[state=checked]:bg-secondary/60 data-[state=checked]:text-primary data-[state=unchecked]:text-foreground data-[state=unchecked]:hover:bg-secondary/50 data-[state=unchecked]:focus:bg-secondary/50 data-[state=unchecked]:data-[highlighted]:bg-secondary/50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=\'size-\'])]:size-4',
        props.class,
      )
    "
  >
    <SelectItemText class="truncate">
      <slot />
    </SelectItemText>

    <span class="flex w-4 h-4 shrink-0 items-center justify-center">
      <SelectItemIndicator>
        <slot name="indicator-icon">
          <Check class="w-4 h-4 shrink-0" />
        </slot>
      </SelectItemIndicator>
    </span>
  </SelectItem>
</template>
