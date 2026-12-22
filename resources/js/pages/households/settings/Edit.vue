<script setup lang="ts">
import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    Copy,
    Link as LinkIcon,
    Mail,
    RefreshCw,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import HouseholdAccessForm from '@/components/households/HouseholdAccessForm.vue';
import HouseholdModulesForm from '@/components/households/HouseholdModulesForm.vue';
import HouseholdSettingsForm from '@/components/households/HouseholdSettingsForm.vue';
import HouseholdTagsForm from '@/components/households/HouseholdTagsForm.vue';
import InviteDialog from '@/components/households/InviteDialog.vue';
import MemberList from '@/components/households/MemberList.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { destroy } from '@/routes/households';
import {
    store as storeInviteLink,
    destroy as destroyInviteLink,
} from '@/routes/households/invite-links';
import type { HouseholdModule, HouseholdTag } from '@/types';
import type {
    HouseholdAccessProfile,
    HouseholdModuleAccess,
} from '@/types/household-access';

const { t, d } = useI18n();

type WarningData = {
    module: string;
    module_label: string;
    missing_dependency: string;
    missing_dependency_label: string;
    message: string;
    severity: string;
    affected_features: string[];
};

type InviteLink = {
    id: string;
    token: string;
    url: string;
    expires_at: string | null;
    max_uses: number | null;
    uses_count: number;
    revoked_at: string | null;
    created_at: string;
    usable: boolean;
};

type PendingInvitation = {
    id: string;
    email: string;
    status: string;
    status_label: string;
    expires_at: string;
    created_at: string;
};

const props = defineProps<{
    household: {
        id: string;
        name: string;
        description: string | null;
        color: string | null;
        icon: string | null;
        image_url: string | null;
        invite_code?: string;
        owner_id?: string;
        members?: Array<{
            id: string;
            role: string;
            is_customized?: boolean;
            access_profile?: HouseholdAccessProfile;
            module_access?: HouseholdModuleAccess;
            joined_at: string;
            user: { id: string; name: string; email: string };
            contact?: {
                display_name: string;
                avatar_url: string | null;
                email: string | null;
                phone: string | null;
                labels: Array<{ id: string; name: string }>;
            } | null;
        }>;
        pending_invitations?: PendingInvitation[];
    };
    modules: HouseholdModule[];
    tags: HouseholdTag[];
    available_tags: HouseholdTag[];
    features: {
        available: Record<string, string>;
        unavailable: Record<string, string>;
    };
    warnings: WarningData[];
    default_split_type?: 'equal' | 'fixed' | 'percentage';
    invite_links?: InviteLink[];
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'nav.households', href: '/households' },
            {
                title: props.household.name,
                href: `/households/${props.household.id}/settings/edit`,
            },
        ],
    });
});

const economyEnabled = computed(
    () =>
        props.modules.find((module) => module.module === 'economy')?.enabled ??
        false,
);

const page = usePage();
const currentUserId = computed(() => (page.props.auth.user as any)?.id);
const members = computed(() => props.household.members ?? []);
const pendingInvitations = computed(
    () => props.household.pending_invitations ?? [],
);
const isAdmin = computed(() =>
    members.value.some(
        (member) =>
            member.user.id === currentUserId.value && member.role === 'admin',
    ),
);
const isOwner = computed(
    () =>
        props.household.owner_id !== undefined &&
        props.household.owner_id === currentUserId.value,
);

const flashWarnings = computed(
    () => (page.props.flash as any)?.warnings as WarningData[] | undefined,
);

const form = useForm('post', `/households/${props.household.id}/settings`, {
    name: props.household.name,
    description: props.household.description || '',
    color: props.household.color || '',
    icon: props.household.icon ?? 'home',
    image: null as File | null,
    tags: props.tags.map((tag) => tag.name),
    modules: Object.fromEntries(
        props.modules.map((m) => [m.module, m.enabled]),
    ) as Record<string, boolean>,
    default_split_type:
        props.default_split_type ??
        ('equal' as 'equal' | 'fixed' | 'percentage'),
});

const imagePreview = ref<string | null>(props.household.image_url);
const imageRemoved = ref(false);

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

function submit() {
    form.transform((data) => {
        const payload: Record<string, any> = {
            name: data.name,
            description: data.description,
            color: data.color || null,
            icon: data.icon || null,
            modules: data.modules,
            tags: data.tags,
            default_split_type: data.default_split_type,
        };

        if (data.image) {
            payload.image = data.image;
        } else if (imageRemoved.value) {
            payload.remove_image = true;
        }

        return payload;
    });
    form.submit();
}

