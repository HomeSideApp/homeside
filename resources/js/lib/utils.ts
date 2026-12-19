import type { InertiaLinkProps } from '@inertiajs/vue3';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

// The project declares its own `--text-*` scale (display/headline/title/body/label/caption/code).
// Without registering it, tailwind-merge classifies `text-body-sm` and friends as a text color and
// drops them whenever a real color class (e.g. `text-foreground`) is merged in the same `cn()` call.
const twMerge = extendTailwindMerge({
    extend: {
        classGroups: {
            'font-size': [
                {
                    text: [
                        'display-lg',
                        'display-lg-mobile',
                        'headline-lg',
                        'headline-lg-mobile',
                        'headline-md',
                        'headline-sm',
                        'title-md',
                        'body-lg',
                        'body-md',
                        'body-sm',
                        'label-md',
                        'caption',
                        'code',
                    ],
                },
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}
