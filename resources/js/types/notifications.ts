export interface AppNotificationItem {
    id: string;
    type: string;
    title: string | null;
    message: string | null;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
}

export interface AppNotificationsPayload {
    unread_count: number;
    items: AppNotificationItem[];
}
