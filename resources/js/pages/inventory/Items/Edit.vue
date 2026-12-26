<script setup lang="ts">
import InventoryItemForm from '@/components/inventory/InventoryItemForm.vue';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryEconomicTransaction,
    InventoryHousehold,
    InventoryItem,
    InventoryItemDetail,
    InventoryLinkableDocument,
    InventoryLocation,
    InventoryMember,
    InventoryShoppingList,
} from '@/types';

defineProps<{
    household: InventoryHousehold;
    categories: InventoryCategory[];
    locations: InventoryLocation[];
    members: InventoryMember[];
    items: InventoryItem[];
    item: InventoryItemDetail;
    economic_transactions: InventoryEconomicTransaction[];
    shopping_lists: InventoryShoppingList[];
    linkable_documents: InventoryLinkableDocument[];
    can: InventoryCan;
}>();
</script>

<template>
    <InventoryItemForm
        :household="household"
        :categories="categories"
        :locations="locations"
        :members="members"
        :items="items"
        :item="item"
        :economic_transactions="economic_transactions"
        :shopping_lists="shopping_lists"
        :linkable_documents="linkable_documents"
        :can="can"
    />
</template>
