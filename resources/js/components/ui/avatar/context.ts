import type { InjectionKey, Ref } from "vue"
import { inject, ref } from "vue"

export type AvatarSize = "sm" | "md" | "lg"

export const avatarSizeKey: InjectionKey<Ref<AvatarSize>> = Symbol("avatar-size")

export function useAvatarSize(): Ref<AvatarSize> {
  return inject(avatarSizeKey, ref<AvatarSize>("sm"))
}
