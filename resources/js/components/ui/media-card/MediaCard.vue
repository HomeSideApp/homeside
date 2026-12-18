<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{
  title?: string
  badge?: string
  description?: string
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <article
    data-slot="media-card"
    :class="
      cn(
        'flex flex-col overflow-hidden rounded-lg border border-border bg-card text-card-foreground',
        props.class,
      )
    "
  >
    <slot name="media" />
    <div class="flex flex-1 flex-col justify-between gap-2 p-4">
      <div class="flex flex-col gap-1.5">
        <header class="flex items-start justify-between gap-2">
          <h3 class="font-title text-title-md text-card-foreground">
            <slot name="title">{{ title }}</slot>
          </h3>
          <span
            v-if="badge || $slots.badge"
            class="inline-flex shrink-0 items-center rounded-full bg-accent px-2 py-0.5 font-caption text-caption text-accent-foreground"
          >
            <slot name="badge">{{ badge }}</slot>
          </span>
        </header>
        <p
          v-if="description || $slots.description"
          class="font-body text-body-sm text-pretty text-muted-foreground"
        >
          <slot name="description">{{ description }}</slot>
        </p>
        <slot />
      </div>
      <footer
        v-if="$slots.footer"
        class="flex items-center gap-3 border-t border-border pt-2 font-caption text-caption text-muted-foreground tabular-nums"
      >
        <slot name="footer" />
      </footer>
    </div>
  </article>
</template>
