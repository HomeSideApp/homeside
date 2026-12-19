<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { useForwardProps } from "reka-ui"
import { computed } from "vue"
import { useVueOTPContext } from "vue-input-otp"
import { cn } from "@/lib/utils"

const props = defineProps<{ index: number, class?: HTMLAttributes["class"] }>()

const delegatedProps = reactiveOmit(props, "class")

const forwarded = useForwardProps(delegatedProps)

const context = useVueOTPContext()

const slot = computed(() => context?.value.slots[props.index])
</script>

<template>
  <div
    v-bind="forwarded"
    data-slot="input-otp-slot"
    :data-active="slot?.isActive"
    :class="cn('data-[active=true]:border data-[active=true]:border-ring data-[active=true]:bg-background data-[active=true]:ring-2 data-[active=true]:ring-ring/30 aria-invalid:border-destructive data-[active=true]:aria-invalid:border-destructive border-border bg-background relative flex h-10 w-10 items-center justify-center border-y border-r font-code text-code text-foreground transition-all outline-none first:rounded-l-md first:border-l last:rounded-r-md data-[active=true]:z-10 data-[active=true]:gap-0.5', props.class)"
  >
    <template v-if="slot?.char">
      <span>{{ slot.char }}</span>
    </template>
    <span v-if="slot?.hasFakeCaret" class="animate-caret-blink bg-foreground h-4 w-px" />
  </div>
</template>
