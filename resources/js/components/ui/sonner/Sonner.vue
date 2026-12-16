<script lang="ts" setup>
import type { ToasterProps } from "vue-sonner"
import { computed } from "vue"
import { CircleCheckIcon, InfoIcon, Loader2Icon, OctagonXIcon, TriangleAlertIcon, XIcon } from "@lucide/vue"
import { Toaster as Sonner } from "vue-sonner"
import { cn } from "@/lib/utils"

import 'vue-sonner/style.css';

const props = defineProps<ToasterProps>()

const toastOptions = computed<NonNullable<ToasterProps["toastOptions"]>>(() => ({
  ...props.toastOptions,
  classes: {
    toast: "rounded-lg! border! border-border! bg-card! shadow-md! p-3!",
    title: "font-label text-label-md!",
    description: "font-caption text-caption! text-muted-foreground!",
    closeButton: "text-muted-foreground! hover:text-foreground!",
    icon: "w-8! h-8! justify-center! rounded-full bg-accent text-accent-foreground",
    ...props.toastOptions?.classes,
  },
}))

const toasterStyle = computed(() => ({
  "--normal-bg": "var(--card)",
  "--normal-text": "var(--card-foreground)",
  "--normal-border": "var(--border)",
  "--border-radius": "var(--radius)",
  ...props.style,
}))
</script>

<template>
  <Sonner
    v-bind="props"
    :class="cn('toaster group', props.class)"
    :style="toasterStyle"
    :toast-options="toastOptions"
  >
    <template #success-icon>
      <CircleCheckIcon class="size-4" />
    </template>
    <template #info-icon>
      <InfoIcon class="size-4" />
    </template>
    <template #warning-icon>
      <TriangleAlertIcon class="size-4" />
    </template>
    <template #error-icon>
      <OctagonXIcon class="size-4" />
    </template>
    <template #loading-icon>
      <div>
        <Loader2Icon class="size-4 animate-spin" />
      </div>
    </template>
    <template #close-icon>
      <XIcon class="size-4" />
    </template>
  </Sonner>
</template>
