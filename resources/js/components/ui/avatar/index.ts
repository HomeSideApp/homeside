import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Avatar } from "./Avatar.vue"
export { default as AvatarFallback } from "./AvatarFallback.vue"
export { default as AvatarImage } from "./AvatarImage.vue"

export const avatarVariants = cva(
  "relative flex shrink-0 overflow-hidden rounded-full",
  {
    variants: {
      size: {
        sm: "size-8 border border-border",
        md: "size-10 border border-border",
        lg: "size-12",
      },
    },
    defaultVariants: {
      size: "sm",
    },
  },
)

export const avatarFallbackVariants = cva(
  "flex size-full items-center justify-center rounded-full",
  {
    variants: {
      size: {
        sm: "font-caption text-caption text-muted-foreground",
        md: "font-label text-label-md text-foreground",
        lg: "font-title text-title-md",
      },
      tone: {
        secondary: "bg-secondary",
        muted: "bg-muted text-muted-foreground",
        accent: "bg-accent text-accent-foreground font-semibold",
        primary: "bg-primary text-primary-foreground",
      },
    },
    defaultVariants: {
      size: "sm",
      tone: "secondary",
    },
  },
)

export type AvatarVariants = VariantProps<typeof avatarVariants>
export type AvatarFallbackVariants = VariantProps<typeof avatarFallbackVariants>
