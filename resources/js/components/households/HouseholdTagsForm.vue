<script setup lang="ts">
import { Check, X } from '@lucide/vue';
import { ref, toRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { HouseholdTag } from '@/types';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        form: {
            tags: string[];
        };
        availableTags: HouseholdTag[];
        readonly?: boolean;
        /** Precognition hook owned by the page that submits the form. */
        validate: (field?: string) => void;
    }>(),
    {
        readonly: false,
    },
);

const form = toRef(props, 'form');

const newTag = ref('');

function addTag(tagName: string) {
    const trimmed = tagName.trim();

    if (trimmed && !form.value.tags.includes(trimmed)) {
        form.value.tags.push(trimmed);
    }

    newTag.value = '';
    props.validate('tags');
}

function removeTag(index: number) {
    form.value.tags.splice(index, 1);
    props.validate('tags');
}

function handleTagKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter') {
        event.preventDefault();
        addTag(newTag.value);
    }
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{ t('households.tags.title') }}</CardTitle>
            <CardDescription>
                {{ t('households.tags.description') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-4">
            <div v-if="form.tags.length > 0" class="flex flex-wrap gap-2">
                <Badge
                    v-for="(tag, index) in form.tags"
                    :key="tag"
                    variant="secondary"
                    class="h-8 gap-1.5 px-3 font-caption text-caption"
                >
                    <span>{{ tag }}</span>
                    <button
                        v-if="!readonly"
                        type="button"
                        :aria-label="`${t('households.tags.remove')}: ${tag}`"
                        class="rounded-full p-0.5 text-muted-foreground hover:text-foreground"
                        @click="removeTag(index)"
                    >
                        <X class="size-3.5" aria-hidden="true" />
                    </button>
                </Badge>
            </div>

            <div v-else class="font-body text-body-sm text-muted-foreground">
                {{ t('households.tags.empty') }}
            </div>

            <div v-if="!readonly && availableTags.length > 0">
                <Label class="mb-2 block">
                    {{ t('households.tags.available') }}
                </Label>
                <div class="flex flex-wrap gap-2">
                    <Badge
                        v-for="tag in availableTags"
                        :key="tag.id"
                        variant="outline"
                        class="cursor-pointer hover:bg-muted"
                        @click="addTag(tag.name)"
                    >
                        <Check class="mr-1 size-3" aria-hidden="true" />
                        {{ tag.name }}
                    </Badge>
                </div>
            </div>

            <div v-if="!readonly" class="flex items-center gap-2">
                <Input
                    id="new-tag"
                    v-model="newTag"
                    :aria-label="t('households.tags.create')"
                    :placeholder="t('households.tags.placeholder')"
                    @keydown="handleTagKeydown"
                />
                <Button
                    type="button"
                    variant="outline"
                    :disabled="!newTag.trim()"
                    @click="addTag(newTag)"
                >
                    {{ t('households.tags.add') }}
                </Button>
            </div>
        </CardContent>
    </Card>
</template>
