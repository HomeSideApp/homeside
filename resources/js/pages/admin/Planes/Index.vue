<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CreditCard } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { planes as adminPlanes } from '@/routes/admin';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'admin.planes.title', href: adminPlanes().url }],
    },
});

const { t } = useI18n();
</script>

<template>
    <Head :title="t('admin.planes.title')" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <Heading
            :title="t('admin.planes.title')"
            :description="t('admin.planes.description')"
        />

        <Empty variant="dashed">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <CreditCard />
                </EmptyMedia>
                <EmptyTitle>{{ t('admin.planes.emptyTitle') }}</EmptyTitle>
                <EmptyDescription>
                    {{ t('admin.planes.emptyDescription') }}
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    </div>
</template>
