<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';

const { t } = useI18n();
const confirmingDeletion = ref(false);
const processing = ref(false);

function deleteUser(): void {
    router.delete(ProfileController.destroy.url(), {
        preserveScroll: true,
        onStart: () => {
            processing.value = true;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
}
</script>

<template>
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
    >
        <div class="flex max-w-prose flex-col gap-1">
            <h2 class="font-title text-title-md text-destructive">
                {{ t('settings.deleteAccount.title') }}
            </h2>
            <p class="font-body text-body-sm text-pretty text-muted-foreground">
                {{ t('settings.deleteAccount.description') }}
            </p>
        </div>
        <Button
            variant="destructive"
            type="button"
            class="shrink-0"
            data-test="delete-user-button"
            @click="confirmingDeletion = true"
        >
            <Trash2 class="size-4" aria-hidden="true" />
            {{ t('settings.deleteAccount.title') }}
        </Button>
        <ConfirmDialog
            v-model:open="confirmingDeletion"
            :title="t('settings.deleteAccount.confirmationTitle')"
            :description="t('settings.deleteAccount.confirmationDescription')"
            :processing="processing"
            data-test="confirm-delete-user-button"
            @confirm="deleteUser"
        />
    </div>
</template>
