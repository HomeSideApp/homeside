<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import { reactiveOmit } from "@vueuse/core"
import {
  SwitchRoot,
  SwitchThumb,
} from "reka-ui"
import { cn } from "@/lib/utils"

const props = defineProps<{
  checked?: boolean
  disabled?: boolean
  class?: HTMLAttributes["class"]
}>()

const emit = defineEmits<{
  (e: 'update:checked', value: boolean): void
}>()

const modelValue = computed({
  get: () => props.checked ?? false,
  set: (value: boolean) => emit('update:checked', value),
})
</script>

<template>
  <SwitchRoot
    v-slot="slotProps"
    data-slot="switch"
    v-model="modelValue"
    :disabled="disabled"
    :class="cn(
      'peer data-[state=checked]:bg-primary data-[state=unchecked]:bg-input focus-visible:border-ring focus-visible:ring-ring/50 inline-flex h-6 w-10 p-0.5 shrink-0 items-center rounded-full border border-transparent transition-colors duration-(--transition-duration-state-change) outline-none focus-visible:ring-3 disabled:cursor-not-allowed disabled:opacity-50',
      props.class,
    )"
  >
    <SwitchThumb
      data-slot="switch-thumb"
      :class="cn('bg-card dark:bg-background pointer-events-none block size-5 rounded-full shadow-sm ring-0 transition-transform duration-(--transition-duration-state-change) data-[state=checked]:translate-x-[16px] data-[state=unchecked]:translate-x-0')"
    >
      <slot name="thumb" v-bind="slotProps" />
    </SwitchThumb>
  </SwitchRoot>
</template>
