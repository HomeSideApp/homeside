import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Alert } from "./Alert.vue"
export { default as AlertDescription } from "./AlertDescription.vue"
export { default as AlertTitle } from "./AlertTitle.vue"

export const alertVariants = cva(
  "relative grid w-full grid-cols-[0_1fr] items-start gap-y-0.5 rounded-lg border border-border bg-card p-3.5 text-card-foreground shadow-sm has-[>svg]:grid-cols-[calc(var(--spacing)*8)_minmax(0,1fr)] has-[>svg]:gap-x-3 [&>svg]:row-span-2 [&>svg]:size-8 [&>svg]:shrink-0 [&>svg]:self-start [&>svg]:rounded-full [&>svg]:bg-accent [&>svg]:p-2 [&>svg]:text-accent-foreground",
  {
    variants: {
      variant: {
        default: "bg-card text-card-foreground",
        success:
          "bg-card text-card-foreground *:data-[slot=alert-title]:text-foreground *:data-[slot=alert-description]:text-muted-foreground [&>svg]:bg-accent [&>svg]:text-accent-foreground",
        destructive:
          "border-destructive/40 bg-card text-destructive *:data-[slot=alert-title]:text-destructive *:data-[slot=alert-description]:text-destructive/90 [&>svg]:bg-destructive/10 [&>svg]:text-destructive dark:border-destructive/50 dark:text-card-foreground dark:*:data-[slot=alert-title]:text-foreground dark:*:data-[slot=alert-description]:text-muted-foreground dark:[&>svg]:bg-destructive dark:[&>svg]:text-destructive-foreground",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  },
)

export type AlertVariants = VariantProps<typeof alertVariants>
