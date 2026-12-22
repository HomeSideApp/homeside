<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ImagePlus,
    Loader2,
    Mail,
    Trash2,
    UserPlus,
    X,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    HOUSEHOLD_COLORS,
    householdColorKey,
    householdColorValue,
} from '@/components/households/householdColors';
import {
    DEFAULT_HOUSEHOLD_ICON,
    HOUSEHOLD_ICON_OPTIONS,
    householdIconComponent,
} from '@/components/households/householdIcons';
import HouseholdModulesForm from '@/components/households/HouseholdModulesForm.vue';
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
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type { HouseholdIconKey, HouseholdModule, HouseholdTag } from '@/types';

type SplitTypeValue = 'equal' | 'percentage' | 'fixed';

const { t } = useI18n();

const props = defineProps<{
    modules: HouseholdModule[];
    tags: HouseholdTag[];
    available_tags: HouseholdTag[];
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('nav.households'), href: '/households' },
            {
                title: t('households.create.breadcrumb'),
                href: '/households/create',
            },
        ],
    });
});

const form = useForm('post', '/households', {
    name: '',
    description: '',
    color: '',
    icon: 'home',
    image: null as File | null,
    tags: [] as string[],
    modules: Object.fromEntries(
        props.modules.map((m) => [m.module, m.enabled]),
    ) as Record<string, boolean>,
    invites: [] as string[],
    default_split_type: 'equal' as SplitTypeValue,
});

const imagePreview = ref<string | null>(null);
const imageRemoved = ref(false);
const coverInput = ref<HTMLInputElement | null>(null);
const nameTouched = ref(false);
const newTag = ref('');
const inviteEmail = ref('');
const inviteError = ref<string | null>(null);

const selectedColorValue = computed(() => householdColorValue(form.color));
const selectedColorName = computed(() =>
    t(`households.form.colors.${householdColorKey(form.color)}`),
);

const selectedIcon = computed<HouseholdIconKey>(() => {
    const icon = form.icon as HouseholdIconKey;

    return HOUSEHOLD_ICON_OPTIONS.some((option) => option.value === icon)
        ? icon
        : DEFAULT_HOUSEHOLD_ICON;
});

const selectedIconOption = computed(
    () =>
        HOUSEHOLD_ICON_OPTIONS.find(
            (option) => option.value === selectedIcon.value,
        ) ?? HOUSEHOLD_ICON_OPTIONS[0],
);

const selectedIconComponent = computed(() =>
    householdIconComponent(selectedIcon.value),
);

const nameError = computed(() => {
    if (form.errors.name) {
        return form.errors.name;
    }

    return nameTouched.value && !form.name.trim()
        ? t('households.create.nameRequired')
        : null;
});

const inviteFieldError = computed(() => {
    if (inviteError.value) {
        return inviteError.value;
    }

    if (form.errors.invites) {
        return form.errors.invites;
    }

    const entry = Object.entries(form.errors).find(([key]) =>
        key.startsWith('invites.'),
    );

    return entry ? entry[1] : null;
});

const previewTitle = computed(
    () => form.name.trim() || t('households.create.newHousehold'),
);
const previewDescription = computed(
    () =>
        form.description.trim() ||
        t('households.create.previewDescriptionFallback'),
);
const previewMembers = computed(() =>
    form.invites.length > 0
        ? t('households.create.previewPendingInvites', {
              count: form.invites.length,
          })
        : t('households.create.previewMembers'),
);

/**
 * Hand the form's precognition hook to the child fields, which only know the
 * field name as a string.
 */
function validateField(field?: string): void {
    if (field) {
        form.validate(field as never);

        return;
    }

    form.validate();
}

function onNameInput(): void {
    if (nameTouched.value && form.name.trim()) {
        nameTouched.value = false;
    }
}

function setColor(color: string): void {
    form.color = color;
    form.validate('color');
}

function setIcon(icon: HouseholdIconKey): void {
    form.icon = icon;
    form.validate('icon');
}

function onImageChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        form.image = file;
        imageRemoved.value = false;
        imagePreview.value = URL.createObjectURL(file);
    }

    form.validateFiles();
    form.validate('image');
}

function removeImage(): void {
    form.image = null;
    imageRemoved.value = true;
    imagePreview.value = null;

    if (coverInput.value) {
        coverInput.value.value = '';
    }

    validateField('remove_image');
}

function addTag(tagName = newTag.value): void {
    const trimmed = tagName.trim();

    if (trimmed && !form.tags.includes(trimmed)) {
        form.tags.push(trimmed);
    }

    newTag.value = '';
    form.validate('tags');
}

function removeTag(index: number): void {
    form.tags.splice(index, 1);
    form.validate('tags');
}

function handleTagKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter') {
        event.preventDefault();
        addTag();
    }
}

function addInvite(): void {
    const email = inviteEmail.value.trim();

    if (!email) {
        return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        inviteError.value = t('households.create.inviteInvalid');

        return;
    }

    if (
        form.invites.some(
            (existing) => existing.toLowerCase() === email.toLowerCase(),
        )
    ) {
        inviteError.value = t('households.create.inviteDuplicate');

        return;
    }

    form.invites.push(email);
    inviteEmail.value = '';
    inviteError.value = null;
    form.validate('invites');
}

function removeInvite(index: number): void {
    form.invites.splice(index, 1);
    inviteError.value = null;
    form.validate('invites');
}

function submit() {
    nameTouched.value = true;

    if (!form.name.trim()) {
        return;
    }

    form.transform((data) => {
        const payload: Record<string, any> = {
            name: data.name,
            description: data.description,
            color: data.color || null,
            icon: data.icon || null,
            modules: data.modules,
            tags: data.tags,
            invites: data.invites,
            default_split_type: data.default_split_type,
        };

        if (data.image) {
            payload.image = data.image;
        } else if (imageRemoved.value) {
            payload.remove_image = true;
        }

        return payload;
    });

    form.post('/households', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('households.create.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child>
                    <Link
                        href="/households"
                        :aria-label="t('households.settings.backLabel')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col">
                    <nav
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link href="/households" class="hover:text-foreground">
                            {{ t('nav.households') }}
                        </Link>
                        <span>/</span>
                        <span class="truncate text-foreground">
                            {{ t('households.create.breadcrumb') }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('households.create.title') }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:shrink-0">
                <Button variant="outline" as-child>
                    <Link href="/households">
                        {{ t('common.actions.cancel') }}
                    </Link>
                </Button>
                <Button
                    type="submit"
                    form="create-household-form"
                    :disabled="form.processing"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Check v-else aria-hidden="true" />
                    {{ t('households.create.submit') }}
                </Button>
            </div>
        </header>

        <main class="mx-auto w-full max-w-content-max px-4 py-6 sm:px-8">
            <form
                id="create-household-form"
                class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12"
                @submit.prevent="submit"
            >
                <div class="flex flex-col gap-6 lg:col-span-7">
                    <Card>
                        <CardHeader class="flex flex-col gap-1">
                            <CardTitle>{{
                                t('households.form.basicInfo')
                            }}</CardTitle>
                            <CardDescription>
                                {{ t('households.create.basicInfoSubtitle') }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-5">
                            <div class="flex flex-col gap-1.5">
                                <Label for="create-household-name">
                                    {{ t('households.form.name') }}
                                </Label>
                                <Input
                                    id="create-household-name"
                                    v-model="form.name"
                                    maxlength="80"
                                    :placeholder="
                                        t('households.create.namePlaceholder')
                                    "
                                    :aria-invalid="Boolean(nameError)"
                                    :class="{
                                        'border-destructive': nameError,
                                    }"
                                    @input="onNameInput"
                                    @blur="
                                        nameTouched = true;
                                        validateField('name');
                                    "
                                />
                                <p
                                    v-if="nameError"
                                    class="font-caption text-caption text-destructive"
                                >
                                    {{ nameError }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <Label for="create-household-description">
                                    {{
                                        t('households.create.descriptionLabel')
                                    }}
                                </Label>
                                <Textarea
                                    id="create-household-description"
                                    v-model="form.description"
                                    rows="2"
                                    :placeholder="
                                        t(
                                            'households.create.descriptionPlaceholder',
                                        )
                                    "
                                    :class="{
                                        'border-destructive':
                                            form.errors.description,
                                    }"
                                    @blur="validateField('description')"
                                />
                                <p
                                    v-if="form.errors.description"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.description }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ t('households.form.color') }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ selectedColorName }}
                                    </span>
                                </div>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('households.form.colorHint') }}
                                </p>
                                <div
                                    role="radiogroup"
                                    :aria-label="t('households.form.color')"
                                    class="flex items-center gap-2.5 pt-1"
                                >
                                    <button
                                        v-for="color in HOUSEHOLD_COLORS"
                                        :key="color.value"
                                        type="button"
                                        role="radio"
                                        :aria-label="
                                            t(
                                                `households.form.colors.${color.key}`,
                                            )
                                        "
                                        :aria-checked="
                                            selectedColorValue ===
                                            color.value.toUpperCase()
                                        "
                                        class="flex size-8 items-center justify-center rounded-full text-white transition-transform hover:scale-105"
                                        :class="
                                            selectedColorValue ===
                                            color.value.toUpperCase()
                                                ? 'ring-2 ring-foreground ring-offset-2'
                                                : ''
                                        "
                                        :style="{
                                            backgroundColor: color.value,
                                        }"
                                        @click="setColor(color.value)"
                                    >
                                        <Check
                                            v-if="
                                                selectedColorValue ===
                                                color.value.toUpperCase()
                                            "
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                                <p
                                    v-if="form.errors.color"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.color }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ t('households.form.icon') }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                `households.form.icons.${selectedIconOption.key}`,
                                            )
                                        }}
                                    </span>
                                </div>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('households.form.iconHint') }}
                                </p>
                                <div
                                    role="radiogroup"
                                    :aria-label="t('households.form.icon')"
                                    class="grid grid-cols-6 gap-2 pt-1"
                                >
                                    <button
                                        v-for="option in HOUSEHOLD_ICON_OPTIONS"
                                        :key="option.value"
                                        type="button"
                                        role="radio"
                                        :aria-label="
                                            t(
                                                `households.form.icons.${option.key}`,
                                            )
                                        "
                                        :title="
                                            t(
                                                `households.form.icons.${option.key}`,
                                            )
                                        "
                                        :aria-checked="
                                            selectedIcon === option.value
                                        "
                                        class="flex h-11 items-center justify-center rounded-md transition-colors"
                                        :class="
                                            selectedIcon === option.value
                                                ? 'border-2 border-primary bg-accent text-accent-foreground'
                                                : 'border border-border bg-card text-muted-foreground hover:bg-secondary hover:text-foreground'
                                        "
                                        @click="setIcon(option.value)"
                                    >
                                        <component
                                            :is="option.component"
                                            class="size-5"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                                <p
                                    v-if="form.errors.icon"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.icon }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2.5">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('households.create.coverLabel') }}
                                </span>
                                <div class="flex items-center gap-3">
                                    <Button
                                        as-child
                                        variant="secondary"
                                        class="cursor-pointer"
                                    >
                                        <label>
                                            <ImagePlus aria-hidden="true" />
                                            {{
                                                t('households.form.uploadImage')
                                            }}
                                            <input
                                                ref="coverInput"
                                                type="file"
                                                accept="image/*"
                                                class="sr-only"
                                                @change="onImageChange"
                                            />
                                        </label>
                                    </Button>
                                    <Button
                                        v-if="imagePreview"
                                        type="button"
                                        variant="outline"
                                        class="text-muted-foreground hover:text-destructive"
                                        @click="removeImage"
                                    >
                                        <Trash2 aria-hidden="true" />
                                        {{ t('households.create.coverRemove') }}
                                    </Button>
                                </div>
                                <p
                                    v-if="form.errors.image"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.image }}
                                </p>
                            </div>

                            <div
                                class="flex flex-col gap-2.5 border-t border-border pt-4"
                            >
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('households.create.tagsLabel') }}
                                </span>
                                <div
                                    v-if="form.tags.length > 0"
                                    class="flex flex-wrap gap-2"
                                >
                                    <Badge
                                        v-for="(tag, index) in form.tags"
                                        :key="tag"
                                        variant="secondary"
                                        class="h-8 gap-1.5 px-3 font-caption text-caption"
                                    >
                                        <span>{{ tag }}</span>
                                        <button
                                            type="button"
                                            :aria-label="`${t('households.tags.remove')}: ${tag}`"
                                            class="rounded-full p-0.5 text-muted-foreground hover:text-foreground"
                                            @click="removeTag(index)"
                                        >
                                            <X
                                                class="size-3.5"
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </Badge>
                                </div>
                                <div
                                    v-if="props.available_tags.length > 0"
                                    class="flex flex-wrap gap-2"
                                >
                                    <Badge
                                        v-for="tag in props.available_tags"
                                        :key="tag.id"
                                        variant="outline"
                                        class="cursor-pointer hover:bg-muted"
                                        @click="addTag(tag.name)"
                                    >
                                        <Check
                                            class="mr-1 size-3"
                                            aria-hidden="true"
                                        />
                                        {{ tag.name }}
                                    </Badge>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Input
                                        id="create-household-tag"
                                        v-model="newTag"
                                        :aria-label="
                                            t('households.tags.create')
                                        "
                                        :placeholder="
                                            t(
                                                'households.create.tagsPlaceholder',
                                            )
                                        "
                                        @keydown="handleTagKeydown"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        :disabled="!newTag.trim()"
                                        @click="addTag()"
                                    >
                                        {{ t('households.tags.add') }}
                                    </Button>
                                </div>
                                <p
                                    v-if="form.errors.tags"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.tags }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="flex flex-col gap-1">
                            <CardTitle>
                                {{ t('households.create.inviteTitle') }}
                            </CardTitle>
                            <CardDescription>
                                {{ t('households.create.inviteDescription') }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div class="flex items-center gap-2">
                                <Input
                                    id="create-household-invite-email"
                                    v-model="inviteEmail"
                                    type="email"
                                    :aria-label="
                                        t('households.create.inviteEmailLabel')
                                    "
                                    :placeholder="
                                        t(
                                            'households.create.inviteEmailPlaceholder',
                                        )
                                    "
                                    :class="{
                                        'border-destructive': inviteFieldError,
                                    }"
                                    @input="inviteError = null"
                                    @keydown.enter.prevent="addInvite"
                                />
                                <Button
                                    type="button"
                                    variant="secondary"
                                    class="shrink-0"
                                    @click="addInvite"
                                >
                                    <UserPlus aria-hidden="true" />
                                    {{ t('households.create.inviteAdd') }}
                                </Button>
                            </div>
                            <p
                                v-if="inviteFieldError"
                                class="text-sm text-destructive"
                            >
                                {{ inviteFieldError }}
                            </p>
                            <ul
                                v-if="form.invites.length > 0"
                                class="flex flex-col divide-y divide-border"
                            >
                                <li
                                    v-for="(email, index) in form.invites"
                                    :key="email"
                                    class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-2.5"
                                    >
                                        <div
                                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-foreground"
                                        >
                                            <Mail
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <span
                                            class="truncate font-body text-body-sm text-foreground"
                                        >
                                            {{ email }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        :aria-label="
                                            t(
                                                'households.create.inviteRemove',
                                                { email },
                                            )
                                        "
                                        class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-secondary hover:text-destructive"
                                        @click="removeInvite(index)"
                                    >
                                        <X class="size-4" aria-hidden="true" />
                                    </button>
                                </li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>

                <div class="flex flex-col gap-6 lg:col-span-5">
                    <section class="flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-label text-label-md tracking-wider text-muted-foreground uppercase"
                            >
                                {{ t('households.create.previewEyebrow') }}
                            </h2>
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('households.create.previewHint') }}
                            </span>
                        </div>
                        <article
                            class="flex flex-col overflow-hidden rounded-lg border-2 border-primary bg-card"
                        >
                            <div
                                class="relative flex h-36 w-full items-center justify-center overflow-hidden"
                                :style="{
                                    backgroundColor: `${selectedColorValue}1A`,
                                }"
                            >
                                <img
                                    v-if="imagePreview"
                                    :src="imagePreview"
                                    :alt="t('households.create.coverLabel')"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex size-14 items-center justify-center rounded-2xl text-white shadow-sm"
                                    :style="{
                                        backgroundColor: selectedColorValue,
                                    }"
                                >
                                    <component
                                        :is="selectedIconComponent"
                                        class="size-7"
                                        aria-hidden="true"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-3 p-5">
                                <header class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="size-3 shrink-0 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    selectedColorValue,
                                            }"
                                            aria-hidden="true"
                                        />
                                        <h3
                                            class="truncate font-title text-title-md text-foreground"
                                        >
                                            {{ previewTitle }}
                                        </h3>
                                    </div>
                                    <p
                                        class="font-body text-body-sm text-pretty text-muted-foreground"
                                    >
                                        {{ previewDescription }}
                                    </p>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ previewMembers }}
                                    </p>
                                </header>
                                <div
                                    v-if="form.tags.length > 0"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <Badge
                                        v-for="tag in form.tags"
                                        :key="tag"
                                        variant="secondary"
                                        class="px-2.5 py-0.5 font-caption text-caption"
                                    >
                                        {{ tag }}
                                    </Badge>
                                </div>
                            </div>
                        </article>
                    </section>

                    <HouseholdModulesForm
                        :form="form"
                        :modules="modules"
                        :validate="validateField"
                        :description="t('households.create.modulesDescription')"
                    />

                    <Card>
                        <CardHeader class="flex flex-col gap-1">
                            <CardTitle>
                                {{ t('households.create.economyTitle') }}
                            </CardTitle>
                            <CardDescription>
                                {{ t('households.create.economyDescription') }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2">
                            <Label for="create-default-split-type">
                                {{ t('economy.ui.splitType') }}
                            </Label>
                            <Select
                                v-model="form.default_split_type"
                                @update:model-value="
                                    form.validate('default_split_type')
                                "
                            >
                                <SelectTrigger id="create-default-split-type">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="equal">
                                            {{ t('economy.ui.splitEqual') }}
                                        </SelectItem>
                                        <SelectItem value="percentage">
                                            {{
                                                t('economy.ui.splitPercentage')
                                            }}
                                        </SelectItem>
                                        <SelectItem value="fixed">
                                            {{ t('economy.ui.splitFixed') }}
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.default_split_type"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.default_split_type }}
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </form>
        </main>
    </div>
</template>
