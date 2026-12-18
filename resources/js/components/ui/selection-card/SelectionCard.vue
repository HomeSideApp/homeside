<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"
import { selectionCardVariants } from "."

const props = withDefaults(
  defineProps<{
    selected?: boolean
    title?: string
    subtitle?: string
    description?: string
    activeLabel?: string
    meta?: string
    value?: string
    class?: HTMLAttributes["class"]
  }>(),
  {
    selected: false,
  },
)
</script>

<template>
  <article
    data-slot="selection-card"
    :data-selected="selected ? '' : undefined"
    :class="cn(selectionCardVariants({ selected }), props.class)"
  >
    <div class="flex flex-col gap-2.5">
      <header class="flex items-start justify-between gap-2">
        <div class="flex min-w-0 items-center gap-2.5">
          <div
            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"
          >
            <slot name="icon" />
          </div>
          <div class="min-w-0">
            <h3
              class="truncate font-title text-title-md text-card-foreground"
            >
              <slot name="title">{{ title }}</slot>
            </h3>
            <p
              v-if="subtitle || $slots.subtitle"
              class="truncate font-caption text-caption text-muted-foreground"
            >
              <slot name="subtitle">{{ subtitle }}</slot>
            </p>
          </div>
        </div>
        <span
          v-if="selected && (activeLabel || $slots.badge)"
          class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-accent px-2.5 py-0.5 font-caption text-caption text-accent-foreground"
        >
          <span class="size-2 rounded-full bg-primary" aria-hidden="true" />
          <span><slot name="badge">{{ activeLabel }}</slot></span>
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
      v-if="
        meta ||
        value ||
        $slots['footer-left'] ||
        $slots['footer-right']
      "
      class="flex items-center justify-between border-t border-border pt-2 text-muted-foreground"
    >
      <span class="font-caption text-caption tabular-nums">
        <slot name="footer-left">{{ meta }}</slot>
      </span>
      <span class="font-label text-label-md text-foreground tabular-nums">
        <slot name="footer-right">{{ value }}</slot>
      </span>
    </footer>
  </article>
</template>
