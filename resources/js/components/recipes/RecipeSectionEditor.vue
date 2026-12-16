<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import { toRef } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface RecipeSection {
    client_id: string;
    id?: string;
    name: string;
    order: number | null;
}

const { t } = useI18n();

const props = defineProps<{
    sections: RecipeSection[];
    errors: Record<string, string>;
    validate: (field?: string) => void;
}>();

const sections = toRef(props, 'sections');

function generateClientId(): string {
    return crypto.randomUUID();
}

function addSection() {
    sections.value.push({
        client_id: generateClientId(),
        name: '',
        order: sections.value.length + 1,
    });
}

function removeSection(index: number) {
    sections.value.splice(index, 1);
}

function getSectionError(index: number, field: string): string | undefined {
    return props.errors[`sections.${index}.${field}`];
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div
            v-if="sections.length === 0"
            class="rounded-md border border-dashed border-border p-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('recipes.sectionEditor.empty') }}
        </div>

        <div v-else class="flex flex-col gap-2">
            <div
                v-for="(section, index) in sections"
                :key="section.client_id"
                class="flex items-start gap-2"
            >
                <span
                    class="mt-2 w-6 shrink-0 text-center font-caption text-caption text-muted-foreground tabular-nums"
                >
                    {{ index + 1 }}
                </span>
                <div class="min-w-0 flex-1">
                    <Input
                        :id="`section-name-${index}`"
                        v-model="section.name"
                        class="h-9"
                        :placeholder="
                            t('recipes.sectionEditor.namePlaceholder')
                        "
                        :aria-label="t('recipes.sectionEditor.name')"
                        @blur="validate(`sections.${index}.name`)"
                        @input="validate(`sections.${index}.name`)"
                    />
                    <InputError :message="getSectionError(index, 'name')" />
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    class="mt-0.5 text-muted-foreground hover:text-destructive"
                    :aria-label="t('recipes.sectionEditor.remove')"
                    @click="removeSection(index)"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </div>
        </div>

        <Button
            type="button"
            variant="secondary"
            size="sm"
            class="self-start"
            @click="addSection"
        >
            <Plus aria-hidden="true" />
            {{ t('recipes.sectionEditor.add') }}
        </Button>
    </div>
</template>
