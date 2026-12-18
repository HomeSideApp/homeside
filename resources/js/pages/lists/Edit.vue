<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    House,
    LockKeyhole,
    ShoppingBasket,
    Sparkles,
    TentTree,
    Utensils,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Field, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { useShoppingListRoutes } from '@/composables/useShoppingListRoutes';

const LIST_ICONS = [
    { name: 'shopping-basket', component: ShoppingBasket },
    { name: 'home', component: House },
    { name: 'tent-tree', component: TentTree },
    { name: 'lock', component: LockKeyhole },
    { name: 'utensils', component: Utensils },
    { name: 'sparkles', component: Sparkles },
];

const { t } = useI18n();
const props = defineProps<{
    list: {
        id: string;
        name: string;
        description?: string | null;
        icon?: string | null;
        cover_image_url?: string | null;
    };
    household: { id: string; name: string } | null;
}>();

const listRoutes = useShoppingListRoutes(
    computed(() => props.household?.id ?? null),
);

const deleteForm = useForm({});

const form = useForm({
    name: props.list.name,
    description: props.list.description ?? '',
    icon: props.list.icon ?? '',
    cover_image: null as File | null,
    remove_cover: false,
});

const cover = ref<string | null>(props.list.cover_image_url ?? null);
function onCoverChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.cover_image = file;
    form.remove_cover = false;

    if (cover.value && cover.value.startsWith('blob:')) {
        URL.revokeObjectURL(cover.value);
    }

    cover.value = file
        ? URL.createObjectURL(file)
        : (props.list.cover_image_url ?? null);
}

function removeCover(): void {
    form.cover_image = null;
    form.remove_cover = true;

    if (cover.value && cover.value.startsWith('blob:')) {
        URL.revokeObjectURL(cover.value);
    }

    cover.value = null;
}

function submit(): void {
    // Multipart PUT: PHP sólo parsea multipart en POST, así que viaja como
    // POST con `_method=put` (mismo patrón que los ítems en la web).
    form.transform((data) => ({ ...data, _method: 'put' })).post(
        listRoutes.update(props.list.id),
        {
            forceFormData: true,
            preserveScroll: true,
        },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Listas', href: '/lists' },
            { title: 'Editar', href: '#' },
        ],
    },
});

function deleteList() {
    deleteForm.delete(listRoutes.destroy(props.list.id));
}
</script>

<template>
    <Head :title="t('lists.edit.title', { name: list.name })" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <Heading
            variant="small"
            :title="t('lists.edit.title', { name: list.name })"
            :description="t('lists.edit.description')"
        />

        <form class="space-y-6" @submit.prevent="submit">
            <FieldGroup>
                <Field>
                    <FieldLabel for="name">{{
                        t('lists.edit.name')
                    }}</FieldLabel>
                    <Input
                        id="name"
                        v-model="form.name"
                        name="name"
                        required
                        :placeholder="t('lists.edit.namePlaceholder')"
                    />
                    <InputError :message="form.errors.name" />
                </Field>

                <Field>
                    <FieldLabel for="description">{{
                        t('lists.edit.descriptionLabel')
                    }}</FieldLabel>
                    <Input
                        id="description"
                        v-model="form.description"
                        name="description"
                        :placeholder="t('lists.edit.descriptionPlaceholder')"
                    />
                    <InputError :message="form.errors.description" />
                </Field>

                <Field>
                    <FieldLabel>{{ t('lists.edit.cover') }}</FieldLabel>
                    <img
                        v-if="cover"
                        :src="cover"
                        alt=""
                        class="h-32 w-full max-w-sm rounded-md object-cover"
                    />
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="outline" as-child>
                            <label for="list-cover" class="cursor-pointer">
                                {{ t('lists.edit.coverChange') }}
                            </label>
                        </Button>
                        <Button
                            v-if="cover"
                            type="button"
                            variant="ghost"
                            @click="removeCover"
                        >
                            {{ t('lists.edit.coverRemove') }}
                        </Button>
                        <input
                            id="list-cover"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="onCoverChange"
                        />
                    </div>
                    <InputError :message="form.errors.cover_image" />
                </Field>

                <Field>
                    <FieldLabel>{{ t('lists.edit.icon') }}</FieldLabel>
                    <div class="grid grid-cols-6 gap-2 sm:max-w-xs">
                        <button
                            v-for="icon in LIST_ICONS"
                            :key="icon.name"
                            type="button"
                            class="flex h-10 items-center justify-center rounded-md border transition-colors"
                            :class="
                                form.icon === icon.name
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-secondary hover:bg-muted'
                            "
                            :aria-label="icon.name"
                            :aria-pressed="form.icon === icon.name"
                            @click="
                                form.icon =
                                    form.icon === icon.name ? '' : icon.name
                            "
                        >
                            <component
                                :is="icon.component"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                    <InputError :message="form.errors.icon" />
                </Field>
            </FieldGroup>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">{{
                    t('common.actions.save')
                }}</Button>
                <Button variant="outline" as-child>
                    <Link :href="listRoutes.show(list.id)">{{
                        t('common.actions.cancel')
                    }}</Link>
                </Button>

                <div class="ml-auto">
                    <AlertDialog>
                        <AlertDialogTrigger as-child>
                            <Button variant="destructive">{{
                                t('lists.edit.delete')
                            }}</Button>
                        </AlertDialogTrigger>
                        <AlertDialogContent>
                            <AlertDialogHeader>
                                <AlertDialogTitle>{{
                                    t('lists.edit.deleteTitle')
                                }}</AlertDialogTitle>
                                <AlertDialogDescription>
                                    {{
                                        t('lists.edit.deleteDescription', {
                                            name: list.name,
                                        })
                                    }}
                                </AlertDialogDescription>
                            </AlertDialogHeader>
                            <AlertDialogFooter>
                                <AlertDialogCancel>{{
                                    t('common.actions.cancel')
                                }}</AlertDialogCancel>
                                <AlertDialogAction @click="deleteList">
                                    {{ t('lists.edit.delete') }}
                                </AlertDialogAction>
                            </AlertDialogFooter>
                        </AlertDialogContent>
                    </AlertDialog>
                </div>
            </div>
        </form>
    </div>
</template>
