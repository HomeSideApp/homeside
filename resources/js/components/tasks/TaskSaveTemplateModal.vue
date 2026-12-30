<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

export interface SaveTemplatePayload {
    name: string;
    description: string;
    suggested_frequency: string;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        defaultName?: string;
        processing?: boolean;
    }>(),
    {
        defaultName: '',
        processing: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [payload: SaveTemplatePayload];
}>();

const { t } = useI18n();
const name = ref('');
const description = ref('');
const frequency = ref('');
const error = ref<string | null>(null);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        name.value = props.defaultName;
        description.value = '';
        frequency.value = '';
        error.value = null;
    },
);

function close(): void {
    if (props.processing) {
        return;
    }

    emit('update:open', false);
}

function confirm(): void {
    const trimmed = name.value.trim();

    if (trimmed === '') {
        error.value = t('tasks.form.saveTemplateModal.nameRequired');

        return;
    }

    emit('confirm', {
        name: trimmed,
        description: description.value.trim(),
        suggested_frequency: frequency.value.trim(),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    t('tasks.form.saveTemplateModal.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ t('tasks.form.saveTemplateModal.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-3">
                <div class="grid gap-1.5">
                    <Label for="save-template-name">
                        {{ t('tasks.form.saveTemplateModal.name') }} *
                    </Label>
                    <Input
                        id="save-template-name"
                        v-model="name"
                        maxlength="255"
                        :placeholder="
                            t('tasks.form.saveTemplateModal.namePlaceholder')
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="save-template-description">
                        {{ t('tasks.form.saveTemplateModal.descriptionLabel') }}
                    </Label>
                    <Textarea
                        id="save-template-description"
                        v-model="description"
                        rows="2"
                        maxlength="5000"
                        :placeholder="
                            t(
                                'tasks.form.saveTemplateModal.descriptionPlaceholder',
                            )
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="save-template-frequency">
                        {{ t('tasks.form.saveTemplateModal.frequencyLabel') }}
                    </Label>
                    <Input
                        id="save-template-frequency"
                        v-model="frequency"
                        maxlength="120"
                        :placeholder="
                            t(
                                'tasks.form.saveTemplateModal.frequencyPlaceholder',
                            )
                        "
                    />
                </div>
                <p
                    v-if="error"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ error }}
                </p>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="close"
                >
                    {{ t('tasks.form.saveTemplateModal.cancel') }}
                </Button>
                <Button type="button" :disabled="processing" @click="confirm">
                    {{ t('tasks.form.saveTemplateModal.confirm') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
