import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Spinner } from "./Spinner.vue"

export const spinnerVariants = cva("animate-spin", {
  variants: {
    size: {
      sm: "size-4",
      md: "size-6",
    },
  },
  defaultVariants: {
    size: "sm",
  },
})

export type SpinnerVariants = VariantProps<typeof spinnerVariants>
