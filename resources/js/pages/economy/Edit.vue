<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { computed, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import TransactionForm from '@/components/economy/TransactionForm.vue';
import type {
    EconomicAccount,
    EconomyCategory,
    EconomyDestinationOption,
    EconomyTransaction,
    SplitType,
} from '@/components/economy/types';
import Heading from '@/components/Heading.vue';
import { index as privateEconomyIndex } from '@/routes/economy/me';
import { index as householdEconomyIndex } from '@/routes/households/economy';

const { t } = useI18n();

const props = defineProps<{
    household: { id: string; name: string } | null;
    transaction: EconomyTransaction;
    members: Array<{ id: string; user: { id: string; name: string } }>;
    splitTypesByHousehold?: Record<string, SplitType>;
    accounts?: EconomicAccount[];
    destinations?: EconomyDestinationOption[];
    default_destination_id?: string | number | null;
    defaultDestinationId?: string | number | null;
    categories?: EconomyCategory[];
    split_types?: SplitType[];
    default_split_type?: SplitType;
}>();

const description = computed(() =>
    props.household
        ? t('economy.editSubtitle', {
              title: props.transaction.title,
              household: props.household.name,
          })
        : props.transaction.title,
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: props.household ? 'economy.title' : 'economy.myEconomy',
                href: props.household
                    ? householdEconomyIndex.url(props.household.id)
                    : privateEconomyIndex.url(),
            },
            { title: 'economy.edit' },
        ],
    });
});
</script>

<template>
    <Head :title="t('economy.edit')" />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <div class="mx-auto flex w-full max-w-content-max flex-col gap-6">
            <Heading
                variant="small"
                :title="t('economy.edit')"
                :description="description"
            />

            <TransactionForm
                :household="household"
                :transaction="transaction"
                :members="members"
                :split-types-by-household="splitTypesByHousehold ?? {}"
                :accounts="accounts ?? []"
                :destinations="destinations"
                :default-destination-id="
                    default_destination_id ?? defaultDestinationId ?? null
                "
                :categories="categories ?? []"
                :split-types="split_types"
                :default-split-type="default_split_type"
            />
        </div>
    </div>
</template>
