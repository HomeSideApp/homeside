<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import type { InventoryItem } from '@/types';

withDefaults(
    defineProps<{
        item: InventoryItem;
        showCondition?: boolean;
    }>(),
    {
        showCondition: true,
    },
);

const { t } = useI18n();
</script>

<template>
    <div class="flex flex-wrap items-center gap-1.5">
        <Badge v-if="item.lifecycle_status === 'archived'" variant="secondary">
            {{ t('inventory.item.archived') }}
        </Badge>
        <Badge
            v-if="showCondition && item.effective_condition_label"
            :variant="
                item.out_of_service ||
                item.effective_condition === 'needs_repair'
                    ? 'destructive'
                    : 'secondary'
            "
        >
            {{ item.effective_condition_label }}
        </Badge>
        <Badge
            v-if="
                item.out_of_service &&
                !(showCondition && item.effective_condition_label)
            "
            variant="destructive"
        >
            {{ t('inventory.item.outOfService') }}
        </Badge>
        <Badge v-if="item.has_open_incident" variant="destructive">
            {{
                t('inventory.item.incidentCount', {
                    count: item.open_incidents_count,
                })
            }}
        </Badge>
        <Badge v-if="item.stock_low" variant="warning">
            {{ t('inventory.item.lowStock') }}
        </Badge>
        <Badge v-if="item.borrowed" variant="outline">
            {{
                t('inventory.item.borrowedCount', {
                    count: item.active_loans_count,
                })
            }}
        </Badge>
        <Badge
            v-if="item.warranty_status === 'active'"
            variant="secondary"
            class="bg-accent text-accent-foreground"
        >
            {{ t('inventory.item.warrantyActive') }}
        </Badge>
        <Badge
            v-if="item.warranty_status === 'expiring_soon'"
            variant="warning"
        >
            {{ t('inventory.item.warrantyExpiring') }}
        </Badge>
        <Badge v-if="item.warranty_status === 'expired'" variant="destructive">
            {{ t('inventory.item.warrantyExpired') }}
        </Badge>
    </div>
</template>
