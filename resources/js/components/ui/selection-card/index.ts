import { cva } from "class-variance-authority"

export { default as SelectionCard } from "./SelectionCard.vue"

export const selectionCardVariants = cva(
  "flex flex-col justify-between gap-3 rounded-lg bg-card p-4 text-card-foreground",
  {
    variants: {
      selected: {
        true: "border-2 border-primary",
        false: "border border-border",
      },
    },
    defaultVariants: {
      selected: false,
    },
  },
)