const inviteCodeCopied = ref(false);

function copyInviteCode(): void {
    if (props.household.invite_code) {
        navigator.clipboard.writeText(props.household.invite_code);
        inviteCodeCopied.value = true;
        setTimeout(() => {
            inviteCodeCopied.value = false;
        }, 2000);
    }
}

function regenerateInviteCode(): void {
    router.post(
        `/households/${props.household.id}/settings`,
        {
            name: props.household.name,
            regenerate_invite_code: true,
        },
        { preserveScroll: true },
    );
}

function cancelInvitation(invitationId: string): void {
    router.delete(`/households/invitations/${invitationId}`, {
        preserveScroll: true,
    });
}

const linkForm = useForm('post', storeInviteLink.url(props.household.id), {
    access_profile: 'member' as HouseholdAccessProfile,
    module_access: { ...page.props.householdAccessDefaults.member },
    expires_at: '',
    max_uses: '',
});

const copiedLinkId = ref<string | null>(null);

function createLink() {
    linkForm
        .transform((data) => ({
            access_profile: data.access_profile,
            module_access: data.module_access,
            expires_at: data.expires_at || null,
            max_uses: data.max_uses ? Number(data.max_uses) : null,
        }))
        .post(storeInviteLink.url(props.household.id), {
            preserveScroll: true,
            onSuccess: () => linkForm.reset(),
        });
}

function copyLink(link: InviteLink) {
    navigator.clipboard.writeText(link.url);
    copiedLinkId.value = link.id;
    setTimeout(() => {
        copiedLinkId.value = null;
    }, 2000);
}

function revokeLink(link: InviteLink) {
    router.delete(
        destroyInviteLink.url({ household: props.household.id, link: link.id }),
        {
            preserveScroll: true,
        },
    );
}

const showDeleteDialog = ref(false);
const deleting = ref(false);

