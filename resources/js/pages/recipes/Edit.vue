<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import type {
    RecipeCollectionOption,
    SubrecipeCatalogItem,
} from '@/components/recipes/recipeEditorTypes';
import RecipeForm from '@/components/recipes/RecipeForm.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { vCan } from '@/directives/can';

interface Product {
    id: string;
    name: string;
}

const props = withDefaults(
    defineProps<{
        recipe: any;
        products: Product[];
        referenceRecipes: Array<{
            id: string;
            name: string;
            collection_path: string | null;
        }>;
        subrecipeCatalog?: SubrecipeCatalogItem[];
        collections?: RecipeCollectionOption[];
        hasAiProvider?: boolean | null;
        aiExtraPrompt?: string | null;
    }>(),
    {
        subrecipeCatalog: () => [],
        collections: () => [],
        hasAiProvider: null,
        aiExtraPrompt: null,
    },
);

const { t } = useI18n();

const deleteForm = useForm({});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Recetas', href: '/recipes' },
            { title: 'Editar', href: '#' },
        ],
    },
});

function deleteRecipe() {
    deleteForm.delete(`/recipes/${props.recipe.id}`);
}
</script>

<template>
    <Head :title="`Editar ${recipe.name}`" />

    <RecipeForm
        :action="`/recipes/${recipe.id}`"
        method="PUT"
        :recipe="recipe"
        :products="products"
        :reference-recipes="referenceRecipes"
        :subrecipe-catalog="subrecipeCatalog"
        :collections="collections"
        :has-ai-provider="hasAiProvider"
        :ai-extra-prompt="aiExtraPrompt"
        submit-permission="recipes.update"
    >
        <template #actions>
            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        v-can="'recipes.destroy'"
                        type="button"
                        variant="outline"
                        class="text-destructive hover:text-destructive"
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('common.actions.delete') }}
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{
                            t('recipes.form.deleteTitle')
                        }}</DialogTitle>
                        <DialogDescription>
                            {{
                                t('recipes.form.deleteDescription', {
                                    name: recipe.name,
                                })
                            }}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose as-child>
                            <Button variant="outline">{{
                                t('common.actions.cancel')
                            }}</Button>
                        </DialogClose>
                        <Button variant="destructive" @click="deleteRecipe">
                            {{ t('common.actions.delete') }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </template>
    </RecipeForm>
</template>
