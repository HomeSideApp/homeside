<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Loader2, Receipt, Save, Sparkles, Utensils } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    updateGlobalPrompt,
    updateModulePrompt,
} from '@/actions/App/Http/Controllers/Admin/AdminAiProviderController';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';

type GlobalSetting = {
    id?: string;
    module: string | null;
    extra_prompt: string;
};

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        globalSettings: GlobalSetting[];
        disabled?: boolean;
        embedded?: boolean;
    }>(),
    {
        disabled: false,
        embedded: false,
    },
);

function getPromptForModule(module: string | null): string {
    const setting = props.globalSettings.find((s) => s.module === module);

    return setting?.extra_prompt ?? '';
}

const globalPromptForm = useForm('put', updateGlobalPrompt.url(), {
    extra_prompt: getPromptForModule(null),
});

function submitGlobalPrompt() {
    globalPromptForm.put(updateGlobalPrompt.url());
}

const economyPromptForm = useForm('put', updateModulePrompt.url(), {
    module: 'economy',
    extra_prompt: getPromptForModule('economy'),
});

const recipesPromptForm = useForm('put', updateModulePrompt.url(), {
    module: 'recipes',
    extra_prompt: getPromptForModule('recipes'),
});

const generalPromptForm = useForm('put', updateModulePrompt.url(), {
    module: 'general',
    extra_prompt: getPromptForModule('general'),
});

function submitModulePrompt(form: ReturnType<typeof useForm>) {
    form.put(updateModulePrompt.url());
}
</script>

<template>
    <Card
        :class="
            embedded ? 'gap-5 border-0 bg-transparent py-0 shadow-none' : ''
        "
    >
        <CardHeader :class="embedded ? 'px-0' : ''">
            <div class="flex max-w-prose flex-col gap-1">
                <CardTitle class="font-title text-title-md">
                    {{ t('admin.globalPrompt.title') }}
                </CardTitle>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{ t('admin.globalPrompt.globalNote') }}
                </p>
            </div>
        </CardHeader>
        <CardContent :class="embedded ? 'space-y-6 px-0' : 'space-y-6'">
            <!-- Prompt global -->
            <div class="flex flex-col gap-3">
                <Field :label="t('admin.globalPrompt.globalLabel')">
                    <Textarea
                        v-model="globalPromptForm.extra_prompt"
                        rows="3"
                        :disabled="disabled"
                        :placeholder="t('admin.globalPrompt.globalPlaceholder')"
                        @blur="globalPromptForm.validate('extra_prompt')"
                    />
                </Field>
                <div class="flex justify-end">
                    <Button
                        type="button"
                        size="sm"
                        :disabled="disabled || globalPromptForm.processing"
                        @click="submitGlobalPrompt"
                    >
                        <Loader2
                            v-if="globalPromptForm.processing"
                            class="animate-spin"
                            aria-hidden="true"
                        />
                        <Save v-else aria-hidden="true" />
                        {{ t('admin.globalPrompt.saveGlobal') }}
                    </Button>
                </div>
            </div>

            <Separator />

            <!-- Prompts por módulo -->
            <div class="flex flex-col gap-5">
                <p
                    class="max-w-prose font-body text-body-sm text-muted-foreground"
                >
                    {{ t('admin.globalPrompt.moduleNote') }}
                </p>

                <!-- Economy -->
                <div class="flex flex-col gap-2">
                    <Field>
                        <span
                            class="flex items-center gap-2 font-label text-label-md text-foreground"
                        >
                            <Receipt
                                class="size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ t('admin.globalPrompt.economyTitle') }}
                        </span>
                        <Textarea
                            v-model="economyPromptForm.extra_prompt"
                            rows="2"
                            :disabled="disabled"
                            :aria-label="t('admin.globalPrompt.economyLabel')"
                            :placeholder="
                                t('admin.globalPrompt.economyPlaceholder')
                            "
                            @blur="economyPromptForm.validate('extra_prompt')"
                        />
                    </Field>
                    <div class="flex justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="disabled || economyPromptForm.processing"
                            :aria-label="`${t('admin.globalPrompt.save')}: ${t('admin.globalPrompt.economyTitle')}`"
                            @click="submitModulePrompt(economyPromptForm)"
                        >
                            <Loader2
                                v-if="economyPromptForm.processing"
                                class="animate-spin"
                                aria-hidden="true"
                            />
                            <Save v-else aria-hidden="true" />
                            {{ t('admin.globalPrompt.save') }}
                        </Button>
                    </div>
                </div>

                <!-- Recipes -->
                <div class="flex flex-col gap-2">
                    <Field>
                        <span
                            class="flex items-center gap-2 font-label text-label-md text-foreground"
                        >
                            <Utensils
                                class="size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ t('admin.globalPrompt.recipesTitle') }}
                        </span>
                        <Textarea
                            v-model="recipesPromptForm.extra_prompt"
                            rows="2"
                            :disabled="disabled"
                            :aria-label="t('admin.globalPrompt.recipesLabel')"
                            :placeholder="
                                t('admin.globalPrompt.recipesPlaceholder')
                            "
                            @blur="recipesPromptForm.validate('extra_prompt')"
                        />
                    </Field>
                    <div class="flex justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="disabled || recipesPromptForm.processing"
                            :aria-label="`${t('admin.globalPrompt.save')}: ${t('admin.globalPrompt.recipesTitle')}`"
                            @click="submitModulePrompt(recipesPromptForm)"
                        >
                            <Loader2
                                v-if="recipesPromptForm.processing"
                                class="animate-spin"
                                aria-hidden="true"
                            />
                            <Save v-else aria-hidden="true" />
                            {{ t('admin.globalPrompt.save') }}
                        </Button>
                    </div>
                </div>

                <!-- General -->
                <div class="flex flex-col gap-2">
                    <Field>
                        <span
                            class="flex items-center gap-2 font-label text-label-md text-foreground"
                        >
                            <Sparkles
                                class="size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ t('admin.globalPrompt.generalTitle') }}
                        </span>
                        <Textarea
                            v-model="generalPromptForm.extra_prompt"
                            rows="2"
                            :disabled="disabled"
                            :aria-label="t('admin.globalPrompt.generalLabel')"
                            :placeholder="
                                t('admin.globalPrompt.generalPlaceholder')
                            "
                            @blur="generalPromptForm.validate('extra_prompt')"
                        />
                    </Field>
                    <div class="flex justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="disabled || generalPromptForm.processing"
                            :aria-label="`${t('admin.globalPrompt.save')}: ${t('admin.globalPrompt.generalTitle')}`"
                            @click="submitModulePrompt(generalPromptForm)"
                        >
                            <Loader2
                                v-if="generalPromptForm.processing"
                                class="animate-spin"
                                aria-hidden="true"
                            />
                            <Save v-else aria-hidden="true" />
                            {{ t('admin.globalPrompt.save') }}
                        </Button>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