function confirmDelete(): void {
    deleting.value = true;
    router.delete(destroy.url(props.household.id), {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('households.settings.title')" />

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
                            {{ household.name }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('households.settings.title') }}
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
                    form="household-settings-form"
                    :disabled="form.processing"
                >
                    <Check aria-hidden="true" />
                    {{ t('households.settings.save') }}
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <!-- Server-side warnings -->
            <Alert
                v-if="flashWarnings && flashWarnings.length > 0"
                class="border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
            >
                <AlertCircle class="h-4 w-4" />
                <AlertDescription>
                    <div class="font-medium">
                        {{ t('households.settings.moduleWarnings') }}
                    </div>
                    <ul class="mt-1 list-inside list-disc text-sm">
                        <li v-for="(warning, i) in flashWarnings" :key="i">
                            {{ t(warning.message) }}
                        </li>
                    </ul>
                </AlertDescription>
            </Alert>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <form
                    id="household-settings-form"
                    class="flex flex-col gap-6 lg:col-span-5"
                    @submit.prevent="submit"
                >
                    <HouseholdSettingsForm
                        :form="form"
                        :image-preview="imagePreview"
                        :image-removed="imageRemoved"
                        :validate="validateField"
                        :validate-files="form.validateFiles"
                        @update:image-preview="(val) => (imagePreview = val)"
                        @update:image-removed="(val) => (imageRemoved = val)"
                    />

                    <HouseholdModulesForm
                        :form="form"
                        :modules="modules"
                        :validate="validateField"
                    />

                    <HouseholdTagsForm
                        :form="form"
                        :available-tags="available_tags"
                        :validate="validateField"
                    />

                    <!-- Economy module defaults -->
                    <Card v-if="economyEnabled">
                        <CardHeader>
                            <CardTitle>{{
                                t('households.settings.economy')
                            }}</CardTitle>
                            <CardDescription>
                                {{
                                    t('households.settings.economyDescription')
                                }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2">
                            <Label for="default-split-type">
                                {{ t('economy.ui.splitType') }}
                            </Label>
                            <Select
                                v-model="form.default_split_type"
                                @update:model-value="
                                    form.validate('default_split_type')
                                "
                            >
                                <SelectTrigger id="default-split-type">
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
                </form>

                <div class="flex flex-col gap-6 lg:col-span-7">
                    <!-- Members -->
                    <Card>
                        <CardHeader>
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="flex flex-col gap-1">
                                    <CardTitle>
                                        {{
                                            t(
                                                'households.settings.membersTitle',
                                            )
                                        }}
                                    </CardTitle>
                                    <CardDescription>
                                        {{
                                            t(
                                                'households.settings.membersDescription',
                                                { name: household.name },
                                            )
                                        }}
                                    </CardDescription>
                                </div>
                                <Badge
                                    variant="secondary"
                                    class="shrink-0 tabular-nums"
                                >
                                    {{
                                        t('households.settings.peopleCount', {
                                            count: members.length,
                                        })
                                    }}
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <MemberList
                                :members="members"
                                :current-user-id="currentUserId"
                                :household-id="household.id"
                                :is-admin="isAdmin"
                                :owner-id="household.owner_id"
                            />
                        </CardContent>
                    </Card>

                    <!-- Invitations and access -->
                    <Card>
                        <CardHeader>
                            <div
                                class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="flex flex-col gap-1">
                                    <CardTitle>
                                        {{
                                            t(
                                                'households.settings.invitesTitle',
                                            )
                                        }}
                                    </CardTitle>
                                    <CardDescription>
                                        {{
                                            t(
                                                'households.settings.invitesDescription',
                                            )
                                        }}
                                    </CardDescription>
                                </div>
                                <div
                                    v-if="household.invite_code"
                                    class="flex shrink-0 items-center gap-3 rounded-md bg-secondary px-3 py-2"
                                >
                                    <div>
                                        <span
                                            class="block font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'households.settings.codeLabel',
                                                )
                                            }}
                                        </span>
                                        <span
                                            class="font-code text-code text-foreground"
                                        >
                                            {{ household.invite_code }}
                                        </span>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        :aria-label="t('households.show.copy')"
                                        @click="copyInviteCode"
                                    >
                                        <Copy aria-hidden="true" />
                                        {{
                                            inviteCodeCopied
                                                ? t('households.show.copied')
                                                : t('households.show.copy')
                                        }}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon-sm"
                                        :aria-label="
                                            t(
                                                'households.settings.regenerateCode',
                                            )
                                        "
                                        :title="
                                            t(
                                                'households.settings.regenerateCode',
                                            )
                                        "
                                        @click="regenerateInviteCode"
                                    >
                                        <RefreshCw aria-hidden="true" />
                                    </Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-5">
                            <div v-if="isAdmin" class="flex items-center gap-3">
                                <InviteDialog
                                    :household-id="household.id"
                                    trigger-variant="default"
                                    trigger-size="default"
                                />
                            </div>

                            <div
                                v-if="pendingInvitations.length > 0"
                                class="flex flex-col gap-2"
                            >
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        t(
                                            'households.settings.invitationStatus',
                                        )
                                    }}
                                </span>
                                <ul
                                    class="flex flex-col divide-y divide-border"
                                >
                                    <li
                                        v-for="invitation in pendingInvitations"
                                        :key="invitation.id"
                                        class="flex flex-col gap-3 py-3.5 first:pt-1 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div
                                            class="flex min-w-0 items-center gap-3"
                                        >
                                            <Mail
                                                class="size-4 shrink-0 text-muted-foreground"
                                                aria-hidden="true"
                                            />
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate font-body text-body-sm text-foreground"
                                                >
                                                    {{ invitation.email }}
                                                </p>
                                                <p
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{
                                                        t(
                                                            'households.show.expiresAt',
                                                            {
                                                                date: d(
                                                                    new Date(
                                                                        invitation.expires_at,
                                                                    ),
                                                                    'short',
                                                                ),
                                                            },
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                        <div
                                            class="flex shrink-0 items-center gap-2"
                                        >
                                            <Badge variant="secondary">
                                                {{ invitation.status_label }}
                                            </Badge>
                                            <Button
                                                v-if="isAdmin"
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                :aria-label="`${t('households.show.cancelInvitation')}: ${invitation.email}`"
                                                @click="
                                                    cancelInvitation(
                                                        invitation.id,
                                                    )
                                                "
                                            >
                                                <X aria-hidden="true" />
                                                {{
                                                    t(
                                                        'households.settings.revokeInvitation',
                                                    )
                                                }}
                                            </Button>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Reusable invitation links -->
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {{ t('households.settings.inviteLinks') }}
                            </CardTitle>
                            <CardDescription>
                                {{
                                    t(
                                        'households.settings.inviteLinksDescription',
                                    )
                                }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-5">
                            <form
                                class="flex flex-col gap-4 rounded-md border border-border bg-background p-4"
                                @submit.prevent="createLink"
                            >
                                <HouseholdAccessForm
                                    v-model:access-profile="
                                        linkForm.access_profile
                                    "
                                    v-model:module-access="
                                        linkForm.module_access
                                    "
                                />
                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                >
                                    <div class="grid gap-1.5">
                                        <Label for="link-expires-at">
                                            {{
                                                t(
                                                    'households.settings.inviteLinksExpiry',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="link-expires-at"
                                            v-model="linkForm.expires_at"
                                            type="date"
                                            @change="
                                                linkForm.validate('expires_at')
                                            "
                                        />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="link-max-uses">
                                            {{
                                                t(
                                                    'households.settings.inviteLinksMaxUses',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="link-max-uses"
                                            v-model="linkForm.max_uses"
                                            type="number"
                                            min="1"
                                            placeholder="∞"
                                            @blur="
                                                linkForm.validate('max_uses')
                                            "
                                            @input="
                                                linkForm.validate('max_uses')
                                            "
                                        />
                                    </div>
                                </div>
                                <p
                                    v-if="
                                        linkForm.errors.expires_at ||
                                        linkForm.errors.max_uses
                                    "
                                    class="text-sm text-destructive"
                                >
                                    {{
                                        linkForm.errors.expires_at ||
                                        linkForm.errors.max_uses
                                    }}
                                </p>
                                <div
                                    class="flex flex-col gap-3 border-t border-border pt-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'households.settings.inviteLinksHint',
                                            )
                                        }}
                                    </p>
                                    <Button
                                        type="submit"
                                        variant="secondary"
                                        class="shrink-0"
                                        :disabled="linkForm.processing"
                                    >
                                        <LinkIcon aria-hidden="true" />
                                        {{
                                            t(
                                                'households.settings.inviteLinksCreate',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </form>

                            <ul
                                v-if="invite_links?.length"
                                class="flex flex-col divide-y divide-border"
                            >
                                <li
                                    v-for="link in invite_links"
                                    :key="link.id"
                                    class="flex flex-col gap-2 py-3 first:pt-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-code text-code text-foreground"
                                        >
                                            {{ link.url }}
                                        </p>
                                        <p
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'households.settings.inviteLinksUses',
                                                    {
                                                        used: link.uses_count,
                                                        max:
                                                            link.max_uses ??
                                                            '∞',
                                                    },
                                                )
                                            }}
                                            ·
                                            {{
                                                link.revoked_at
                                                    ? t(
                                                          'households.settings.inviteLinksRevoked',
                                                      )
                                                    : !link.usable
                                                      ? t(
                                                            'households.settings.inviteLinksExpired',
                                                        )
                                                      : link.expires_at
                                                        ? t(
                                                              'households.settings.inviteLinksExpires',
                                                              {
                                                                  date: new Date(
                                                                      link.expires_at,
                                                                  ).toLocaleDateString(),
                                                              },
                                                          )
                                                        : t(
                                                              'households.settings.inviteLinksNeverExpires',
                                                          )
                                            }}
                                        </p>
                                    </div>
                                    <div
                                        class="flex shrink-0 items-center gap-2"
                                    >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="copyLink(link)"
                                        >
                                            <Check
                                                v-if="copiedLinkId === link.id"
                                                aria-hidden="true"
                                            />
                                            <Copy v-else aria-hidden="true" />
                                            {{
                                                t(
                                                    'households.settings.inviteLinksCopy',
                                                )
                                            }}
                                        </Button>
                                        <Button
                                            v-if="!link.revoked_at"
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="text-destructive hover:text-destructive"
                                            @click="revokeLink(link)"
                                        >
                                            {{
                                                t(
                                                    'households.settings.inviteLinksRevoke',
                                                )
                                            }}
                                        </Button>
                                    </div>
                                </li>
                            </ul>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('households.settings.inviteLinksEmpty') }}
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Danger zone -->
                    <section
                        v-if="isOwner"
                        class="flex flex-col gap-4 rounded-lg border border-destructive bg-card p-6 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
                    >
                        <div class="flex min-w-0 flex-col gap-1">
                            <h2
                                class="truncate font-title text-title-md text-destructive"
                            >
                                {{ t('households.settings.dangerZone') }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    t(
                                        'households.settings.dangerZoneDescription',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="destructive"
                            class="shrink-0"
                            @click="showDeleteDialog = true"
                        >
                            <Trash2 aria-hidden="true" />
                            {{ t('households.settings.deleteHousehold') }}
                        </Button>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="
            t('households.settings.deleteTitle', {
                name: household.name,
            })
        "
        :description="
            t('households.settings.deleteDescription', {
                count: members.length,
            })
        "
        :confirm-label="t('households.settings.deleteConfirm')"
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />
</template>
