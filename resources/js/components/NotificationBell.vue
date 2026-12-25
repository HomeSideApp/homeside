<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, BellOff, CheckCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDateTime } from '@/lib/inventory';
import type { AppNotificationItem, AppNotificationsPayload } from '@/types';

const { t, locale } = useI18n();
const page = usePage();

const notifications = computed<AppNotificationsPayload>(() => {
    const shared = (page.props as Record<string, unknown>).notifications;

    if (!shared || typeof shared !== 'object') {
        return { unread_count: 0, items: [] };
    }

    const payload = shared as Partial<AppNotificationsPayload>;

    return {
        unread_count: Number(payload.unread_count ?? 0),
        items: Array.isArray(payload.items) ? payload.items : [],
    };
});

const unreadCount = computed(() => notifications.value.unread_count);
const items = computed(() => notifications.value.items);
const badgeLabel = computed(() =>
    unreadCount.value > 99 ? '99+' : String(unreadCount.value),
);

function markAllRead(): void {
    router.post('/notifications/read-all', {}, { preserveScroll: true });
}

function openNotification(item: AppNotificationItem): void {
    if (item.read_at === null) {
        router.post(`/notifications/${item.id}/read`);

        return;
    }

    if (item.url) {
        router.visit(item.url);
    }
}
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                class="relative"
                :aria-label="t('inventory.notifications.bellLabel')"
                data-test="notification-bell"
            >
                <Bell class="size-4" aria-hidden="true" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-destructive px-1 font-caption text-[10px] leading-4 text-destructive-foreground"
                    data-test="notification-badge"
                >
                    {{ badgeLabel }}
                </span>
            </Button>
        </PopoverTrigger>
        <PopoverContent
            align="end"
            class="w-80 p-0"
            data-test="notification-panel"
        >
            <div
                class="flex items-center justify-between gap-2 border-b border-border px-4 py-3"
            >
                <div class="flex flex-col">
                    <p class="font-label text-label-md text-foreground">
                        {{ t('inventory.notifications.title') }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.notifications.unread', {
                                count: unreadCount,
                            })
                        }}
                    </p>
                </div>
                <Button
                    v-if="unreadCount > 0"
                    type="button"
                    variant="ghost"
                    size="xs"
                    data-test="notification-read-all"
                    @click="markAllRead"
                >
                    <CheckCheck aria-hidden="true" />
                    {{ t('inventory.notifications.markAllRead') }}
                </Button>
            </div>

            <div
                v-if="items.length === 0"
                class="flex flex-col items-center gap-2 px-4 py-8 text-center"
            >
                <BellOff
                    class="size-6 text-muted-foreground"
                    aria-hidden="true"
                />
                <p class="font-label text-label-md text-foreground">
                    {{ t('inventory.notifications.emptyTitle') }}
                </p>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ t('inventory.notifications.emptyDescription') }}
                </p>
            </div>

            <ul v-else class="max-h-96 divide-y divide-border overflow-y-auto">
                <li
                    v-for="item in items"
                    :key="item.id"
                    data-test="notification-item"
                >
                    <button
                        type="button"
                        class="flex w-full flex-col gap-1 px-4 py-3 text-left transition-colors hover:bg-secondary/60"
                        :class="
                            item.read_at === null
                                ? 'bg-secondary/30'
                                : undefined
                        "
                        @click="openNotification(item)"
                    >
                        <span class="flex items-start gap-2">
                            <span
                                v-if="item.read_at === null"
                                class="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate font-label text-label-md text-foreground"
                                >
                                    {{
                                        item.title ??
                                        t('inventory.notifications.untitled')
                                    }}
                                </span>
                                <span
                                    v-if="item.message"
                                    class="mt-0.5 block font-body text-body-sm text-muted-foreground"
                                >
                                    {{ item.message }}
                                </span>
                                <span
                                    v-if="item.created_at"
                                    class="mt-1 block font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        formatDateTime(item.created_at, locale)
                                    }}
                                </span>
                            </span>
                        </span>
                    </button>
                </li>
            </ul>
        </PopoverContent>
    </Popover>
</template>
