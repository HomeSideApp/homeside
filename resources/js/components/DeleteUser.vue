<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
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
    <div class="space-y-6">
        <Heading
            variant="small"
            :title="t('settings.deleteAccount.title')"
            :description="t('settings.deleteAccount.description')"
        />
        <div
            class="space-y-4 rounded-lg border border-destructive/20 bg-destructive/5 p-4"
        >
            <div class="relative space-y-0.5 text-destructive">
                <p class="font-medium">
                    {{ t('settings.deleteAccount.warning') }}
                </p>
                <p class="text-sm">
                    {{ t('settings.deleteAccount.caution') }}
                </p>
            </div>
            <Button
                variant="destructive"
                data-test="delete-user-button"
                @click="confirmingDeletion = true"
                >{{ t('settings.deleteAccount.title') }}</Button
            >
            <ConfirmDialog
                v-model:open="confirmingDeletion"
                :title="t('settings.deleteAccount.confirmationTitle')"
                :description="
                    t('settings.deleteAccount.confirmationDescription')
                "
                :processing="processing"
                data-test="confirm-delete-user-button"
                @confirm="deleteUser"
            />
        </div>
    </div>
</template>
